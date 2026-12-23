<?php

namespace App\Services\Planning;

use App\Enums\RoleCode;
use App\Enums\UnitType;
use App\Models\UnitPeriod;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\Access\AccessResolver;
use App\Services\Access\AuditTrail;
use App\Services\Periods\PeriodAccess;
use App\Services\Periods\PeriodWriteGuard;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;

class ProposalAddendum
{
    public function __construct(
        private PeriodWriteGuard $guard,
        private PeriodAccess $periods,
        private AccessResolver $access,
        private ProposalSnapshot $snapshots,
        private ProposalArtifacts $artifacts,
        private ProposalVersionCopy $copies,
        private AuditTrail $audit,
    ) {}

    public function request(User $actor, int $context, int $unitId, int $sourceId, int $expected, string $reason): int
    {
        return $this->guard->withinOpenPeriod($actor, $context, $unitId, 'plan.revise', function (UnitPeriod $unit) use ($actor, $context, $sourceId, $expected, $reason): int {
            if (! $this->mayRequest($actor, $context, $unit)) {
                throw new AuthorizationException;
            }

            $reason = $this->reason($reason);
            [$document, $source] = $this->active($unit, $sourceId, $expected);
            $this->assertIdle($document);
            $this->artifacts->verifiedPair($source, $unit);

            if (DB::table('authorization_requests')->where('unit_period_id', $unit->id)->where('request_type', 'ADDENDUM')->where('status', 'PENDING')->exists()) {
                $this->reject('Sudah ada permohonan addendum yang menunggu keputusan.');
            }

            $reviewers = $this->reviewers($unit, $actor->id);

            if ($reviewers->isEmpty()) {
                $this->reject('Tidak ada Dekan berwenang yang berbeda dari pemohon.');
            }

            $id = DB::table('authorization_requests')->insertGetId([
                'unit_period_id' => $unit->id, 'request_type' => 'ADDENDUM',
                'document_version_id' => $source->id, 'requested_by' => $actor->id,
                'reason' => $reason, 'status' => 'PENDING',
            ]);
            $this->record($unit, $actor, $context, $source, $id, 'ADDENDUM_REQUESTED', $reviewers->pluck('user_id')->all());

            return $id;
        });
    }

    /** Approval of this request only creates a draft; it never approves the plan. */
    public function decide(User $actor, int $context, int $unitId, int $sourceId, int $expected, int $requestId, bool $approve, string $note): ?int
    {
        return $this->guard->withinOpenPeriod($actor, $context, $unitId, 'plan.decide', function (UnitPeriod $unit) use ($actor, $context, $sourceId, $expected, $requestId, $approve, $note): ?int {
            [$document, $source] = $this->active($unit, $sourceId, $expected);
            $request = DB::table('authorization_requests')->where('unit_period_id', $unit->id)->where('request_type', 'ADDENDUM')
                ->where('document_version_id', $source->id)->lockForUpdate()->find($requestId);

            if (! $request || ! $this->mayDecide($actor, $context, $unit, $request->requested_by)) {
                throw new AuthorizationException;
            }

            if ($request->status !== 'PENDING') {
                $this->reject('Permohonan sudah diputuskan.');
            }

            $note = $this->reason($note);
            $this->assertIdle($document);
            $next = null;

            if ($approve) {
                $this->artifacts->verifiedPair($source, $unit);
                $snapshot = $this->snapshots->read($source, $unit);
                $number = DB::table('document_versions')->where('document_id', $document->id)->max('version_no') + 1;
                $next = $this->copies->copy($source, $snapshot, $actor, $number, 'ADDENDUM', $request->reason, $request->id);
            }

            DB::table('authorization_requests')->where('id', $request->id)->update([
                'status' => $approve ? 'CONSUMED' : 'REJECTED',
                'decided_assignment_id' => $context, 'decision_note' => $note,
                'decided_at' => now('UTC')->format('Y-m-d H:i:s.u'),
            ]);
            $this->record($unit, $actor, $context, $source, $request->id, $approve ? 'ADDENDUM_AUTHORIZED' : 'ADDENDUM_AUTHORIZATION_REJECTED', [$request->requested_by]);

            if ($next !== null) {
                $version = DB::table('document_versions')->find($next);
                $this->record($unit, $actor, $context, $version, $request->id, 'ADDENDUM_DRAFT_CREATED', [$request->requested_by]);
            }

            return $next;
        });
    }

    public function mayRequest(User $actor, int $context, UnitPeriod $unit): bool
    {
        $mandate = $this->access->resolve($actor, $context);

        return $unit->unit->unit_type === UnitType::StudyProgram && $unit->requires_proposal
            && $mandate?->role->code === RoleCode::HeadOfProgram && $mandate->unit_id === $unit->unit_id
            && $this->periods->units($actor, $context, $unit->academicPeriod, 'plan.revise')->contains('id', $unit->id);
    }

