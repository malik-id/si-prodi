<?php

namespace App\Enums;

enum AuthorizationStatus: string
{
    case Pending = 'PENDING';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';
    case Consumed = 'CONSUMED';
}
