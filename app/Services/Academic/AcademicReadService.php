<?php

namespace App\Services\Academic;

use App\Enums\RoleCode;
use App\Models\AcademicPeriod;
use App\Models\LecturerAssignment;
use App\Models\StudentSemesterRecord;
use App\Models\UnitPeriod;
use App\Models\User;
use App\Services\Access\AccessResolver;
use App\Services\Periods\PeriodAccess;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AcademicReadService
{
    public function __construct(private PeriodAccess $periods, private AccessResolver $resolver, private StudentStatusHistory $history) {}

    public function units(User $actor, int $context, AcademicPeriod $period, int $targetId): Collection
    {
        $allowed = $this->periods->units($actor, $context, $period, 'academic.read');
        $target = $allowed->firstWhere('id', $targetId);

        if (! $target) {
            throw new AuthorizationException;
        }

        $snapshot = $period->unitPeriods()->with('unit')->get()->keyBy('id');

        return $allowed->filter(fn (UnitPeriod $unit) => $this->periods->path($unit, $snapshot, $period)?->contains('id', $targetId) ?? false)->values();
    }

    public function detailed(User $actor, int $context, UnitPeriod $unit): bool
    {
        $assignment = $this->resolver->resolve($actor, $context);

        return $assignment !== null && $assignment->unit_id === $unit->unit_id
            && in_array($assignment->role->code, [RoleCode::HeadOfProgram, RoleCode::ProgramAdmin], true)
            && $this->periods->units($actor, $context, $unit->academicPeriod, 'academic.read')->contains('id', $unit->id);
    }

    public function summary(User $actor, int $context, AcademicPeriod $period, int $targetId, CarbonInterface $cutoff): array
    {
        $ids = $this->units($actor, $context, $period, $targetId)->pluck('id');
        $instant = $cutoff->copy()->utc()->format('Y-m-d H:i:s.u');
        $students = StudentSemesterRecord::query()->whereIn('student_semester_records.unit_period_id', $ids)
            ->where('student_semester_records.observed_at', '<=', $instant);
        $facts = $this->history->withEffectiveStatus((clone $students)
            ->join('students', 'students.id', '=', 'student_semester_records.student_id')
            ->select('students.cohort_year', 'students.entry_path'), $cutoff);
        $groups = DB::query()->fromSub($facts, 'facts')
            ->selectRaw('cohort_year, entry_path, effective_status AS status, COUNT(*) AS total')
            ->groupBy('cohort_year', 'entry_path', 'effective_status')
            ->orderBy('cohort_year')->get();
        $lecturers = LecturerAssignment::query()->whereIn('unit_period_id', $ids)->where('created_at', '<=', $instant);

        return [
            'students' => $students->count(),
            'groups' => $groups,
            'lecturers' => (clone $lecturers)->distinct()->count('lecturer_id'),
            'assignments' => $lecturers->count(),
            'unit_count' => $ids->count(),
        ];
    }
}
