<?php

namespace App\Enums;

enum UnitType: string
{
    case University = 'UNIVERSITY';
    case Faculty = 'FACULTY';
    case StudyProgram = 'STUDY_PROGRAM';

    public function parentType(): ?self
    {
        return match ($this) {
            self::University => null,
            self::Faculty => self::University,
            self::StudyProgram => self::Faculty,
        };
    }
}
