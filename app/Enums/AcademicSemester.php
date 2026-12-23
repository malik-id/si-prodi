<?php

namespace App\Enums;

enum AcademicSemester: string
{
    case Odd = 'ODD';
    case Even = 'EVEN';

    public function label(): string
    {
        return match ($this) {
            self::Odd => 'Ganjil',
            self::Even => 'Genap',
        };
    }
}
