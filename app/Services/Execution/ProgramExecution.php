<?php

namespace App\Services\Execution;

use App\Enums\PeriodStatus;
use App\Enums\PermissionScope;
use App\Enums\RoleCode;
use App\Enums\UnitType;
use App\Models\UnitPeriod;
use App\Models\User;
use App\Services\Access\AccessResolver;
use App\Services\Access\AuditTrail;
use App\Services\Periods\PeriodAccess;
use App\Services\Periods\PeriodWriteGuard;
use App\Services\Planning\ProposalSnapshot;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use stdClass;

class ProgramExecution
{
    public function __construct(
        private PeriodWriteGuard $guard,
        private PeriodAccess $periods,
        private AccessResolver $access,
        private ProposalSnapshot $snapshots,
        private AuditTrail $audit,
    ) {}

    /** Never expose other activities, proposal narrative or aggregate counts to PICs. */
    public function overview(User $actor, int $context, UnitPeriod $unit): array
    {
        $this->periods->requireUnit($actor, $context, $unit->academicPeriod, $unit->id, 'period.read');
        $manager = $this->managerRead($actor, $context, $unit);
        $pic = $this->assignedMandate($actor, $context, $unit);

        if (! $manager && ! $pic) {
            throw new AuthorizationException;
        }

        $plan = $this->plan($unit);
        $rows = collect();

        if (! $plan) {
            return ['rows' => $rows, 'summary' => null, 'blocked' => 'Rencana aktif belum disahkan.', 'active' => null];
        }

        $baseline = collect($plan['baseline']['programs'])->where('disposition', 'INCLUDED')->keyBy('work_program_id');
        $active = collect($plan['active']['programs'])->where('disposition', 'INCLUDED')->keyBy('work_program_id');
        $ids = $manager ? $baseline->keys()->merge($active->keys())->unique()->values() : $active->filter(fn (array $program) => $this->assigned($actor, $program))->keys();
        $latest = DB::table('program_realizations')->whereIn('work_program_id', $ids)->where('official', true)
            ->orderByDesc('sequence_no')->get()->unique('work_program_id')->keyBy('work_program_id');
        $blocked = $this->blocked($unit, $plan['document']);
        $pending = DB::table('authorization_requests')->where('unit_period_id', $unit->id)
            ->whereIn('work_program_id', $ids)->whereIn('request_type', ['CANCEL_PROGRAM', 'CORRECT_REALIZATION'])
            ->where('status', 'PENDING')->pluck('id', 'work_program_id');

        foreach ($ids as $id) {
            $current = $active->get($id);
            $program = $current ?? $baseline->get($id);
            $last = $latest->get($id);

            $rows->push([
                'program_id' => $id,
                'program_version_id' => $program['id'],
                'code' => $program['code'],
                'title' => $program['title'],
                'category' => $program['category_name'],
                'baseline' => $baseline->has($id),
                'active' => $current !== null,
                'status' => $last?->status ?? 'NOT_STARTED',
                'progress' => $last?->progress ?? '0.00',
                'sequence_no' => $last?->sequence_no ?? 0,
                'actual_date' => $last?->actual_date,
                'resume_on' => $last?->resume_on,
                'pending_change' => $pending->has($id),
                'editable' => $blocked === null && ! $pending->has($id) && $current !== null && $this->mayWrite($actor, $context, $unit, $current),
            ]);
        }

        $summary = $manager ? $this->summary($rows) : null;

        if (! $manager && $rows->isEmpty()) {
            return ['rows' => $rows, 'summary' => null, 'blocked' => null, 'active' => null];
        }

        return ['rows' => $rows, 'summary' => $summary, 'blocked' => $blocked, 'active' => $plan['version']];
    }

    public function detail(User $actor, int $context, UnitPeriod $unit, int $programId): array
    {
        $overview = $this->overview($actor, $context, $unit);
        $row = $overview['rows']->firstWhere('program_id', $programId);

        if (! $row) {
            throw new AuthorizationException;
        }

        $history = DB::table('program_realizations')->where('work_program_id', $programId)
            ->where('official', true)->orderByDesc('sequence_no')->get();

        return ['row' => $row, 'history' => $history, 'blocked' => $overview['blocked']];
    }

