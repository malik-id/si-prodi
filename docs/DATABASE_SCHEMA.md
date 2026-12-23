# DATABASE_SCHEMA — SI-PRODI
Versi 1.0 | Draft desain | 23 Desember 2026

Skema fisik: **72 tabel**. Target MySQL 8.0.16+ InnoDB, utf8mb4. SQL: [`../database/schema.mysql.sql`](../database/schema.mysql.sql).

## Konvensi
- Semua ID `BIGINT UNSIGNED`, PK auto-increment. Tanggal/jam UTC `DATETIME(6)`; tanggal kalender `DATE`. `DECIMAL` untuk angka KPI, bukan floating point. Semua FK menggunakan perilaku default NO ACTION/RESTRICT InnoDB; tidak ada cascade. NULL berarti belum diketahui/tidak berlaku, bukan nol.
- Semua tabel memiliki `created_at` dan `updated_at`. Pada tabel riwayat, isi bersifat append-only di service; `updated_at` hanya metadata yang diizinkan. Nomor versi/sequence dialokasikan dengan lock parent.
- ENUM merupakan state/kategori stabil; master domain lain dinamis. JSON khusus payload terstruktur, bukan pengganti FK utama.
- MySQL tidak memiliki row-level security bawaan seperti PostgreSQL: composite FK mengurangi relasi keliru, bukan pengganti authorization. Guard lintas tabel pada service/policy wajib.
- Kolom generated slot memakai UNIQUE dan NULL untuk mencegah beberapa versi aktif; pointer dan status diperbarui dalam transaksi.

## 01 Organisasi dan akses

### `universities`
Identitas institusi.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `code` | `VARCHAR(191)` | Tidak | — | Kode unik |
| `name` | `VARCHAR(191)` | Tidak | — | Nama resmi |
| `active` | `BOOLEAN` | Tidak | TRUE | Aktif |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `code`.
**Indeks eksplisit:** —.

### `organizational_units`
Entitas tunggal universitas, fakultas dan prodi; induk efektif di tabel histori.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `university_id` | `BIGINT UNSIGNED` | Tidak | — | Institusi |
| `code` | `VARCHAR(191)` | Tidak | — | Kode unit |
| `name` | `VARCHAR(191)` | Tidak | — | Nama unit |
| `unit_type` | `ENUM('UNIVERSITY','FACULTY','STUDY_PROGRAM')` | Tidak | — | Jenis unit |
| `active` | `BOOLEAN` | Tidak | TRUE | Aktif |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |
| `root_slot` | `TINYINT UNSIGNED` (generated) | Ya | `CASE WHEN `unit_type`='UNIVERSITY' THEN 1 ELSE NULL END` | Satu root per institusi |

**PK:** `id`. **Unique:** `university_id, code`; `university_id, id`; `university_id, root_slot`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(university_id)` → `universities(id)`. 1:N (nullable jika kolom referensi opsional).

### `unit_hierarchy_history`
Hubungan induk dan anak efektif; satu induk terbuka per anak.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `university_id` | `BIGINT UNSIGNED` | Tidak | — | Institusi |
| `unit_id` | `BIGINT UNSIGNED` | Tidak | — | Unit anak |
| `parent_unit_id` | `BIGINT UNSIGNED` | Tidak | — | Unit induk |
| `valid_from` | `DATETIME(6)` | Tidak | — | Mulai berlaku UTC |
| `valid_to` | `DATETIME(6)` | Ya | — | Akhir eksklusif UTC; NULL masih terbuka |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |
| `open_slot` | `TINYINT UNSIGNED` (generated) | Ya | `CASE WHEN `valid_to` IS NULL THEN 1 ELSE NULL END` | Satu histori induk terbuka |

**PK:** `id`. **Unique:** `unit_id, valid_from`; `unit_id, open_slot`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(university_id, unit_id)` → `organizational_units(university_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(university_id, parent_unit_id)` → `organizational_units(university_id, id)`. 1:N (nullable jika kolom referensi opsional).

**CHECK:**
- ``unit_id` <> `parent_unit_id``
- ``valid_to` IS NULL OR `valid_to` > `valid_from``

### `unit_profile_versions`
Profil/VMTS/logo dan identitas efektif.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_id` | `BIGINT UNSIGNED` | Tidak | — | Unit |
| `version_no` | `INT UNSIGNED` | Tidak | — | Versi profil |
| `valid_from` | `DATETIME(6)` | Tidak | — | Mulai berlaku |
| `valid_to` | `DATETIME(6)` | Ya | — | Akhir eksklusif |
| `profile_json` | `JSON` | Tidak | — | Nama resmi, alamat, VMTS dan identitas |
| `logo_storage_key` | `VARCHAR(191)` | Ya | — | Objek logo privat dan immutable |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |
| `open_slot` | `TINYINT UNSIGNED` (generated) | Ya | `CASE WHEN `valid_to` IS NULL THEN 1 ELSE NULL END` | Versi profil terbuka |

**PK:** `id`. **Unique:** `unit_id, version_no`; `unit_id, open_slot`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(unit_id)` → `organizational_units(id)`. 1:N (nullable jika kolom referensi opsional).

**CHECK:**
- ``version_no` > 0`
- ``valid_to` IS NULL OR `valid_to` > `valid_from``

### `users`
Akun autentikasi Laravel; password berisi hash, bukan plaintext.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `name` | `VARCHAR(191)` | Tidak | — | Nama akun |
| `email` | `VARCHAR(191)` | Tidak | — | Email login unik |
| `password` | `VARCHAR(255)` | Tidak | — | Hash password |
| `active` | `BOOLEAN` | Tidak | TRUE | Aktif |
| `email_verified_at` | `DATETIME(6)` | Ya | — | Waktu verifikasi email |
| `remember_token` | `VARCHAR(100)` | Ya | — | Token Laravel |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `email`.
**Indeks eksplisit:** —.

### `roles`
Katalog peran global.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `code` | `VARCHAR(191)` | Tidak | — | Kode peran |
| `name` | `VARCHAR(191)` | Tidak | — | Nama peran |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `code`.
**Indeks eksplisit:** —.

### `permissions`
Katalog izin aksi granular.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `code` | `VARCHAR(191)` | Tidak | — | Kode izin |
| `description` | `TEXT` | Tidak | — | Fungsi yang diotorisasi |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `code`.
**Indeks eksplisit:** —.

### `role_permissions`
Izin dan cakupan per peran; SELF tidak diwariskan ke anak.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `role_id` | `BIGINT UNSIGNED` | Tidak | — | Peran |
| `permission_id` | `BIGINT UNSIGNED` | Tidak | — | Izin |
| `scope` | `ENUM('SELF','DESCENDANTS','ASSIGNED','PARTICIPATING')` | Tidak | — | Cakupan aksi |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `role_id, permission_id, scope`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(role_id)` → `roles(id)`. 1:N (nullable jika kolom referensi opsional).
- `(permission_id)` → `permissions(id)`. 1:N (nullable jika kolom referensi opsional).

### `user_role_assignments`
Penugasan peran unit dan masa berlaku; delegasi menunjuk penugasan asal.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `user_id` | `BIGINT UNSIGNED` | Tidak | — | Akun |
| `role_id` | `BIGINT UNSIGNED` | Tidak | — | Peran |
| `unit_id` | `BIGINT UNSIGNED` | Tidak | — | Unit |
| `delegated_from_id` | `BIGINT UNSIGNED` | Ya | — | Penugasan asal |
| `granted_by_user_id` | `BIGINT UNSIGNED` | Ya | — | Pemberi mandat |
| `valid_from` | `DATETIME(6)` | Tidak | — | Awal berlaku |
| `valid_to` | `DATETIME(6)` | Ya | — | Akhir eksklusif |
| `revoked_at` | `DATETIME(6)` | Ya | — | Waktu pencabutan |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `user_id, role_id, unit_id, valid_from`.
**Indeks eksplisit:** `user_id, unit_id, revoked_at, valid_to`.

**Foreign key:**
- `(user_id)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).
- `(role_id)` → `roles(id)`. 1:N (nullable jika kolom referensi opsional).
- `(unit_id)` → `organizational_units(id)`. 1:N (nullable jika kolom referensi opsional).
- `(delegated_from_id)` → `user_role_assignments(id)`. 1:N (nullable jika kolom referensi opsional).
- `(granted_by_user_id)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).

**CHECK:**
- ``valid_to` IS NULL OR `valid_to` > `valid_from``

### `unit_officials`
Pejabat penandatangan dan masa jabatan; tidak otomatis memberi hak akses.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_id` | `BIGINT UNSIGNED` | Tidak | — | Unit |
| `user_id` | `BIGINT UNSIGNED` | Ya | — | Akun pejabat jika ada |
| `position_code` | `VARCHAR(191)` | Tidak | — | Kode jabatan |
| `display_name` | `VARCHAR(191)` | Tidak | — | Nama dan gelar |
| `identifier` | `VARCHAR(191)` | Ya | — | NIDN/NIP jika diperlukan |
| `valid_from` | `DATETIME(6)` | Tidak | — | Mulai berlaku |
| `valid_to` | `DATETIME(6)` | Ya | — | Akhir eksklusif |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |
| `open_slot` | `TINYINT UNSIGNED` (generated) | Ya | `CASE WHEN `valid_to` IS NULL THEN 1 ELSE NULL END` | Satu jabatan terbuka per kode |

