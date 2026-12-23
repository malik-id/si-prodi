<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE `program_realizations` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `work_program_id` BIGINT UNSIGNED NOT NULL,
              `program_version_id` BIGINT UNSIGNED NOT NULL,
              `sequence_no` INT UNSIGNED NOT NULL,
              `actual_date` DATE NULL,
              `status` ENUM('NOT_STARTED','IN_PROGRESS','COMPLETED','POSTPONED','CANCELLED') NOT NULL,
              `progress` DECIMAL(5,2) NOT NULL,
              `result` TEXT NULL,
              `output` TEXT NULL,
              `obstacle` TEXT NULL,
              `follow_up` TEXT NULL,
              `reason` TEXT NULL,
              `created_by` BIGINT UNSIGNED NOT NULL,
              `official` BOOLEAN NOT NULL DEFAULT FALSE,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_39_1` (`work_program_id`, `sequence_no`),
              KEY `ix_39_1` (`work_program_id`, `official`, `sequence_no`),
              CONSTRAINT `fk_39_1` FOREIGN KEY (`work_program_id`, `program_version_id`) REFERENCES `work_program_versions` (`work_program_id`, `id`),
              CONSTRAINT `fk_39_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
              CONSTRAINT `ck_39_1` CHECK (`progress` BETWEEN 0 AND 100),
              CONSTRAINT `ck_39_2` CHECK (`status` <> 'NOT_STARTED' OR `progress`=0),
              CONSTRAINT `ck_39_3` CHECK (`status` <> 'COMPLETED' OR (`progress`=100 AND `result` IS NOT NULL AND `output` IS NOT NULL)),
              CONSTRAINT `ck_39_4` CHECK (`status` NOT IN ('POSTPONED','CANCELLED') OR `reason` IS NOT NULL)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE program_realizations
              ADD COLUMN actor_assignment_id BIGINT UNSIGNED NOT NULL,
              ADD COLUMN resume_on DATE NULL,
              ADD CONSTRAINT fk_39_m3a_assignment FOREIGN KEY (actor_assignment_id) REFERENCES user_role_assignments (id),
              ADD CONSTRAINT ck_39_m3a_pilot CHECK (
                official = TRUE AND status IN ('IN_PROGRESS', 'POSTPONED') AND actual_date IS NOT NULL
                AND (status <> 'POSTPONED' OR (resume_on IS NOT NULL AND follow_up IS NOT NULL AND reason IS NOT NULL))
              )
            SQL);
    }

    public function down(): void
    {
        if (DB::table('program_realizations')->exists()) {
            throw new RuntimeException('Realization history exists; preserve it through an explicit archival migration.');
        }

        Schema::dropIfExists('program_realizations');
    }
};