    public function record(User $actor, int $context, int $unitId, int $programId, int $expectedVersion, int $expectedSequence, array $input): int
    {
        // period.read is the outer lock/scope guard only. Object-level
        // program.execute (SELF or ASSIGNED) is mandatory inside it.
        return $this->guard->withinOpenPeriod($actor, $context, $unitId, 'period.read', function (UnitPeriod $unit) use ($actor, $context, $programId, $expectedVersion, $expectedSequence, $input): int {
            if (! $this->ownerWriteMandate($actor, $context, $unit) && ! $this->assignedMandate($actor, $context, $unit)) {
                throw new AuthorizationException;
            }

            ['plan' => $plan, 'identity' => $identity, 'record' => $record, 'last' => $last] =
                $this->lockedTarget($unit, $programId, $expectedVersion, $expectedSequence, $actor, $context);

            if ($this->pendingChange($unit->id, $programId)) {
                $this->reject('Permohonan perubahan aktual sedang diproses; pencatatan kegiatan ditahan.');
            }

            $data = $this->input($unit, $last, $input);
            $id = DB::table('program_realizations')->insertGetId([
                'work_program_id' => $identity->id,
                'program_version_id' => $record->id,
                'sequence_no' => $expectedSequence + 1,
                ...$data,
                'created_by' => $actor->id,
                'actor_assignment_id' => $context,
                'official' => true,
            ]);
            $this->audit->planning('program.realization_recorded', 'program_realization', $id, $actor->id, $context, $unit, $plan['version']->id);

            return $id;
        });
    }

    /**
     * Internal target resolver; caller must hold PeriodWriteGuard and check
     * the appropriate object permission. Normal writes also pass their actor
     * for assignment-based authorization before revealing target details.
     */
    public function lockedTarget(UnitPeriod $unit, int $programId, int $expectedVersion, int $expectedSequence, ?User $actor = null, ?int $context = null): array
    {
        if (DB::transactionLevel() < 1) {
            $this->reject('Transaksi realisasi wajib aktif.');
        }

        $plan = $this->plan($unit);

        if (! $plan) {
            $this->reject('Rencana aktif belum disahkan.');
        }

        $program = collect($plan['active']['programs'])->firstWhere('work_program_id', $programId);

        if (! $program || $program['disposition'] !== 'INCLUDED'
            || ($actor && ($context === null || ! $this->mayWrite($actor, $context, $unit, $program)))) {
            throw new AuthorizationException;
        }

        if ($blocked = $this->blocked($unit, $plan['document'])) {
            $this->reject($blocked);
        }

        if ($program['id'] !== $expectedVersion) {
            $this->reject('Versi rencana telah berubah; muat ulang kegiatan.');
        }

        $identity = DB::table('work_programs')->where('unit_period_id', $unit->id)
            ->where('proposal_document_id', $plan['document']->id)->lockForUpdate()->find($programId);
        $record = DB::table('work_program_versions')->where('document_version_id', $plan['version']->id)
            ->where('work_program_id', $programId)->where('disposition', 'INCLUDED')->find($expectedVersion);

        if (! $identity || ! $record) {
            $this->reject('Identitas atau versi kegiatan tidak sesuai dengan snapshot.');
        }

        $last = DB::table('program_realizations')->where('work_program_id', $programId)->orderByDesc('sequence_no')->lockForUpdate()->first();

        if (($last?->sequence_no ?? 0) !== $expectedSequence || ($last && ! $last->official)) {
            $this->reject('Riwayat telah berubah; muat ulang kegiatan.');
        }

        return compact('plan', 'program', 'identity', 'record', 'last');
    }

    private function pendingChange(int $unitId, int $programId): bool
    {
        return DB::table('authorization_requests')->where('unit_period_id', $unitId)->where('work_program_id', $programId)
            ->whereIn('request_type', ['CANCEL_PROGRAM', 'CORRECT_REALIZATION'])->where('status', 'PENDING')->exists();
    }