**PK:** `id`. **Unique:** `unit_id, position_code, valid_from`; `unit_id, position_code, open_slot`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(unit_id)` → `organizational_units(id)`. 1:N (nullable jika kolom referensi opsional).
- `(user_id)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).

**CHECK:**
- ``valid_to` IS NULL OR `valid_to` > `valid_from``

## 02 Periode dan akademik

### `academic_periods`
Periode akademik terpusat, beberapa periode boleh terbuka.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `university_id` | `BIGINT UNSIGNED` | Tidak | — | Institusi |
| `start_year` | `SMALLINT UNSIGNED` | Tidak | — | Tahun awal TA |
| `semester` | `ENUM('ODD','EVEN')` | Tidak | — | Ganjil/genap |
| `start_date` | `DATE` | Tidak | — | Awal semester |
| `end_date` | `DATE` | Tidak | — | Akhir semester |
| `proposal_due_at` | `DATETIME(6)` | Ya | — | Tenggat usulan UTC |
| `report_due_at` | `DATETIME(6)` | Ya | — | Tenggat LPJ UTC |
| `status` | `ENUM('DRAFT','OPEN','CLOSED')` | Tidak | 'DRAFT' | Status |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `university_id, start_year, semester`; `university_id, id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(university_id)` → `universities(id)`. 1:N (nullable jika kolom referensi opsional).

**CHECK:**
- ``end_date` >= `start_date``

### `unit_periods`
Konteks organisasi-semester; kebijakan pelaporan dan induk pada periode ditetapkan eksplisit.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `university_id` | `BIGINT UNSIGNED` | Tidak | — | Institusi |
| `unit_id` | `BIGINT UNSIGNED` | Tidak | — | Unit |
| `academic_period_id` | `BIGINT UNSIGNED` | Tidak | — | Periode |
| `parent_unit_period_id` | `BIGINT UNSIGNED` | Ya | — | Konteks induk pada semester |
| `requires_proposal` | `BOOLEAN` | Tidak | TRUE | Wajib usulan |
| `requires_report` | `BOOLEAN` | Tidak | TRUE | Wajib LPJ |
| `status` | `ENUM('DRAFT','OPEN','CLOSED')` | Tidak | 'DRAFT' | Status ruang kerja |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `unit_id, academic_period_id`; `academic_period_id, id`; `unit_id, id`; `unit_id, academic_period_id, id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(university_id, unit_id)` → `organizational_units(university_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(university_id, academic_period_id)` → `academic_periods(university_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(academic_period_id, parent_unit_period_id)` → `unit_periods(academic_period_id, id)`. 1:N (nullable jika kolom referensi opsional).

