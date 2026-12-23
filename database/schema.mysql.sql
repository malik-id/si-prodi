-- SI-PRODI | Skema desain v1.0 | MySQL 8.0.16+ (InnoDB)
-- Jalankan pada database baru yang sudah dipilih (USE ...). Tidak ada DROP.
-- Aplikasi menyimpan DATETIME dalam UTC; display Asia/Makassar.
SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- 01 Organisasi dan akses | Identitas institusi.
CREATE TABLE `universities` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(191) NOT NULL,
  `name` VARCHAR(191) NOT NULL,
  `active` BOOLEAN NOT NULL DEFAULT TRUE,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_1_1` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 01 Organisasi dan akses | Entitas tunggal universitas, fakultas dan prodi; induk efektif di tabel histori.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 01 Organisasi dan akses | Hubungan induk dan anak efektif; satu induk terbuka per anak.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 01 Organisasi dan akses | Profil/VMTS/logo dan identitas efektif.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 01 Organisasi dan akses | Akun autentikasi Laravel; password berisi hash, bukan plaintext.
CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `active` BOOLEAN NOT NULL DEFAULT TRUE,
  `email_verified_at` DATETIME(6) NULL,
  `remember_token` VARCHAR(100) NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_5_1` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 01 Organisasi dan akses | Katalog peran global.
CREATE TABLE `roles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(191) NOT NULL,
  `name` VARCHAR(191) NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_6_1` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 01 Organisasi dan akses | Katalog izin aksi granular.
CREATE TABLE `permissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(191) NOT NULL,
  `description` TEXT NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_7_1` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 01 Organisasi dan akses | Izin dan cakupan per peran; SELF tidak diwariskan ke anak.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 01 Organisasi dan akses | Penugasan peran unit dan masa berlaku; delegasi menunjuk penugasan asal.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 01 Organisasi dan akses | Pejabat penandatangan dan masa jabatan; tidak otomatis memberi hak akses.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 02 Periode dan akademik | Periode akademik terpusat, beberapa periode boleh terbuka.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 02 Periode dan akademik | Konteks organisasi-semester; kebijakan pelaporan dan induk pada periode ditetapkan eksplisit.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 02 Periode dan akademik | Kurikulum per prodi; versi tidak diubah setelah dipakai.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 02 Periode dan akademik | Pemetaan kurikulum menurut angkatan dan jalur masuk.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 02 Periode dan akademik | Identitas minimum mahasiswa; NIM unik dalam institusi.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 02 Periode dan akademik | Status historis satu mahasiswa per semester, termasuk prodi/kurikulum pada semester.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 02 Periode dan akademik | Individu dosen unik di institusi; penugasan lintas prodi terpisah.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 02 Periode dan akademik | Penugasan dosen pada unit/semester; satu dosen dapat muncul di beberapa unit.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 02 Periode dan akademik | Master mata kuliah per prodi.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 02 Periode dan akademik | Mata kuliah dalam kurikulum; SKS dan semester bervariasi.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 02 Periode dan akademik | Penawaran MK per semester/kelas; RPS dikelola di tabel versi.
