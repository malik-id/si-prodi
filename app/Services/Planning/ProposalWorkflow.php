<?php

namespace App\Services\Planning;

use App\Enums\PeriodStatus;
use App\Enums\RoleCode;
use App\Enums\UnitType;
use App\Models\Role;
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
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;
use Throwable;

class ProposalWorkflow
{
    public function __construct(
        private PeriodWriteGuard $guard,
        private PeriodAccess $periods,
        private AccessResolver $access,
        private PlanningService $plans,
        private PlanningCatalog $catalog,
        private ProposalSnapshot $snapshots,
        private ProposalArtifacts $artifacts,
        private AuditTrail $audit,
    ) {}

    public function configure(User $actor, int $context, int $rootId, int $targetId): void
    {
        $this->guard->withinOpenPeriod($actor, $context, $rootId, 'plan.catalog.manage', function (UnitPeriod $root) use ($actor, $context, $targetId): void {
            if ($root->unit->unit_type !== UnitType::University) {
                throw new AuthorizationException;
            }

            $unit = $root->academicPeriod->unitPeriods()->with('unit')->find($targetId);

            if (! $unit || $unit->unit->unit_type !== UnitType::StudyProgram || ! $unit->requires_proposal
                || $unit->status !== PeriodStatus::Open || ! $this->access->isActiveUnit($unit->unit)
                || $unit->parent?->status !== PeriodStatus::Open
                || $unit->parent?->parent_unit_period_id !== $root->id) {
                throw new AuthorizationException;
            }

            $this->parentId($unit);
            $existing = $this->definition($unit);

            if ($existing) {
                return;
            }

            if (DB::table('workflow_definitions')->where('unit_id', $unit->unit_id)->where('document_type', 'PROPOSAL')->exists()) {
                $this->reject('Konfigurasi lama perlu ditinjau; tidak dapat ditimpa.');
            }

            $id = DB::table('workflow_definitions')->insertGetId([
                'unit_id' => $unit->unit_id, 'document_type' => 'PROPOSAL', 'version_no' => 1, 'active' => true,
            ]);
            DB::table('workflow_steps')->insert([
                'workflow_definition_id' => $id, 'step_no' => 1,
                'role_id' => $this->deanRole(), 'unit_relation' => 'PARENT',
                'separate_requester' => true,
            ]);
            $this->audit->planning('plan.workflow_configured', 'workflow_definition', $id, $actor->id, $context, $unit);
        });
    }

    public function submit(User $actor, int $context, int $unitId, int $versionId, int $expected): void
    {
        $this->guard->withinOpenPeriod($actor, $context, $unitId, 'plan.submit', function (UnitPeriod $unit) use ($actor, $context, $versionId, $expected): void {
            $mandate = $this->access->resolve($actor, $context);

            if ($unit->unit->unit_type !== UnitType::StudyProgram || ! $unit->requires_proposal || $mandate?->role->code !== RoleCode::HeadOfProgram || $mandate->unit_id !== $unit->unit_id) {
                throw new AuthorizationException;
            }

            $version = $this->version($unit, $versionId, $expected, ['DRAFT']);
            $step = $this->definition($unit);

            if (! $step) {
                $this->reject('Alur pilot prodi belum dikonfigurasi.');
            }

            $parentId = $this->parentId($unit);
            $reviewers = $this->eligible($unit, $step->role_id, $parentId, 'plan.review', $actor->id)
                ->filter(fn (UserRoleAssignment $assignment) => $this->access->allows($assignment->user, $assignment->id, 'plan.decide', $unit->unit_id));

            if ($reviewers->isEmpty()) {
                $this->reject('Belum ada Dekan dengan mandat review dan keputusan yang sah serta berbeda dari pengaju.');
            }

            $plan = $this->plans->preview($actor, $context, $unit);
            $template = $this->catalog->template($unit);
            $categories = $this->catalog->categories($unit)->pluck('id')->all();

            if ($plan['version']->id !== $version->id || ! $template || $template->id !== $version->template_version_id
                || $plan['programs']->where('disposition', 'INCLUDED')->contains(fn ($program) => ! in_array($program->category_id, $categories, true))) {
                $this->reject('Template, kategori atau versi tidak lagi berlaku.');
            }

            if ($plan['issues']) {
                throw ValidationException::withMessages(['workflow' => $plan['issues']]);
            }

            $snapshotId = $this->snapshots->capture($actor, $context, $unit, $plan);
            $snapshot = DB::table('document_snapshots')->find($snapshotId);
            $reviewStepId = DB::table('document_review_steps')->insertGetId([
                'document_version_id' => $version->id, 'workflow_step_id' => $step->id,
                'step_no' => 1, 'role_id' => $step->role_id, 'reviewer_unit_id' => $parentId,
                'separate_requester' => true, 'status' => 'ACTIVE',
            ]);
            $this->transition($version, 'SUBMITTED', [
                'submitted_by' => $actor->id, 'submitted_at' => $snapshot->cutoff_at, 'cutoff_at' => $snapshot->cutoff_at,
            ]);
            $this->event($unit, $actor, $context, $version, 'SUBMITTED', 'SUBMITTED', $reviewStepId, null, $reviewers->pluck('user_id')->all());
        });
    }

