<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE authorization_requests DROP CHECK ck_65_m2c_request_scope');
        DB::statement(<<<'SQL'
            ALTER TABLE authorization_requests
              ADD COLUMN realization_action ENUM('CANCEL','REACTIVATE','CORRECT') NULL,
              ADD COLUMN realization_program_version_id BIGINT UNSIGNED NULL,
              ADD COLUMN realization_source_sequence INT UNSIGNED NULL,
              ADD COLUMN realization_payload JSON NULL,
              ADD COLUMN realization_request_assignment_id BIGINT UNSIGNED NULL,
              ADD CONSTRAINT fk_65_m3a2_program_version FOREIGN KEY (work_program_id, realization_program_version_id)
                REFERENCES work_program_versions (work_program_id, id),
              ADD CONSTRAINT fk_65_m3a2_request_assignment FOREIGN KEY (realization_request_assignment_id) REFERENCES user_role_assignments (id),
              ADD COLUMN pending_realization_slot BIGINT UNSIGNED GENERATED ALWAYS AS
                (CASE WHEN request_type IN ('CANCEL_PROGRAM','CORRECT_REALIZATION') AND status = 'PENDING' THEN work_program_id ELSE NULL END) STORED,
              ADD UNIQUE KEY uq_65_m3a2_pending_realization (pending_realization_slot),
              ADD CONSTRAINT ck_65_m3a2_request_scope CHECK (
                (
                  (
                    ((request_type = 'REOPEN_PERIOD' AND document_version_id IS NULL)
                      OR (request_type = 'ADDENDUM' AND document_version_id IS NOT NULL))
                    AND work_program_id IS NULL AND realization_action IS NULL
                    AND realization_program_version_id IS NULL AND realization_source_sequence IS NULL
                    AND realization_payload IS NULL AND realization_request_assignment_id IS NULL
                  )
                  OR (
                    ((request_type = 'CANCEL_PROGRAM' AND realization_action IN ('CANCEL','REACTIVATE'))
                      OR (request_type = 'CORRECT_REALIZATION' AND realization_action = 'CORRECT'))
                    AND realization_action IS NOT NULL
                    AND document_version_id IS NOT NULL AND work_program_id IS NOT NULL
                    AND realization_program_version_id IS NOT NULL AND realization_source_sequence IS NOT NULL
                    AND realization_payload IS NOT NULL AND realization_request_assignment_id IS NOT NULL
                  )
                )
                AND performance_result_id IS NULL AND evidence_version_id IS NULL
                AND indicator_assignment_id IS NULL AND follow_up_id IS NULL AND source_unit_period_id IS NULL
              )
            SQL);
        DB::statement('ALTER TABLE program_realizations DROP CHECK ck_39_m3a_pilot');
        DB::statement(<<<'SQL'
            ALTER TABLE program_realizations
              ADD COLUMN authorization_request_id BIGINT UNSIGNED NULL,
              ADD CONSTRAINT fk_39_m3a2_authorization FOREIGN KEY (authorization_request_id) REFERENCES authorization_requests (id),
              ADD UNIQUE KEY uq_39_m3a2_authorization (authorization_request_id),
              ADD CONSTRAINT ck_39_m3a2_pilot CHECK (
                official = TRUE AND status IN ('NOT_STARTED','IN_PROGRESS','POSTPONED','CANCELLED') AND actual_date IS NOT NULL
                AND (status NOT IN ('NOT_STARTED','CANCELLED') OR (authorization_request_id IS NOT NULL AND reason IS NOT NULL))
                AND (status <> 'POSTPONED' OR (resume_on IS NOT NULL AND follow_up IS NOT NULL AND reason IS NOT NULL))
              )
            SQL);
    }

    public function down(): void
    {
        if (DB::table('authorization_requests')->whereIn('request_type', ['CANCEL_PROGRAM', 'CORRECT_REALIZATION'])->exists()
            || DB::table('program_realizations')->whereNotNull('authorization_request_id')->exists()) {
            throw new RuntimeException('Authorized realization history exists; preserve it through an archival migration.');
        }

        DB::statement('ALTER TABLE program_realizations DROP CHECK ck_39_m3a2_pilot, DROP FOREIGN KEY fk_39_m3a2_authorization, DROP INDEX uq_39_m3a2_authorization, DROP COLUMN authorization_request_id');
        DB::statement(<<<'SQL'
            ALTER TABLE program_realizations ADD CONSTRAINT ck_39_m3a_pilot CHECK (
                official = TRUE AND status IN ('IN_PROGRESS', 'POSTPONED') AND actual_date IS NOT NULL
                AND (status <> 'POSTPONED' OR (resume_on IS NOT NULL AND follow_up IS NOT NULL AND reason IS NOT NULL))
            )
            SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE authorization_requests
              DROP CHECK ck_65_m3a2_request_scope,
              DROP FOREIGN KEY fk_65_m3a2_program_version,
              DROP FOREIGN KEY fk_65_m3a2_request_assignment,
              DROP INDEX uq_65_m3a2_pending_realization,
              DROP COLUMN pending_realization_slot,
              DROP COLUMN realization_action,
              DROP COLUMN realization_program_version_id,
              DROP COLUMN realization_source_sequence,
              DROP COLUMN realization_payload,
              DROP COLUMN realization_request_assignment_id
            SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE authorization_requests ADD CONSTRAINT ck_65_m2c_request_scope CHECK (
                ((request_type = 'REOPEN_PERIOD' AND document_version_id IS NULL)
                  OR (request_type = 'ADDENDUM' AND document_version_id IS NOT NULL))
                AND work_program_id IS NULL AND performance_result_id IS NULL
                AND evidence_version_id IS NULL AND indicator_assignment_id IS NULL
                AND follow_up_id IS NULL AND source_unit_period_id IS NULL
            )
            SQL);
    }
};