### `curricula`
Kurikulum per prodi; versi tidak diubah setelah dipakai.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_id` | `BIGINT UNSIGNED` | Tidak | — | Unit prodi |
| `code` | `VARCHAR(191)` | Tidak | — | Kode kurikulum |
| `name` | `VARCHAR(191)` | Tidak | — | Nama |
| `effective_year` | `SMALLINT UNSIGNED` | Tidak | — | Tahun berlaku |
| `active` | `BOOLEAN` | Tidak | TRUE | Aktif |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `unit_id, code`; `unit_id, id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(unit_id)` → `organizational_units(id)`. 1:N (nullable jika kolom referensi opsional).

### `curriculum_cohorts`
Pemetaan kurikulum menurut angkatan dan jalur masuk.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_id` | `BIGINT UNSIGNED` | Tidak | — | Prodi |
| `curriculum_id` | `BIGINT UNSIGNED` | Tidak | — | Kurikulum |
| `cohort_year` | `SMALLINT UNSIGNED` | Tidak | — | Angkatan |
| `entry_path` | `VARCHAR(191)` | Tidak | — | Jalur masuk; kode terkonfigurasi |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `unit_id, cohort_year, entry_path`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(unit_id, curriculum_id)` → `curricula(unit_id, id)`. 1:N (nullable jika kolom referensi opsional).

### `students`
Identitas minimum mahasiswa; NIM unik dalam institusi.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `university_id` | `BIGINT UNSIGNED` | Tidak | — | Institusi |
| `unit_id` | `BIGINT UNSIGNED` | Tidak | — | Prodi saat ini |
| `curriculum_id` | `BIGINT UNSIGNED` | Ya | — | Kurikulum prodi saat ini |
| `nim` | `VARCHAR(191)` | Tidak | — | NIM sebagai string |
| `name` | `VARCHAR(191)` | Tidak | — | Nama mahasiswa |
| `cohort_year` | `SMALLINT UNSIGNED` | Tidak | — | Angkatan |
| `entry_path` | `VARCHAR(191)` | Tidak | — | Jalur masuk |
| `active` | `BOOLEAN` | Tidak | TRUE | Aktif sebagai master |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `university_id, nim`; `university_id, id`.
**Indeks eksplisit:** `unit_id, cohort_year`.

**Foreign key:**
- `(university_id, unit_id)` → `organizational_units(university_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(unit_id, curriculum_id)` → `curricula(unit_id, id)`. 1:N (nullable jika kolom referensi opsional).

### `student_semester_records`
Status historis satu mahasiswa per semester, termasuk prodi/kurikulum pada semester.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `university_id` | `BIGINT UNSIGNED` | Tidak | — | Institusi |
| `academic_period_id` | `BIGINT UNSIGNED` | Tidak | — | Periode |
| `unit_id` | `BIGINT UNSIGNED` | Tidak | — | Prodi pada periode |
| `unit_period_id` | `BIGINT UNSIGNED` | Tidak | — | Konteks unit periode |
| `student_id` | `BIGINT UNSIGNED` | Tidak | — | Mahasiswa |
| `curriculum_id` | `BIGINT UNSIGNED` | Ya | — | Kurikulum pada periode |
| `status` | `VARCHAR(191)` | Tidak | — | Kode status; UNKNOWN untuk data belum diketahui |
| `source` | `VARCHAR(191)` | Tidak | — | Sumber resmi |
| `observed_at` | `DATETIME(6)` | Tidak | — | Tanggal cut-off pengamatan |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `student_id, academic_period_id`.
**Indeks eksplisit:** `unit_period_id, status`.

**Foreign key:**
- `(university_id, student_id)` → `students(university_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(university_id, academic_period_id)` → `academic_periods(university_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(university_id, unit_id)` → `organizational_units(university_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(unit_id, academic_period_id, unit_period_id)` → `unit_periods(unit_id, academic_period_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(unit_id, curriculum_id)` → `curricula(unit_id, id)`. 1:N (nullable jika kolom referensi opsional).

### `lecturers`
Individu dosen unik di institusi; penugasan lintas prodi terpisah.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `university_id` | `BIGINT UNSIGNED` | Tidak | — | Institusi |
| `homebase_unit_id` | `BIGINT UNSIGNED` | Tidak | — | Homebase |
| `personnel_code` | `VARCHAR(191)` | Tidak | — | Kode SDM stabil |
| `nidn` | `VARCHAR(191)` | Ya | — | NIDN/NIDK bila ada |
| `name` | `VARCHAR(191)` | Tidak | — | Nama dan gelar |
| `education` | `VARCHAR(191)` | Ya | — | Pendidikan terakhir |
| `academic_rank` | `VARCHAR(191)` | Ya | — | Jabatan fungsional |
| `active` | `BOOLEAN` | Tidak | TRUE | Aktif |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `university_id, personnel_code`; `university_id, nidn`; `university_id, id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(university_id, homebase_unit_id)` → `organizational_units(university_id, id)`. 1:N (nullable jika kolom referensi opsional).

### `lecturer_assignments`
Penugasan dosen pada unit/semester; satu dosen dapat muncul di beberapa unit.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `lecturer_id` | `BIGINT UNSIGNED` | Tidak | — | Dosen |
| `unit_period_id` | `BIGINT UNSIGNED` | Tidak | — | Konteks semester |
| `assignment_type` | `VARCHAR(191)` | Tidak | — | Jenis penugasan |
| `qualification_snapshot` | `JSON` | Ya | — | Kualifikasi dan homebase pada periode |
| `source` | `VARCHAR(191)` | Tidak | — | Sumber |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `lecturer_id, unit_period_id, assignment_type`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(lecturer_id)` → `lecturers(id)`. 1:N (nullable jika kolom referensi opsional).
- `(unit_period_id)` → `unit_periods(id)`. 1:N (nullable jika kolom referensi opsional).

### `courses`
Master mata kuliah per prodi.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_id` | `BIGINT UNSIGNED` | Tidak | — | Prodi |
| `code` | `VARCHAR(191)` | Tidak | — | Kode MK |
| `name` | `VARCHAR(191)` | Tidak | — | Nama mata kuliah |
| `active` | `BOOLEAN` | Tidak | TRUE | Aktif |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `unit_id, code`; `unit_id, id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(unit_id)` → `organizational_units(id)`. 1:N (nullable jika kolom referensi opsional).

### `curriculum_courses`
Mata kuliah dalam kurikulum; SKS dan semester bervariasi.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_id` | `BIGINT UNSIGNED` | Tidak | — | Prodi |
| `curriculum_id` | `BIGINT UNSIGNED` | Tidak | — | Kurikulum |
| `course_id` | `BIGINT UNSIGNED` | Tidak | — | Mata kuliah |
| `semester_no` | `TINYINT UNSIGNED` | Tidak | — | Semester rekomendasi |
| `credits` | `DECIMAL(5,2)` | Tidak | — | SKS |
| `course_type` | `ENUM('REQUIRED','ELECTIVE')` | Tidak | — | Jenis |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `curriculum_id, course_id`; `unit_id, id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(unit_id, curriculum_id)` → `curricula(unit_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(unit_id, course_id)` → `courses(unit_id, id)`. 1:N (nullable jika kolom referensi opsional).

**CHECK:**
- ``semester_no` > 0`
- ``credits` > 0`

### `course_offerings`
Penawaran MK per semester/kelas; RPS dikelola di tabel versi.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_id` | `BIGINT UNSIGNED` | Tidak | — | Prodi |
| `unit_period_id` | `BIGINT UNSIGNED` | Tidak | — | Konteks semester |
| `curriculum_course_id` | `BIGINT UNSIGNED` | Tidak | — | MK kurikulum |
| `class_code` | `VARCHAR(191)` | Tidak | — | Kode kelas/kelompok |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `unit_period_id, curriculum_course_id, class_code`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(unit_id, unit_period_id)` → `unit_periods(unit_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(unit_id, curriculum_course_id)` → `curriculum_courses(unit_id, id)`. 1:N (nullable jika kolom referensi opsional).

### `rps_versions`
Riwayat dokumen RPS untuk penawaran MK.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `course_offering_id` | `BIGINT UNSIGNED` | Tidak | — | Penawaran MK |
| `version_no` | `INT UNSIGNED` | Tidak | — | Versi |
| `status` | `ENUM('DRAFT','SUBMITTED','VALIDATED','NEEDS_CORRECTION')` | Tidak | — | Status RPS |
| `storage_key` | `VARCHAR(191)` | Ya | — | Objek berkas immutable |
| `validated_by` | `BIGINT UNSIGNED` | Ya | — | Validator |
| `validated_at` | `DATETIME(6)` | Ya | — | Waktu validasi |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `course_offering_id, version_no`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(course_offering_id)` → `course_offerings(id)`. 1:N (nullable jika kolom referensi opsional).
- `(validated_by)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).

### `academic_records`
Data pendukung tridharma/tugas akhir/prestasi/mitra/fasilitas; ekstensi jenis berbasis schema JSON tervalidasi, rekap atau individu.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_period_id` | `BIGINT UNSIGNED` | Tidak | — | Konteks semester |
| `record_type` | `ENUM('THESIS','RESEARCH','PUBLICATION','COMMUNITY_SERVICE','ACHIEVEMENT','PARTNERSHIP','FACILITY')` | Tidak | — | Jenis |
| `external_key` | `VARCHAR(191)` | Tidak | — | Kunci sumber stabil pada jenis/konteks |
| `identity_key` | `VARCHAR(191)` | Ya | — | Kunci objek lintas unit untuk dedup jika ada |
| `title` | `VARCHAR(191)` | Tidak | — | Nama/judul |
| `record_date` | `DATE` | Ya | — | Tanggal |
| `data_level` | `ENUM('ITEM','AGGREGATE')` | Tidak | — | Butir atau rekap |
| `details` | `JSON` | Tidak | — | Payload sesuai schema jenis dan versi |
| `schema_version` | `INT UNSIGNED` | Tidak | 1 | Versi schema payload |
| `source` | `VARCHAR(191)` | Tidak | — | Sumber |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `unit_period_id, record_type, external_key`.
**Indeks eksplisit:** `record_type, identity_key`.

**Foreign key:**
- `(unit_period_id)` → `unit_periods(id)`. 1:N (nullable jika kolom referensi opsional).

### `import_batches`
Riwayat impor CSV/XLSX atau API, preview, komit dan rekonsiliasi.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_period_id` | `BIGINT UNSIGNED` | Tidak | — | Konteks |
| `requested_by` | `BIGINT UNSIGNED` | Tidak | — | Pengguna |
| `dataset` | `VARCHAR(191)` | Tidak | — | Jenis dataset |
| `source_key` | `VARCHAR(191)` | Tidak | — | Objek sumber privat |
| `source_hash` | `CHAR(64)` | Tidak | — | SHA-256 |
| `status` | `ENUM('PREVIEW','VALIDATED','COMMITTED','FAILED')` | Tidak | — | Status |
| `summary` | `JSON` | Ya | — | Ringkasan hasil |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** —.
**Indeks eksplisit:** —.

**Foreign key:**
- `(unit_period_id)` → `unit_periods(id)`. 1:N (nullable jika kolom referensi opsional).
- `(requested_by)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).

### `import_rows`
Hasil validasi baris impor; payload dibatasi dan diretentikan.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `import_batch_id` | `BIGINT UNSIGNED` | Tidak | — | Batch |
| `row_no` | `INT UNSIGNED` | Tidak | — | Nomor baris |
| `status` | `ENUM('VALID','INVALID','DUPLICATE','IMPORTED')` | Tidak | — | Hasil |
| `errors` | `JSON` | Ya | — | Kesalahan per kolom |
| `normalized_payload` | `JSON` | Ya | — | Data untuk preview |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `import_batch_id, row_no`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(import_batch_id)` → `import_batches(id)`. 1:N (nullable jika kolom referensi opsional).

## 03 Perencanaan dan dokumen

### `program_categories`
Kategori kegiatan terkonfigurasi dan berversi; diwariskan/override lewat kode.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_id` | `BIGINT UNSIGNED` | Tidak | — | Unit sumber |
| `code` | `VARCHAR(191)` | Tidak | — | Kode bidang |
| `version_no` | `INT UNSIGNED` | Tidak | — | Versi |
| `name` | `VARCHAR(191)` | Tidak | — | Nama bidang |
| `active` | `BOOLEAN` | Tidak | TRUE | Aktif |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `unit_id, code, version_no`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(unit_id)` → `organizational_units(id)`. 1:N (nullable jika kolom referensi opsional).

### `strategic_standards`
Sasaran renstra, mutu dan akreditasi yang dapat dikonfigurasi.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_id` | `BIGINT UNSIGNED` | Tidak | — | Unit sumber |
| `standard_type` | `ENUM('STRATEGIC','QUALITY','ACCREDITATION')` | Tidak | — | Jenis |
| `code` | `VARCHAR(191)` | Tidak | — | Kode |
| `version_no` | `INT UNSIGNED` | Tidak | — | Versi |
| `title` | `VARCHAR(191)` | Tidak | — | Judul |
| `description` | `TEXT` | Ya | — | Deskripsi |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `unit_id, standard_type, code, version_no`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(unit_id)` → `organizational_units(id)`. 1:N (nullable jika kolom referensi opsional).

### `report_templates`
Katalog template per unit dan tipe dokumen.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_id` | `BIGINT UNSIGNED` | Tidak | — | Unit sumber |
| `document_type` | `ENUM('PROPOSAL','LPJ')` | Tidak | — | Jenis |
| `code` | `VARCHAR(191)` | Tidak | — | Kode |
| `name` | `VARCHAR(191)` | Tidak | — | Nama |
| `active` | `BOOLEAN` | Tidak | TRUE | Aktif |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `unit_id, document_type, code`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(unit_id)` → `organizational_units(id)`. 1:N (nullable jika kolom referensi opsional).

### `report_template_versions`
Template immutable; konfigurasi kolom target, heading, render engine.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `template_id` | `BIGINT UNSIGNED` | Tidak | — | Template |
| `version_no` | `INT UNSIGNED` | Tidak | — | Versi |
| `storage_key` | `VARCHAR(191)` | Tidak | — | Berkas template privat |
| `sha256` | `CHAR(64)` | Tidak | — | Hash template |
| `display_config` | `JSON` | Tidak | — | Konfigurasi termasuk show_target |
| `active` | `BOOLEAN` | Tidak | TRUE | Dapat dipilih |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `template_id, version_no`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(template_id)` → `report_templates(id)`. 1:N (nullable jika kolom referensi opsional).

### `documents`
Dokumen utama unik per konteks dan jenis; baseline pertama usulan dan final aktif.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_period_id` | `BIGINT UNSIGNED` | Tidak | — | Konteks |
| `document_type` | `ENUM('PROPOSAL','LPJ')` | Tidak | — | Jenis dokumen |
| `baseline_version_id` | `BIGINT UNSIGNED` | Ya | — | Versi usulan pertama disahkan; immutable |
| `active_version_id` | `BIGINT UNSIGNED` | Ya | — | Versi APPROVED aktif |
| `lock_version` | `INT UNSIGNED` | Tidak | 0 | Optimistic version |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `unit_period_id, document_type`; `unit_period_id, id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(unit_period_id)` → `unit_periods(id)`. 1:N (nullable jika kolom referensi opsional).
- `(id, baseline_version_id)` → `document_versions(document_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(id, active_version_id)` → `document_versions(document_id, id)`. 1:N (nullable jika kolom referensi opsional).

**CHECK:**
- ``document_type`='PROPOSAL' OR `baseline_version_id` IS NULL`

### `document_versions`
Versi usulan/LPJ dan narasi; satu draft/review aktif dan satu APPROVED per dokumen.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `document_id` | `BIGINT UNSIGNED` | Tidak | — | Dokumen utama |
| `parent_version_id` | `BIGINT UNSIGNED` | Ya | — | Versi asal |
| `template_version_id` | `BIGINT UNSIGNED` | Ya | — | Versi template |
| `version_no` | `INT UNSIGNED` | Tidak | — | Nomor versi |
| `status` | `ENUM('DRAFT','SUBMITTED','IN_REVIEW','REVISION_REQUIRED','APPROVED','REJECTED','SUPERSEDED')` | Tidak | 'DRAFT' | Status bisnis |
| `version_kind` | `ENUM('INITIAL','REVISION','ADDENDUM')` | Tidak | — | Jenis perubahan |
| `reason` | `TEXT` | Ya | — | Alasan perubahan |
| `narrative_json` | `JSON` | Tidak | — | Narasi bagian dokumen |
| `cutoff_at` | `DATETIME(6)` | Ya | — | Batas data UTC |
| `created_by` | `BIGINT UNSIGNED` | Tidak | — | Penyusun |
| `submitted_by` | `BIGINT UNSIGNED` | Ya | — | Pengaju |
| `submitted_at` | `DATETIME(6)` | Ya | — | Waktu pengajuan |
| `approved_at` | `DATETIME(6)` | Ya | — | Waktu disahkan |
| `lock_version` | `INT UNSIGNED` | Tidak | 0 | Optimistic version |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |
| `working_slot` | `TINYINT UNSIGNED` (generated) | Ya | `CASE WHEN `status` IN ('DRAFT','SUBMITTED','IN_REVIEW') THEN 1 ELSE NULL END` | Satu versi kerja aktif |
| `approved_slot` | `TINYINT UNSIGNED` (generated) | Ya | `CASE WHEN `status`='APPROVED' THEN 1 ELSE NULL END` | Satu versi final aktif |

**PK:** `id`. **Unique:** `document_id, version_no`; `document_id, id`; `document_id, working_slot`; `document_id, approved_slot`.
**Indeks eksplisit:** `status, submitted_at`.

**Foreign key:**
- `(document_id)` → `documents(id)`. 1:N (nullable jika kolom referensi opsional).
- `(document_id, parent_version_id)` → `document_versions(document_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(template_version_id)` → `report_template_versions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(created_by)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).
- `(submitted_by)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).

**CHECK:**
- ``version_no` > 0`

### `work_programs`
ID kegiatan stabil lintas revisi; pemilik tunggal, dokumen usulan tunggal.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_period_id` | `BIGINT UNSIGNED` | Tidak | — | Konteks pemilik |
| `proposal_document_id` | `BIGINT UNSIGNED` | Tidak | — | Dokumen jenis PROPOSAL |
| `code` | `VARCHAR(191)` | Tidak | — | Kode kegiatan unik dalam konteks |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `unit_period_id, code`; `proposal_document_id, id`; `unit_period_id, id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(unit_period_id, proposal_document_id)` → `documents(unit_period_id, id)`. 1:N (nullable jika kolom referensi opsional).

### `work_program_versions`
Isi kegiatan pada suatu versi usulan; baseline tidak berubah ketika addendum disahkan.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `proposal_document_id` | `BIGINT UNSIGNED` | Tidak | — | Usulan utama |
| `document_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi usulan |
| `work_program_id` | `BIGINT UNSIGNED` | Tidak | — | ID kegiatan stabil |
| `category_id` | `BIGINT UNSIGNED` | Tidak | — | Kategori versi |
| `title` | `VARCHAR(191)` | Tidak | — | Nama kegiatan |
| `background` | `TEXT` | Ya | — | Latar belakang |
| `objective` | `TEXT` | Tidak | — | Tujuan |
| `priority` | `ENUM('LOW','MEDIUM','HIGH')` | Tidak | — | Prioritas |
| `planned_output` | `TEXT` | Tidak | — | Luaran |
| `support_needed` | `TEXT` | Ya | — | Dukungan sumber daya, bukan transaksi |
| `disposition` | `ENUM('INCLUDED','REMOVED')` | Tidak | 'INCLUDED' | Keanggotaan rencana |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `document_version_id, work_program_id`; `work_program_id, id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(proposal_document_id, document_version_id)` → `document_versions(document_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(proposal_document_id, work_program_id)` → `work_programs(proposal_document_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(category_id)` → `program_categories(id)`. 1:N (nullable jika kolom referensi opsional).

### `program_schedules`
Jadwal kegiatan satu atau beberapa rentang per versi.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `program_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi kegiatan |
| `start_date` | `DATE` | Tidak | — | Mulai |
| `end_date` | `DATE` | Tidak | — | Selesai |
| `description` | `VARCHAR(191)` | Ya | — | Keterangan |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** —.
**Indeks eksplisit:** —.

**Foreign key:**
- `(program_version_id)` → `work_program_versions(id)`. 1:N (nullable jika kolom referensi opsional).

**CHECK:**
- ``end_date` >= `start_date``

### `program_targets`
Target dan indikator keberhasilan kegiatan pada versi usulan.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `program_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi kegiatan |
| `label` | `VARCHAR(191)` | Tidak | — | Indikator/target |
| `target_value` | `DECIMAL(18,4)` | Ya | — | Target numerik |
| `unit` | `VARCHAR(191)` | Ya | — | Satuan |
| `target_text` | `TEXT` | Ya | — | Target kualitatif |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** —.
**Indeks eksplisit:** —.

**Foreign key:**
- `(program_version_id)` → `work_program_versions(id)`. 1:N (nullable jika kolom referensi opsional).

**CHECK:**
- ``target_value` IS NOT NULL OR `target_text` IS NOT NULL`

### `program_participants`
Unit peserta per versi kegiatan; rencana lama tetap utuh.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `program_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi kegiatan |
| `participant_unit_period_id` | `BIGINT UNSIGNED` | Tidak | — | Unit peserta pada semester sama |
| `planned_contribution` | `TEXT` | Tidak | — | Peran kontribusi |
| `can_input_contribution` | `BOOLEAN` | Tidak | TRUE | Boleh input kontribusi |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `program_version_id, participant_unit_period_id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(program_version_id)` → `work_program_versions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(participant_unit_period_id)` → `unit_periods(id)`. 1:N (nullable jika kolom referensi opsional).

### `program_pic_assignments`
PIC per versi kegiatan dan ruang kontribusi; akses realisasi mengikuti rencana aktif/otorisasi.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `program_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi kegiatan |
| `user_id` | `BIGINT UNSIGNED` | Tidak | — | PIC |
| `participant_unit_period_id` | `BIGINT UNSIGNED` | Ya | — | Konteks PIC peserta; NULL untuk pemilik |
| `responsibility` | `VARCHAR(191)` | Tidak | — | Tanggung jawab |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |
| `pic_scope_key` | `BIGINT UNSIGNED` (generated) | Ya | `COALESCE(`participant_unit_period_id`, 0)` | NULL pemilik dinormalisasi 0 untuk unique |

**PK:** `id`. **Unique:** `program_version_id, user_id, pic_scope_key`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(program_version_id)` → `work_program_versions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(user_id)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).
- `(program_version_id, participant_unit_period_id)` → `program_participants(program_version_id, participant_unit_period_id)`. 1:N (nullable jika kolom referensi opsional).

### `program_standard_links`
Pemetaan sasaran strategis/mutu/akreditasi per versi kegiatan.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `program_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi kegiatan |
| `standard_id` | `BIGINT UNSIGNED` | Tidak | — | Standar |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `program_version_id, standard_id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(program_version_id)` → `work_program_versions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(standard_id)` → `strategic_standards(id)`. 1:N (nullable jika kolom referensi opsional).

## 04 Realisasi dan bukti

### `program_realizations`
Log realisasi append-only per kegiatan, kondisi terbaru berdasarkan sequence_no.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `work_program_id` | `BIGINT UNSIGNED` | Tidak | — | Kegiatan |
| `program_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi rencana yang digunakan |
| `sequence_no` | `INT UNSIGNED` | Tidak | — | Nomor catatan |
| `actual_date` | `DATE` | Ya | — | Tanggal aktivitas |
| `status` | `ENUM('NOT_STARTED','IN_PROGRESS','COMPLETED','POSTPONED','CANCELLED')` | Tidak | — | Status pelaksanaan |
| `progress` | `DECIMAL(5,2)` | Tidak | — | Progress 0-100 |
| `result` | `TEXT` | Ya | — | Hasil |
| `output` | `TEXT` | Ya | — | Luaran |
| `obstacle` | `TEXT` | Ya | — | Kendala |
| `follow_up` | `TEXT` | Ya | — | Catatan tindak lanjut |
| `reason` | `TEXT` | Ya | — | Alasan perubahan/koreksi/penundaan |
| `created_by` | `BIGINT UNSIGNED` | Tidak | — | Penginput |
| `official` | `BOOLEAN` | Tidak | FALSE | Resmi setelah otorisasi yang sah |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `work_program_id, sequence_no`.
**Indeks eksplisit:** `work_program_id, official, sequence_no`.

**Foreign key:**
- `(work_program_id, program_version_id)` → `work_program_versions(work_program_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(created_by)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).

**CHECK:**
- ``progress` BETWEEN 0 AND 100`
- ``status` <> 'NOT_STARTED' OR `progress`=0`
- ``status` <> 'COMPLETED' OR (`progress`=100 AND `result` IS NOT NULL AND `output` IS NOT NULL)`
- ``status` NOT IN ('POSTPONED','CANCELLED') OR `reason` IS NOT NULL`

### `program_contributions`
Catatan kontribusi unit peserta, bukan kegiatan utama baru.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `work_program_id` | `BIGINT UNSIGNED` | Tidak | — | Kegiatan induk |
| `program_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi rencana |
| `participant_unit_period_id` | `BIGINT UNSIGNED` | Tidak | — | Unit peserta |
| `sequence_no` | `INT UNSIGNED` | Tidak | — | Riwayat kontribusi |
| `contribution` | `TEXT` | Tidak | — | Uraian aktual |
| `participant_count` | `INT UNSIGNED` | Ya | — | Jumlah peserta jika diketahui |
| `participant_keys` | `JSON` | Ya | — | Kunci stabil dedup jika tersedia |
| `created_by` | `BIGINT UNSIGNED` | Tidak | — | Penginput |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `work_program_id, participant_unit_period_id, sequence_no`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(work_program_id, program_version_id)` → `work_program_versions(work_program_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(program_version_id, participant_unit_period_id)` → `program_participants(program_version_id, participant_unit_period_id)`. 1:N (nullable jika kolom referensi opsional).
- `(created_by)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).

### `evidences`
ID bukti stabil, pemilik unit periode, kode indeks.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_period_id` | `BIGINT UNSIGNED` | Tidak | — | Konteks pemilik |
| `code` | `VARCHAR(191)` | Tidak | — | Kode bukti |
| `title` | `VARCHAR(191)` | Tidak | — | Judul |
| `created_by` | `BIGINT UNSIGNED` | Tidak | — | Pengunggah |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `unit_period_id, code`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(unit_period_id)` → `unit_periods(id)`. 1:N (nullable jika kolom referensi opsional).
- `(created_by)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).

### `evidence_versions`
Versi berkas/tautan bukti; file immutable, status scan terpisah.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `evidence_id` | `BIGINT UNSIGNED` | Tidak | — | Bukti |
| `version_no` | `INT UNSIGNED` | Tidak | — | Versi |
| `kind` | `ENUM('FILE','LINK')` | Tidak | — | Tipe bukti |
| `storage_key` | `VARCHAR(191)` | Ya | — | Objek berkas privat |
| `external_url` | `TEXT` | Ya | — | Tautan eksternal |
| `sha256` | `CHAR(64)` | Ya | — | Hash byte file |
| `mime_type` | `VARCHAR(191)` | Ya | — | MIME terdeteksi |
| `size_bytes` | `BIGINT UNSIGNED` | Ya | — | Ukuran file |
| `evidence_date` | `DATE` | Ya | — | Tanggal bukti |
| `source` | `VARCHAR(191)` | Tidak | — | Sumber bukti |
| `scan_status` | `ENUM('PENDING','CLEAN','QUARANTINED','FAILED','NOT_APPLICABLE')` | Tidak | — | Status teknis |
| `verification_status` | `ENUM('UNVERIFIED','VERIFIED','NEEDS_CORRECTION')` | Tidak | 'UNVERIFIED' | Status bisnis |
| `uploaded_by` | `BIGINT UNSIGNED` | Tidak | — | Pengunggah |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `evidence_id, version_no`; `storage_key`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(evidence_id)` → `evidences(id)`. 1:N (nullable jika kolom referensi opsional).
- `(uploaded_by)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).

**CHECK:**
- `(`kind`='FILE' AND `storage_key` IS NOT NULL AND `sha256` IS NOT NULL AND `external_url` IS NULL) OR (`kind`='LINK' AND `external_url` IS NOT NULL AND `storage_key` IS NULL)`

### `evidence_reviews`
Riwayat verifikasi/revokasi bukti.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `evidence_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi bukti |
| `actor_assignment_id` | `BIGINT UNSIGNED` | Tidak | — | Mandat reviewer |
| `decision` | `ENUM('VERIFIED','NEEDS_CORRECTION','REVOKED')` | Tidak | — | Keputusan |
| `note` | `TEXT` | Ya | — | Catatan/alasan |
| `decided_at` | `DATETIME(6)` | Tidak | — | Waktu keputusan |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** —.
**Indeks eksplisit:** —.

**Foreign key:**
- `(evidence_version_id)` → `evidence_versions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(actor_assignment_id)` → `user_role_assignments(id)`. 1:N (nullable jika kolom referensi opsional).

### `realization_evidence_links`
Bukti persis untuk catatan realisasi.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `realization_id` | `BIGINT UNSIGNED` | Tidak | — | Realisasi |
| `evidence_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi bukti |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `realization_id, evidence_version_id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(realization_id)` → `program_realizations(id)`. 1:N (nullable jika kolom referensi opsional).
- `(evidence_version_id)` → `evidence_versions(id)`. 1:N (nullable jika kolom referensi opsional).

### `contribution_evidence_links`
Bukti untuk kontribusi peserta.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `contribution_id` | `BIGINT UNSIGNED` | Tidak | — | Kontribusi |
| `evidence_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi bukti |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `contribution_id, evidence_version_id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(contribution_id)` → `program_contributions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(evidence_version_id)` → `evidence_versions(id)`. 1:N (nullable jika kolom referensi opsional).

## 05 Kinerja, evaluasi dan RTL

### `performance_indicators`
Identitas stabil katalog indikator pada unit sumber.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_id` | `BIGINT UNSIGNED` | Tidak | — | Unit sumber |
| `code` | `VARCHAR(191)` | Tidak | — | Kode |
| `active` | `BOOLEAN` | Tidak | TRUE | Aktif |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `unit_id, code`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(unit_id)` → `organizational_units(id)`. 1:N (nullable jika kolom referensi opsional).

### `indicator_versions`
Definisi KPI immutable setelah digunakan; versi dan metode agregasi.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `indicator_id` | `BIGINT UNSIGNED` | Tidak | — | Indikator |
| `version_no` | `INT UNSIGNED` | Tidak | — | Versi |
| `name` | `VARCHAR(191)` | Tidak | — | Nama KPI |
| `definition` | `TEXT` | Tidak | — | Definisi operasional |
| `unit` | `VARCHAR(191)` | Tidak | — | Satuan |
| `measurement_type` | `ENUM('NUMBER','RATIO','QUALITATIVE')` | Tidak | — | Tipe ukur |
| `direction` | `ENUM('MINIMUM','MAXIMUM','QUALITATIVE','NONE')` | Tidak | — | Arah target |
| `aggregation` | `ENUM('SUM','DISTINCT_COUNT','RATIO','WEIGHTED_MEAN','MANUAL','NONE')` | Tidak | — | Metode agregasi |
| `method_config` | `JSON` | Tidak | — | Rumus terdaftar, populasi, bobot, rubrik, pembulatan |
| `source` | `VARCHAR(191)` | Tidak | — | Sumber |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `indicator_id, version_no`; `indicator_id, id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(indicator_id)` → `performance_indicators(id)`. 1:N (nullable jika kolom referensi opsional).

### `indicator_assignments`
Penetapan KPI satu kali per unit/periode/indikator.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_period_id` | `BIGINT UNSIGNED` | Tidak | — | Konteks |
| `indicator_id` | `BIGINT UNSIGNED` | Tidak | — | Indikator |
| `active` | `BOOLEAN` | Tidak | TRUE | Aktif dalam katalog konteks |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `unit_period_id, indicator_id`; `indicator_id, id`; `unit_period_id, id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(unit_period_id)` → `unit_periods(id)`. 1:N (nullable jika kolom referensi opsional).
- `(indicator_id)` → `performance_indicators(id)`. 1:N (nullable jika kolom referensi opsional).

### `indicator_target_versions`
Versi target/rubrik dan definisi untuk penetapan KPI.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `indicator_id` | `BIGINT UNSIGNED` | Tidak | — | Indikator |
| `indicator_assignment_id` | `BIGINT UNSIGNED` | Tidak | — | Penetapan |
| `indicator_version_id` | `BIGINT UNSIGNED` | Tidak | — | Definisi |
| `version_no` | `INT UNSIGNED` | Tidak | — | Versi target |
| `target_value` | `DECIMAL(18,4)` | Ya | — | Target numerik; NULL berbeda dari nol |
| `rubric` | `JSON` | Ya | — | Rubrik kualitatif |
| `status` | `ENUM('DRAFT','APPROVED','SUPERSEDED')` | Tidak | — | Status |
| `reason` | `TEXT` | Ya | — | Alasan versi |
| `approved_by` | `BIGINT UNSIGNED` | Ya | — | Pejabat |
| `approved_at` | `DATETIME(6)` | Ya | — | Waktu pengesahan |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |
| `approved_slot` | `TINYINT UNSIGNED` (generated) | Ya | `CASE WHEN `status`='APPROVED' THEN 1 ELSE NULL END` | Satu target aktif |

**PK:** `id`. **Unique:** `indicator_assignment_id, version_no`; `indicator_assignment_id, id`; `indicator_assignment_id, approved_slot`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(indicator_id, indicator_assignment_id)` → `indicator_assignments(indicator_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(indicator_id, indicator_version_id)` → `indicator_versions(indicator_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(approved_by)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).

### `performance_results`
Versi hasil KPI; data kosong, nol, status evaluasi dan verifikasi dibedakan.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `indicator_assignment_id` | `BIGINT UNSIGNED` | Tidak | — | Penetapan |
| `target_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi target (boleh tanpa target numerik) |
| `version_no` | `INT UNSIGNED` | Tidak | — | Versi hasil |
| `actual_value` | `DECIMAL(18,4)` | Ya | — | Aktual numerik |
| `numerator` | `DECIMAL(18,4)` | Ya | — | Pembilang |
| `denominator` | `DECIMAL(18,4)` | Ya | — | Penyebut |
| `weight` | `DECIMAL(18,4)` | Ya | — | Bobot jika relevan |
| `actual_text` | `TEXT` | Ya | — | Aktual kualitatif |
| `achievement_percent` | `DECIMAL(18,4)` | Ya | — | Hasil persentase sesuai metode |
| `evaluation_status` | `ENUM('MET','NOT_MET','NOT_EVALUABLE')` | Tidak | — | Status evaluasi |
| `verification_status` | `ENUM('UNMEASURED','UNVERIFIED','NEEDS_CORRECTION','VERIFIED')` | Tidak | — | Status verifikasi |
| `source` | `VARCHAR(191)` | Ya | — | Sumber |
| `reason_code` | `VARCHAR(191)` | Ya | — | Kode alasan N/A/koreksi |
| `notes` | `TEXT` | Ya | — | Catatan |
| `recorded_by` | `BIGINT UNSIGNED` | Tidak | — | Penginput |
| `observed_at` | `DATETIME(6)` | Ya | — | Cut-off aktual |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `indicator_assignment_id, version_no`.
**Indeks eksplisit:** `indicator_assignment_id, verification_status, version_no`.

**Foreign key:**
- `(indicator_assignment_id, target_version_id)` → `indicator_target_versions(indicator_assignment_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(recorded_by)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).

**CHECK:**
- ``denominator` IS NULL OR `denominator` >= 0`
- ``weight` IS NULL OR `weight` >= 0`

### `performance_observations`
Butir data untuk dedup/rasio; kunci stabil dan definisi populasi harus disepakati.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `performance_result_id` | `BIGINT UNSIGNED` | Tidak | — | Versi hasil |
| `observation_key` | `VARCHAR(191)` | Tidak | — | Kunci dedup nonpublik |
| `numerator` | `DECIMAL(18,4)` | Ya | — | Kontribusi pembilang |
| `denominator` | `DECIMAL(18,4)` | Ya | — | Kontribusi penyebut |
| `value` | `DECIMAL(18,4)` | Ya | — | Kontribusi nilai |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `performance_result_id, observation_key`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(performance_result_id)` → `performance_results(id)`. 1:N (nullable jika kolom referensi opsional).

### `performance_reviews`
Riwayat verifikasi/koreksi hasil KPI.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `performance_result_id` | `BIGINT UNSIGNED` | Tidak | — | Versi hasil |
| `actor_assignment_id` | `BIGINT UNSIGNED` | Tidak | — | Mandat reviewer |
| `decision` | `ENUM('VERIFIED','NEEDS_CORRECTION','REVOKED')` | Tidak | — | Keputusan |
| `notes` | `TEXT` | Ya | — | Catatan |
| `decided_at` | `DATETIME(6)` | Tidak | — | Waktu keputusan |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** —.
**Indeks eksplisit:** —.

**Foreign key:**
- `(performance_result_id)` → `performance_results(id)`. 1:N (nullable jika kolom referensi opsional).
- `(actor_assignment_id)` → `user_role_assignments(id)`. 1:N (nullable jika kolom referensi opsional).

### `performance_evidence_links`
Bukti versi hasil KPI.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `performance_result_id` | `BIGINT UNSIGNED` | Tidak | — | Hasil |
| `evidence_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi bukti |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `performance_result_id, evidence_version_id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(performance_result_id)` → `performance_results(id)`. 1:N (nullable jika kolom referensi opsional).
- `(evidence_version_id)` → `evidence_versions(id)`. 1:N (nullable jika kolom referensi opsional).

### `indicator_standard_links`
Pemetaan definisi indikator ke standar mutu/akreditasi.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `indicator_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi indikator |
| `standard_id` | `BIGINT UNSIGNED` | Tidak | — | Standar |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `indicator_version_id, standard_id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(indicator_version_id)` → `indicator_versions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(standard_id)` → `strategic_standards(id)`. 1:N (nullable jika kolom referensi opsional).

### `evidence_standard_links`
Pemetaan versi bukti ke standar.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `evidence_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi bukti |
| `standard_id` | `BIGINT UNSIGNED` | Tidak | — | Standar |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `evidence_version_id, standard_id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(evidence_version_id)` → `evidence_versions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(standard_id)` → `strategic_standards(id)`. 1:N (nullable jika kolom referensi opsional).

### `evaluations`
Temuan evaluasi pada unit/periode; referensi kegiatan/hasil opsional untuk temuan umum.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_period_id` | `BIGINT UNSIGNED` | Tidak | — | Konteks |
| `work_program_id` | `BIGINT UNSIGNED` | Ya | — | Kegiatan terkait |
| `performance_result_id` | `BIGINT UNSIGNED` | Ya | — | Hasil KPI terkait |
| `achievement` | `TEXT` | Ya | — | Capaian |
| `gap` | `TEXT` | Tidak | — | Kesenjangan |
| `root_cause` | `TEXT` | Ya | — | Akar penyebab |
| `recommendation` | `TEXT` | Tidak | — | Rekomendasi |
| `priority` | `ENUM('LOW','MEDIUM','HIGH')` | Tidak | — | Prioritas |
| `created_by` | `BIGINT UNSIGNED` | Tidak | — | Penyusun |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** —.
**Indeks eksplisit:** —.

**Foreign key:**
- `(unit_period_id)` → `unit_periods(id)`. 1:N (nullable jika kolom referensi opsional).
- `(work_program_id)` → `work_programs(id)`. 1:N (nullable jika kolom referensi opsional).
- `(performance_result_id)` → `performance_results(id)`. 1:N (nullable jika kolom referensi opsional).
- `(created_by)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).

### `follow_up_actions`
ID RTL tetap; periode asal melalui evaluasi, status/tenggat dari riwayat.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `evaluation_id` | `BIGINT UNSIGNED` | Tidak | — | Temuan asal |
| `action` | `TEXT` | Tidak | — | Rencana tindak lanjut |
| `expected_output` | `TEXT` | Tidak | — | Luaran diharapkan |
| `created_by` | `BIGINT UNSIGNED` | Tidak | — | Pembuat |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** —.
**Indeks eksplisit:** —.

**Foreign key:**
- `(evaluation_id)` → `evaluations(id)`. 1:N (nullable jika kolom referensi opsional).
- `(created_by)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).

### `follow_up_records`
Riwayat pelaksanaan/carry-over RTL, satu ID RTL lintas periode.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `follow_up_id` | `BIGINT UNSIGNED` | Tidak | — | RTL |
| `unit_period_id` | `BIGINT UNSIGNED` | Tidak | — | Konteks penugasan pada periode |
| `sequence_no` | `INT UNSIGNED` | Tidak | — | Urutan riwayat |
| `pic_user_id` | `BIGINT UNSIGNED` | Tidak | — | PIC |
| `due_at` | `DATETIME(6)` | Tidak | — | Tenggat UTC |
| `status` | `ENUM('OPEN','IN_PROGRESS','COMPLETED','CANCELLED')` | Tidak | — | Status |
| `result` | `TEXT` | Ya | — | Hasil/catatan |
| `reason` | `TEXT` | Ya | — | Alasan carry-over/koreksi |
| `created_by` | `BIGINT UNSIGNED` | Tidak | — | Penginput |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `follow_up_id, sequence_no`.
**Indeks eksplisit:** `unit_period_id, status, due_at`.

**Foreign key:**
- `(follow_up_id)` → `follow_up_actions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(unit_period_id)` → `unit_periods(id)`. 1:N (nullable jika kolom referensi opsional).
- `(pic_user_id)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).
- `(created_by)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).

