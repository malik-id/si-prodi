<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Keep other authorization types disabled until their services exist.
        DB::statement('ALTER TABLE authorization_requests DROP CHECK ck_65_m1c_reopen_only');
        DB::statement(<<<'SQL'
            ALTER TABLE authorization_requests
              ADD CONSTRAINT ck_65_m2c_request_scope CHECK (
                ((request_type = 'REOPEN_PERIOD' AND document_version_id IS NULL)
                  OR (request_type = 'ADDENDUM' AND document_version_id IS NOT NULL))
                AND work_program_id IS NULL AND performance_result_id IS NULL
                AND evidence_version_id IS NULL AND indicator_assignment_id IS NULL
                AND follow_up_id IS NULL AND source_unit_period_id IS NULL
              ),
              ADD COLUMN pending_addendum_slot BIGINT UNSIGNED GENERATED ALWAYS AS
                (CASE WHEN request_type = 'ADDENDUM' AND status = 'PENDING' THEN unit_period_id ELSE NULL END) STORED,
              ADD UNIQUE KEY uq_65_m2c_pending_addendum (pending_addendum_slot)
            SQL);
        Schema::table('document_versions', function (Blueprint $table): void {
            $table->foreignId('addendum_request_id')->nullable()->constrained('authorization_requests');
        });
        DB::statement(<<<'SQL'
            ALTER TABLE document_versions ADD CONSTRAINT ck_31_m2c_addendum_request CHECK (
                (version_kind = 'ADDENDUM' AND addendum_request_id IS NOT NULL)
                OR (version_kind <> 'ADDENDUM' AND addendum_request_id IS NULL)
            )
            SQL);
        Schema::table('work_program_versions', function (Blueprint $table): void {
            $table->text('removal_reason')->nullable();
        });
    }

    public function down(): void
    {
        // A populated addendum history must never be lost via routine rollback.
        if (DB::table('authorization_requests')->where('request_type', 'ADDENDUM')->exists()) {
            throw new RuntimeException('Addendum history exists; use an explicit archival migration instead.');
        }

        Schema::table('work_program_versions', function (Blueprint $table): void {
            $table->dropColumn('removal_reason');
        });
        DB::statement('ALTER TABLE document_versions DROP CHECK ck_31_m2c_addendum_request');
        Schema::table('document_versions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('addendum_request_id');
        });
        DB::statement('ALTER TABLE authorization_requests DROP INDEX uq_65_m2c_pending_addendum, DROP COLUMN pending_addendum_slot, DROP CHECK ck_65_m2c_request_scope');
        DB::statement(<<<'SQL'
            ALTER TABLE authorization_requests ADD CONSTRAINT ck_65_m1c_reopen_only CHECK (
                request_type = 'REOPEN_PERIOD' AND document_version_id IS NULL
                AND work_program_id IS NULL AND performance_result_id IS NULL
                AND evidence_version_id IS NULL AND indicator_assignment_id IS NULL
                AND follow_up_id IS NULL AND source_unit_period_id IS NULL
            )
            SQL);
    }
};
