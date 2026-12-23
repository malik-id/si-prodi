<?php

namespace App\Services\Academic;

use App\Enums\EntryPath;
use App\Enums\UnitType;
use App\Models\Curriculum;
use App\Models\CurriculumCohort;
use App\Models\Student;
use App\Models\StudentSemesterRecord;
use App\Models\UnitPeriod;
use Illuminate\Validation\ValidationException;

/**
 * Internal writer: only call from an authorized AcademicWriteGuard callback.
 * Identity and observed semester facts are insert-only in this slice.
 */
class StudentRecordWriter
{
    public function __construct(private StudentStatusHistory $history) {}

    public function inspect(UnitPeriod $unitPeriod, array $input): array
    {
        if ($unitPeriod->unit->unit_type !== UnitType::StudyProgram) {
            $this->reject('unit', 'Data mahasiswa harus berada pada program studi.');
        }

        $data = AcademicInput::student($input);

        if ($data['cohort_year'] > $unitPeriod->academicPeriod->start_year) {
            $this->reject('cohort_year', 'Angkatan melampaui tahun awal akademik.');
        }

        $mapping = CurriculumCohort::query()->where('unit_id', $unitPeriod->unit_id)
            ->where('cohort_year', $data['cohort_year'])->where('entry_path', $data['entry_path'])->first();
        $curriculum = $data['curriculum_code'] === null
            ? null
            : Curriculum::query()->where('unit_id', $unitPeriod->unit_id)->where('code', $data['curriculum_code'])->first();

        if ($data['curriculum_code'] !== null && ! $curriculum) {
            $this->reject('curriculum_code', 'Kurikulum tidak tersedia pada prodi ini.');
        }

        if ($data['entry_path'] === EntryPath::Regular->value) {
            if (! $mapping) {
                $this->reject('curriculum_code', 'Tetapkan pemetaan kurikulum angkatan reguler terlebih dahulu.');
            }

            if ($curriculum && $curriculum->id !== $mapping->curriculum_id) {
                $this->reject('curriculum_code', 'Kurikulum tidak sesuai pemetaan angkatan.');
            }

            $curriculum = Curriculum::query()->where('unit_id', $unitPeriod->unit_id)->find($mapping->curriculum_id);
        }

        if (! $curriculum || ! $curriculum->active) {
            $this->reject('curriculum_code', 'Pilih kurikulum aktif; alih jenjang membutuhkan penetapan eksplisit.');
        }

        $data['curriculum_code'] = $curriculum->code;
        $data['curriculum_id'] = $curriculum->id;
        $student = Student::query()->where('university_id', $unitPeriod->university_id)->where('nim', $data['nim'])->first();

        if ($student && ($student->unit_id !== $unitPeriod->unit_id
            || $student->name !== $data['name']
            || $student->cohort_year !== $data['cohort_year']
            || $student->entry_path !== $data['entry_path']
            || $student->curriculum_id !== $curriculum->id
            || ! $student->active)) {
            // Do not expose identity or membership of another program.
            $this->reject('nim', 'Identitas mahasiswa konflik atau tidak dapat digunakan.');
        }

        $existing = $student ? StudentSemesterRecord::query()
            ->where('student_id', $student->id)->where('academic_period_id', $unitPeriod->academic_period_id)->first() : null;

        if ($existing && ($existing->unit_period_id !== $unitPeriod->id
            || $existing->curriculum_id !== $curriculum->id || $this->history->effective($existing, now('UTC')) !== $data['status'])) {
            $this->reject('status', 'Catatan semester berbeda sudah ada; koreksi memerlukan prosedur terotorisasi.');
        }

        return ['data' => $data, 'student' => $student, 'existing' => $existing];
    }

    public function persist(UnitPeriod $unitPeriod, array $inspection, string $source): array
    {
        if ($inspection['existing']) {
            return ['record' => $inspection['existing'], 'created' => false];
        }

        $data = $inspection['data'];
        $student = $inspection['student'] ?? Student::query()->forceCreate([
            'university_id' => $unitPeriod->university_id,
            'unit_id' => $unitPeriod->unit_id,
            'curriculum_id' => $data['curriculum_id'],
            'nim' => $data['nim'],
            'name' => $data['name'],
            'cohort_year' => $data['cohort_year'],
            'entry_path' => $data['entry_path'],
            'active' => true,
        ]);

        $record = StudentSemesterRecord::query()->forceCreate([
            'university_id' => $unitPeriod->university_id,
            'academic_period_id' => $unitPeriod->academic_period_id,
            'unit_id' => $unitPeriod->unit_id,
            'unit_period_id' => $unitPeriod->id,
            'student_id' => $student->id,
            'curriculum_id' => $data['curriculum_id'],
            'status' => $data['status'],
            'source' => $source,
            'observed_at' => now('UTC'),
        ]);

        return ['record' => $record, 'created' => true];
    }

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