### `follow_up_evidence_links`
Bukti catatan RTL.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `follow_up_record_id` | `BIGINT UNSIGNED` | Tidak | — | Catatan RTL |
| `evidence_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi bukti |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `follow_up_record_id, evidence_version_id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(follow_up_record_id)` → `follow_up_records(id)`. 1:N (nullable jika kolom referensi opsional).
- `(evidence_version_id)` → `evidence_versions(id)`. 1:N (nullable jika kolom referensi opsional).

### `program_follow_up_links`
Pemetaan program versi baru dengan RTL asal.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `program_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi kegiatan |
| `follow_up_id` | `BIGINT UNSIGNED` | Tidak | — | RTL |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `program_version_id, follow_up_id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(program_version_id)` → `work_program_versions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(follow_up_id)` → `follow_up_actions(id)`. 1:N (nullable jika kolom referensi opsional).

## 06 Persetujuan, pelaporan dan audit

### `workflow_definitions`
Versi konfigurasi workflow per unit/jenis dokumen; finalisasi fakultas butuh mandat eksplisit.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_id` | `BIGINT UNSIGNED` | Tidak | — | Unit sumber |
| `document_type` | `ENUM('PROPOSAL','LPJ')` | Tidak | — | Jenis |
| `version_no` | `INT UNSIGNED` | Tidak | — | Versi |
| `active` | `BOOLEAN` | Tidak | FALSE | Aktif |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `unit_id, document_type, version_no`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(unit_id)` → `organizational_units(id)`. 1:N (nullable jika kolom referensi opsional).

