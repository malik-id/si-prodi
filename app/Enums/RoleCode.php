<?php

namespace App\Enums;

enum RoleCode: string
{
    case SuperAdmin = 'SUPER_ADMIN';
    case UniversityLeader = 'UNIVERSITY_LEADER';
    case Lpm = 'LPM';
    case Dean = 'DEAN';
    case FacultyAdmin = 'FACULTY_ADMIN';
    case FacultyQuality = 'FACULTY_QUALITY';
    case HeadOfProgram = 'HEAD_OF_PROGRAM';
    case ProgramAdmin = 'PROGRAM_ADMIN';
    case Pic = 'PIC';

    public function accepts(UnitType $type): bool
    {
        return match ($this) {
            self::SuperAdmin, self::UniversityLeader, self::Lpm => $type === UnitType::University,
            self::Dean, self::FacultyAdmin, self::FacultyQuality => $type === UnitType::Faculty,
            self::HeadOfProgram, self::ProgramAdmin => $type === UnitType::StudyProgram,
            self::Pic => in_array($type, [UnitType::Faculty, UnitType::StudyProgram], true),
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::UniversityLeader => 'Pimpinan Universitas',
            self::Lpm => 'Lembaga Penjaminan Mutu',
            self::Dean => 'Dekan',
            self::FacultyAdmin => 'Admin Fakultas',
            self::FacultyQuality => 'Penjaminan Mutu Fakultas',
            self::HeadOfProgram => 'Ketua Program Studi',
            self::ProgramAdmin => 'Admin Prodi',
            self::Pic => 'Dosen/PIC',
        };
    }
}
