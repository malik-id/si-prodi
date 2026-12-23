<?php

namespace App\Services\Academic;

use App\Enums\AcademicImportDataset;
use App\Models\Curriculum;
use App\Models\Lecturer;
use App\Models\UnitPeriod;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** Internal writer; caller must hold AcademicWriteGuard. */
class MasterRecordWriter
{
    public function inspect(UnitPeriod $unit, AcademicImportDataset $dataset, array $input): array
    {
        return match ($dataset) {
            AcademicImportDataset::Curriculum => $this->curriculum($unit, $input),
            AcademicImportDataset::Lecturer => $this->lecturer($unit, $input),
            default => throw new InvalidArgumentException('Not a master dataset.'),
        };
    }

    public function persist(UnitPeriod $unit, AcademicImportDataset $dataset, array $inspection): array
    {
        if ($inspection['existing']) {
            return ['record' => $inspection['existing'], 'created' => false];
        }

        $data = $inspection['data'];
        $record = match ($dataset) {
            AcademicImportDataset::Curriculum => Curriculum::query()->forceCreate(['unit_id' => $unit->unit_id, ...$data, 'active' => true]),
            AcademicImportDataset::Lecturer => Lecturer::query()->forceCreate([
                'university_id' => $unit->university_id, 'homebase_unit_id' => $unit->unit_id, ...$data, 'active' => true,
            ]),
            default => throw new InvalidArgumentException('Not a master dataset.'),
        };

        return ['record' => $record, 'created' => true];
    }

    public function auditType(AcademicImportDataset $dataset): string
    {
        return match ($dataset) {
            AcademicImportDataset::Curriculum => 'curriculum',
            AcademicImportDataset::Lecturer => 'lecturer',
            default => throw new InvalidArgumentException('Not a master dataset.'),
        };
    }

    private function curriculum(UnitPeriod $unit, array $input): array
    {
        $data = Validator::make($input, [
            'code' => ['required', 'string', 'max:191'],
            'name' => ['required', 'string', 'max:191'],
            'effective_year' => ['required', 'integer', 'between:1900,2199'],
        ])->validate();
        $data = [
            'code' => AcademicInput::code($data['code']),
            'name' => trim($data['name']),
            'effective_year' => (int) $data['effective_year'],
        ];

        $record = Curriculum::query()->where('unit_id', $unit->unit_id)->where('code', $data['code'])->first();

        if ($record && ($record->name !== $data['name'] || $record->effective_year !== $data['effective_year'] || ! $record->active)) {
            $this->reject('code', 'Kode kurikulum sudah memiliki definisi berbeda.');
        }

        return ['data' => $data, 'existing' => $record];
    }

    private function lecturer(UnitPeriod $unit, array $input): array
    {
        foreach (['nidn', 'education', 'academic_rank'] as $key) {
            if (($input[$key] ?? '') === '') {
                $input[$key] = null;
            }
        }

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
            || ! $existing->active || collect($values)->contains(fn ($value, $key) => $value !== $existing->$key)))) {
            $this->reject('personnel_code', 'Identitas dosen konflik atau tidak dapat digunakan.');
        }

        return ['data' => ['personnel_code' => $code, ...$values], 'existing' => $existing];
    }

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