    public function review(User $actor, int $context, int $unitId, int $versionId, int $expected, string $action, ?string $note = null, ?string $artifactToken = null, bool $qaConfirmed = false): void
    {
        $permission = in_array($action, ['start', 'revise', 'comment'], true) ? 'plan.review' : 'plan.decide';

        $this->guard->withinOpenPeriod($actor, $context, $unitId, $permission, function (UnitPeriod $unit) use ($actor, $context, $versionId, $expected, $action, $note, $permission, $artifactToken, $qaConfirmed): void {
            $allowed = match ($action) {
                'start' => ['SUBMITTED'],
                'revise' => ['SUBMITTED', 'IN_REVIEW'],
                'reject', 'approve', 'comment' => ['IN_REVIEW'],
                default => [],
            };
            $version = $this->version($unit, $versionId, $expected, $allowed);
            $step = DB::table('document_review_steps')->where('document_version_id', $version->id)->where('status', 'ACTIVE')->lockForUpdate()->first();

            if (! $step || ! $this->mayReview($actor, $context, $unit, $version, $step, $permission)) {
                throw new AuthorizationException;
            }

            $this->snapshots->read($version, $unit);

            if ($action === 'approve') {
                $this->approve($unit, $actor, $context, $version, $step, $note, $artifactToken, $qaConfirmed);

                return;
            }

            $status = match ($action) {
                'start', 'comment' => 'IN_REVIEW',
                'revise' => 'REVISION_REQUIRED',
                'reject' => 'REJECTED',
            };
            $note = $action === 'start' ? null : trim((string) $note);

            if ($action !== 'start' && (mb_strlen($note) < 3 || mb_strlen($note) > 4000)) {
                $this->reject('Catatan keputusan wajib 3–4000 karakter.');
            }

            if (in_array($action, ['revise', 'reject'], true)) {
                DB::table('document_review_steps')->where('id', $step->id)->update(['status' => 'STOPPED']);
            }

            $this->transition($version, $status);
            $recipients = $this->eligible($unit, null, $unit->unit_id, 'plan.edit')->pluck('user_id')->all();
            $this->event($unit, $actor, $context, $version, strtoupper($action), $status, $step->id, $note, $recipients);
        });
    }

