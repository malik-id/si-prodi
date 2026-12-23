<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Baseline MySQL DDL. Authorization requests are limited to
        // REOPEN_PERIOD until the other target tables are implemented.
        DB::statement(<<<'SQL'
            CREATE TABLE `academic_periods` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `university_id` BIGINT UNSIGNED NOT NULL,
              `start_year` SMALLINT UNSIGNED NOT NULL,
              `semester` ENUM('ODD','EVEN') NOT NULL,
              `start_date` DATE NOT NULL,
              `end_date` DATE NOT NULL,
              `proposal_due_at` DATETIME(6) NULL,
              `report_due_at` DATETIME(6) NULL,
              `status` ENUM('DRAFT','OPEN','CLOSED') NOT NULL DEFAULT 'DRAFT',
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_11_1` (`university_id`, `start_year`, `semester`),
              UNIQUE KEY `uq_11_2` (`university_id`, `id`),
              CONSTRAINT `fk_11_1` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`),
              CONSTRAINT `ck_11_1` CHECK (`end_date` >= `start_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `unit_periods` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `university_id` BIGINT UNSIGNED NOT NULL,
              `unit_id` BIGINT UNSIGNED NOT NULL,
              `academic_period_id` BIGINT UNSIGNED NOT NULL,
              `parent_unit_period_id` BIGINT UNSIGNED NULL,
              `requires_proposal` BOOLEAN NOT NULL DEFAULT TRUE,
              `requires_report` BOOLEAN NOT NULL DEFAULT TRUE,
              `status` ENUM('DRAFT','OPEN','CLOSED') NOT NULL DEFAULT 'DRAFT',
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_12_1` (`unit_id`, `academic_period_id`),
              UNIQUE KEY `uq_12_2` (`academic_period_id`, `id`),
              UNIQUE KEY `uq_12_3` (`unit_id`, `id`),
              UNIQUE KEY `uq_12_4` (`unit_id`, `academic_period_id`, `id`),
              CONSTRAINT `fk_12_1` FOREIGN KEY (`university_id`, `unit_id`) REFERENCES `organizational_units` (`university_id`, `id`),
              CONSTRAINT `fk_12_2` FOREIGN KEY (`university_id`, `academic_period_id`) REFERENCES `academic_periods` (`university_id`, `id`),
              CONSTRAINT `fk_12_3` FOREIGN KEY (`academic_period_id`, `parent_unit_period_id`) REFERENCES `unit_periods` (`academic_period_id`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `authorization_requests` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `unit_period_id` BIGINT UNSIGNED NOT NULL,
              `request_type` ENUM('REOPEN_PERIOD','REVISE_FINAL','ADDENDUM','CANCEL_PROGRAM','CORRECT_REALIZATION','EVIDENCE_EXCEPTION','KPI_CORRECTION','SOURCE_EXCEPTION','REPORT_EXCEPTION','TARGET_CHANGE') NOT NULL,
              `document_version_id` BIGINT UNSIGNED NULL,
              `work_program_id` BIGINT UNSIGNED NULL,
              `performance_result_id` BIGINT UNSIGNED NULL,
              `evidence_version_id` BIGINT UNSIGNED NULL,
              `indicator_assignment_id` BIGINT UNSIGNED NULL,
              `follow_up_id` BIGINT UNSIGNED NULL,
              `source_unit_period_id` BIGINT UNSIGNED NULL,
              `requested_by` BIGINT UNSIGNED NOT NULL,
              `reason` TEXT NOT NULL,
              `status` ENUM('PENDING','APPROVED','REJECTED','CONSUMED') NOT NULL,
              `decided_assignment_id` BIGINT UNSIGNED NULL,
              `decision_note` TEXT NULL,
              `decided_at` DATETIME(6) NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              KEY `ix_65_1` (`unit_period_id`, `request_type`, `status`),
              CONSTRAINT `fk_65_1` FOREIGN KEY (`unit_period_id`) REFERENCES `unit_periods` (`id`),
              CONSTRAINT `fk_65_8` FOREIGN KEY (`source_unit_period_id`) REFERENCES `unit_periods` (`id`),
              CONSTRAINT `fk_65_9` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
              CONSTRAINT `fk_65_10` FOREIGN KEY (`decided_assignment_id`) REFERENCES `user_role_assignments` (`id`),
              CONSTRAINT `ck_65_m1c_reopen_only` CHECK (`request_type` = 'REOPEN_PERIOD' AND `document_version_id` IS NULL AND `work_program_id` IS NULL AND `performance_result_id` IS NULL AND `evidence_version_id` IS NULL AND `indicator_assignment_id` IS NULL AND `follow_up_id` IS NULL AND `source_unit_period_id` IS NULL)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement('ALTER TABLE audit_logs ADD CONSTRAINT fk_70_2 FOREIGN KEY (unit_period_id) REFERENCES unit_periods (id)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE audit_logs DROP FOREIGN KEY fk_70_2');

        Schema::dropIfExists('authorization_requests');
        Schema::dropIfExists('unit_periods');
        Schema::dropIfExists('academic_periods');
    }
};
