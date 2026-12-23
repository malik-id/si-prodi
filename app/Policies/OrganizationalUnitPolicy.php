<?php

namespace App\Policies;

use App\Models\OrganizationalUnit;
use App\Models\User;
use App\Services\Access\AccessResolver;

class OrganizationalUnitPolicy
{
    public function __construct(private AccessResolver $access) {}

    public function view(User $user, OrganizationalUnit $unit, int $assignmentId): bool
    {
        return $this->access->allows($user, $assignmentId, 'organization.read', $unit->id);
    }

    public function update(User $user, OrganizationalUnit $unit, int $assignmentId): bool
    {
        return $this->access->allows($user, $assignmentId, 'organization.manage', $unit->id);
    }

    public function delete(User $user, OrganizationalUnit $unit): bool
    {
        return false;
    }
}