    public function prepareArtifacts(User $actor, int $context, int $unitId, int $versionId, int $expected): void
    {
        $job = $this->guard->withinOpenPeriod($actor, $context, $unitId, 'plan.decide', function (UnitPeriod $unit) use ($actor, $context, $versionId, $expected): ?array {
            $version = $this->renderVersion($actor, $context, $unit, $versionId, $expected);
            $job = $this->artifacts->start($version, $unit);

            if ($job !== null) {
                $this->audit->planning('plan.artifact_render_started', 'document_version', $version->id, $actor->id, $context, $unit, $version->id);
            }

            return $job;
        });

        if ($job === null) {
            return;
        }

        try {
            // Expensive I/O is outside the transaction and university lock.
            $outputs = $this->artifacts->render($job);
            $this->guard->withinOpenPeriod($actor, $context, $unitId, 'plan.decide', function (UnitPeriod $unit) use ($actor, $context, $versionId, $expected, $job, $outputs): void {
                $version = $this->renderVersion($actor, $context, $unit, $versionId, $expected);
                $this->artifacts->complete($version, $unit, $job, $outputs);
                $this->audit->planning('plan.artifacts_ready', 'document_version', $version->id, $actor->id, $context, $unit, $version->id);
            });
        } catch (Throwable $failure) {
            try {
                $this->guard->withinOpenPeriod($actor, $context, $unitId, 'plan.decide', function (UnitPeriod $unit) use ($actor, $context, $versionId, $expected, $job): void {
                    $version = $this->renderVersion($actor, $context, $unit, $versionId, $expected);
                    $this->artifacts->fail($version, $unit, $job);
                    $this->audit->planning('plan.artifact_render_failed', 'document_version', $version->id, $actor->id, $context, $unit, $version->id);
                });
            } catch (Throwable) {
                // Mandate/state/attempt may have changed. Never bypass the
                // guard to mark another attempt. A stalled attempt can retry
                // after five minutes if the document is still in review.
            }

            if ($failure instanceof AuthorizationException) {
                throw $failure;
            }

            $this->reject('Pembuatan artefak gagal atau versi berubah. Periksa status dan ulangi jika masih berwenang.');
        }
    }

    private function renderVersion(User $actor, int $context, UnitPeriod $unit, int $versionId, int $expected): stdClass
    {
        $version = $this->version($unit, $versionId, $expected, ['IN_REVIEW']);
        $step = DB::table('document_review_steps')->where('document_version_id', $version->id)->where('status', 'ACTIVE')->lockForUpdate()->first();

        if (! $step || ! $this->mayReview($actor, $context, $unit, $version, $step, 'plan.decide')) {
            throw new AuthorizationException;
        }

        return $version;
    }

    private function approve(UnitPeriod $unit, User $actor, int $context, stdClass $version, stdClass $step, ?string $note, ?string $token, bool $qaConfirmed): void
    {
        $pair = $this->artifacts->verifiedPair($version, $unit);
        $note = trim((string) $note);

        if (! $qaConfirmed || ! is_string($token) || ! hash_equals($pair['token'], $token)
            || mb_strlen($note) < 3 || mb_strlen($note) > 4000) {
            $this->reject('Pemeriksaan Word/PDF dan catatan pengesahan wajib cocok dengan pasangan artefak terkini.');
        }

        $document = DB::table('documents')->where('id', $version->document_id)->lockForUpdate()->sole();

        if ($document->baseline_version_id !== null || $document->active_version_id !== null
            || DB::table('document_versions')->where('document_id', $document->id)->where('status', 'APPROVED')->exists()) {
            $this->reject('Penggantian final memerlukan workflow addendum M2c.');
        }

        DB::table('document_review_steps')->where('id', $step->id)->update(['status' => 'PASSED']);
        $this->transition($version, 'APPROVED', ['approved_at' => now('UTC')->format('Y-m-d H:i:s.u')]);
        DB::table('documents')->where('id', $document->id)->update([
            'baseline_version_id' => $version->id,
            'active_version_id' => $version->id,
            'lock_version' => $document->lock_version + 1,
        ]);
        $recipients = $this->eligible($unit, null, $unit->unit_id, 'plan.edit')->pluck('user_id')->all();
        $this->event($unit, $actor, $context, $version, 'APPROVED', 'APPROVED', $step->id,
            $note."\nKonfirmasi pemeriksaan Word/PDF; fingerprint: ".$pair['token'], $recipients);
    }

