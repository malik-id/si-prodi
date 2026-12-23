<?php

namespace App\Services\Academic;

use App\Enums\EntryPath;
use App\Enums\UnitType;
use App\Models\Course;
use App\Models\Curriculum;
use App\Models\CurriculumCohort;
use App\Models\CurriculumCourse;
use App\Models\Lecturer;
use App\Models\LecturerAssignment;
use App\Models\UnitPeriod;
use App\Models\User;
use App\Services\Access\AuditTrail;
use App\Services\Periods\PeriodAccess;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AcademicAdministration
{
    public function __construct(
        private AcademicWriteGuard $guard,
        private StudentRecordWriter $students,
        private PeriodAccess $access,
        private AuditTrail $audit,
    ) {}

    public function curriculum(User $actor, int $context, int $unitPeriodId, array $input): Curriculum
    {
        return $this->program($actor, $context, $unitPeriodId, function (UnitPeriod $unit) use ($actor, $context, $input): Curriculum {
            $data = Validator::make($input, [
                'code' => ['required', 'string', 'max:191'],
                'name' => ['required', 'string', 'max:191'],
                'effective_year' => ['required', 'integer', 'between:1900,2199'],
            ])->validate();
            $code = AcademicInput::code($data['code']);
            $values = ['name' => trim($data['name']), 'effective_year' => (int) $data['effective_year']];
            $record = Curriculum::query()->where('unit_id', $unit->unit_id)->where('code', $code)->first();

            if ($record) {
                if ($record->name !== $values['name'] || $record->effective_year !== $values['effective_year'] || ! $record->active) {
                    $this->reject('code', 'Kode kurikulum sudah memiliki definisi berbeda.');
                }

                return $record;
            }

            $record = Curriculum::query()->forceCreate(['unit_id' => $unit->unit_id, 'code' => $code, ...$values, 'active' => true]);
            $this->audit->academic('academic.curriculum_created', 'curriculum', $record->id, $actor->id, $context, $unit);

            return $record;
        });
    }

    public function mapCohort(User $actor, int $context, int $unitPeriodId, array $input): CurriculumCohort
    {
        return $this->program($actor, $context, $unitPeriodId, function (UnitPeriod $unit) use ($actor, $context, $input): CurriculumCohort {
            $data = Validator::make($input, [
                'curriculum_code' => ['required', 'string'],
                'cohort_year' => ['required', 'integer', 'between:1900,2199'],
                'entry_path' => ['required', Rule::in([EntryPath::Regular->value])],
            ])->validate();
            $curriculum = $this->curriculumIn($unit, $data['curriculum_code']);
            $existing = CurriculumCohort::query()->where('unit_id', $unit->unit_id)
                ->where('cohort_year', $data['cohort_year'])->where('entry_path', $data['entry_path'])->first();

            if ($existing) {
                if ($existing->curriculum_id !== $curriculum->id) {
                    $this->reject('curriculum_code', 'Pemetaan sudah ada. Perubahan historis memerlukan prosedur koreksi.');
                }

                return $existing;
            }

            $record = CurriculumCohort::query()->forceCreate([
                'unit_id' => $unit->unit_id, 'curriculum_id' => $curriculum->id,
                'cohort_year' => (int) $data['cohort_year'], 'entry_path' => $data['entry_path'],
            ]);
            $this->audit->academic('academic.cohort_mapped', 'curriculum_cohort', $record->id, $actor->id, $context, $unit);

            return $record;
        });
    }

    public function course(User $actor, int $context, int $unitPeriodId, array $input): CurriculumCourse
    {
        return $this->program($actor, $context, $unitPeriodId, function (UnitPeriod $unit) use ($actor, $context, $input): CurriculumCourse {
            $data = Validator::make($input, [
                'curriculum_code' => ['required', 'string'],
                'code' => ['required', 'string'],
                'name' => ['required', 'string', 'max:191'],
                'semester_no' => ['required', 'integer', 'between:1,16'],
                'credits' => ['required', 'numeric', 'min:0.01', 'max:24', 'decimal:0,2'],
                'course_type' => ['required', Rule::in(['REQUIRED', 'ELECTIVE'])],
            ])->validate();
            $curriculum = $this->curriculumIn($unit, $data['curriculum_code']);
            $code = AcademicInput::code($data['code']);
            $name = trim($data['name']);
            $course = Course::query()->where('unit_id', $unit->unit_id)->where('code', $code)->first();

            if ($course && ($course->name !== $name || ! $course->active)) {
                $this->reject('code', 'Kode mata kuliah sudah memiliki definisi berbeda.');
            }

            $course ??= Course::query()->forceCreate(['unit_id' => $unit->unit_id, 'code' => $code, 'name' => $name, 'active' => true]);
            $existing = CurriculumCourse::query()->where('curriculum_id', $curriculum->id)->where('course_id', $course->id)->first();

            if ($existing) {
                if ($existing->semester_no !== (int) $data['semester_no']
                    || (float) $existing->credits !== (float) $data['credits']
                    || $existing->course_type !== $data['course_type']) {
                    $this->reject('code', 'Mata kuliah pada kurikulum tersebut sudah memiliki konfigurasi berbeda.');
                }

                return $existing;
            }

            $record = CurriculumCourse::query()->forceCreate([
                'unit_id' => $unit->unit_id, 'curriculum_id' => $curriculum->id, 'course_id' => $course->id,
                'semester_no' => (int) $data['semester_no'], 'credits' => $data['credits'], 'course_type' => $data['course_type'],
            ]);
            $this->audit->academic('academic.course_configured', 'curriculum_course', $record->id, $actor->id, $context, $unit);

            return $record;
        });
    }

    public function student(User $actor, int $context, int $unitPeriodId, array $input): array
    {
        return $this->program($actor, $context, $unitPeriodId, function (UnitPeriod $unit) use ($actor, $context, $input): array {
            $result = $this->students->persist($unit, $this->students->inspect($unit, $input), 'MANUAL');

            if ($result['created']) {
                $this->audit->academic('academic.student_recorded', 'student_semester_record', $result['record']->id, $actor->id, $context, $unit);
            }

            return $result;
        });
    }

    public function lecturer(User $actor, int $context, int $unitPeriodId, array $input): Lecturer
    {
        return $this->program($actor, $context, $unitPeriodId, function (UnitPeriod $unit) use ($actor, $context, $input): Lecturer {
            $data = Validator::make($input, [
                'personnel_code' => ['required', 'string'],
                'nidn' => ['nullable', 'string', 'regex:/\A[0-9]{1,20}\z/'],
                'name' => ['required', 'string', 'max:191'],
                'education' => ['nullable', 'string', 'max:191'],
                'academic_rank' => ['nullable', 'string', 'max:191'],
            ])->validate();
            $code = AcademicInput::code($data['personnel_code'], 'personnel_code');
            $values = [
                'nidn' => $data['nidn'] ?? null, 'name' => trim($data['name']),
                'education' => $data['education'] ?? null, 'academic_rank' => $data['academic_rank'] ?? null,
            ];
            $existing = Lecturer::query()->where('university_id', $unit->university_id)->where('personnel_code', $code)->first();
            $nidnConflict = $values['nidn'] !== null && Lecturer::query()->where('university_id', $unit->university_id)
                ->where('nidn', $values['nidn'])->when($existing, fn ($query) => $query->where('id', '!=', $existing->id))->exists();

            if ($nidnConflict || ($existing && ($existing->homebase_unit_id !== $unit->unit_id
                || ! $existing->active || collect($values)->contains(fn ($value, $key) => $existing->$key !== $value)))) {
                $this->reject('personnel_code', 'Identitas dosen konflik atau tidak dapat digunakan.');
            }

            if ($existing) {
                return $existing;
            }

            $record = Lecturer::query()->forceCreate([
                'university_id' => $unit->university_id, 'homebase_unit_id' => $unit->unit_id,
                'personnel_code' => $code, ...$values, 'active' => true,
            ]);
            $this->audit->academic('academic.lecturer_created', 'lecturer', $record->id, $actor->id, $context, $unit);

            return $record;
        });
    }

    public function assignLecturer(User $actor, int $context, int $unitPeriodId, array $input): LecturerAssignment
    {
        return $this->guard->run($actor, $context, $unitPeriodId, 'academic.assign_lecturer', function (UnitPeriod $unit) use ($actor, $context, $input): LecturerAssignment {
            $data = Validator::make($input, [
                'personnel_code' => ['required', 'string'],
                'assignment_type' => ['required', Rule::in(['HOMEBASE', 'TEACHING', 'OTHER'])],
            ])->validate();
            $code = AcademicInput::code($data['personnel_code'], 'personnel_code');
            $allowed = $this->access->units($actor, $context, $unit->academicPeriod, 'academic.assign_lecturer')->pluck('unit_id');
            $lecturer = Lecturer::query()->where('university_id', $unit->university_id)->whereIn('homebase_unit_id', $allowed)
                ->where('personnel_code', $code)->where('active', true)->first();

            if (! $lecturer) {
                throw new AuthorizationException;
            }

            if ($unit->unit->unit_type === UnitType::University
                || ($data['assignment_type'] === 'HOMEBASE' && $lecturer->homebase_unit_id !== $unit->unit_id)) {
                $this->reject('assignment_type', 'Tipe penugasan tidak sesuai unit.');
            }

            $existing = LecturerAssignment::query()->where('unit_period_id', $unit->id)
                ->where('lecturer_id', $lecturer->id)->where('assignment_type', $data['assignment_type'])->first();

            if ($existing) {
                return $existing;
            }

            $record = LecturerAssignment::query()->forceCreate([
                'lecturer_id' => $lecturer->id, 'unit_period_id' => $unit->id, 'assignment_type' => $data['assignment_type'],
                'qualification_snapshot' => [
                    'education' => $lecturer->education, 'academic_rank' => $lecturer->academic_rank,
                    'homebase_unit_id' => $lecturer->homebase_unit_id,
                ],
                'source' => 'MANUAL',
            ]);
            $this->audit->academic('academic.lecturer_assigned', 'lecturer_assignment', $record->id, $actor->id, $context, $unit);

            return $record;
        });
    }

    private function program(User $actor, int $context, int $unitPeriodId, Closure $operation): mixed
    {
        return $this->guard->run($actor, $context, $unitPeriodId, 'academic.manage', function (UnitPeriod $unit) use ($operation): mixed {
            if ($unit->unit->unit_type !== UnitType::StudyProgram) {
                $this->reject('unit', 'Master akademik harus berada pada program studi.');
            }

            return $operation($unit);
        });
    }

    private function curriculumIn(UnitPeriod $unit, string $code): Curriculum
    {
        $record = Curriculum::query()->where('unit_id', $unit->unit_id)->where('code', AcademicInput::code($code, 'curriculum_code'))
            ->where('active', true)->first();

        if (! $record) {
            $this->reject('curriculum_code', 'Kurikulum aktif tidak ditemukan pada unit.');
        }

        return $record;
    }

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
