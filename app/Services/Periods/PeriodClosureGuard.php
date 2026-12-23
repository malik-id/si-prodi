<?php

namespace App\Services\Periods;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PeriodClosureGuard
{
    public function assertEmptyPilotReviewed(bool $reviewed, array $unitPeriodIds = []): void
    {
        // Do not silently treat missing document readiness checks as success.
        // M2/M3/M4 must replace this empty-pilot guard with real completeness,
        // pending review, exception and cross-unit contribution checks.
        foreach (['academic_records', 'program_realizations', 'follow_up_actions', 'performance_results', 'report_artifacts'] as $table) {
            if (Schema::hasTable($table)) {
                throw ValidationException::withMessages(['period' => 'Pemeriksaan kelengkapan dokumen bisnis belum tersedia; penutupan diblokir.']);
            }
        }

        // Academic tables now exist. Closing a completely empty pilot is
        // still permitted; any academic semester facts or staged import
        // in the selected subtree need a real completeness review first.
        foreach (['documents', 'work_programs', 'student_semester_records', 'lecturer_assignments', 'import_batches'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->whereIn('unit_period_id', $unitPeriodIds)->exists()) {
                throw ValidationException::withMessages(['period' => 'Unit memiliki dokumen, program atau data akademik/impor; pemeriksaan penutupan resmi belum tersedia.']);
            }
        }

        if (! $reviewed) {
            throw ValidationException::withMessages(['reviewed' => 'Konfirmasi pemeriksaan periode pilot kosong wajib diisi.']);
        }
    }
}
