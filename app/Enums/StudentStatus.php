<?php

namespace App\Enums;

// Pilot dictionary; institution must approve the production status mapping.
enum StudentStatus: string
{
    case Active = 'ACTIVE';
    case Leave = 'LEAVE';
    case Inactive = 'INACTIVE';
    case Graduated = 'GRADUATED';
    case Withdrawn = 'WITHDRAWN';
    case Unknown = 'UNKNOWN';
}
