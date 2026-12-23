<?php

namespace App\Services\Execution;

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
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use stdClass;

class RealizationAuthorization
{
    private const TYPES = ['CANCEL_PROGRAM', 'CORRECT_REALIZATION'];

    public function __construct(
        private PeriodWriteGuard $guard,
        private PeriodAccess $periods,
        private AccessResolver $access,
        private ProgramExecution $execution,
        private AuditTrail $audit,
    ) {}

    public function request(User $actor, int $context, int $unitId, int $programId, int $versionId, int $sequence, string $action, string $reason, array $input): int
    {
        $permission = $this->permission($action);

        return $this->guard->withinOpenPeriod($actor, $context, $unitId, $permission, function (UnitPeriod $unit) use ($actor, $context, $programId, $versionId, $sequence, $action, $reason, $input, $permission): int {
            if (! $this->mayRequest($actor, $context, $unit, $permission)) {
                throw new AuthorizationException;
            }

            $reason = $this->reason($reason);
            ['plan' => $plan, 'last' => $last] = $this->execution->lockedTarget($unit, $programId, $versionId, $sequence);

            if ($this->requests($unit->id, $programId)->where('status', 'PENDING')->exists()) {
                $this->reject('Sudah ada permohonan perubahan aktual yang menunggu keputusan.');
            }

            $reviewers = UserRoleAssignment::query()->where('unit_id', $unit->parent?->unit_id)->with('user')->get()
                ->filter(fn (UserRoleAssignment $assignment) => $assignment->user
                    && $this->mayDecide($assignment->user, $assignment->id, $unit, $permission, $actor->id));

            if ($reviewers->isEmpty()) {
                $this->reject('Tidak ada Dekan berwenang yang berbeda dari pemohon.');
            }

            $payload = $this->proposed($unit, $last, $action, $reason, $input);
            $id = DB::table('authorization_requests')->insertGetId([
                'unit_period_id' => $unit->id,
                'request_type' => $action === 'CORRECT' ? 'CORRECT_REALIZATION' : 'CANCEL_PROGRAM',
                'document_version_id' => $plan['version']->id,
                'work_program_id' => $programId,
                'realization_action' => $action,
                'realization_program_version_id' => $versionId,
                'realization_source_sequence' => $sequence,
                'realization_payload' => json_encode($payload, JSON_THROW_ON_ERROR),
                'realization_request_assignment_id' => $context,
                'requested_by' => $actor->id,
                'reason' => $reason,
                'status' => 'PENDING',
            ]);
            $this->audit->planning('program.change_requested', 'authorization_request', $id, $actor->id, $context, $unit, $plan['version']->id);

            return $id;
        });
    }