    public function eligibleUnits(User $actor, int $context, Collection $calendars): Collection
    {
        $units = collect();

        foreach ($calendars as $calendar) {
            $units = $units->concat($this->periods->units($actor, $context, $calendar, 'period.read')
                ->filter(fn (UnitPeriod $unit) => $unit->requires_proposal && $unit->unit->unit_type !== UnitType::University
                    && ($this->managerRead($actor, $context, $unit) || $this->assignedMandate($actor, $context, $unit))));
        }

        return $units;
    }

    private function plan(UnitPeriod $unit): ?array
    {
        $document = DB::table('documents')->where('unit_period_id', $unit->id)->where('document_type', 'PROPOSAL')->first();

        if (! $document || ! $document->baseline_version_id || ! $document->active_version_id) {
            return null;
        }

        $versions = DB::table('document_versions')->where('document_id', $document->id);
        $version = (clone $versions)->find($document->active_version_id);
        $baseline = (clone $versions)->find($document->baseline_version_id);

        if (! $version || $version->status !== 'APPROVED' || ! $baseline || ! in_array($baseline->status, ['APPROVED', 'SUPERSEDED'], true)) {
            $this->reject('Pointer rencana tidak sah.');
        }

        return [
            'document' => $document, 'version' => $version,
            'active' => $this->snapshots->read($version, $unit),
            'baseline' => $this->snapshots->read($baseline, $unit),
        ];
    }

    private function blocked(UnitPeriod $unit, stdClass $document): ?string
    {
        $chain = $this->periods->path($unit, $unit->academicPeriod->unitPeriods()->with('unit')->get()->keyBy('id'), $unit->academicPeriod);

        if ($unit->academicPeriod->status !== PeriodStatus::Open || ! $chain || $chain->contains(fn (UnitPeriod $item) => $item->status !== PeriodStatus::Open)) {
            return 'Periode atau unit induk tidak terbuka.';
        }

        if (DB::table('documents')->where('unit_period_id', $unit->id)->where('document_type', 'LPJ')->exists()) {
            return 'Identitas LPJ sudah tersedia; koreksi memerlukan guard pembekuan M4.';
        }

        $versions = DB::table('document_versions')->where('document_id', $document->id);

        if ((clone $versions)->whereIn('status', ['DRAFT', 'SUBMITTED', 'IN_REVIEW'])->exists()
            || (clone $versions)->orderByDesc('version_no')->value('status') === 'REVISION_REQUIRED'
            || DB::table('authorization_requests')->where('unit_period_id', $unit->id)->where('request_type', 'ADDENDUM')->where('status', 'PENDING')->exists()) {
            return 'Ada addendum yang belum selesai; pencatatan aktual ditahan agar versi rencana konsisten.';
        }

        return null;
    }

    private function managerRead(User $actor, int $context, UnitPeriod $unit): bool
    {
        $mandate = $this->access->resolve($actor, $context);

        return $mandate !== null && $mandate->role->code !== RoleCode::Pic
            && $this->periods->units($actor, $context, $unit->academicPeriod, 'plan.read')->contains('id', $unit->id);
    }

    private function assignedMandate(User $actor, int $context, UnitPeriod $unit): bool
    {
        $mandate = $this->access->resolve($actor, $context);

        return $mandate?->role->code === RoleCode::Pic && $mandate->unit_id === $unit->unit_id
            && $mandate->role->grants()->where('scope', PermissionScope::Assigned->value)
                ->whereHas('permission', fn ($query) => $query->where('code', 'program.execute'))->exists();
    }

    private function assigned(User $actor, array $program): bool
    {
        return collect($program['pics'])->contains(fn (array $pic) => $pic['user_id'] === $actor->id && $pic['participant_unit_period_id'] === null);
    }

    private function mayWrite(User $actor, int $context, UnitPeriod $unit, array $program): bool
    {
        return $this->ownerWriteMandate($actor, $context, $unit)
            || ($this->assignedMandate($actor, $context, $unit) && $this->assigned($actor, $program));
    }

    private function ownerWriteMandate(User $actor, int $context, UnitPeriod $unit): bool
    {
        $mandate = $this->access->resolve($actor, $context);

        return $mandate !== null && $mandate->unit_id === $unit->unit_id
            && $unit->unit->unit_type !== UnitType::University
            && in_array($mandate->role->code, [RoleCode::HeadOfProgram, RoleCode::ProgramAdmin, RoleCode::Dean, RoleCode::FacultyAdmin], true)
            && $this->periods->units($actor, $context, $unit->academicPeriod, 'program.execute')->contains('id', $unit->id);
    }