CREATE TABLE `course_offerings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `unit_id` BIGINT UNSIGNED NOT NULL,
  `unit_period_id` BIGINT UNSIGNED NOT NULL,
  `curriculum_course_id` BIGINT UNSIGNED NOT NULL,
  `class_code` VARCHAR(191) NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_21_1` (`unit_period_id`, `curriculum_course_id`, `class_code`),
  CONSTRAINT `fk_21_1` FOREIGN KEY (`unit_id`, `unit_period_id`) REFERENCES `unit_periods` (`unit_id`, `id`),
  CONSTRAINT `fk_21_2` FOREIGN KEY (`unit_id`, `curriculum_course_id`) REFERENCES `curriculum_courses` (`unit_id`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 02 Periode dan akademik | Riwayat dokumen RPS untuk penawaran MK.
CREATE TABLE `rps_versions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_offering_id` BIGINT UNSIGNED NOT NULL,
  `version_no` INT UNSIGNED NOT NULL,
  `status` ENUM('DRAFT','SUBMITTED','VALIDATED','NEEDS_CORRECTION') NOT NULL,
  `storage_key` VARCHAR(191) NULL,
  `validated_by` BIGINT UNSIGNED NULL,
  `validated_at` DATETIME(6) NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_22_1` (`course_offering_id`, `version_no`),
  CONSTRAINT `fk_22_1` FOREIGN KEY (`course_offering_id`) REFERENCES `course_offerings` (`id`),
  CONSTRAINT `fk_22_2` FOREIGN KEY (`validated_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 02 Periode dan akademik | Data pendukung tridharma/tugas akhir/prestasi/mitra/fasilitas; ekstensi jenis berbasis schema JSON tervalidasi, rekap atau individu.
CREATE TABLE `academic_records` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `unit_period_id` BIGINT UNSIGNED NOT NULL,
  `record_type` ENUM('THESIS','RESEARCH','PUBLICATION','COMMUNITY_SERVICE','ACHIEVEMENT','PARTNERSHIP','FACILITY') NOT NULL,
  `external_key` VARCHAR(191) NOT NULL,
  `identity_key` VARCHAR(191) NULL,
  `title` VARCHAR(191) NOT NULL,
  `record_date` DATE NULL,
  `data_level` ENUM('ITEM','AGGREGATE') NOT NULL,
  `details` JSON NOT NULL,
  `schema_version` INT UNSIGNED NOT NULL DEFAULT 1,
  `source` VARCHAR(191) NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_23_1` (`unit_period_id`, `record_type`, `external_key`),
  KEY `ix_23_1` (`record_type`, `identity_key`),
  CONSTRAINT `fk_23_1` FOREIGN KEY (`unit_period_id`) REFERENCES `unit_periods` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 02 Periode dan akademik | Riwayat impor CSV/XLSX atau API, preview, komit dan rekonsiliasi.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 02 Periode dan akademik | Hasil validasi baris impor; payload dibatasi dan diretentikan.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 03 Perencanaan dan dokumen | Kategori kegiatan terkonfigurasi dan berversi; diwariskan/override lewat kode.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 03 Perencanaan dan dokumen | Sasaran renstra, mutu dan akreditasi yang dapat dikonfigurasi.
CREATE TABLE `strategic_standards` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `unit_id` BIGINT UNSIGNED NOT NULL,
  `standard_type` ENUM('STRATEGIC','QUALITY','ACCREDITATION') NOT NULL,
  `code` VARCHAR(191) NOT NULL,
  `version_no` INT UNSIGNED NOT NULL,
  `title` VARCHAR(191) NOT NULL,
  `description` TEXT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_27_1` (`unit_id`, `standard_type`, `code`, `version_no`),
  CONSTRAINT `fk_27_1` FOREIGN KEY (`unit_id`) REFERENCES `organizational_units` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 03 Perencanaan dan dokumen | Katalog template per unit dan tipe dokumen.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 03 Perencanaan dan dokumen | Template immutable; konfigurasi kolom target, heading, render engine.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 03 Perencanaan dan dokumen | Dokumen utama unik per konteks dan jenis; baseline pertama usulan dan final aktif.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 03 Perencanaan dan dokumen | Versi usulan/LPJ dan narasi; satu draft/review aktif dan satu APPROVED per dokumen.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 03 Perencanaan dan dokumen | ID kegiatan stabil lintas revisi; pemilik tunggal, dokumen usulan tunggal.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 03 Perencanaan dan dokumen | Isi kegiatan pada suatu versi usulan; baseline tidak berubah ketika addendum disahkan.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 03 Perencanaan dan dokumen | Jadwal kegiatan satu atau beberapa rentang per versi.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 03 Perencanaan dan dokumen | Target dan indikator keberhasilan kegiatan pada versi usulan.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 03 Perencanaan dan dokumen | Unit peserta per versi kegiatan; rencana lama tetap utuh.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 03 Perencanaan dan dokumen | PIC per versi kegiatan dan ruang kontribusi; akses realisasi mengikuti rencana aktif/otorisasi.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 03 Perencanaan dan dokumen | Pemetaan sasaran strategis/mutu/akreditasi per versi kegiatan.
CREATE TABLE `program_standard_links` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_version_id` BIGINT UNSIGNED NOT NULL,
  `standard_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_38_1` (`program_version_id`, `standard_id`),
  CONSTRAINT `fk_38_1` FOREIGN KEY (`program_version_id`) REFERENCES `work_program_versions` (`id`),
  CONSTRAINT `fk_38_2` FOREIGN KEY (`standard_id`) REFERENCES `strategic_standards` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 04 Realisasi dan bukti | Log realisasi append-only per kegiatan, kondisi terbaru berdasarkan sequence_no.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 04 Realisasi dan bukti | Catatan kontribusi unit peserta, bukan kegiatan utama baru.
CREATE TABLE `program_contributions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `work_program_id` BIGINT UNSIGNED NOT NULL,
  `program_version_id` BIGINT UNSIGNED NOT NULL,
  `participant_unit_period_id` BIGINT UNSIGNED NOT NULL,
  `sequence_no` INT UNSIGNED NOT NULL,
  `contribution` TEXT NOT NULL,
  `participant_count` INT UNSIGNED NULL,
  `participant_keys` JSON NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_40_1` (`work_program_id`, `participant_unit_period_id`, `sequence_no`),
  CONSTRAINT `fk_40_1` FOREIGN KEY (`work_program_id`, `program_version_id`) REFERENCES `work_program_versions` (`work_program_id`, `id`),
  CONSTRAINT `fk_40_2` FOREIGN KEY (`program_version_id`, `participant_unit_period_id`) REFERENCES `program_participants` (`program_version_id`, `participant_unit_period_id`),
  CONSTRAINT `fk_40_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 04 Realisasi dan bukti | ID bukti stabil, pemilik unit periode, kode indeks.
CREATE TABLE `evidences` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `unit_period_id` BIGINT UNSIGNED NOT NULL,
  `code` VARCHAR(191) NOT NULL,
  `title` VARCHAR(191) NOT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_41_1` (`unit_period_id`, `code`),
  CONSTRAINT `fk_41_1` FOREIGN KEY (`unit_period_id`) REFERENCES `unit_periods` (`id`),
  CONSTRAINT `fk_41_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 04 Realisasi dan bukti | Versi berkas/tautan bukti; file immutable, status scan terpisah.
CREATE TABLE `evidence_versions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `evidence_id` BIGINT UNSIGNED NOT NULL,
  `version_no` INT UNSIGNED NOT NULL,
  `kind` ENUM('FILE','LINK') NOT NULL,
  `storage_key` VARCHAR(191) NULL,
  `external_url` TEXT NULL,
  `sha256` CHAR(64) NULL,
  `mime_type` VARCHAR(191) NULL,
  `size_bytes` BIGINT UNSIGNED NULL,
  `evidence_date` DATE NULL,
  `source` VARCHAR(191) NOT NULL,
  `scan_status` ENUM('PENDING','CLEAN','QUARANTINED','FAILED','NOT_APPLICABLE') NOT NULL,
  `verification_status` ENUM('UNVERIFIED','VERIFIED','NEEDS_CORRECTION') NOT NULL DEFAULT 'UNVERIFIED',
  `uploaded_by` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_42_1` (`evidence_id`, `version_no`),
  UNIQUE KEY `uq_42_2` (`storage_key`),
  CONSTRAINT `fk_42_1` FOREIGN KEY (`evidence_id`) REFERENCES `evidences` (`id`),
  CONSTRAINT `fk_42_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`),
  CONSTRAINT `ck_42_1` CHECK ((`kind`='FILE' AND `storage_key` IS NOT NULL AND `sha256` IS NOT NULL AND `external_url` IS NULL) OR (`kind`='LINK' AND `external_url` IS NOT NULL AND `storage_key` IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 04 Realisasi dan bukti | Riwayat verifikasi/revokasi bukti.
CREATE TABLE `evidence_reviews` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `evidence_version_id` BIGINT UNSIGNED NOT NULL,
  `actor_assignment_id` BIGINT UNSIGNED NOT NULL,
  `decision` ENUM('VERIFIED','NEEDS_CORRECTION','REVOKED') NOT NULL,
  `note` TEXT NULL,
  `decided_at` DATETIME(6) NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_43_1` FOREIGN KEY (`evidence_version_id`) REFERENCES `evidence_versions` (`id`),
  CONSTRAINT `fk_43_2` FOREIGN KEY (`actor_assignment_id`) REFERENCES `user_role_assignments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 04 Realisasi dan bukti | Bukti persis untuk catatan realisasi.
CREATE TABLE `realization_evidence_links` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `realization_id` BIGINT UNSIGNED NOT NULL,
  `evidence_version_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_44_1` (`realization_id`, `evidence_version_id`),
  CONSTRAINT `fk_44_1` FOREIGN KEY (`realization_id`) REFERENCES `program_realizations` (`id`),
  CONSTRAINT `fk_44_2` FOREIGN KEY (`evidence_version_id`) REFERENCES `evidence_versions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 04 Realisasi dan bukti | Bukti untuk kontribusi peserta.
CREATE TABLE `contribution_evidence_links` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `contribution_id` BIGINT UNSIGNED NOT NULL,
  `evidence_version_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_45_1` (`contribution_id`, `evidence_version_id`),
  CONSTRAINT `fk_45_1` FOREIGN KEY (`contribution_id`) REFERENCES `program_contributions` (`id`),
  CONSTRAINT `fk_45_2` FOREIGN KEY (`evidence_version_id`) REFERENCES `evidence_versions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 05 Kinerja, evaluasi dan RTL | Identitas stabil katalog indikator pada unit sumber.
CREATE TABLE `performance_indicators` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `unit_id` BIGINT UNSIGNED NOT NULL,
  `code` VARCHAR(191) NOT NULL,
  `active` BOOLEAN NOT NULL DEFAULT TRUE,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_46_1` (`unit_id`, `code`),
  CONSTRAINT `fk_46_1` FOREIGN KEY (`unit_id`) REFERENCES `organizational_units` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 05 Kinerja, evaluasi dan RTL | Definisi KPI immutable setelah digunakan; versi dan metode agregasi.
CREATE TABLE `indicator_versions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `indicator_id` BIGINT UNSIGNED NOT NULL,
  `version_no` INT UNSIGNED NOT NULL,
  `name` VARCHAR(191) NOT NULL,
  `definition` TEXT NOT NULL,
  `unit` VARCHAR(191) NOT NULL,
  `measurement_type` ENUM('NUMBER','RATIO','QUALITATIVE') NOT NULL,
  `direction` ENUM('MINIMUM','MAXIMUM','QUALITATIVE','NONE') NOT NULL,
  `aggregation` ENUM('SUM','DISTINCT_COUNT','RATIO','WEIGHTED_MEAN','MANUAL','NONE') NOT NULL,
  `method_config` JSON NOT NULL,
  `source` VARCHAR(191) NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_47_1` (`indicator_id`, `version_no`),
  UNIQUE KEY `uq_47_2` (`indicator_id`, `id`),
  CONSTRAINT `fk_47_1` FOREIGN KEY (`indicator_id`) REFERENCES `performance_indicators` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 05 Kinerja, evaluasi dan RTL | Penetapan KPI satu kali per unit/periode/indikator.
CREATE TABLE `indicator_assignments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `unit_period_id` BIGINT UNSIGNED NOT NULL,
  `indicator_id` BIGINT UNSIGNED NOT NULL,
  `active` BOOLEAN NOT NULL DEFAULT TRUE,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_48_1` (`unit_period_id`, `indicator_id`),
  UNIQUE KEY `uq_48_2` (`indicator_id`, `id`),
  UNIQUE KEY `uq_48_3` (`unit_period_id`, `id`),
  CONSTRAINT `fk_48_1` FOREIGN KEY (`unit_period_id`) REFERENCES `unit_periods` (`id`),
  CONSTRAINT `fk_48_2` FOREIGN KEY (`indicator_id`) REFERENCES `performance_indicators` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 05 Kinerja, evaluasi dan RTL | Versi target/rubrik dan definisi untuk penetapan KPI.
CREATE TABLE `indicator_target_versions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `indicator_id` BIGINT UNSIGNED NOT NULL,
  `indicator_assignment_id` BIGINT UNSIGNED NOT NULL,
  `indicator_version_id` BIGINT UNSIGNED NOT NULL,
  `version_no` INT UNSIGNED NOT NULL,
  `target_value` DECIMAL(18,4) NULL,
  `rubric` JSON NULL,
  `status` ENUM('DRAFT','APPROVED','SUPERSEDED') NOT NULL,
  `reason` TEXT NULL,
  `approved_by` BIGINT UNSIGNED NULL,
  `approved_at` DATETIME(6) NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `approved_slot` TINYINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN `status`='APPROVED' THEN 1 ELSE NULL END) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_49_1` (`indicator_assignment_id`, `version_no`),
  UNIQUE KEY `uq_49_2` (`indicator_assignment_id`, `id`),
  UNIQUE KEY `uq_49_3` (`indicator_assignment_id`, `approved_slot`),
  CONSTRAINT `fk_49_1` FOREIGN KEY (`indicator_id`, `indicator_assignment_id`) REFERENCES `indicator_assignments` (`indicator_id`, `id`),
  CONSTRAINT `fk_49_2` FOREIGN KEY (`indicator_id`, `indicator_version_id`) REFERENCES `indicator_versions` (`indicator_id`, `id`),
  CONSTRAINT `fk_49_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 05 Kinerja, evaluasi dan RTL | Versi hasil KPI; data kosong, nol, status evaluasi dan verifikasi dibedakan.
CREATE TABLE `performance_results` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `indicator_assignment_id` BIGINT UNSIGNED NOT NULL,
  `target_version_id` BIGINT UNSIGNED NOT NULL,
  `version_no` INT UNSIGNED NOT NULL,
  `actual_value` DECIMAL(18,4) NULL,
  `numerator` DECIMAL(18,4) NULL,
  `denominator` DECIMAL(18,4) NULL,
  `weight` DECIMAL(18,4) NULL,
  `actual_text` TEXT NULL,
  `achievement_percent` DECIMAL(18,4) NULL,
  `evaluation_status` ENUM('MET','NOT_MET','NOT_EVALUABLE') NOT NULL,
  `verification_status` ENUM('UNMEASURED','UNVERIFIED','NEEDS_CORRECTION','VERIFIED') NOT NULL,
  `source` VARCHAR(191) NULL,
  `reason_code` VARCHAR(191) NULL,
  `notes` TEXT NULL,
  `recorded_by` BIGINT UNSIGNED NOT NULL,
  `observed_at` DATETIME(6) NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_50_1` (`indicator_assignment_id`, `version_no`),
  KEY `ix_50_1` (`indicator_assignment_id`, `verification_status`, `version_no`),
  CONSTRAINT `fk_50_1` FOREIGN KEY (`indicator_assignment_id`, `target_version_id`) REFERENCES `indicator_target_versions` (`indicator_assignment_id`, `id`),
  CONSTRAINT `fk_50_2` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`),
  CONSTRAINT `ck_50_1` CHECK (`denominator` IS NULL OR `denominator` >= 0),
  CONSTRAINT `ck_50_2` CHECK (`weight` IS NULL OR `weight` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 05 Kinerja, evaluasi dan RTL | Butir data untuk dedup/rasio; kunci stabil dan definisi populasi harus disepakati.
CREATE TABLE `performance_observations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `performance_result_id` BIGINT UNSIGNED NOT NULL,
  `observation_key` VARCHAR(191) NOT NULL,
  `numerator` DECIMAL(18,4) NULL,
  `denominator` DECIMAL(18,4) NULL,
  `value` DECIMAL(18,4) NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_51_1` (`performance_result_id`, `observation_key`),
  CONSTRAINT `fk_51_1` FOREIGN KEY (`performance_result_id`) REFERENCES `performance_results` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 05 Kinerja, evaluasi dan RTL | Riwayat verifikasi/koreksi hasil KPI.
CREATE TABLE `performance_reviews` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `performance_result_id` BIGINT UNSIGNED NOT NULL,
  `actor_assignment_id` BIGINT UNSIGNED NOT NULL,
  `decision` ENUM('VERIFIED','NEEDS_CORRECTION','REVOKED') NOT NULL,
  `notes` TEXT NULL,
  `decided_at` DATETIME(6) NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_52_1` FOREIGN KEY (`performance_result_id`) REFERENCES `performance_results` (`id`),
  CONSTRAINT `fk_52_2` FOREIGN KEY (`actor_assignment_id`) REFERENCES `user_role_assignments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 05 Kinerja, evaluasi dan RTL | Bukti versi hasil KPI.
CREATE TABLE `performance_evidence_links` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `performance_result_id` BIGINT UNSIGNED NOT NULL,
  `evidence_version_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_53_1` (`performance_result_id`, `evidence_version_id`),
  CONSTRAINT `fk_53_1` FOREIGN KEY (`performance_result_id`) REFERENCES `performance_results` (`id`),
  CONSTRAINT `fk_53_2` FOREIGN KEY (`evidence_version_id`) REFERENCES `evidence_versions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 05 Kinerja, evaluasi dan RTL | Pemetaan definisi indikator ke standar mutu/akreditasi.
CREATE TABLE `indicator_standard_links` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `indicator_version_id` BIGINT UNSIGNED NOT NULL,
  `standard_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_54_1` (`indicator_version_id`, `standard_id`),
  CONSTRAINT `fk_54_1` FOREIGN KEY (`indicator_version_id`) REFERENCES `indicator_versions` (`id`),
  CONSTRAINT `fk_54_2` FOREIGN KEY (`standard_id`) REFERENCES `strategic_standards` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 05 Kinerja, evaluasi dan RTL | Pemetaan versi bukti ke standar.
CREATE TABLE `evidence_standard_links` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `evidence_version_id` BIGINT UNSIGNED NOT NULL,
  `standard_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_55_1` (`evidence_version_id`, `standard_id`),
  CONSTRAINT `fk_55_1` FOREIGN KEY (`evidence_version_id`) REFERENCES `evidence_versions` (`id`),
  CONSTRAINT `fk_55_2` FOREIGN KEY (`standard_id`) REFERENCES `strategic_standards` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 05 Kinerja, evaluasi dan RTL | Temuan evaluasi pada unit/periode; referensi kegiatan/hasil opsional untuk temuan umum.
CREATE TABLE `evaluations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `unit_period_id` BIGINT UNSIGNED NOT NULL,
  `work_program_id` BIGINT UNSIGNED NULL,
  `performance_result_id` BIGINT UNSIGNED NULL,
  `achievement` TEXT NULL,
  `gap` TEXT NOT NULL,
  `root_cause` TEXT NULL,
  `recommendation` TEXT NOT NULL,
  `priority` ENUM('LOW','MEDIUM','HIGH') NOT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_56_1` FOREIGN KEY (`unit_period_id`) REFERENCES `unit_periods` (`id`),
  CONSTRAINT `fk_56_2` FOREIGN KEY (`work_program_id`) REFERENCES `work_programs` (`id`),
  CONSTRAINT `fk_56_3` FOREIGN KEY (`performance_result_id`) REFERENCES `performance_results` (`id`),
  CONSTRAINT `fk_56_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 05 Kinerja, evaluasi dan RTL | ID RTL tetap; periode asal melalui evaluasi, status/tenggat dari riwayat.
CREATE TABLE `follow_up_actions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `evaluation_id` BIGINT UNSIGNED NOT NULL,
  `action` TEXT NOT NULL,
  `expected_output` TEXT NOT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_57_1` FOREIGN KEY (`evaluation_id`) REFERENCES `evaluations` (`id`),
  CONSTRAINT `fk_57_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 05 Kinerja, evaluasi dan RTL | Riwayat pelaksanaan/carry-over RTL, satu ID RTL lintas periode.
CREATE TABLE `follow_up_records` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `follow_up_id` BIGINT UNSIGNED NOT NULL,
  `unit_period_id` BIGINT UNSIGNED NOT NULL,
  `sequence_no` INT UNSIGNED NOT NULL,
  `pic_user_id` BIGINT UNSIGNED NOT NULL,
  `due_at` DATETIME(6) NOT NULL,
  `status` ENUM('OPEN','IN_PROGRESS','COMPLETED','CANCELLED') NOT NULL,
  `result` TEXT NULL,
  `reason` TEXT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_58_1` (`follow_up_id`, `sequence_no`),
  KEY `ix_58_1` (`unit_period_id`, `status`, `due_at`),
  CONSTRAINT `fk_58_1` FOREIGN KEY (`follow_up_id`) REFERENCES `follow_up_actions` (`id`),
  CONSTRAINT `fk_58_2` FOREIGN KEY (`unit_period_id`) REFERENCES `unit_periods` (`id`),
  CONSTRAINT `fk_58_3` FOREIGN KEY (`pic_user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_58_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 05 Kinerja, evaluasi dan RTL | Bukti catatan RTL.
CREATE TABLE `follow_up_evidence_links` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `follow_up_record_id` BIGINT UNSIGNED NOT NULL,
  `evidence_version_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_59_1` (`follow_up_record_id`, `evidence_version_id`),
  CONSTRAINT `fk_59_1` FOREIGN KEY (`follow_up_record_id`) REFERENCES `follow_up_records` (`id`),
  CONSTRAINT `fk_59_2` FOREIGN KEY (`evidence_version_id`) REFERENCES `evidence_versions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 05 Kinerja, evaluasi dan RTL | Pemetaan program versi baru dengan RTL asal.
CREATE TABLE `program_follow_up_links` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_version_id` BIGINT UNSIGNED NOT NULL,
  `follow_up_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_60_1` (`program_version_id`, `follow_up_id`),
  CONSTRAINT `fk_60_1` FOREIGN KEY (`program_version_id`) REFERENCES `work_program_versions` (`id`),
  CONSTRAINT `fk_60_2` FOREIGN KEY (`follow_up_id`) REFERENCES `follow_up_actions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 06 Persetujuan, pelaporan dan audit | Versi konfigurasi workflow per unit/jenis dokumen; finalisasi fakultas butuh mandat eksplisit.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 06 Persetujuan, pelaporan dan audit | Langkah konfigurasi workflow: peran, cakupan, dan pemisahan tugas.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 06 Persetujuan, pelaporan dan audit | Snapshot tahapan review setelah pengajuan; urutan dan mandat tetap, otorisasi aktual dicek ulang.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 06 Persetujuan, pelaporan dan audit | Riwayat pengajuan, keputusan tahap, finalisasi, perubahan versi; append-only.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 06 Persetujuan, pelaporan dan audit | Otorisasi pengecualian, koreksi, addendum, pembukaan periode, revisi final. Target ditautkan eksplisit; jenis divalidasi service.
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
  CONSTRAINT `fk_65_2` FOREIGN KEY (`document_version_id`) REFERENCES `document_versions` (`id`),
  CONSTRAINT `fk_65_3` FOREIGN KEY (`work_program_id`) REFERENCES `work_programs` (`id`),
  CONSTRAINT `fk_65_4` FOREIGN KEY (`performance_result_id`) REFERENCES `performance_results` (`id`),
  CONSTRAINT `fk_65_5` FOREIGN KEY (`evidence_version_id`) REFERENCES `evidence_versions` (`id`),
  CONSTRAINT `fk_65_6` FOREIGN KEY (`indicator_assignment_id`) REFERENCES `indicator_assignments` (`id`),
  CONSTRAINT `fk_65_7` FOREIGN KEY (`follow_up_id`) REFERENCES `follow_up_actions` (`id`),
  CONSTRAINT `fk_65_8` FOREIGN KEY (`source_unit_period_id`) REFERENCES `unit_periods` (`id`),
  CONSTRAINT `fk_65_9` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_65_10` FOREIGN KEY (`decided_assignment_id`) REFERENCES `user_role_assignments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 06 Persetujuan, pelaporan dan audit | Snapshot immutable per versi pengajuan; payload berisi data/narasi/definisi dan sumber yang digunakan.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 06 Persetujuan, pelaporan dan audit | Indeks bukti immutable pada snapshot, merujuk versi file persis.
CREATE TABLE `snapshot_evidences` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `snapshot_id` BIGINT UNSIGNED NOT NULL,
  `evidence_version_id` BIGINT UNSIGNED NOT NULL,
  `appendix_code` VARCHAR(191) NOT NULL,
  `verification_at_snapshot` VARCHAR(191) NOT NULL,
  `metadata_snapshot` JSON NOT NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_67_1` (`snapshot_id`, `appendix_code`),
  UNIQUE KEY `uq_67_2` (`snapshot_id`, `evidence_version_id`),
  CONSTRAINT `fk_67_1` FOREIGN KEY (`snapshot_id`) REFERENCES `document_snapshots` (`id`),
  CONSTRAINT `fk_67_2` FOREIGN KEY (`evidence_version_id`) REFERENCES `evidence_versions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 06 Persetujuan, pelaporan dan audit | Sumber LPJ fakultas pada versi tertentu; pengecualian wajib jika sumber belum final.
CREATE TABLE `report_sources` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `report_version_id` BIGINT UNSIGNED NOT NULL,
  `source_unit_period_id` BIGINT UNSIGNED NOT NULL,
  `source_version_id` BIGINT UNSIGNED NULL,
  `authorization_request_id` BIGINT UNSIGNED NULL,
  `source_status` ENUM('FINAL','EXCEPTION','MISSING') NOT NULL,
  `source_payload` JSON NULL,
  `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_68_1` (`report_version_id`, `source_unit_period_id`),
  CONSTRAINT `fk_68_1` FOREIGN KEY (`report_version_id`) REFERENCES `document_versions` (`id`),
  CONSTRAINT `fk_68_2` FOREIGN KEY (`source_unit_period_id`) REFERENCES `unit_periods` (`id`),
  CONSTRAINT `fk_68_3` FOREIGN KEY (`source_version_id`) REFERENCES `document_versions` (`id`),
  CONSTRAINT `fk_68_4` FOREIGN KEY (`authorization_request_id`) REFERENCES `authorization_requests` (`id`),
  CONSTRAINT `ck_68_1` CHECK (`source_status` <> 'FINAL' OR `source_version_id` IS NOT NULL),
  CONSTRAINT `ck_68_2` CHECK (`source_status` <> 'EXCEPTION' OR `authorization_request_id` IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 06 Persetujuan, pelaporan dan audit | File Word/PDF dari snapshot tertentu; status job terpisah dan final hanya setelah keduanya siap.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 06 Persetujuan, pelaporan dan audit | Audit append-only; referensi objek generik untuk log, bukan FK operasional.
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
  CONSTRAINT `fk_70_2` FOREIGN KEY (`unit_period_id`) REFERENCES `unit_periods` (`id`),
  CONSTRAINT `fk_70_3` FOREIGN KEY (`unit_id`) REFERENCES `organizational_units` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 06 Persetujuan, pelaporan dan audit | Notifikasi internal idempotent per kejadian dan penerima; email dapat ditambahkan via outbox.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 06 Persetujuan, pelaporan dan audit | Event setelah commit untuk job, notifikasi, email; retry idempotent.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE `documents` ADD CONSTRAINT `fk_deferred_1` FOREIGN KEY (`id`, `baseline_version_id`) REFERENCES `document_versions` (`document_id`, `id`);
ALTER TABLE `documents` ADD CONSTRAINT `fk_deferred_2` FOREIGN KEY (`id`, `active_version_id`) REFERENCES `document_versions` (`document_id`, `id`);
