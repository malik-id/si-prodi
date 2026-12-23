# Entity Relationship Diagram — SI-PRODI
Versi 1.0 | Draft desain | 23 Desember 2026

## 1. Tujuan dan referensi
Mengimplementasikan model konseptual SRS v1.0, BR-01–BR-27, WF-01–WF-09 dan UC-01–UC-31. Pilot FIKOM (Informatika dan Sistem Informasi), dapat ditambah fakultas/prodi lain. Tidak mencakup transaksi keuangan. Ini adalah spesifikasi fisik awal, bukan database produksi yang telah diuji.

## 2. Model konseptual
![ERD konseptual](diagrams/ERD-00.svg)

Satu universitas memiliki banyak unit organisasi. `organizational_units` menggantikan pemisahan tabel fakultas dan prodi pada rancangan awal; `unit_hierarchy_history` menyimpan induk efektif. `unit_periods` memodelkan unit × semester, termasuk induk pada semester dan kewajiban pelaporan. Hierarki aktif untuk periode saat ini dan hierarki historis pada dokumen harus dibedakan. Penambahan unit tidak membutuhkan kolom baru.

## 3. ERD logis per modul
Diagram SVG dapat diperbesar; `.dot` adalah sumber yang dapat diedit. Notasi kaki gagak menunjukkan kelompok hubungan 1:N; tabel FK unik merupakan 1:0..1. Diagram modular menyederhanakan sebagian relasi eksternal untuk keterbacaan. Referensi FK fisik, nullability dan keunikan definitif tersedia di `DATABASE_SCHEMA.md` dan DDL, bukan hanya gambar. Warna abu-abu menunjukkan tabel referensi dari modul lain.

### 3.1 Organisasi dan akses (10 tabel)
![ERD organisasi](diagrams/ERD-01.svg)
- Universitas → unit (1:N); unit → histori induk (1:N), satu relasi induk terbuka per anak. Root satu per universitas.
- User → penugasan peran (1:N); role → penugasan (1:N); unit → penugasan (1:N). Role ↔ permission M:N via role_permissions dengan scope aksi.
- Unit → versi profil dan pejabat (1:N); identitas, VMTS dan pejabat final disalin ke snapshot.

### 3.2 Periode dan akademik (15 tabel)
![ERD akademik](diagrams/ERD-02.svg)
- Unit ↔ periode M:N melalui unit_periods, unik per unit/periode.
- Prodi → kurikulum (1:N); kurikulum ↔ mata kuliah M:N melalui curriculum_courses. Pemetaan angkatan/jalur masuk melalui curriculum_cohorts.
- Mahasiswa → catatan semester (1:N), unik per mahasiswa/periode; unit dan kurikulum pada periode dipertahankan walaupun mahasiswa berpindah.
- Dosen ↔ unit/periode M:N via lecturer_assignments; satu identitas orang, beberapa penugasan.
- Penawaran mata kuliah → versi RPS (1:N). academic_records menyimpan data pendukung terstruktur menurut jenis/versi schema, bukan tujuh tabel CRUD terpisah pada MVP.
- Batch impor → baris impor (1:N). Data rekap harus menggunakan cut-off dan sumber yang jelas.

### 3.3 Perencanaan dan dokumen (13 tabel)
![ERD perencanaan](diagrams/ERD-03.svg)
- Unit periode → documents (0..2: satu PROPOSAL dan satu LPJ); documents → document_versions (1:N). Baseline awal dan final aktif adalah pointer ke versi pada dokumen yang sama.
- work_programs adalah identitas kegiatan stabil, pemilik tunggal. work_program_versions mengaitkan ID stabil dengan versi usulan yang sesuai (unik per versi usulan/program).
- Versi kegiatan → jadwal, target, peserta, PIC dan pemetaan standar (1:N). Kegiatan bersama memakai program_participants; bukan salinan kegiatan.
- Template → versi template (1:N). Kategori dan standar dikelola menurut unit sumber dan versi.

