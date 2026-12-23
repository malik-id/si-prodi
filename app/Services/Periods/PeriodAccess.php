<?php

namespace App\Services\Periods;

use App\Enums\UnitType;
use App\Models\AcademicPeriod;
use App\Models\UnitPeriod;
use App\Models\User;
use App\Services\Access\AccessResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;

class PeriodAccess
{
    public function __construct(private AccessResolver $access) {}

    /**
     * Intersection of current mandates and the frozen period hierarchy.
     * A program moved to a new faculty does not expose old periods to that
     * faculty, and the former faculty no longer has current mandate scope.
     */
    public function units(User $actor, int $context, AcademicPeriod $period, string $permission = 'period.read'): Collection
    {
        $assignment = $this->access->resolve($actor, $context);

        if (! $assignment || $assignment->unit->university_id !== $period->university_id) {
            return collect();
        }

        $currentIds = $this->access->unitIds($actor, $context, $permission);
        $snapshot = $period->unitPeriods()->with('unit')->get()->keyBy('id');

        return $snapshot->filter(function (UnitPeriod $candidate) use ($snapshot, $currentIds, $assignment, $period): bool {
            if (! in_array((int) $candidate->unit_id, $currentIds, true)) {
                return false;
            }

            $path = $this->path($candidate, $snapshot, $period);

            return $path !== null && in_array((int) $assignment->unit_id, $path->pluck('unit_id')->map(fn ($id) => (int) $id)->all(), true);
        })->values();
    }

    public function requireUnit(User $actor, int $context, AcademicPeriod $period, int $unitPeriodId, string $permission): UnitPeriod
    {
        $unitPeriod = $this->units($actor, $context, $period, $permission)->firstWhere('id', $unitPeriodId);

        if (! $unitPeriod) {
            throw new AuthorizationException;
        }

        return $unitPeriod;
    }

    public function canManageUniversity(User $actor, int $context, int $universityId, string $permission): bool
    {
        $assignment = $this->access->resolve($actor, $context);

        return $assignment !== null
            && $assignment->unit->university_id === $universityId
            && $assignment->unit->unit_type === UnitType::University
            && $this->access->allows($actor, $context, $permission, $assignment->unit_id);
    }

    /**
     * @return Collection<int, UnitPeriod>|null ordered target to root
     */
    public function path(UnitPeriod $target, Collection $snapshot, AcademicPeriod $period): ?Collection
    {
        $chain = collect();
        $current = $target;

        while ($current) {
            if ($chain->count() >= 3
                || $chain->contains('id', $current->id)
                || $current->academic_period_id !== $period->id
                || $current->university_id !== $period->university_id
                || ! $current->unit
                || $current->unit->university_id !== $period->university_id) {
                return null;
            }

            $chain->push($current);

            if ($current->unit->unit_type === UnitType::University) {
                return $current->parent_unit_period_id === null ? $chain : null;
            }

            $parent = $snapshot->get($current->parent_unit_period_id);

            if (! $parent || ! $parent->unit || $parent->unit->unit_type !== $current->unit->unit_type->parentType()) {
                return null;
            }

            $current = $parent;
        }

        return null;
    }
}
