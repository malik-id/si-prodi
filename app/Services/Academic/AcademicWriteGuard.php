<?php

namespace App\Services\Academic;

use App\Models\UnitPeriod;
use App\Models\User;
use App\Services\Periods\PeriodWriteGuard;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AcademicWriteGuard
{
    public function __construct(private PeriodWriteGuard $periods) {}

    public function run(User $actor, int $context, int $unitPeriodId, string $permission, Closure $operation): mixed
    {
        return $this->periods->withinOpenPeriod($actor, $context, $unitPeriodId, $permission, function (UnitPeriod $unitPeriod) use ($operation): mixed {
            // A proposal draft does not freeze academic facts. Until M4
            // integrates a scoped LPJ freeze/revision policy, any LPJ identity
            // anywhere in the installation blocks academic writes conservatively.
            if (Schema::hasTable('documents') && DB::table('documents')->where('document_type', 'LPJ')->exists()) {
                throw ValidationException::withMessages(['academic' => 'Guard pembekuan LPJ belum terintegrasi; perubahan data akademik diblokir.']);
            }

            return $operation($unitPeriod);
        });
    }
}
