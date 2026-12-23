<?php

namespace App\Services\Periods;

use App\Enums\PeriodStatus;
use App\Models\AcademicPeriod;
use App\Models\UnitPeriod;
use App\Models\University;
use App\Models\User;
use App\Services\Access\AccessResolver;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriodWriteGuard
{
    public function __construct(private PeriodAccess $access, private AccessResolver $resolver) {}

    /**
     * Future business services must call this inside their application action
     * and enforce their own version/snapshot/assignment/workflow guards in the
     * callback. This is not an authorization for modifying final documents.
     */
    public function withinOpenPeriod(User $actor, int $context, int $unitPeriodId, string $permission, Closure $operation): mixed
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new AuthorizationException;
        }

        $hint = UnitPeriod::query()->find($unitPeriodId);

        if (! $hint) {
            throw new AuthorizationException;
        }

        $calendar = AcademicPeriod::query()->findOrFail($hint->academic_period_id);
        $this->access->requireUnit($actor, $context, $calendar, $hint->id, $permission);

        return DB::transaction(function () use ($actor, $context, $hint, $permission, $operation): mixed {
            University::query()->lockForUpdate()->findOrFail($hint->university_id);
            User::query()->lockForUpdate()->findOrFail($actor->id);
            $period = AcademicPeriod::query()->lockForUpdate()->findOrFail($hint->academic_period_id);
            $this->access->requireUnit($actor, $context, $period, $hint->id, $permission);
            $snapshot = $period->unitPeriods()->with('unit')->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $unitPeriod = $snapshot->get($hint->id);
            $chain = $unitPeriod ? $this->access->path($unitPeriod, $snapshot, $period) : null;

            if ($period->status !== PeriodStatus::Open || ! $chain || ! $this->resolver->isActiveUnit($unitPeriod->unit) || $chain->contains(fn (UnitPeriod $unit) => $unit->status !== PeriodStatus::Open)) {
                throw ValidationException::withMessages(['period' => 'Periode atau unit induk belum terbuka atau sudah ditutup.']);
            }

            return $operation($unitPeriod);
        }, 3);
    }
}