### `workflow_steps`
Langkah konfigurasi workflow: peran, cakupan, dan pemisahan tugas.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `workflow_definition_id` | `BIGINT UNSIGNED` | Tidak | — | Definisi |
| `step_no` | `INT UNSIGNED` | Tidak | — | Urutan |
| `role_id` | `BIGINT UNSIGNED` | Tidak | — | Peran approver/reviewer |
| `unit_relation` | `ENUM('SELF','PARENT','UNIVERSITY','EXPLICIT')` | Tidak | — | Lokasi mandat |
| `explicit_unit_id` | `BIGINT UNSIGNED` | Ya | — | Unit jika EXPLICIT |
| `separate_requester` | `BOOLEAN` | Tidak | TRUE | Larang self approval |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `workflow_definition_id, step_no`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(workflow_definition_id)` → `workflow_definitions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(role_id)` → `roles(id)`. 1:N (nullable jika kolom referensi opsional).
- `(explicit_unit_id)` → `organizational_units(id)`. 1:N (nullable jika kolom referensi opsional).

**CHECK:**
- ``step_no` > 0`
- ``unit_relation` <> 'EXPLICIT' OR `explicit_unit_id` IS NOT NULL`

### `document_review_steps`
Snapshot tahapan review setelah pengajuan; urutan dan mandat tetap, otorisasi aktual dicek ulang.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `document_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi pengajuan |
| `workflow_step_id` | `BIGINT UNSIGNED` | Tidak | — | Asal konfigurasi |
| `step_no` | `INT UNSIGNED` | Tidak | — | Urutan |
| `role_id` | `BIGINT UNSIGNED` | Tidak | — | Peran efektif |
| `reviewer_unit_id` | `BIGINT UNSIGNED` | Tidak | — | Unit reviewer efektif |
| `separate_requester` | `BOOLEAN` | Tidak | — | Pemisahan tugas |
| `status` | `ENUM('PENDING','ACTIVE','PASSED','STOPPED')` | Tidak | 'PENDING' | Status tahap |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |
| `active_slot` | `TINYINT UNSIGNED` (generated) | Ya | `CASE WHEN `status`='ACTIVE' THEN 1 ELSE NULL END` | Satu tahap aktif per versi |

