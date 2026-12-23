<?php

namespace App\Enums;

enum PermissionScope: string
{
    case Self = 'SELF';
    case Descendants = 'DESCENDANTS';
    case Assigned = 'ASSIGNED';
    case Participating = 'PARTICIPATING';
}