    /** Rejection never mutates actuals; approval consumes once and appends one row. */
    public function decide(User $actor, int $context, int $unitId, int $programId, int $requestId, bool $approve, string $note): ?int
    {
        return $this->guard->withinOpenPeriod($actor, $context, $unitId, 'period.read', function (UnitPeriod $unit) use ($actor, $context, $programId, $requestId, $approve, $note): ?int {
            $request = $this->requests($unit->id, $programId)->lockForUpdate()->find($requestId);

            if (! $request || ! $this->mayDecide($actor, $context, $unit, $this->permission($request->realization_action), $request->requested_by)) {
                throw new AuthorizationException;
            }

            if ($request->status !== 'PENDING') {
                $this->reject('Permohonan sudah diputuskan.');
            }

            $note = $this->reason($note);
            $id = null;

            if ($approve) {
                $requester = User::query()->find($request->requested_by);

                if (! $requester || ! $this->mayRequest($requester, $request->realization_request_assignment_id, $unit, $this->permission($request->realization_action))) {
                    $this->reject('Mandat pemohon tidak lagi berlaku; tolak permohonan dan ajukan kembali bila diperlukan.');
                }

                ['plan' => $plan, 'last' => $last] = $this->execution->lockedTarget($unit, $programId, $request->realization_program_version_id, $request->realization_source_sequence);

                if ($plan['version']->id !== $request->document_version_id) {
                    $this->reject('Rencana sumber telah berubah.');
                }

                $payload = json_decode($request->realization_payload, true, 512, JSON_THROW_ON_ERROR);
                // Re-derive from the locked source and validate the exact proposed
                // values, rather than accepting changes supplied by the approver.
                $data = $this->proposed($unit, $last, $request->realization_action, $request->reason, $payload);

                ksort($data);
                ksort($payload);

                if ($data !== $payload) {
                    $this->reject('Isi permohonan tidak sesuai dengan sumber aktual.');
                }

                $id = DB::table('program_realizations')->insertGetId([
                    'work_program_id' => $programId,
                    'program_version_id' => $request->realization_program_version_id,
                    'sequence_no' => $request->realization_source_sequence + 1,
                    ...$data,
                    'authorization_request_id' => $request->id,
                    'created_by' => $actor->id,
                    'actor_assignment_id' => $context,
                    'official' => true,
                ]);
                $this->audit->planning('program.'.strtolower($request->realization_action).'_authorized', 'program_realization', $id, $actor->id, $context, $unit, $request->document_version_id);
            }

            DB::table('authorization_requests')->where('id', $requestId)->update([
                'status' => $approve ? 'CONSUMED' : 'REJECTED',
                'decided_assignment_id' => $context,
                'decision_note' => $note,
                'decided_at' => now('UTC')->format('Y-m-d H:i:s.u'),
            ]);
            $this->audit->planning($approve ? 'program.change_consumed' : 'program.change_rejected', 'authorization_request', $requestId, $actor->id, $context, $unit, $request->document_version_id);

            return $id;
        });
    }

    /** Call only after the object-scoped execution detail has been authorized. */
    public function workspace(User $actor, int $context, UnitPeriod $unit, array $row, ?string $blocked): array
    {
        $requests = collect();
        $actions = [];
        $canDecide = false;
        $canAuthorize = false;

        if (! $this->periods->units($actor, $context, $unit->academicPeriod, 'plan.read')->contains('id', $unit->id)) {
            return compact('requests', 'actions', 'canDecide', 'canAuthorize');
        }

        $requests = $this->requests($unit->id, $row['program_id'])->orderByDesc('id')->get();
        $pending = $requests->firstWhere('status', 'PENDING');

        if ($pending) {
            $canDecide = $this->mayDecide($actor, $context, $unit, $this->permission($pending->realization_action), $pending->requested_by);
            $canAuthorize = $canDecide && $row['active'] && $blocked === null;
        } elseif ($row['active'] && $blocked === null) {
            foreach (['CANCEL', 'REACTIVATE', 'CORRECT'] as $action) {
                if ($this->validState($row['status'], $action) && $this->mayRequest($actor, $context, $unit, $this->permission($action))) {
                    $actions[] = $action;
                }
            }
        }

        return compact('requests', 'actions', 'canDecide', 'canAuthorize');
    }

    private function mayRequest(User $actor, int $context, UnitPeriod $unit, string $permission): bool
    {
        $mandate = $this->access->resolve($actor, $context);

        return $unit->unit->unit_type === UnitType::StudyProgram
            && $mandate?->role->code === RoleCode::HeadOfProgram && $mandate->unit_id === $unit->unit_id
            && $this->periods->units($actor, $context, $unit->academicPeriod, $permission)->contains('id', $unit->id);
    }

    private function mayDecide(User $actor, int $context, UnitPeriod $unit, string $permission, int $requester): bool
    {
        $mandate = $this->access->resolve($actor, $context);

        return $actor->id !== $requester && $unit->unit->unit_type === UnitType::StudyProgram
            && $mandate?->role->code === RoleCode::Dean && $mandate->unit_id === $unit->parent?->unit_id
            && $unit->unit->parentAt(now('UTC'))?->id === $mandate->unit_id
            && $this->periods->units($actor, $context, $unit->academicPeriod, $permission)->contains('id', $unit->id);
    }