**PK:** `id`. **Unique:** `document_version_id, step_no`; `document_version_id, id`; `document_version_id, active_slot`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(document_version_id)` → `document_versions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(workflow_step_id)` → `workflow_steps(id)`. 1:N (nullable jika kolom referensi opsional).
- `(role_id)` → `roles(id)`. 1:N (nullable jika kolom referensi opsional).
- `(reviewer_unit_id)` → `organizational_units(id)`. 1:N (nullable jika kolom referensi opsional).

### `document_events`
Riwayat pengajuan, keputusan tahap, finalisasi, perubahan versi; append-only.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `document_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi |
| `review_step_id` | `BIGINT UNSIGNED` | Ya | — | Tahap jika ada |
| `actor_assignment_id` | `BIGINT UNSIGNED` | Ya | — | Mandat aktor; NULL untuk sistem |
| `event_type` | `VARCHAR(191)` | Tidak | — | Kode event workflow |
| `from_status` | `VARCHAR(191)` | Ya | — | Status asal |
| `to_status` | `VARCHAR(191)` | Ya | — | Status tujuan |
| `note` | `TEXT` | Ya | — | Alasan/catatan |
| `idempotency_key` | `VARCHAR(191)` | Tidak | — | Kunci event unik |
| `occurred_at` | `DATETIME(6)` | Tidak | — | Waktu UTC |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `idempotency_key`.
**Indeks eksplisit:** `document_version_id, occurred_at`.