    public function mayDecide(User $actor, int $context, UnitPeriod $unit, int $requester): bool
    {
        $mandate = $this->access->resolve($actor, $context);

        return $actor->id !== $requester && $unit->unit->unit_type === UnitType::StudyProgram
            && $mandate?->role->code === RoleCode::Dean && $mandate->unit_id === $unit->parent?->unit_id
            && $unit->unit->parentAt(now('UTC'))?->id === $mandate->unit_id
            && $this->periods->units($actor, $context, $unit->academicPeriod, 'plan.decide')->contains('id', $unit->id);
    }

    /** Recheck consumed authorization against the still-active approved source. */
    public function lineage(stdClass $version, UnitPeriod $unit): ?array
    {
        if ($version->version_kind !== 'ADDENDUM') {
            if ($version->addendum_request_id !== null) {
                $this->reject('Referensi otorisasi versi tidak sesuai.');
            }

            return null;
        }

        if ($this->hasExecution($unit->id) || DB::table('documents')->where('unit_period_id', $unit->id)->where('document_type', 'LPJ')->exists()) {
            $this->reject('Integrasi addendum dengan realisasi atau LPJ belum tersedia.');
        }

        $request = DB::table('authorization_requests')->where('request_type', 'ADDENDUM')
            ->where('unit_period_id', $unit->id)->where('status', 'CONSUMED')
            ->find($version->addendum_request_id);

        if (! $request || ! $request->decided_assignment_id || ! $request->decided_at || ! $request->decision_note) {
            $this->reject('Otorisasi addendum tidak sah atau belum digunakan.');
        }

        [$document, $source] = $this->active($unit, $request->document_version_id);

        if ($document->id !== $version->document_id || $source->version_no >= $version->version_no) {
            $this->reject('Sumber addendum tidak sesuai dengan dokumen aktif.');
        }

        $parent = DB::table('document_versions')->where('document_id', $document->id)->find($version->parent_version_id);

        if (! $parent || $parent->version_no >= $version->version_no
            || ($parent->id !== $source->id && ($parent->addendum_request_id !== $request->id || $parent->status !== 'REVISION_REQUIRED'))) {
            $this->reject('Rantai versi addendum tidak sah.');
        }

        return compact('document', 'source', 'request');
    }