    private function validState(string $status, string $action): bool
    {
        return match ($action) {
            'CANCEL' => in_array($status, ['NOT_STARTED', 'IN_PROGRESS', 'POSTPONED'], true),
            'REACTIVATE' => $status === 'CANCELLED',
            'CORRECT' => in_array($status, ['IN_PROGRESS', 'POSTPONED'], true),
            default => false,
        };
    }

    private function proposed(UnitPeriod $unit, ?stdClass $last, string $action, string $reason, array $input): array
    {
        $state = $last?->status ?? 'NOT_STARTED';

        if (! $this->validState($state, $action)) {
            $this->reject('Perubahan tidak sesuai dengan status aktual terkini.');
        }

        if ($action === 'CORRECT') {
            return $this->correction($last, $input);
        }

        $data = Validator::make($input, ['actual_date' => ['required', 'date_format:Y-m-d']])->validate();
        $date = $data['actual_date'];

        if ($date < $unit->academicPeriod->start_date->format('Y-m-d')
            || $date > $unit->academicPeriod->end_date->format('Y-m-d')
            || $date > now(config('siprodi.display_timezone'))->format('Y-m-d')
            || ($last && $date < $last->actual_date)) {
            $this->reject('Tanggal perubahan wajib dalam semester, tidak mundur dan tidak di masa depan.');
        }

        return [
            'actual_date' => $date,
            'status' => $action === 'CANCEL' ? 'CANCELLED' : 'NOT_STARTED',
            'progress' => $action === 'CANCEL' ? ($last?->progress ?? '0.00') : '0.00',
            'result' => $action === 'CANCEL' ? $last?->result : null,
            'output' => $action === 'CANCEL' ? $last?->output : null,
            'obstacle' => $action === 'CANCEL' ? $last?->obstacle : null,
            'follow_up' => $action === 'CANCEL' ? $last?->follow_up : null,
            'reason' => $reason,
            'resume_on' => null,
        ];
    }

    private function correction(stdClass $last, array $input): array
    {
        $data = Validator::make($input, [
            'progress' => ['required', 'regex:/\A(?:\d{1,2}(?:\.\d{1,2})?|100(?:\.0{1,2})?)\z/'],
            'result' => ['nullable', 'string', 'max:12000'],
            'output' => ['nullable', 'string', 'max:12000'],
            'obstacle' => ['nullable', 'string', 'max:12000'],
            'follow_up' => ['nullable', 'string', 'max:12000'],
        ])->validate();
        $values = [
            'actual_date' => $last->actual_date,
            'status' => $last->status,
            'progress' => number_format((float) $data['progress'], 2, '.', ''),
        ];

        foreach (['result', 'output', 'obstacle', 'follow_up'] as $field) {
            $value = trim((string) ($data[$field] ?? ''));
            $values[$field] = $value === '' ? null : $value;
        }

        if (($last->status === 'IN_PROGRESS' && $values['result'] === null)
            || ($last->status === 'POSTPONED' && $values['follow_up'] === null)) {
            $this->reject('Catatan hasil atau tindak lanjut wajib dipertahankan sesuai status.');
        }

        $values['reason'] = $last->reason;
        $values['resume_on'] = $last->resume_on;
        $previous = collect((array) $last)->only(array_keys($values))->all();

        $comparison = $values;
        ksort($comparison);
        ksort($previous);

        if ($comparison === $previous) {
            $this->reject('Koreksi harus memuat perubahan aktual.');
        }

        return $values;
    }

    private function requests(int $unitId, int $programId): Builder
    {
        return DB::table('authorization_requests')->where('unit_period_id', $unitId)
            ->where('work_program_id', $programId)->whereIn('request_type', self::TYPES);
    }

    private function permission(string $action): string
    {
        return match ($action) {
            'CANCEL', 'REACTIVATE' => 'program.cancel',
            'CORRECT' => 'program.correct',
            default => $this->reject('Jenis perubahan tidak didukung.'),
        };
    }

    private function reason(string $reason): string
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 4000) {
            $this->reject('Alasan atau catatan wajib 3–4000 karakter.');
        }

        return $reason;
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['realization' => $message]);
    }
}
