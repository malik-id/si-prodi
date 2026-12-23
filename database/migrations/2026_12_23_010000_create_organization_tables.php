<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL 8.4: fixed DDL from the design baseline preserves composite FKs,
        // generated slots, DATETIME(6), and named CHECK constraints.
        DB::statement(<<<'SQL'
            CREATE TABLE `universities` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `code` VARCHAR(191) NOT NULL,
              `name` VARCHAR(191) NOT NULL,
              `active` BOOLEAN NOT NULL DEFAULT TRUE,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_1_1` (`code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `organizational_units` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `university_id` BIGINT UNSIGNED NOT NULL,
              `code` VARCHAR(191) NOT NULL,
              `name` VARCHAR(191) NOT NULL,
              `unit_type` ENUM('UNIVERSITY','FACULTY','STUDY_PROGRAM') NOT NULL,
              `active` BOOLEAN NOT NULL DEFAULT TRUE,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              `root_slot` TINYINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN `unit_type`='UNIVERSITY' THEN 1 ELSE NULL END) STORED,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_2_1` (`university_id`, `code`),
              UNIQUE KEY `uq_2_2` (`university_id`, `id`),
              UNIQUE KEY `uq_2_3` (`university_id`, `root_slot`),
              CONSTRAINT `fk_2_1` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `unit_hierarchy_history` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `university_id` BIGINT UNSIGNED NOT NULL,
              `unit_id` BIGINT UNSIGNED NOT NULL,
              `parent_unit_id` BIGINT UNSIGNED NOT NULL,
              `valid_from` DATETIME(6) NOT NULL,
              `valid_to` DATETIME(6) NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              `open_slot` TINYINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN `valid_to` IS NULL THEN 1 ELSE NULL END) STORED,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_3_1` (`unit_id`, `valid_from`),
              UNIQUE KEY `uq_3_2` (`unit_id`, `open_slot`),
              CONSTRAINT `fk_3_1` FOREIGN KEY (`university_id`, `unit_id`) REFERENCES `organizational_units` (`university_id`, `id`),
              CONSTRAINT `fk_3_2` FOREIGN KEY (`university_id`, `parent_unit_id`) REFERENCES `organizational_units` (`university_id`, `id`),
              CONSTRAINT `ck_3_1` CHECK (`unit_id` <> `parent_unit_id`),
              CONSTRAINT `ck_3_2` CHECK (`valid_to` IS NULL OR `valid_to` > `valid_from`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `unit_profile_versions` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `unit_id` BIGINT UNSIGNED NOT NULL,
              `version_no` INT UNSIGNED NOT NULL,
              `valid_from` DATETIME(6) NOT NULL,
              `valid_to` DATETIME(6) NULL,
              `profile_json` JSON NOT NULL,
              `logo_storage_key` VARCHAR(191) NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              `open_slot` TINYINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN `valid_to` IS NULL THEN 1 ELSE NULL END) STORED,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_4_1` (`unit_id`, `version_no`),
              UNIQUE KEY `uq_4_2` (`unit_id`, `open_slot`),
              CONSTRAINT `fk_4_1` FOREIGN KEY (`unit_id`) REFERENCES `organizational_units` (`id`),
              CONSTRAINT `ck_4_1` CHECK (`version_no` > 0),
              CONSTRAINT `ck_4_2` CHECK (`valid_to` IS NULL OR `valid_to` > `valid_from`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `unit_officials` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `unit_id` BIGINT UNSIGNED NOT NULL,
              `user_id` BIGINT UNSIGNED NULL,
              `position_code` VARCHAR(191) NOT NULL,
              `display_name` VARCHAR(191) NOT NULL,
              `identifier` VARCHAR(191) NULL,
              `valid_from` DATETIME(6) NOT NULL,
              `valid_to` DATETIME(6) NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              `open_slot` TINYINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN `valid_to` IS NULL THEN 1 ELSE NULL END) STORED,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_10_1` (`unit_id`, `position_code`, `valid_from`),
              UNIQUE KEY `uq_10_2` (`unit_id`, `position_code`, `open_slot`),
              CONSTRAINT `fk_10_1` FOREIGN KEY (`unit_id`) REFERENCES `organizational_units` (`id`),
              CONSTRAINT `fk_10_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
              CONSTRAINT `ck_10_1` CHECK (`valid_to` IS NULL OR `valid_to` > `valid_from`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_officials');
        Schema::dropIfExists('unit_profile_versions');
        Schema::dropIfExists('unit_hierarchy_history');
        Schema::dropIfExists('organizational_units');
        Schema::dropIfExists('universities');
    }
};