    /** A stable-ID comparison against the active source, ignoring database row IDs. */
    public function summary(stdClass $version, UnitPeriod $unit, Collection $programs, array $narrative): ?array
    {
        $lineage = $this->lineage($version, $unit);

        if (! $lineage) {
            return null;
        }

        ['document' => $document, 'source' => $source, 'request' => $request] = $lineage;
        $prior = $this->snapshots->read($source, $unit);
        $baselineVersion = DB::table('document_versions')->where('document_id', $document->id)->find($document->baseline_version_id);

        if (! $baselineVersion || ! in_array($baselineVersion->status, ['APPROVED', 'SUPERSEDED'], true)) {
            $this->reject('Baseline awal tidak tersedia.');
        }

        $baseline = $this->snapshots->read($baselineVersion, $unit);
        $old = collect($prior['programs'])->keyBy('work_program_id');
        $current = collect(json_decode($programs->toJson(JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR))->keyBy('work_program_id');
        $changes = [];

        foreach ($old->keys() as $id) {
            if (! $current->has($id)) {
                $this->reject('Identitas kegiatan sumber hilang; gunakan disposisi REMOVED.');
            }
        }

        foreach ($current as $id => $row) {
            $previous = $old->get($id);
            $wasIncluded = $previous && $previous['disposition'] === 'INCLUDED';
            $included = $row['disposition'] === 'INCLUDED';

            if (! $previous && ! $included) {
                continue;
            }

            $kind = match (true) {
                ! $previous => 'ADDED',
                $wasIncluded && ! $included => 'REMOVED',
                ! $wasIncluded && $included => 'RESTORED',
                $included && $this->signature($previous) !== $this->signature($row) => 'MODIFIED',
                default => null,
            };

            if ($kind !== null) {
                $changes[] = [
                    'work_program_id' => $row['work_program_id'], 'code' => $row['code'],
                    'title' => $row['title'], 'type' => $kind, 'removal_reason' => $row['removal_reason'] ?? null,
                    'in_baseline' => collect($baseline['programs'])->contains(fn ($item) => $item['work_program_id'] === $row['work_program_id'] && $item['disposition'] === 'INCLUDED'),
                ];
            }
        }

        $oldNarrative = $prior['narrative'];
        ksort($oldNarrative);
        ksort($narrative);

        return [
            'narrative_changed' => $oldNarrative !== $narrative,
            'request_id' => $request->id, 'source_version_id' => $source->id, 'source_version_no' => $source->version_no,
            'baseline_version_id' => $baselineVersion->id, 'baseline_version_no' => $baselineVersion->version_no,
            'requester_id' => $request->requested_by, 'reason' => $request->reason,
            'decision_assignment_id' => $request->decided_assignment_id, 'decision_note' => $request->decision_note, 'decided_at' => $request->decided_at,
            'baseline_count' => collect($baseline['programs'])->where('disposition', 'INCLUDED')->count(),
            'source_count' => $old->where('disposition', 'INCLUDED')->count(),
            'proposed_count' => $current->where('disposition', 'INCLUDED')->count(),
            'changes' => $changes,
        ];
    }

    public function idle(stdClass $document): bool
    {
        $versions = DB::table('document_versions')->where('document_id', $document->id);

        return ! (clone $versions)->whereIn('status', ['DRAFT', 'SUBMITTED', 'IN_REVIEW'])->exists()
            && (clone $versions)->orderByDesc('version_no')->value('status') !== 'REVISION_REQUIRED';
    }

    private function signature(array $row): string
    {
        $fields = ['category_id', 'title', 'background', 'objective', 'priority', 'planned_output', 'support_needed'];
        $content = collect($row)->only($fields)->all();

        // Compare selected semantic fields and sort unordered child collections.
        ksort($content);

        foreach ([
            'schedules' => ['start_date', 'end_date', 'description'],
            'targets' => ['label', 'target_value', 'unit', 'target_text'],
            'participants' => ['participant_unit_period_id', 'planned_contribution', 'can_input_contribution'],
            'pics' => ['user_id', 'participant_unit_period_id', 'responsibility'],
        ] as $key => $columns) {
            $content[$key] = collect($row[$key])->map(function (array $item) use ($columns): string {
                $item = collect($item)->only($columns)->all();
                ksort($item);

                return json_encode($item, JSON_THROW_ON_ERROR);
            })->sort()->values()->all();
        }

        return json_encode($content, JSON_THROW_ON_ERROR);
    }

    private function active(UnitPeriod $unit, int $id, ?int $expected = null): array
    {
        $document = DB::table('documents')->where('unit_period_id', $unit->id)->where('document_type', 'PROPOSAL')->first();
        $source = $document ? DB::table('document_versions')->where('document_id', $document->id)->find($id) : null;

        if (! $source) {
            throw new AuthorizationException;
        }

        if (! $document->baseline_version_id || $document->active_version_id !== $source->id || $source->status !== 'APPROVED'
            || ($expected !== null && $source->lock_version !== $expected)) {
            $this->reject('Versi sumber bukan rencana aktif yang disahkan atau sudah berubah.');
        }

        return [$document, $source];
    }

    private function assertIdle(stdClass $document): void
    {
        // Permit plans in other scopes to evolve; any actual history in this
        // owner requires an explicit reconciliation policy in M3e.
        if ($this->hasExecution($document->unit_period_id) || DB::table('documents')->where('unit_period_id', $document->unit_period_id)->where('document_type', 'LPJ')->exists()) {
            $this->reject('Integrasi addendum dengan realisasi atau LPJ belum tersedia.');
        }

        if (! $this->idle($document)) {
            $this->reject('Masih ada draft, review atau revisi addendum yang harus diselesaikan.');
        }
    }

    private function hasExecution(int $unitPeriodId): bool
    {
        return (Schema::hasTable('program_realizations')
            && DB::table('program_realizations as r')->join('work_programs as p', 'p.id', '=', 'r.work_program_id')
                ->where('p.unit_period_id', $unitPeriodId)->exists())
            || DB::table('authorization_requests')->where('unit_period_id', $unitPeriodId)
                ->whereIn('request_type', ['CANCEL_PROGRAM', 'CORRECT_REALIZATION'])->where('status', 'PENDING')->exists();
    }

    private function reviewers(UnitPeriod $unit, int $requester): Collection
    {
        return UserRoleAssignment::query()->where('unit_id', $unit->parent?->unit_id)->with('user')->get()
            ->filter(fn (UserRoleAssignment $assignment) => $assignment->user && $this->mayDecide($assignment->user, $assignment->id, $unit, $requester));
    }

    private function record(UnitPeriod $unit, User $actor, int $context, stdClass $version, int $requestId, string $event, array $recipients): void
    {
        $key = (string) Str::uuid();
        DB::table('document_events')->insert([
            'document_version_id' => $version->id, 'actor_assignment_id' => $context,
            'event_type' => $event, 'from_status' => $event === 'ADDENDUM_DRAFT_CREATED' ? null : $version->status,
            'to_status' => $version->status, 'note' => 'Permohonan addendum #'.$requestId,
            'idempotency_key' => $key, 'occurred_at' => now('UTC')->format('Y-m-d H:i:s.u'),
        ]);
        $this->audit->planning('plan.'.strtolower($event), 'authorization_request', $requestId, $actor->id, $context, $unit, $version->id);

        foreach (array_unique($recipients) as $recipient) {
            DB::table('notifications')->insert([
                'recipient_user_id' => $recipient, 'unit_period_id' => $unit->id, 'event_key' => $key,
                'type' => 'PROPOSAL_'.$event, 'payload' => json_encode(['document_version_id' => $version->id], JSON_THROW_ON_ERROR),
            ]);
        }
    }

    private function reason(string $value): string
    {
        $value = trim($value);

        if (mb_strlen($value) < 3 || mb_strlen($value) > 4000) {
            $this->reject('Alasan atau catatan wajib 3–4000 karakter.');
        }

        return $value;
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['addendum' => $message]);
    }
}
