<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL 8.4: exact master and import DDL from the design baseline.
        DB::statement(<<<'SQL'
            CREATE TABLE `curricula` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `unit_id` BIGINT UNSIGNED NOT NULL,
              `code` VARCHAR(191) NOT NULL,
              `name` VARCHAR(191) NOT NULL,
              `effective_year` SMALLINT UNSIGNED NOT NULL,
              `active` BOOLEAN NOT NULL DEFAULT TRUE,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_13_1` (`unit_id`, `code`),
              UNIQUE KEY `uq_13_2` (`unit_id`, `id`),
              CONSTRAINT `fk_13_1` FOREIGN KEY (`unit_id`) REFERENCES `organizational_units` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `curriculum_cohorts` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `unit_id` BIGINT UNSIGNED NOT NULL,
              `curriculum_id` BIGINT UNSIGNED NOT NULL,
              `cohort_year` SMALLINT UNSIGNED NOT NULL,
              `entry_path` VARCHAR(191) NOT NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_14_1` (`unit_id`, `cohort_year`, `entry_path`),
              CONSTRAINT `fk_14_1` FOREIGN KEY (`unit_id`, `curriculum_id`) REFERENCES `curricula` (`unit_id`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `students` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `university_id` BIGINT UNSIGNED NOT NULL,
              `unit_id` BIGINT UNSIGNED NOT NULL,
              `curriculum_id` BIGINT UNSIGNED NULL,
              `nim` VARCHAR(191) NOT NULL,
              `name` VARCHAR(191) NOT NULL,
              `cohort_year` SMALLINT UNSIGNED NOT NULL,
              `entry_path` VARCHAR(191) NOT NULL,
              `active` BOOLEAN NOT NULL DEFAULT TRUE,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_15_1` (`university_id`, `nim`),
              UNIQUE KEY `uq_15_2` (`university_id`, `id`),
              KEY `ix_15_1` (`unit_id`, `cohort_year`),
              CONSTRAINT `fk_15_1` FOREIGN KEY (`university_id`, `unit_id`) REFERENCES `organizational_units` (`university_id`, `id`),
              CONSTRAINT `fk_15_2` FOREIGN KEY (`unit_id`, `curriculum_id`) REFERENCES `curricula` (`unit_id`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `student_semester_records` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `university_id` BIGINT UNSIGNED NOT NULL,
              `academic_period_id` BIGINT UNSIGNED NOT NULL,
              `unit_id` BIGINT UNSIGNED NOT NULL,
              `unit_period_id` BIGINT UNSIGNED NOT NULL,
              `student_id` BIGINT UNSIGNED NOT NULL,
              `curriculum_id` BIGINT UNSIGNED NULL,
              `status` VARCHAR(191) NOT NULL,
              `source` VARCHAR(191) NOT NULL,
              `observed_at` DATETIME(6) NOT NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_16_1` (`student_id`, `academic_period_id`),
              KEY `ix_16_1` (`unit_period_id`, `status`),
              CONSTRAINT `fk_16_1` FOREIGN KEY (`university_id`, `student_id`) REFERENCES `students` (`university_id`, `id`),
              CONSTRAINT `fk_16_2` FOREIGN KEY (`university_id`, `academic_period_id`) REFERENCES `academic_periods` (`university_id`, `id`),
              CONSTRAINT `fk_16_3` FOREIGN KEY (`university_id`, `unit_id`) REFERENCES `organizational_units` (`university_id`, `id`),
              CONSTRAINT `fk_16_4` FOREIGN KEY (`unit_id`, `academic_period_id`, `unit_period_id`) REFERENCES `unit_periods` (`unit_id`, `academic_period_id`, `id`),
              CONSTRAINT `fk_16_5` FOREIGN KEY (`unit_id`, `curriculum_id`) REFERENCES `curricula` (`unit_id`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `lecturers` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `university_id` BIGINT UNSIGNED NOT NULL,
              `homebase_unit_id` BIGINT UNSIGNED NOT NULL,
              `personnel_code` VARCHAR(191) NOT NULL,
              `nidn` VARCHAR(191) NULL,
              `name` VARCHAR(191) NOT NULL,
              `education` VARCHAR(191) NULL,
              `academic_rank` VARCHAR(191) NULL,
              `active` BOOLEAN NOT NULL DEFAULT TRUE,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_17_1` (`university_id`, `personnel_code`),
              UNIQUE KEY `uq_17_2` (`university_id`, `nidn`),
              UNIQUE KEY `uq_17_3` (`university_id`, `id`),
              CONSTRAINT `fk_17_1` FOREIGN KEY (`university_id`, `homebase_unit_id`) REFERENCES `organizational_units` (`university_id`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `lecturer_assignments` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `lecturer_id` BIGINT UNSIGNED NOT NULL,
              `unit_period_id` BIGINT UNSIGNED NOT NULL,
              `assignment_type` VARCHAR(191) NOT NULL,
              `qualification_snapshot` JSON NULL,
              `source` VARCHAR(191) NOT NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_18_1` (`lecturer_id`, `unit_period_id`, `assignment_type`),
              CONSTRAINT `fk_18_1` FOREIGN KEY (`lecturer_id`) REFERENCES `lecturers` (`id`),
              CONSTRAINT `fk_18_2` FOREIGN KEY (`unit_period_id`) REFERENCES `unit_periods` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `courses` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `unit_id` BIGINT UNSIGNED NOT NULL,
              `code` VARCHAR(191) NOT NULL,
              `name` VARCHAR(191) NOT NULL,
              `active` BOOLEAN NOT NULL DEFAULT TRUE,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_19_1` (`unit_id`, `code`),
              UNIQUE KEY `uq_19_2` (`unit_id`, `id`),
              CONSTRAINT `fk_19_1` FOREIGN KEY (`unit_id`) REFERENCES `organizational_units` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `curriculum_courses` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `unit_id` BIGINT UNSIGNED NOT NULL,
              `curriculum_id` BIGINT UNSIGNED NOT NULL,
              `course_id` BIGINT UNSIGNED NOT NULL,
              `semester_no` TINYINT UNSIGNED NOT NULL,
              `credits` DECIMAL(5,2) NOT NULL,
              `course_type` ENUM('REQUIRED','ELECTIVE') NOT NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_20_1` (`curriculum_id`, `course_id`),
              UNIQUE KEY `uq_20_2` (`unit_id`, `id`),
              CONSTRAINT `fk_20_1` FOREIGN KEY (`unit_id`, `curriculum_id`) REFERENCES `curricula` (`unit_id`, `id`),
              CONSTRAINT `fk_20_2` FOREIGN KEY (`unit_id`, `course_id`) REFERENCES `courses` (`unit_id`, `id`),
              CONSTRAINT `ck_20_1` CHECK (`semester_no` > 0),
              CONSTRAINT `ck_20_2` CHECK (`credits` > 0)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `import_batches` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `unit_period_id` BIGINT UNSIGNED NOT NULL,
              `requested_by` BIGINT UNSIGNED NOT NULL,
              `dataset` VARCHAR(191) NOT NULL,
              `source_key` VARCHAR(191) NOT NULL,
              `source_hash` CHAR(64) NOT NULL,
              `status` ENUM('PREVIEW','VALIDATED','COMMITTED','FAILED') NOT NULL,
              `summary` JSON NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              CONSTRAINT `fk_24_1` FOREIGN KEY (`unit_period_id`) REFERENCES `unit_periods` (`id`),
              CONSTRAINT `fk_24_2` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);

        DB::statement(<<<'SQL'
            CREATE TABLE `import_rows` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `import_batch_id` BIGINT UNSIGNED NOT NULL,
              `row_no` INT UNSIGNED NOT NULL,
              `status` ENUM('VALID','INVALID','DUPLICATE','IMPORTED') NOT NULL,
              `errors` JSON NULL,
              `normalized_payload` JSON NULL,
              `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
              `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_25_1` (`import_batch_id`, `row_no`),
              CONSTRAINT `fk_25_1` FOREIGN KEY (`import_batch_id`) REFERENCES `import_batches` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('import_rows');
        Schema::dropIfExists('import_batches');
        Schema::dropIfExists('curriculum_courses');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('lecturer_assignments');
        Schema::dropIfExists('lecturers');
        Schema::dropIfExists('student_semester_records');
        Schema::dropIfExists('students');
        Schema::dropIfExists('curriculum_cohorts');
        Schema::dropIfExists('curricula');
    }
};