**Foreign key:**
- `(document_version_id)` → `document_versions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(document_version_id, review_step_id)` → `document_review_steps(document_version_id, id)`. 1:N (nullable jika kolom referensi opsional).
- `(actor_assignment_id)` → `user_role_assignments(id)`. 1:N (nullable jika kolom referensi opsional).

### `authorization_requests`
Otorisasi pengecualian, koreksi, addendum, pembukaan periode, revisi final. Target ditautkan eksplisit; jenis divalidasi service.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `unit_period_id` | `BIGINT UNSIGNED` | Tidak | — | Konteks |
| `request_type` | `ENUM('REOPEN_PERIOD','REVISE_FINAL','ADDENDUM','CANCEL_PROGRAM','CORRECT_REALIZATION','EVIDENCE_EXCEPTION','KPI_CORRECTION','SOURCE_EXCEPTION','REPORT_EXCEPTION','TARGET_CHANGE')` | Tidak | — | Jenis |
| `document_version_id` | `BIGINT UNSIGNED` | Ya | — | Versi terkait |
| `work_program_id` | `BIGINT UNSIGNED` | Ya | — | Program terkait |
| `performance_result_id` | `BIGINT UNSIGNED` | Ya | — | KPI terkait |
| `evidence_version_id` | `BIGINT UNSIGNED` | Ya | — | Bukti terkait |
| `indicator_assignment_id` | `BIGINT UNSIGNED` | Ya | — | Penetapan target terkait |
| `follow_up_id` | `BIGINT UNSIGNED` | Ya | — | RTL terkait |
| `source_unit_period_id` | `BIGINT UNSIGNED` | Ya | — | Unit sumber pengecualian |
| `requested_by` | `BIGINT UNSIGNED` | Tidak | — | Pengaju |
| `reason` | `TEXT` | Tidak | — | Alasan |
| `status` | `ENUM('PENDING','APPROVED','REJECTED','CONSUMED')` | Tidak | — | Keputusan |
| `decided_assignment_id` | `BIGINT UNSIGNED` | Ya | — | Mandat pemutus |
| `decision_note` | `TEXT` | Ya | — | Catatan keputusan |
| `decided_at` | `DATETIME(6)` | Ya | — | Waktu keputusan |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** —.
**Indeks eksplisit:** `unit_period_id, request_type, status`.

