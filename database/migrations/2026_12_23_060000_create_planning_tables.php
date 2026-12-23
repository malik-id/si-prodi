<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // M2a: baseline planning tables and same-document pointer constraints.
        DB::statement(<<<'SQL'
            CREATE TABLE `program_categories` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `unit_id` BIGINT UNSIGNED NOT NULL,
              `code` VARCHAR(191) NOT NULL,
              `version_no` INT UNSIGNED NOT NULL,
              `name` VARCHAR(191) NOT NULL,
              `active` BOOLEAN NOT NULL DEFAULT TRUE,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_26_1` (`unit_id`, `code`, `version_no`),
              CONSTRAINT `fk_26_1` FOREIGN KEY (`unit_id`) REFERENCES `organizational_units` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `report_templates` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `unit_id` BIGINT UNSIGNED NOT NULL,
              `document_type` ENUM('PROPOSAL','LPJ') NOT NULL,
              `code` VARCHAR(191) NOT NULL,
              `name` VARCHAR(191) NOT NULL,
              `active` BOOLEAN NOT NULL DEFAULT TRUE,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_28_1` (`unit_id`, `document_type`, `code`),
              CONSTRAINT `fk_28_1` FOREIGN KEY (`unit_id`) REFERENCES `organizational_units` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `report_template_versions` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `template_id` BIGINT UNSIGNED NOT NULL,
              `version_no` INT UNSIGNED NOT NULL,
              `storage_key` VARCHAR(191) NOT NULL,
              `sha256` CHAR(64) NOT NULL,
              `display_config` JSON NOT NULL,
              `active` BOOLEAN NOT NULL DEFAULT TRUE,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_29_1` (`template_id`, `version_no`),
              CONSTRAINT `fk_29_1` FOREIGN KEY (`template_id`) REFERENCES `report_templates` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `documents` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `unit_period_id` BIGINT UNSIGNED NOT NULL,
              `document_type` ENUM('PROPOSAL','LPJ') NOT NULL,
              `baseline_version_id` BIGINT UNSIGNED NULL,
              `active_version_id` BIGINT UNSIGNED NULL,
              `lock_version` INT UNSIGNED NOT NULL DEFAULT 0,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_30_1` (`unit_period_id`, `document_type`),
              UNIQUE KEY `uq_30_2` (`unit_period_id`, `id`),
              CONSTRAINT `fk_30_1` FOREIGN KEY (`unit_period_id`) REFERENCES `unit_periods` (`id`),
              CONSTRAINT `ck_30_1` CHECK (`document_type`='PROPOSAL' OR `baseline_version_id` IS NULL)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `document_versions` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `document_id` BIGINT UNSIGNED NOT NULL,
              `parent_version_id` BIGINT UNSIGNED NULL,
              `template_version_id` BIGINT UNSIGNED NULL,
              `version_no` INT UNSIGNED NOT NULL,
              `status` ENUM('DRAFT','SUBMITTED','IN_REVIEW','REVISION_REQUIRED','APPROVED','REJECTED','SUPERSEDED') NOT NULL DEFAULT 'DRAFT',
              `version_kind` ENUM('INITIAL','REVISION','ADDENDUM') NOT NULL,
              `reason` TEXT NULL,
              `narrative_json` JSON NOT NULL,
              `cutoff_at` DATETIME(6) NULL,
              `created_by` BIGINT UNSIGNED NOT NULL,
              `submitted_by` BIGINT UNSIGNED NULL,
              `submitted_at` DATETIME(6) NULL,
              `approved_at` DATETIME(6) NULL,
              `lock_version` INT UNSIGNED NOT NULL DEFAULT 0,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              `working_slot` TINYINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN `status` IN ('DRAFT','SUBMITTED','IN_REVIEW') THEN 1 ELSE NULL END) STORED,
              `approved_slot` TINYINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN `status`='APPROVED' THEN 1 ELSE NULL END) STORED,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_31_1` (`document_id`, `version_no`),
              UNIQUE KEY `uq_31_2` (`document_id`, `id`),
              UNIQUE KEY `uq_31_3` (`document_id`, `working_slot`),
              UNIQUE KEY `uq_31_4` (`document_id`, `approved_slot`),
              KEY `ix_31_1` (`status`, `submitted_at`),
              CONSTRAINT `fk_31_1` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`),
              CONSTRAINT `fk_31_2` FOREIGN KEY (`document_id`, `parent_version_id`) REFERENCES `document_versions` (`document_id`, `id`),
              CONSTRAINT `fk_31_3` FOREIGN KEY (`template_version_id`) REFERENCES `report_template_versions` (`id`),
              CONSTRAINT `fk_31_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
              CONSTRAINT `fk_31_5` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`),
              CONSTRAINT `ck_31_1` CHECK (`version_no` > 0)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `work_programs` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `unit_period_id` BIGINT UNSIGNED NOT NULL,
              `proposal_document_id` BIGINT UNSIGNED NOT NULL,
              `code` VARCHAR(191) NOT NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_32_1` (`unit_period_id`, `code`),
              UNIQUE KEY `uq_32_2` (`proposal_document_id`, `id`),
              UNIQUE KEY `uq_32_3` (`unit_period_id`, `id`),
              CONSTRAINT `fk_32_1` FOREIGN KEY (`unit_period_id`, `proposal_document_id`) REFERENCES `documents` (`unit_period_id`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `work_program_versions` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `proposal_document_id` BIGINT UNSIGNED NOT NULL,
              `document_version_id` BIGINT UNSIGNED NOT NULL,
              `work_program_id` BIGINT UNSIGNED NOT NULL,
              `category_id` BIGINT UNSIGNED NOT NULL,
              `title` VARCHAR(191) NOT NULL,
              `background` TEXT NULL,
              `objective` TEXT NOT NULL,
              `priority` ENUM('LOW','MEDIUM','HIGH') NOT NULL,
              `planned_output` TEXT NOT NULL,
              `support_needed` TEXT NULL,
              `disposition` ENUM('INCLUDED','REMOVED') NOT NULL DEFAULT 'INCLUDED',
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_33_1` (`document_version_id`, `work_program_id`),
              UNIQUE KEY `uq_33_2` (`work_program_id`, `id`),
              CONSTRAINT `fk_33_1` FOREIGN KEY (`proposal_document_id`, `document_version_id`) REFERENCES `document_versions` (`document_id`, `id`),
              CONSTRAINT `fk_33_2` FOREIGN KEY (`proposal_document_id`, `work_program_id`) REFERENCES `work_programs` (`proposal_document_id`, `id`),
              CONSTRAINT `fk_33_3` FOREIGN KEY (`category_id`) REFERENCES `program_categories` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `program_schedules` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `program_version_id` BIGINT UNSIGNED NOT NULL,
              `start_date` DATE NOT NULL,
              `end_date` DATE NOT NULL,
              `description` VARCHAR(191) NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              CONSTRAINT `fk_34_1` FOREIGN KEY (`program_version_id`) REFERENCES `work_program_versions` (`id`),
              CONSTRAINT `ck_34_1` CHECK (`end_date` >= `start_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `program_targets` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `program_version_id` BIGINT UNSIGNED NOT NULL,
              `label` VARCHAR(191) NOT NULL,
              `target_value` DECIMAL(18,4) NULL,
              `unit` VARCHAR(191) NULL,
              `target_text` TEXT NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              CONSTRAINT `fk_35_1` FOREIGN KEY (`program_version_id`) REFERENCES `work_program_versions` (`id`),
              CONSTRAINT `ck_35_1` CHECK (`target_value` IS NOT NULL OR `target_text` IS NOT NULL)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `program_participants` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `program_version_id` BIGINT UNSIGNED NOT NULL,
              `participant_unit_period_id` BIGINT UNSIGNED NOT NULL,
              `planned_contribution` TEXT NOT NULL,
              `can_input_contribution` BOOLEAN NOT NULL DEFAULT TRUE,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_36_1` (`program_version_id`, `participant_unit_period_id`),
              CONSTRAINT `fk_36_1` FOREIGN KEY (`program_version_id`) REFERENCES `work_program_versions` (`id`),
              CONSTRAINT `fk_36_2` FOREIGN KEY (`participant_unit_period_id`) REFERENCES `unit_periods` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `program_pic_assignments` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `program_version_id` BIGINT UNSIGNED NOT NULL,
              `user_id` BIGINT UNSIGNED NOT NULL,
              `participant_unit_period_id` BIGINT UNSIGNED NULL,
              `responsibility` VARCHAR(191) NOT NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              `pic_scope_key` BIGINT UNSIGNED GENERATED ALWAYS AS (COALESCE(`participant_unit_period_id`, 0)) STORED,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_37_1` (`program_version_id`, `user_id`, `pic_scope_key`),
              CONSTRAINT `fk_37_1` FOREIGN KEY (`program_version_id`) REFERENCES `work_program_versions` (`id`),
              CONSTRAINT `fk_37_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
              CONSTRAINT `fk_37_3` FOREIGN KEY (`program_version_id`, `participant_unit_period_id`) REFERENCES `program_participants` (`program_version_id`, `participant_unit_period_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement('ALTER TABLE documents ADD CONSTRAINT fk_deferred_1 FOREIGN KEY (id, baseline_version_id) REFERENCES document_versions (document_id, id)');
        DB::statement('ALTER TABLE documents ADD CONSTRAINT fk_deferred_2 FOREIGN KEY (id, active_version_id) REFERENCES document_versions (document_id, id)');
        DB::statement('ALTER TABLE authorization_requests ADD CONSTRAINT fk_65_2 FOREIGN KEY (document_version_id) REFERENCES document_versions (id)');
        DB::statement('ALTER TABLE authorization_requests ADD CONSTRAINT fk_65_3 FOREIGN KEY (work_program_id) REFERENCES work_programs (id)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE authorization_requests DROP FOREIGN KEY fk_65_3');
        DB::statement('ALTER TABLE authorization_requests DROP FOREIGN KEY fk_65_2');
        DB::statement('ALTER TABLE documents DROP FOREIGN KEY fk_deferred_2');
        DB::statement('ALTER TABLE documents DROP FOREIGN KEY fk_deferred_1');

        Schema::dropIfExists('program_pic_assignments');
        Schema::dropIfExists('program_participants');
        Schema::dropIfExists('program_targets');
        Schema::dropIfExists('program_schedules');
        Schema::dropIfExists('work_program_versions');
        Schema::dropIfExists('work_programs');
        Schema::dropIfExists('document_versions');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('report_template_versions');
        Schema::dropIfExists('report_templates');
        Schema::dropIfExists('program_categories');
    }
};
