<?php

namespace App\Services\Periods;

use App\Enums\AcademicSemester;
use App\Enums\AuthorizationStatus;
use App\Enums\PeriodStatus;
use App\Enums\UnitType;
use App\Models\AcademicPeriod;
use App\Models\AuthorizationRequest;
use App\Models\OrganizationalUnit;
use App\Models\UnitHierarchyHistory;
use App\Models\UnitPeriod;
use App\Models\University;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\Access\AccessResolver;
use App\Services\Access\AuditTrail;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PeriodAdministration
{
    public function __construct(
        private AccessResolver $resolver,
        private PeriodAccess $access,
        private PeriodClosureGuard $closure,
        private AuditTrail $audit,
    ) {}

    public function create(User $actor, int $context, array $input): AcademicPeriod
    {
        $this->ensureDevelopment();
        $assignment = $this->resolver->resolve($actor, $context);

        if (! $assignment || ! $this->access->canManageUniversity($actor, $context, $assignment->unit->university_id, 'period.manage')) {
            throw new AuthorizationException;
        }

        $data = $this->validateSchedule($input);
        $universityId = $assignment->unit->university_id;

        return DB::transaction(function () use ($actor, $context, $data, $universityId): AcademicPeriod {
            University::query()->lockForUpdate()->findOrFail($universityId);
            User::query()->lockForUpdate()->findOrFail($actor->id);
            $mandate = $this->requireUniversity($actor, $context, $universityId, 'period.manage');

            if (AcademicPeriod::query()->where('university_id', $universityId)
                ->where('start_year', $data['start_year'])->where('semester', $data['semester'])->exists()) {
                $this->reject('semester', 'Tahun akademik dan semester tersebut sudah tersedia.');
            }

            $period = AcademicPeriod::query()->forceCreate([
                ...$data,
                'university_id' => $universityId,
                'status' => PeriodStatus::Draft,
            ]);

            $this->audit->period('period.created', $actor->id, $context, $mandate->unit_id, $period->id, to: PeriodStatus::Draft);

            return $period;
        }, 3);
    }

    public function updateDraft(User $actor, int $context, int $periodId, array $input): AcademicPeriod
    {
        $data = $this->validateSchedule($input);

        return $this->withPeriod($actor, $context, $periodId, 'period.manage', function (AcademicPeriod $period, UserRoleAssignment $mandate) use ($actor, $context, $data): AcademicPeriod {
            if ($period->status !== PeriodStatus::Draft || $period->unitPeriods()->exists()) {
                $this->reject('period', 'Jadwal hanya dapat diubah ketika periode masih draft dan belum memiliki snapshot unit.');
            }

            if (AcademicPeriod::query()->where('university_id', $period->university_id)
                ->where('start_year', $data['start_year'])->where('semester', $data['semester'])
                ->where('id', '!=', $period->id)->exists()) {
                $this->reject('semester', 'Tahun akademik dan semester tersebut sudah tersedia.');
            }

            $period->forceFill($data)->save();
            $this->audit->period('period.schedule_updated', $actor->id, $context, $mandate->unit_id, $period->id, from: PeriodStatus::Draft, to: PeriodStatus::Draft);

            return $period;
        });
    }

    public function open(User $actor, int $context, int $periodId): void
    {
        $this->withPeriod($actor, $context, $periodId, 'period.manage', function (AcademicPeriod $period, UserRoleAssignment $mandate) use ($actor, $context): void {
            if ($period->status !== PeriodStatus::Draft || $period->unitPeriods()->exists()) {
                $this->reject('period', 'Pembukaan awal hanya tersedia untuk periode draft.');
            }

            if (! $period->proposal_due_at || ! $period->report_due_at
                || $period->proposal_due_at->greaterThan($period->report_due_at)
                || $period->end_date->lessThan($period->start_date)
                || $period->report_due_at->timezone(config('siprodi.display_timezone'))->format('Y-m-d') < $period->start_date->format('Y-m-d')) {
                $this->reject('period', 'Lengkapi tanggal dan kedua tenggat yang konsisten sebelum membuka periode.');
            }

            // Freeze the effective organization at initial opening time.
            // Do not infer past organizational membership from academic dates.
            $at = CarbonImmutable::now('UTC')->format('Y-m-d H:i:s.u');
            $units = OrganizationalUnit::query()->where('university_id', $period->university_id)
                ->where('active', true)->orderBy('id')->get()->keyBy('id');
            $roots = $units->filter(fn (OrganizationalUnit $unit) => $unit->unit_type === UnitType::University);
            if ($roots->count() !== 1 || $roots->first()->id !== $mandate->unit_id) {
                $this->reject('organization', 'Unit akar universitas tidak valid.');
            }

            $links = UnitHierarchyHistory::query()->where('university_id', $period->university_id)
                ->where('valid_from', '<=', $at)
                ->where(fn ($query) => $query->whereNull('valid_to')->orWhere('valid_to', '>', $at))
                ->get()->groupBy('unit_id');
            $created = [];

            foreach ([UnitType::University, UnitType::Faculty, UnitType::StudyProgram] as $type) {
                foreach ($units->filter(fn (OrganizationalUnit $unit) => $unit->unit_type === $type) as $unit) {
                    $current = $links->get($unit->id, collect());
                    $parent = null;

                    if ($type === UnitType::University) {
                        if ($current->isNotEmpty()) {
                            $this->reject('organization', 'Unit akar tidak boleh memiliki induk.');
                        }
                    } else {
                        if ($current->count() !== 1) {
                            $this->reject('organization', 'Riwayat induk unit tidak tunggal.');
                        }

                        $parentId = $current->first()->parent_unit_id;
                        $parentUnit = $units->get($parentId);
                        $parent = $created[$parentId] ?? null;

                        if (! $parentUnit || $parentUnit->unit_type !== $type->parentType() || ! $parent) {
                            $this->reject('organization', 'Induk unit aktif tidak valid.');
                        }
                    }

                    $unitPeriod = UnitPeriod::query()->forceCreate([
                        'university_id' => $period->university_id,
                        'unit_id' => $unit->id,
                        'academic_period_id' => $period->id,
                        'parent_unit_period_id' => $parent?->id,
                        'requires_proposal' => $type !== UnitType::University,
                        'requires_report' => $type !== UnitType::University,
                        'status' => PeriodStatus::Open,
                    ]);
                    $created[$unit->id] = $unitPeriod;

                    $this->audit->period($type === UnitType::University ? 'period.opened' : 'unit_period.opened', $actor->id, $context, $unit->id, $period->id, $unitPeriod, PeriodStatus::Draft, PeriodStatus::Open);
                }
            }

            $period->forceFill(['status' => PeriodStatus::Open])->save();
        });
    }

    public function close(User $actor, int $context, int $periodId, int $unitPeriodId, string $reason, bool $reviewed): void
    {
        $reason = $this->reason($reason);

        $this->withPeriod($actor, $context, $periodId, 'period.manage', function (AcademicPeriod $period) use ($actor, $context, $unitPeriodId, $reason, $reviewed): void {
            [$target, $snapshot, $chain] = $this->target($actor, $context, $period, $unitPeriodId, 'period.manage');

            if ($period->status !== PeriodStatus::Open || $chain->contains(fn (UnitPeriod $unit) => $unit->status !== PeriodStatus::Open)) {
                $this->reject('period', 'Periode/unit tidak terbuka.');
            }

            $subtree = $snapshot->filter(function (UnitPeriod $candidate) use ($snapshot, $period, $target): bool {
                $path = $this->access->path($candidate, $snapshot, $period);
                if ($path === null) {
                    $this->reject('organization', 'Snapshot hierarki periode tidak valid.');
                }

                return $path->contains('id', $target->id);
            });

            if ($subtree->contains(fn (UnitPeriod $unit) => $unit->id !== $target->id && $unit->status !== PeriodStatus::Closed)) {
                $this->reject('period', 'Tutup seluruh unit anak sebelum menutup unit induk.');
            }

            if (AuthorizationRequest::query()->whereIn('unit_period_id', $subtree->pluck('id'))
                ->where('status', AuthorizationStatus::Pending->value)->exists()) {
                $this->reject('period', 'Selesaikan permintaan otorisasi tertunda pada cakupan unit ini.');
            }

            $this->closure->assertEmptyPilotReviewed($reviewed, $subtree->pluck('id')->all());
            $isRoot = $target->unit->unit_type === UnitType::University;
            $target->forceFill(['status' => PeriodStatus::Closed])->save();

            if ($isRoot) {
                $period->forceFill(['status' => PeriodStatus::Closed])->save();
            }

            $this->audit->period($isRoot ? 'period.closed' : 'unit_period.closed', $actor->id, $context, $target->unit_id, $period->id, $target, PeriodStatus::Open, PeriodStatus::Closed, closureReason: $reason);
        });
    }

    public function requestReopen(User $actor, int $context, int $periodId, int $unitPeriodId, string $reason): AuthorizationRequest
    {
        $reason = $this->reason($reason);

        return $this->withPeriod($actor, $context, $periodId, 'period.manage', function (AcademicPeriod $period) use ($actor, $context, $unitPeriodId, $reason): AuthorizationRequest {
            [$target, , $chain] = $this->target($actor, $context, $period, $unitPeriodId, 'period.manage');
            $this->assertReopenable($period, $target, $chain);

            if ($target->authorizationRequests()->where('request_type', 'REOPEN_PERIOD')
                ->where('status', AuthorizationStatus::Pending->value)->exists()) {
                $this->reject('period', 'Sudah ada permintaan pembukaan kembali yang menunggu keputusan.');
            }

            $request = AuthorizationRequest::query()->forceCreate([
                'unit_period_id' => $target->id,
                'request_type' => 'REOPEN_PERIOD',
                'requested_by' => $actor->id,
                'reason' => $reason,
                'status' => AuthorizationStatus::Pending,
            ]);

            $this->audit->period('period.reopen_requested', $actor->id, $context, $target->unit_id, $period->id, $target, PeriodStatus::Closed, PeriodStatus::Closed, $request->id);

            return $request;
        });
    }

    public function decideReopen(User $actor, int $context, int $periodId, int $requestId, bool $approve, string $note): void
    {
        $note = $this->reason($note);

        $this->withPeriod($actor, $context, $periodId, 'period.reopen', function (AcademicPeriod $period) use ($actor, $context, $requestId, $approve, $note): void {
            $request = AuthorizationRequest::query()->where('request_type', 'REOPEN_PERIOD')
                ->whereHas('unitPeriod', fn ($query) => $query->where('academic_period_id', $period->id))
                ->lockForUpdate()->find($requestId);

            if (! $request) {
                throw new AuthorizationException;
            }

            [$target, , $chain] = $this->target($actor, $context, $period, $request->unit_period_id, 'period.reopen');

            if ($request->status !== AuthorizationStatus::Pending) {
                $this->reject('request', 'Permintaan ini sudah diputuskan.');
            }

            if ($approve) {
                $this->assertReopenable($period, $target, $chain);

                // Reopen only the requested workspace. No document, final
                // snapshot, approval, child status or artifact is modified.
                $target->forceFill(['status' => PeriodStatus::Open])->save();

                if ($target->unit->unit_type === UnitType::University) {
                    $period->forceFill(['status' => PeriodStatus::Open])->save();
                }
            }

            // Approval is immediately consumed by the authorized operation.
            // Institutional separation-of-duty policy remains to be validated;
            // M1c local pilot allows the mandated administrator to decide.
            $request->forceFill([
                'status' => $approve ? AuthorizationStatus::Consumed : AuthorizationStatus::Rejected,
                'decided_assignment_id' => $context,
                'decision_note' => $note,
                'decided_at' => now('UTC'),
            ])->save();

            $this->audit->period($approve ? 'period.reopened' : 'period.reopen_rejected', $actor->id, $context, $target->unit_id, $period->id, $target, PeriodStatus::Closed, $approve ? PeriodStatus::Open : PeriodStatus::Closed, $request->id);
        });
    }

    private function assertReopenable(AcademicPeriod $period, UnitPeriod $target, Collection $chain): void
    {
        if ($target->status !== PeriodStatus::Closed || ! $this->resolver->isActiveUnit($target->unit)) {
            $this->reject('period', 'Hanya unit aktif dengan periode tertutup yang dapat dibuka kembali.');
        }

        if ($target->unit->unit_type === UnitType::University) {
            if ($period->status !== PeriodStatus::Closed) {
                $this->reject('period', 'Status periode universitas tidak konsisten.');
            }

            return;
        }

        if ($period->status !== PeriodStatus::Open
            || $chain->skip(1)->contains(fn (UnitPeriod $unit) => $unit->status !== PeriodStatus::Open)) {
            $this->reject('period', 'Buka kembali periode universitas dan unit induk terlebih dahulu.');
        }
    }

    private function target(User $actor, int $context, AcademicPeriod $period, int $unitPeriodId, string $permission): array
    {
        $this->access->requireUnit($actor, $context, $period, $unitPeriodId, $permission);
        $snapshot = $period->unitPeriods()->with('unit')->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $target = $snapshot->get($unitPeriodId);
        $chain = $target ? $this->access->path($target, $snapshot, $period) : null;

        if (! $chain) {
            $this->reject('organization', 'Snapshot unit periode tidak valid.');
        }

        return [$target, $snapshot, $chain];
    }

    private function withPeriod(User $actor, int $context, int $periodId, string $permission, Closure $operation): mixed
    {
        $this->ensureDevelopment();
        $hint = AcademicPeriod::query()->find($periodId);

        if (! $hint || ! $this->access->canManageUniversity($actor, $context, $hint->university_id, $permission)) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($actor, $context, $hint, $permission, $operation): mixed {
            University::query()->lockForUpdate()->findOrFail($hint->university_id);
            User::query()->lockForUpdate()->findOrFail($actor->id);
            $mandate = $this->requireUniversity($actor, $context, $hint->university_id, $permission);
            $period = AcademicPeriod::query()->where('university_id', $hint->university_id)->lockForUpdate()->findOrFail($hint->id);

            return $operation($period, $mandate);
        }, 3);
    }

    private function requireUniversity(User $actor, int $context, int $universityId, string $permission): UserRoleAssignment
    {
        $assignment = $this->resolver->resolve($actor, $context);

        if (! $assignment || ! $this->access->canManageUniversity($actor, $context, $universityId, $permission)) {
            throw new AuthorizationException;
        }

        return $assignment;
    }

    private function validateSchedule(array $input): array
    {
        $data = Validator::make($input, [
            'start_year' => ['required', 'integer', 'between:1900,2199'],
            'semester' => ['required', Rule::enum(AcademicSemester::class)],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'proposal_due_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'report_due_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ])->validate();

        $year = (int) $data['start_year'];

        if ($data['start_date'] < $year.'-01-01' || $data['end_date'] > ($year + 1).'-12-31') {
            $this->reject('start_date', 'Rentang tanggal harus berada dalam dua tahun kalender tahun akademik.');
        }

        $proposal = $this->deadline($data['proposal_due_at'] ?? null);
        $report = $this->deadline($data['report_due_at'] ?? null);

        if ($proposal && $report && $proposal->greaterThan($report)) {
            $this->reject('report_due_at', 'Tenggat LPJ tidak boleh sebelum tenggat usulan.');
        }

        if ($report && $report->timezone(config('siprodi.display_timezone'))->format('Y-m-d') < $data['start_date']) {
            $this->reject('report_due_at', 'Tenggat LPJ tidak boleh sebelum tanggal mulai periode.');
        }

        return [
            'start_year' => $year,
            'semester' => $data['semester'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'proposal_due_at' => $proposal,
            'report_due_at' => $report,
        ];
    }

    private function deadline(?string $value): ?CarbonImmutable
    {
        return $value === null ? null : CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $value, config('siprodi.display_timezone'))->utc();
    }

    private function reason(string $value): string
    {
        return Validator::make(['reason' => trim($value)], [
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ])->validate()['reason'];
    }

    private function ensureDevelopment(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new AuthorizationException;
        }
    }

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
