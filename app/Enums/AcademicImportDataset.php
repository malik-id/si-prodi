<?php

namespace App\Enums;

enum AcademicImportDataset: string
{
    case Student = 'STUDENT_SEMESTER';
    case Lecturer = 'LECTURER_MASTER';
    case Curriculum = 'CURRICULUM_MASTER';

    public function headers(): array
    {
        return match ($this) {
            self::Student => ['nim', 'name', 'cohort_year', 'entry_path', 'curriculum_code', 'status'],
            self::Lecturer => ['personnel_code', 'nidn', 'name', 'education', 'academic_rank'],
            self::Curriculum => ['code', 'name', 'effective_year'],
        };
    }

    public function identity(): string
    {
        return match ($this) {
            self::Student => 'nim',
            self::Lecturer => 'personnel_code',
            self::Curriculum => 'code',
        };
    }

    public static function fromStored(string $dataset): ?self
    {
        foreach (self::cases() as $case) {
            if (in_array($dataset, [$case->value.'_CSV', $case->value.'_XLSX'], true)) {
                return $case;
            }
        }

        return null;
    }

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Mahasiswa dan status semester',
            self::Lecturer => 'Master dosen',
            self::Curriculum => 'Master kurikulum',
        };
    }
}