    public function revise(User $actor, int $context, int $unitId, int $versionId, int $expected): int
    {
        return $this->guard->withinOpenPeriod($actor, $context, $unitId, 'plan.edit', function (UnitPeriod $unit) use ($actor, $context, $versionId, $expected): int {
            $old = $this->version($unit, $versionId, $expected, ['REVISION_REQUIRED']);
            $snapshot = $this->snapshots->read($old, $unit);
            $versions = DB::table('document_versions')->where('document_id', $old->document_id);

            if ((clone $versions)->max('version_no') !== $old->version_no
                || (clone $versions)->whereIn('status', ['DRAFT', 'SUBMITTED', 'IN_REVIEW', 'APPROVED'])->exists()) {
                $this->reject('Sudah ada versi pengganti atau riwayat final.');
            }

            $id = DB::table('document_versions')->insertGetId([
                'document_id' => $old->document_id, 'parent_version_id' => $old->id,
                'template_version_id' => $old->template_version_id, 'version_no' => $old->version_no + 1,
                'version_kind' => 'REVISION', 'status' => 'DRAFT',
                'reason' => 'Tindak lanjut permintaan revisi versi '.$old->version_no,
                'narrative_json' => json_encode($snapshot['narrative'], JSON_THROW_ON_ERROR), 'created_by' => $actor->id,
            ]);

            foreach ($snapshot['programs'] as $program) {
                $new = DB::table('work_program_versions')->insertGetId([
                    'document_version_id' => $id,
                    ...collect((array) $program)->only(['proposal_document_id', 'work_program_id', 'category_id', 'title', 'background', 'objective', 'priority', 'planned_output', 'support_needed', 'disposition'])->all(),
                ]);

                foreach ([
                    'program_schedules' => ['start_date', 'end_date', 'description'],
                    'program_targets' => ['label', 'target_value', 'unit', 'target_text'],
                    'program_participants' => ['participant_unit_period_id', 'planned_contribution', 'can_input_contribution'],
                    'program_pic_assignments' => ['user_id', 'participant_unit_period_id', 'responsibility'],
                ] as $table => $fields) {
                    $key = match ($table) {
                        'program_schedules' => 'schedules',
                        'program_targets' => 'targets',
                        'program_participants' => 'participants',
                        'program_pic_assignments' => 'pics',
                    };

                    foreach ($program[$key] as $row) {
                        DB::table($table)->insert(['program_version_id' => $new, ...collect((array) $row)->only($fields)->all()]);
                    }
                }
            }

            $newVersion = DB::table('document_versions')->find($id);
            $this->event($unit, $actor, $context, $newVersion, 'REVISION_CREATED', 'DRAFT', null, null, []);

            return $id;
        });
    }

    public function definition(UnitPeriod $unit): ?stdClass
    {
        $definitions = DB::table('workflow_definitions')->where('unit_id', $unit->unit_id)
            ->where('document_type', 'PROPOSAL')->where('active', true)->get();

        if ($definitions->count() !== 1 || $unit->unit->unit_type !== UnitType::StudyProgram) {
            return null;
        }

        $steps = DB::table('workflow_steps')->where('workflow_definition_id', $definitions->first()->id)->get();
        $step = $steps->first();

        return $steps->count() === 1 && $step->step_no === 1 && $step->role_id === $this->deanRole()
            && $step->unit_relation === 'PARENT' && $step->explicit_unit_id === null && $step->separate_requester ? $step : null;
    }