### 3.4 Realisasi dan bukti (7 tabel)
![ERD realisasi](diagrams/ERD-04.svg)
- Program → catatan realisasi (1:N); sequence_no monotonik per program. Realisasi terhubung ke versi kegiatan yang sesuai.
- Program → kontribusi peserta (1:N); peserta terikat versi kegiatan. Kontribusi tidak dihitung sebagai kegiatan baru.
- Bukti → versi bukti (1:N); versi bukti → verifikasi (1:N); realisasi ↔ versi bukti dan kontribusi ↔ versi bukti melalui tabel penghubung.

### 3.5 Kinerja, evaluasi dan RTL (15 tabel)
![ERD kinerja](diagrams/ERD-05.svg)
- Katalog KPI → definisi versi (1:N); katalog KPI ↔ unit periode melalui indicator_assignments.
- Penetapan → versi target (1:N) → hasil pengukuran (1:N). Setiap hasil menunjuk versi target/definisi yang benar, termasuk ketika target numerik NULL.
- Hasil → observasi dan review (1:N); hasil ↔ versi bukti. Definisi indikator dan bukti ↔ standar mutu melalui tabel penghubung.
- Evaluasi → RTL (1:N); RTL → catatan riwayat per periode (1:N), ID RTL tidak berubah ketika carry-over. Kegiatan versi baru dapat menautkan RTL lama.

### 3.6 Persetujuan, pelaporan dan audit (12 tabel)
![ERD pelaporan](diagrams/ERD-06.svg)
- Definisi workflow → langkah konfigurasi (1:N); versi dokumen → snapshot langkah review dan event (1:N).
- Versi dokumen → snapshot (1:0..1), snapshot → indeks bukti dan artefak (1:N). Artefak dibedakan berdasarkan DOCX/PDF dan tujuan.
- Versi LPJ fakultas → report_sources (1:N); sumber menunjuk versi LPJ prodi, bukan dokumen aktif yang dapat berganti. Pengecualian melalui authorization_requests.
- Audit, notifikasi dan outbox mencatat kejadian terpisah. Event dan notifikasi mempunyai kunci idempotensi.

## 4. Kardinalitas/constraint inti
| Relasi | Kardinalitas | Constraint |
|---|---|---|
| Unit - periode | M:N | UNIQUE(unit_id,academic_period_id) pada unit_periods |
| Unit periode - dokumen | 1:0..2 | UNIQUE(unit_period_id,document_type) |
| Dokumen - versi | 1:N | UNIQUE(document_id,version_no) |
| Dokumen - versi kerja | 1:0..1 | UNIQUE(document_id,working_slot) |
| Dokumen - final aktif | 1:0..1 | UNIQUE(document_id,approved_slot) |
| Program - versi program | 1:N | UNIQUE(document_version_id,work_program_id) |
| Versi program - peserta | 1:N | UNIQUE(program_version_id,participant_unit_period_id) |
| Program - realisasi | 1:N | UNIQUE(work_program_id,sequence_no) |
| Mahasiswa - status semester | 1:N | UNIQUE(student_id,academic_period_id) |
| Unit periode - penetapan KPI | 1:N | UNIQUE(unit_period_id,indicator_id) |
| Versi dokumen - snapshot | 1:0..1 | UNIQUE(document_version_id) |
| Snapshot - versi bukti | M:N | UNIQUE(snapshot_id,evidence_version_id) |
| Versi LPJ fakultas - sumber unit | 1:N | UNIQUE(report_version_id,source_unit_period_id) |

## 5. Keputusan desain
- `documents` dan `document_versions` menggantikan tabel work_plans/reports terpisah karena workflow dan versioning sama; domain PROPOSAL/LPJ dibatasi policy dan service, bukan tabel fisik berbeda.
- `academic_records` adalah kompromi MVP untuk data pendukung FR-DAT-07. Wajib mendefinisikan JSON Schema per jenis, validasi source/identity_key dan aturan agregasi; pisahkan tabel domain bila nanti butuh workflow khusus. Data mahasiswa, dosen, kurikulum, mata kuliah tetap relasional.
- `program_realizations`, `follow_up_records`, review, event dan audit menggunakan histori append-only di aplikasi. Data aktual tidak boleh dipindahkan ke versi usulan lain tanpa hubungan yang sah.
- Diagram ini bukan bukti SQL telah dijalankan. Lihat `DATABASE_INTEGRITY.md` untuk guard yang harus diimplementasikan, dan `DATABASE_SCHEMA.md` untuk semua atribut dan tipe.
