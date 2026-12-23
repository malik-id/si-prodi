<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fixed MySQL DDL from baseline. Audit period FK is deferred to M1c
        // because unit_periods does not exist yet; M1b writes NULL only.
        DB::statement(<<<'SQL'
            CREATE TABLE `roles` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `code` VARCHAR(191) NOT NULL,
              `name` VARCHAR(191) NOT NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_6_1` (`code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `permissions` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `code` VARCHAR(191) NOT NULL,
              `description` TEXT NOT NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_7_1` (`code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `role_permissions` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `role_id` BIGINT UNSIGNED NOT NULL,
              `permission_id` BIGINT UNSIGNED NOT NULL,
              `scope` ENUM('SELF','DESCENDANTS','ASSIGNED','PARTICIPATING') NOT NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_8_1` (`role_id`, `permission_id`, `scope`),
              CONSTRAINT `fk_8_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
              CONSTRAINT `fk_8_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `user_role_assignments` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `user_id` BIGINT UNSIGNED NOT NULL,
              `role_id` BIGINT UNSIGNED NOT NULL,
              `unit_id` BIGINT UNSIGNED NOT NULL,
              `delegated_from_id` BIGINT UNSIGNED NULL,
              `granted_by_user_id` BIGINT UNSIGNED NULL,
              `valid_from` DATETIME(6) NOT NULL,
              `valid_to` DATETIME(6) NULL,
              `revoked_at` DATETIME(6) NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_9_1` (`user_id`, `role_id`, `unit_id`, `valid_from`),
              KEY `ix_9_1` (`user_id`, `unit_id`, `revoked_at`, `valid_to`),
              CONSTRAINT `fk_9_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
              CONSTRAINT `fk_9_2` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
              CONSTRAINT `fk_9_3` FOREIGN KEY (`unit_id`) REFERENCES `organizational_units` (`id`),
              CONSTRAINT `fk_9_4` FOREIGN KEY (`delegated_from_id`) REFERENCES `user_role_assignments` (`id`),
              CONSTRAINT `fk_9_5` FOREIGN KEY (`granted_by_user_id`) REFERENCES `users` (`id`),
              CONSTRAINT `ck_9_1` CHECK (`valid_to` IS NULL OR `valid_to` > `valid_from`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `audit_logs` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `actor_user_id` BIGINT UNSIGNED NULL,
              `unit_period_id` BIGINT UNSIGNED NULL,
              `unit_id` BIGINT UNSIGNED NULL,
              `action` VARCHAR(191) NOT NULL,
              `object_type` VARCHAR(191) NOT NULL,
              `object_id` BIGINT UNSIGNED NULL,
              `correlation_id` VARCHAR(191) NOT NULL,
              `changes` JSON NULL,
              `occurred_at` DATETIME(6) NOT NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              KEY `ix_70_1` (`unit_id`, `occurred_at`),
              KEY `ix_70_2` (`object_type`, `object_id`),
              KEY `ix_70_3` (`correlation_id`),
              CONSTRAINT `fk_70_1` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`),
              CONSTRAINT `fk_70_3` FOREIGN KEY (`unit_id`) REFERENCES `organizational_units` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('user_role_assignments');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
