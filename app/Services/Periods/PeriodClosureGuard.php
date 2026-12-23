<?php

namespace App\Services\Periods;

use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PeriodClosureGuard
{
    public function assertEmptyPilotReviewed(bool $reviewed): void
    {
        // Do not silently treat missing document readiness checks as success.
        // M2/M3/M4 must replace this empty-pilot guard with real completeness,
        // pending review, exception and cross-unit contribution checks.
        foreach (['documents', 'document_versions', 'student_semester_records', 'lecturer_assignments', 'academic_records', 'work_programs', 'program_realizations', 'follow_up_actions', 'performance_results', 'report_artifacts'] as $table) {
            if (Schema::hasTable($table)) {
                throw ValidationException::withMessages(['period' => 'Pemeriksaan kelengkapan dokumen bisnis belum tersedia; penutupan diblokir.']);
            }
        }

        if (! $reviewed) {
            throw ValidationException::withMessages(['reviewed' => 'Konfirmasi pemeriksaan periode pilot kosong wajib diisi.']);
        }
    }
}
