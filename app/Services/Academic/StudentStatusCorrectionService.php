<?php

namespace App\Services\Academic;

use App\Enums\StudentStatus;
use App\Enums\UnitType;
use App\Models\StudentSemesterRecord;
use App\Models\StudentStatusCorrection;
use App\Models\UnitPeriod;
use App\Models\User;
use App\Services\Access\AuditTrail;
use App\Services\Periods\PeriodAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudentStatusCorrectionService
{
    public const REASONS = ['SOURCE_CORRECTION', 'STATUS_VALIDATION', 'ADMINISTRATIVE_CORRECTION'];

    public function __construct(
        private AcademicWriteGuard $guard,
        private StudentStatusHistory $history,
        private PeriodAccess $access,
        private AuditTrail $audit,
    ) {}

    public function correct(User $actor, int $context, int $unitPeriodId, int $recordId, array $input): StudentStatusCorrection
    {
        return $this->guard->run($actor, $context, $unitPeriodId, 'academic.correct_status', function (UnitPeriod $unit) use ($actor, $context, $recordId, $input): StudentStatusCorrection {
            if ($unit->unit->unit_type !== UnitType::StudyProgram) {
                throw new AuthorizationException;
            }

            $this->access->requireUnit($actor, $context, $unit->academicPeriod, $unit->id, 'academic.manage');
            $data = Validator::make($input, [
                'expected_status' => ['required', Rule::enum(StudentStatus::class)],
                'new_status' => ['required', Rule::enum(StudentStatus::class)],
                'reason_code' => ['required', Rule::in(self::REASONS)],
            ])->validate();
            $record = StudentSemesterRecord::query()->where('unit_period_id', $unit->id)->lockForUpdate()->findOrFail($recordId);
            $at = now('UTC');
            $latest = StudentStatusCorrection::query()->where('student_semester_record_id', $record->id)
                ->orderByDesc('recorded_at')->orderByDesc('id')->first();

            if ($at->lessThan($record->observed_at) || ($latest && $at->lessThan($latest->recorded_at))) {
                throw ValidationException::withMessages(['status' => 'Waktu pencatatan tidak konsisten.']);
            }

            $current = $this->history->effective($record, $at);

            if ($current !== $data['expected_status'] || $current === $data['new_status']) {
                throw ValidationException::withMessages(['status' => 'Status telah berubah atau tidak ada perubahan; muat ulang data.']);
            }

            $correction = StudentStatusCorrection::query()->forceCreate([
                'student_semester_record_id' => $record->id,
                'actor_user_id' => $actor->id,
                'actor_assignment_id' => $context,
                'previous_status' => $current,
                'new_status' => $data['new_status'],
                'reason_code' => $data['reason_code'],
                'recorded_at' => $at,
            ]);
            $this->audit->academic('academic.student_status_corrected', 'student_status_correction', $correction->id, $actor->id, $context, $unit);

            return $correction;
        });
    }
}