    private function input(UnitPeriod $unit, ?stdClass $last, array $input): array
    {
        $data = Validator::make($input, [
            'action' => ['required', 'in:start,update,postpone,resume'],
            'actual_date' => ['required', 'date_format:Y-m-d'],
            'progress' => ['required', 'regex:/\A(?:\d{1,2}(?:\.\d{1,2})?|100(?:\.0{1,2})?)\z/'],
            'result' => ['nullable', 'string', 'max:12000'],
            'output' => ['nullable', 'string', 'max:12000'],
            'obstacle' => ['nullable', 'string', 'max:12000'],
            'follow_up' => ['nullable', 'string', 'max:12000'],
            'reason' => ['nullable', 'string', 'max:4000'],
            'resume_on' => ['nullable', 'date_format:Y-m-d'],
        ])->validate();
        $status = $last?->status ?? 'NOT_STARTED';
        $allowed = match ($status) {
            'NOT_STARTED' => ['start', 'postpone'],
            'IN_PROGRESS' => ['update', 'postpone'],
            'POSTPONED' => ['resume'],
            default => [],
        };

        if (! in_array($data['action'], $allowed, true)) {
            $this->reject('Transisi status tidak diizinkan.');
        }

        $date = $data['actual_date'];
        $start = $unit->academicPeriod->start_date->format('Y-m-d');
        $end = $unit->academicPeriod->end_date->format('Y-m-d');
        $today = now(config('siprodi.display_timezone'))->format('Y-m-d');

        if ($date < $start || $date > $end || $date > $today || ($last && $date < $last->actual_date)) {
            $this->reject('Tanggal aktual harus berada dalam semester, tidak di masa depan, dan tidak mundur dari catatan terakhir.');
        }

        $progress = (float) $data['progress'];
        $prior = (float) ($last?->progress ?? 0);

        if ($progress < $prior || ($data['action'] === 'postpone' && $progress !== $prior)) {
            $this->reject('Progres tidak boleh turun; penundaan mempertahankan progres terakhir.');
        }

        $note = trim((string) ($data['result'] ?? ''));
        $output = trim((string) ($data['output'] ?? ''));
        $obstacle = trim((string) ($data['obstacle'] ?? ''));
        $follow = trim((string) ($data['follow_up'] ?? ''));
        $reason = trim((string) ($data['reason'] ?? ''));
        $resume = $data['resume_on'] ?? null;

        if ($data['action'] === 'postpone') {
            if (mb_strlen($reason) < 3 || $follow === '' || ! $resume || $resume <= $date || $resume > $end) {
                $this->reject('Penundaan memerlukan alasan, tindak lanjut dan jadwal lanjut dalam semester setelah tanggal aktual.');
            }
        } elseif ($note === '') {
            $this->reject('Catatan aktual wajib diisi.');
        }

        return [
            'actual_date' => $date,
            'status' => $data['action'] === 'postpone' ? 'POSTPONED' : 'IN_PROGRESS',
            'progress' => number_format($progress, 2, '.', ''),
            'result' => $note === '' ? null : $note,
            'output' => $output === '' ? null : $output,
            'obstacle' => $obstacle === '' ? null : $obstacle,
            'follow_up' => $follow === '' ? null : $follow,
            'reason' => $data['action'] === 'postpone' ? $reason : null,
            'resume_on' => $data['action'] === 'postpone' ? $resume : null,
        ];
    }

    private function summary(Collection $rows): array
    {
        $baseline = $rows->where('baseline', true);
        $active = $rows->where('active', true);
        $completed = $baseline->where('status', 'COMPLETED')->count();

        return [
            'baseline' => $baseline->count(), 'active' => $active->count(),
            'added' => $active->where('baseline', false)->count(),
            'removed' => $baseline->where('active', false)->count(),
            'completed_baseline' => $completed,
            'baseline_completion' => $baseline->isEmpty() ? null : round(100 * $completed / $baseline->count(), 2),
            'status_counts' => $active->countBy('status')->all(),
        ];
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['execution' => $message]);
    }
}