    public function mayReview(User $actor, int $context, UnitPeriod $unit, stdClass $version, stdClass $step, string $permission): bool
    {
        $mandate = $this->access->resolve($actor, $context);

        return $unit->unit->unit_type === UnitType::StudyProgram
            && $mandate !== null && $mandate->role->code === RoleCode::Dean
            && $mandate->role_id === $step->role_id && $mandate->unit_id === $step->reviewer_unit_id
            && $unit->parent?->unit_id === $step->reviewer_unit_id
            && $unit->unit->parentAt(now('UTC'))?->id === $step->reviewer_unit_id
            && $step->separate_requester && $version->submitted_by !== $actor->id
            && $this->periods->units($actor, $context, $unit->academicPeriod, $permission)->contains('id', $unit->id);
    }

    private function eligible(UnitPeriod $unit, ?int $role, int $mandateUnit, string $permission, ?int $exclude = null): Collection
    {
        return UserRoleAssignment::query()->where('unit_id', $mandateUnit)
            ->when($role, fn ($query) => $query->where('role_id', $role))
            ->with('user')->get()->filter(fn (UserRoleAssignment $assignment) => $assignment->user
                && $assignment->user_id !== $exclude
                && $this->periods->units($assignment->user, $assignment->id, $unit->academicPeriod, $permission)->contains('id', $unit->id));
    }

    private function parentId(UnitPeriod $unit): int
    {
        $parent = $unit->parent;

        if (! $parent || $parent->unit->unit_type !== UnitType::Faculty
            || $unit->unit->parentAt(now('UTC'))?->id !== $parent->unit_id) {
            $this->reject('Induk saat ini berbeda dari snapshot periode.');
        }

        return $parent->unit_id;
    }

    private function deanRole(): int
    {
        return Role::query()->where('code', RoleCode::Dean->value)->sole()->id;
    }

    private function version(UnitPeriod $unit, int $id, int $expected, array $states): stdClass
    {
        $document = DB::table('documents')->where('unit_period_id', $unit->id)->where('document_type', 'PROPOSAL')->lockForUpdate()->first();
        $version = $document ? DB::table('document_versions')->where('document_id', $document->id)->where('id', $id)->lockForUpdate()->first() : null;

        if (! $version) {
            throw new AuthorizationException;
        }

        if (! in_array($version->status, $states, true) || $version->lock_version !== $expected
            || DB::table('document_versions')->where('document_id', $document->id)->max('version_no') !== $version->version_no) {
            $this->reject('Status atau versi sudah berubah; muat ulang.');
        }

        return $version;
    }

    private function transition(stdClass $version, string $status, array $extra = []): void
    {
        DB::table('document_versions')->where('id', $version->id)->update([
            'status' => $status, 'lock_version' => $version->lock_version + 1, ...$extra,
        ]);
    }

    private function event(UnitPeriod $unit, User $actor, int $context, stdClass $version, string $type, string $to, ?int $step, ?string $note, array $recipients): void
    {
        $key = (string) Str::uuid();
        $id = DB::table('document_events')->insertGetId([
            'document_version_id' => $version->id, 'review_step_id' => $step, 'actor_assignment_id' => $context,
            'event_type' => $type, 'from_status' => $type === 'REVISION_CREATED' ? null : $version->status, 'to_status' => $to,
            'note' => $note, 'idempotency_key' => $key, 'occurred_at' => now('UTC')->format('Y-m-d H:i:s.u'),
        ]);
        $this->audit->planning('plan.workflow_'.strtolower($type), 'document_event', $id, $actor->id, $context, $unit, $version->id);

        // Durable inbox rows become visible with the transaction commit.
        // No external delivery or email is attempted in the business action.
        foreach (array_unique($recipients) as $recipient) {
            DB::table('notifications')->insert([
                'recipient_user_id' => $recipient, 'unit_period_id' => $unit->id, 'event_key' => $key,
                'type' => 'PROPOSAL_'.$type, 'payload' => json_encode(['document_version_id' => $version->id], JSON_THROW_ON_ERROR),
            ]);
        }
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['workflow' => $message]);
    }
}
