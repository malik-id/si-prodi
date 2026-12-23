<?php

namespace App\Services\Academic;

use App\Models\UnitPeriod;
use App\Models\User;
use App\Services\Periods\PeriodWriteGuard;
use Closure;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AcademicWriteGuard
{
    public function __construct(private PeriodWriteGuard $periods) {}

    public function run(User $actor, int $context, int $unitPeriodId, string $permission, Closure $operation): mixed
    {
        return $this->periods->withinOpenPeriod($actor, $context, $unitPeriodId, $permission, function (UnitPeriod $unitPeriod) use ($operation): mixed {
            // Until document freeze and revision checks are integrated, do not
            // permit a newly introduced business document schema to bypass them.
            if (Schema::hasTable('documents')) {
                throw ValidationException::withMessages(['academic' => 'Guard pembekuan LPJ belum terintegrasi; perubahan data akademik diblokir.']);
            }

            return $operation($unitPeriod);
        });
    }
}
