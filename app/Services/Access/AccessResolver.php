<?php

namespace App\Services\Access;

use App\Enums\PermissionScope;
use App\Enums\RoleCode;
use App\Enums\UnitType;
use App\Models\OrganizationalUnit;
use App\Models\RolePermission;
use App\Models\UnitHierarchyHistory;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Resolves current organizational access. Not a replacement for object,
 * classification, historical unit_period or workflow checks in later modules.
 */
class AccessResolver
{
    public function assignments(User $user): Collection
    {
        if (! $this->activeUser((int) $user->getKey())) {
            return collect();
        }

        $at = CarbonImmutable::now('UTC');

        return UserRoleAssignment::query()
            ->where('user_id', $user->id)
            ->with(['role', 'unit.university'])
            ->orderBy('id')
            ->get()
            ->filter(fn (UserRoleAssignment $assignment) => $this->validAssignment($assignment, $at))
            ->values();
    }

    public function resolve(User $user, int $assignmentId): ?UserRoleAssignment
    {
        if ($assignmentId <= 0 || ! $this->activeUser((int) $user->getKey())) {
            return null;
        }

        $assignment = UserRoleAssignment::query()
            ->where('user_id', $user->id)
            ->with(['role', 'unit.university'])
            ->find($assignmentId);

        return $assignment && $this->validAssignment($assignment, CarbonImmutable::now('UTC')) ? $assignment : null;
    }

    public function allows(User $user, int $assignmentId, string $permission, int $targetUnitId): bool
    {
        return in_array($targetUnitId, $this->unitIds($user, $assignmentId, $permission), true);
    }

    /**
     * Use the selected assignment only. No implicit union with other roles.
     * ASSIGNED/PARTICIPATING grants cannot be resolved at unit level.
     *
     * @return list<int>
     */
    public function unitIds(User $user, int $assignmentId, string $permission): array
    {
        $assignment = $this->resolve($user, $assignmentId);

        if (! $assignment) {
            return [];
        }

        $scopes = RolePermission::query()
            ->where('role_id', $assignment->role_id)
            ->whereHas('permission', fn ($query) => $query->where('code', $permission))
            ->get()
            ->pluck('scope');

        if (! $scopes->contains(PermissionScope::Self) && ! $scopes->contains(PermissionScope::Descendants)) {
            return [];
        }

        $universityId = (int) $assignment->unit->university_id;
        $at = CarbonImmutable::now('UTC');
        $units = OrganizationalUnit::query()->where('university_id', $universityId)->get()->keyBy('id');
        $parents = $this->effectiveParents($universityId, $at);
        $includeInactive = in_array($permission, ['organization.read', 'organization.manage', 'role.assign', 'account.manage', 'audit.security.read'], true);
        $includeInactive = $includeInactive || ($assignment->role->code === RoleCode::SuperAdmin && in_array($permission, ['period.read', 'period.manage'], true));
        $result = [];

        foreach ($units as $unit) {
            $path = $this->path($unit, $units, $parents, ! $includeInactive);

            if ($path === null) {
                continue;
            }

            if ($unit->id === $assignment->unit_id
                || ($scopes->contains(PermissionScope::Descendants) && in_array((int) $assignment->unit_id, $path, true))) {
                $result[] = (int) $unit->id;
            }
        }

        return $result;
    }

    public function isActiveUnit(OrganizationalUnit $unit): bool
    {
        if (! $unit->university?->active) {
            return false;
        }

        $universityId = (int) $unit->university_id;
        $units = OrganizationalUnit::query()->where('university_id', $universityId)->get()->keyBy('id');
        $parents = $this->effectiveParents($universityId, CarbonImmutable::now('UTC'));

        return $this->path($unit, $units, $parents, true) !== null;
    }

    private function activeUser(int $id): bool
    {
        return $id > 0 && User::query()->whereKey($id)->where('active', true)->exists();
    }

    private function validAssignment(UserRoleAssignment $assignment, CarbonImmutable $at): bool
    {
        $visited = [];
        $current = $assignment;
        $role = $assignment->role;
        $unit = $assignment->unit;

        if (! $role || ! $unit || ! $unit->university?->active || ! $role->code->accepts($unit->unit_type)) {
            return false;
        }

        if ($role->code === RoleCode::SuperAdmin && $assignment->delegated_from_id !== null) {
            return false;
        }

        $universityId = (int) $unit->university_id;
        $units = OrganizationalUnit::query()->where('university_id', $universityId)->get()->keyBy('id');
        $parents = $this->effectiveParents($universityId, $at);

        if ($this->path($unit, $units, $parents, true) === null) {
            return false;
        }

        // A delegation can never outlive or broaden its originating mandate.
        // Reject malformed or cyclic chains, even if inserted outside services.
        while ($current) {
            if (isset($visited[$current->id])
                || count($visited) >= 32
                || $current->role_id !== $assignment->role_id
                || $current->unit_id !== $assignment->unit_id
                || ! $this->activeUser((int) $current->user_id)
                || $current->revoked_at !== null
                || $current->valid_from->greaterThan($at)
                || ($current->valid_to && $at->greaterThanOrEqualTo($current->valid_to))) {
                return false;
            }

            $visited[$current->id] = true;

            if ($current->delegated_from_id === null) {
                return true;
            }

            if (! $current->valid_to) {
                return false;
            }

            $source = UserRoleAssignment::query()->find($current->delegated_from_id);

            if (! $source
                || $source->user_id === $current->user_id
                || $current->valid_from->lessThan($source->valid_from)
                || ($source->valid_to && $current->valid_to->greaterThan($source->valid_to))) {
                return false;
            }

            $current = $source;
        }

        return false;
    }

    private function effectiveParents(int $universityId, CarbonImmutable $at): Collection
    {
        $instant = $at->format('Y-m-d H:i:s.u');

        return UnitHierarchyHistory::query()
            ->where('university_id', $universityId)
            ->where('valid_from', '<=', $instant)
            ->where(fn ($query) => $query->whereNull('valid_to')->orWhere('valid_to', '>', $instant))
            ->get()
            ->groupBy('unit_id');
    }

    /**
     * An invalid, missing or overlapping hierarchy is denied rather than
     * arbitrarily choosing a parent. Unit type gives a strict depth bound.
     *
     * @return list<int>|null
     */
    private function path(OrganizationalUnit $unit, Collection $units, Collection $parents, bool $requireActive): ?array
    {
        $path = [];
        $current = $units->get($unit->id);

        while ($current) {
            if (in_array((int) $current->id, $path, true) || count($path) >= 3 || ($requireActive && ! $current->active)) {
                return null;
            }

            $path[] = (int) $current->id;
            $links = $parents->get($current->id, collect());
            $parentType = $current->unit_type->parentType();

            if ($current->unit_type === UnitType::University) {
                return $links->isEmpty() ? $path : null;
            }

            if ($links->count() !== 1) {
                return null;
            }

            $parent = $units->get($links->first()->parent_unit_id);

            if (! $parent || $parent->unit_type !== $parentType) {
                return null;
            }

            $current = $parent;
        }

        return null;
    }
}
