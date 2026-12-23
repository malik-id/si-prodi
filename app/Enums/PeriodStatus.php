<?php

namespace App\Enums;

enum PeriodStatus: string
{
    case Draft = 'DRAFT';
    case Open = 'OPEN';
    case Closed = 'CLOSED';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Open => 'Terbuka',
            self::Closed => 'Tertutup',
        };
    }
}
