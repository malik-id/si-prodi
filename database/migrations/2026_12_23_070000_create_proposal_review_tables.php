<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE `workflow_definitions` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `unit_id` BIGINT UNSIGNED NOT NULL,
              `document_type` ENUM('PROPOSAL','LPJ') NOT NULL,
              `version_no` INT UNSIGNED NOT NULL,
              `active` BOOLEAN NOT NULL DEFAULT FALSE,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_61_1` (`unit_id`, `document_type`, `version_no`),
              CONSTRAINT `fk_61_1` FOREIGN KEY (`unit_id`) REFERENCES `organizational_units` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `workflow_steps` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `workflow_definition_id` BIGINT UNSIGNED NOT NULL,
              `step_no` INT UNSIGNED NOT NULL,
              `role_id` BIGINT UNSIGNED NOT NULL,
              `unit_relation` ENUM('SELF','PARENT','UNIVERSITY','EXPLICIT') NOT NULL,
              `explicit_unit_id` BIGINT UNSIGNED NULL,
              `separate_requester` BOOLEAN NOT NULL DEFAULT TRUE,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_62_1` (`workflow_definition_id`, `step_no`),
              CONSTRAINT `fk_62_1` FOREIGN KEY (`workflow_definition_id`) REFERENCES `workflow_definitions` (`id`),
              CONSTRAINT `fk_62_2` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
              CONSTRAINT `fk_62_3` FOREIGN KEY (`explicit_unit_id`) REFERENCES `organizational_units` (`id`),
              CONSTRAINT `ck_62_1` CHECK (`step_no` > 0),
              CONSTRAINT `ck_62_2` CHECK (`unit_relation` <> 'EXPLICIT' OR `explicit_unit_id` IS NOT NULL)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `document_review_steps` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `document_version_id` BIGINT UNSIGNED NOT NULL,
              `workflow_step_id` BIGINT UNSIGNED NOT NULL,
              `step_no` INT UNSIGNED NOT NULL,
              `role_id` BIGINT UNSIGNED NOT NULL,
              `reviewer_unit_id` BIGINT UNSIGNED NOT NULL,
              `separate_requester` BOOLEAN NOT NULL,
              `status` ENUM('PENDING','ACTIVE','PASSED','STOPPED') NOT NULL DEFAULT 'PENDING',
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              `active_slot` TINYINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN `status`='ACTIVE' THEN 1 ELSE NULL END) STORED,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_63_1` (`document_version_id`, `step_no`),
              UNIQUE KEY `uq_63_2` (`document_version_id`, `id`),
              UNIQUE KEY `uq_63_3` (`document_version_id`, `active_slot`),
              CONSTRAINT `fk_63_1` FOREIGN KEY (`document_version_id`) REFERENCES `document_versions` (`id`),
              CONSTRAINT `fk_63_2` FOREIGN KEY (`workflow_step_id`) REFERENCES `workflow_steps` (`id`),
              CONSTRAINT `fk_63_3` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
              CONSTRAINT `fk_63_4` FOREIGN KEY (`reviewer_unit_id`) REFERENCES `organizational_units` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `document_events` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `document_version_id` BIGINT UNSIGNED NOT NULL,
              `review_step_id` BIGINT UNSIGNED NULL,
              `actor_assignment_id` BIGINT UNSIGNED NULL,
              `event_type` VARCHAR(191) NOT NULL,
              `from_status` VARCHAR(191) NULL,
              `to_status` VARCHAR(191) NULL,
              `note` TEXT NULL,
              `idempotency_key` VARCHAR(191) NOT NULL,
              `occurred_at` DATETIME(6) NOT NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_64_1` (`idempotency_key`),
              KEY `ix_64_1` (`document_version_id`, `occurred_at`),
              CONSTRAINT `fk_64_1` FOREIGN KEY (`document_version_id`) REFERENCES `document_versions` (`id`),
              CONSTRAINT `fk_64_2` FOREIGN KEY (`document_version_id`, `review_step_id`) REFERENCES `document_review_steps` (`document_version_id`, `id`),
              CONSTRAINT `fk_64_3` FOREIGN KEY (`actor_assignment_id`) REFERENCES `user_role_assignments` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `document_snapshots` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `document_version_id` BIGINT UNSIGNED NOT NULL,
              `baseline_version_id` BIGINT UNSIGNED NULL,
              `plan_version_id` BIGINT UNSIGNED NULL,
              `cutoff_at` DATETIME(6) NOT NULL,
              `schema_version` INT UNSIGNED NOT NULL DEFAULT 1,
              `payload` JSON NOT NULL,
              `sha256` CHAR(64) NOT NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_66_1` (`document_version_id`),
              CONSTRAINT `fk_66_1` FOREIGN KEY (`document_version_id`) REFERENCES `document_versions` (`id`),
              CONSTRAINT `fk_66_2` FOREIGN KEY (`baseline_version_id`) REFERENCES `document_versions` (`id`),
              CONSTRAINT `fk_66_3` FOREIGN KEY (`plan_version_id`) REFERENCES `document_versions` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `notifications` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `recipient_user_id` BIGINT UNSIGNED NOT NULL,
              `unit_period_id` BIGINT UNSIGNED NULL,
              `event_key` VARCHAR(191) NOT NULL,
              `type` VARCHAR(191) NOT NULL,
              `payload` JSON NOT NULL,
              `read_at` DATETIME(6) NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_71_1` (`recipient_user_id`, `event_key`),
              KEY `ix_71_1` (`recipient_user_id`, `read_at`, `created_at`),
              CONSTRAINT `fk_71_1` FOREIGN KEY (`recipient_user_id`) REFERENCES `users` (`id`),
              CONSTRAINT `fk_71_2` FOREIGN KEY (`unit_period_id`) REFERENCES `unit_periods` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `outbox_events` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `event_key` VARCHAR(191) NOT NULL,
              `event_type` VARCHAR(191) NOT NULL,
              `payload` JSON NOT NULL,
              `status` ENUM('PENDING','PROCESSING','DONE','FAILED') NOT NULL,
              `available_at` DATETIME(6) NOT NULL,
              `attempts` INT UNSIGNED NOT NULL DEFAULT 0,
              `processed_at` DATETIME(6) NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_72_1` (`event_key`),
              KEY `ix_72_1` (`status`, `available_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `report_artifacts` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `snapshot_id` BIGINT UNSIGNED NOT NULL,
              `format` ENUM('DOCX','PDF') NOT NULL,
              `purpose` ENUM('PREVIEW','FINAL') NOT NULL,
              `status` ENUM('PENDING','RUNNING','FAILED','READY') NOT NULL,
              `storage_key` VARCHAR(191) NULL,
              `sha256` CHAR(64) NULL,
              `size_bytes` BIGINT UNSIGNED NULL,
              `attempts` INT UNSIGNED NOT NULL DEFAULT 0,
              `last_error` TEXT NULL,
              `ready_at` DATETIME(6) NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_69_1` (`snapshot_id`, `format`, `purpose`),
              UNIQUE KEY `uq_69_2` (`storage_key`),
              CONSTRAINT `fk_69_1` FOREIGN KEY (`snapshot_id`) REFERENCES `document_snapshots` (`id`),
              CONSTRAINT `ck_69_1` CHECK (`status` <> 'READY' OR (`storage_key` IS NOT NULL AND `sha256` IS NOT NULL AND `ready_at` IS NOT NULL))
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('report_artifacts');
        Schema::dropIfExists('outbox_events');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('document_snapshots');
        Schema::dropIfExists('document_events');
        Schema::dropIfExists('document_review_steps');
        Schema::dropIfExists('workflow_steps');
        Schema::dropIfExists('workflow_definitions');
    }
};
