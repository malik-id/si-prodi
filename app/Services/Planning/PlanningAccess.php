<?php

namespace App\Services\Planning;

use App\Enums\PeriodStatus;
use App\Enums\RoleCode;
use App\Enums\UnitType;
use App\Models\UnitPeriod;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\Access\AccessResolver;
use App\Services\Periods\PeriodAccess;
use Illuminate\Support\Collection;

class PlanningAccess
{
    public function __construct(private PeriodAccess $periods, private AccessResolver $resolver) {}

    /** Pilot shared activities have a faculty owner and its own child programs. */
    public function participants(User $actor, int $context, UnitPeriod $owner): Collection
    {
        if ($owner->unit->unit_type !== UnitType::Faculty) {
            return collect();
        }

        return $this->periods->units($actor, $context, $owner->academicPeriod, 'plan.read')
            ->filter(fn (UnitPeriod $unit) => $unit->parent_unit_period_id === $owner->id
                && $unit->unit->unit_type === UnitType::StudyProgram
                && $unit->status === PeriodStatus::Open
                && $unit->requires_proposal)->values();
    }

    /**
     * Only active PIC mandates at the owner or eligible participant unit.
     * Return identifiers and names, never credentials or email.
     */
    public function pics(User $actor, int $context, UnitPeriod $owner): Collection
    {
        $units = collect([$owner])->concat($this->participants($actor, $context, $owner))->keyBy('unit_id');

        return UserRoleAssignment::query()->whereIn('unit_id', $units->keys())
            ->whereHas('role', fn ($query) => $query->where('code', RoleCode::Pic->value))
            ->with('user')->orderBy('id')->get()
            ->filter(fn (UserRoleAssignment $assignment) => $assignment->user && $this->resolver->resolve($assignment->user, $assignment->id) !== null)
            ->map(fn (UserRoleAssignment $assignment) => [
                'user_id' => $assignment->user_id,
                'name' => $assignment->user->name,
                'unit_period_id' => $units->get($assignment->unit_id)->id,
                'unit_name' => $units->get($assignment->unit_id)->unit->name,
            ])->unique(fn (array $item) => $item['user_id'].':'.$item['unit_period_id'])->values();
    }
}