**Foreign key:**
- `(unit_period_id)` → `unit_periods(id)`. 1:N (nullable jika kolom referensi opsional).
- `(document_version_id)` → `document_versions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(work_program_id)` → `work_programs(id)`. 1:N (nullable jika kolom referensi opsional).
- `(performance_result_id)` → `performance_results(id)`. 1:N (nullable jika kolom referensi opsional).
- `(evidence_version_id)` → `evidence_versions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(indicator_assignment_id)` → `indicator_assignments(id)`. 1:N (nullable jika kolom referensi opsional).
- `(follow_up_id)` → `follow_up_actions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(source_unit_period_id)` → `unit_periods(id)`. 1:N (nullable jika kolom referensi opsional).
- `(requested_by)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).
- `(decided_assignment_id)` → `user_role_assignments(id)`. 1:N (nullable jika kolom referensi opsional).

### `document_snapshots`
Snapshot immutable per versi pengajuan; payload berisi data/narasi/definisi dan sumber yang digunakan.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `document_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi dokumen |
| `baseline_version_id` | `BIGINT UNSIGNED` | Ya | — | Baseline usulan awal terkait |
| `plan_version_id` | `BIGINT UNSIGNED` | Ya | — | Versi rencana aktif terkait |
| `cutoff_at` | `DATETIME(6)` | Tidak | — | Batas waktu data |
| `schema_version` | `INT UNSIGNED` | Tidak | 1 | Versi schema snapshot |
| `payload` | `JSON` | Tidak | — | Isi snapshot canonical termasuk data, profil, angka, metode, pejabat |
| `sha256` | `CHAR(64)` | Tidak | — | Hash payload canonical |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `document_version_id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(document_version_id)` → `document_versions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(baseline_version_id)` → `document_versions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(plan_version_id)` → `document_versions(id)`. 1:N (nullable jika kolom referensi opsional).

### `snapshot_evidences`
Indeks bukti immutable pada snapshot, merujuk versi file persis.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `snapshot_id` | `BIGINT UNSIGNED` | Tidak | — | Snapshot |
| `evidence_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi bukti |
| `appendix_code` | `VARCHAR(191)` | Tidak | — | Kode lampiran |
| `verification_at_snapshot` | `VARCHAR(191)` | Tidak | — | Status verifikasi saat snapshot |
| `metadata_snapshot` | `JSON` | Tidak | — | Judul/sumber/hash saat snapshot |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `snapshot_id, appendix_code`; `snapshot_id, evidence_version_id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(snapshot_id)` → `document_snapshots(id)`. 1:N (nullable jika kolom referensi opsional).
- `(evidence_version_id)` → `evidence_versions(id)`. 1:N (nullable jika kolom referensi opsional).

### `report_sources`
Sumber LPJ fakultas pada versi tertentu; pengecualian wajib jika sumber belum final.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `report_version_id` | `BIGINT UNSIGNED` | Tidak | — | Versi LPJ fakultas |
| `source_unit_period_id` | `BIGINT UNSIGNED` | Tidak | — | Konteks prodi sumber |
| `source_version_id` | `BIGINT UNSIGNED` | Ya | — | Versi LPJ sumber atau draft sementara |
| `authorization_request_id` | `BIGINT UNSIGNED` | Ya | — | Pengecualian resmi jika diperlukan |
| `source_status` | `ENUM('FINAL','EXCEPTION','MISSING')` | Tidak | — | Status sumber saat dipilih |
| `source_payload` | `JSON` | Ya | — | Salinan data sementara jika pengecualian |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `report_version_id, source_unit_period_id`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(report_version_id)` → `document_versions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(source_unit_period_id)` → `unit_periods(id)`. 1:N (nullable jika kolom referensi opsional).
- `(source_version_id)` → `document_versions(id)`. 1:N (nullable jika kolom referensi opsional).
- `(authorization_request_id)` → `authorization_requests(id)`. 1:N (nullable jika kolom referensi opsional).

**CHECK:**
- ``source_status` <> 'FINAL' OR `source_version_id` IS NOT NULL`
- ``source_status` <> 'EXCEPTION' OR `authorization_request_id` IS NOT NULL`

### `report_artifacts`
File Word/PDF dari snapshot tertentu; status job terpisah dan final hanya setelah keduanya siap.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `snapshot_id` | `BIGINT UNSIGNED` | Tidak | — | Snapshot |
| `format` | `ENUM('DOCX','PDF')` | Tidak | — | Format |
| `purpose` | `ENUM('PREVIEW','FINAL')` | Tidak | — | Jenis artefak |
| `status` | `ENUM('PENDING','RUNNING','FAILED','READY')` | Tidak | — | Status teknis |
| `storage_key` | `VARCHAR(191)` | Ya | — | Objek privat, immutable ketika READY |
| `sha256` | `CHAR(64)` | Ya | — | Hash file |
| `size_bytes` | `BIGINT UNSIGNED` | Ya | — | Ukuran |
| `attempts` | `INT UNSIGNED` | Tidak | 0 | Jumlah percobaan |
| `last_error` | `TEXT` | Ya | — | Kesalahan tersanitasi |
| `ready_at` | `DATETIME(6)` | Ya | — | Waktu siap |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `snapshot_id, format, purpose`; `storage_key`.
**Indeks eksplisit:** —.

**Foreign key:**
- `(snapshot_id)` → `document_snapshots(id)`. 1:N (nullable jika kolom referensi opsional).

**CHECK:**
- ``status` <> 'READY' OR (`storage_key` IS NOT NULL AND `sha256` IS NOT NULL AND `ready_at` IS NOT NULL)`

### `audit_logs`
Audit append-only; referensi objek generik untuk log, bukan FK operasional.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `actor_user_id` | `BIGINT UNSIGNED` | Ya | — | Akun atau NULL sistem |
| `unit_period_id` | `BIGINT UNSIGNED` | Ya | — | Konteks jika ada |
| `unit_id` | `BIGINT UNSIGNED` | Ya | — | Unit aksi |
| `action` | `VARCHAR(191)` | Tidak | — | Kode aksi |
| `object_type` | `VARCHAR(191)` | Tidak | — | Jenis objek |
| `object_id` | `BIGINT UNSIGNED` | Ya | — | ID objek |
| `correlation_id` | `VARCHAR(191)` | Tidak | — | ID transaksi/request |
| `changes` | `JSON` | Ya | — | Perubahan tersanitasi |
| `occurred_at` | `DATETIME(6)` | Tidak | — | Waktu UTC |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** —.
**Indeks eksplisit:** `unit_id, occurred_at`; `object_type, object_id`; `correlation_id`.

**Foreign key:**
- `(actor_user_id)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).
- `(unit_period_id)` → `unit_periods(id)`. 1:N (nullable jika kolom referensi opsional).
- `(unit_id)` → `organizational_units(id)`. 1:N (nullable jika kolom referensi opsional).

### `notifications`
Notifikasi internal idempotent per kejadian dan penerima; email dapat ditambahkan via outbox.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `recipient_user_id` | `BIGINT UNSIGNED` | Tidak | — | Penerima |
| `unit_period_id` | `BIGINT UNSIGNED` | Ya | — | Konteks |
| `event_key` | `VARCHAR(191)` | Tidak | — | Kunci event |
| `type` | `VARCHAR(191)` | Tidak | — | Jenis notifikasi |
| `payload` | `JSON` | Tidak | — | Data minimal |
| `read_at` | `DATETIME(6)` | Ya | — | Waktu baca |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `recipient_user_id, event_key`.
**Indeks eksplisit:** `recipient_user_id, read_at, created_at`.

**Foreign key:**
- `(recipient_user_id)` → `users(id)`. 1:N (nullable jika kolom referensi opsional).
- `(unit_period_id)` → `unit_periods(id)`. 1:N (nullable jika kolom referensi opsional).

### `outbox_events`
Event setelah commit untuk job, notifikasi, email; retry idempotent.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|:---:|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | — | Identitas internal; auto increment |
| `event_key` | `VARCHAR(191)` | Tidak | — | Kunci event |
| `event_type` | `VARCHAR(191)` | Tidak | — | Jenis |
| `payload` | `JSON` | Tidak | — | Data minimum tanpa secret |
| `status` | `ENUM('PENDING','PROCESSING','DONE','FAILED')` | Tidak | — | Status |
| `available_at` | `DATETIME(6)` | Tidak | — | Jadwal proses |
| `attempts` | `INT UNSIGNED` | Tidak | 0 | Jumlah percobaan |
| `processed_at` | `DATETIME(6)` | Ya | — | Waktu selesai |
| `created_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) | Waktu pembuatan UTC |
| `updated_at` | `DATETIME(6)` | Tidak | CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6) | Waktu perubahan metadata UTC |

**PK:** `id`. **Unique:** `event_key`.
**Indeks eksplisit:** `status, available_at`.

