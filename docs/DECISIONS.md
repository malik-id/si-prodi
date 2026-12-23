# Register keputusan dan asumsi SI-PRODI

Status semua keputusan teknis berikut adalah rancangan, bukan pengesahan universitas. Keputusan eksplisit pengguna: pilot FIKOM mencakup Informatika dan Sistem Informasi, siap digunakan fakultas lain; sistem usulan/LPJ tiap semester. Berdasarkan pembahasan terdahulu prodi tidak mengelola anggaran langsung; kolom target tidak ditampilkan pada tabel capaian LPJ Informatika. Semua desain lain harus divalidasi sesuai mandat.

## Keputusan teknis sementara

| ID | Keputusan | Alasan / konsekuensi | Status |
|---|---|---|---|
| ADR-01 | Modular monolith, database tunggal dan hierarchical scope | Sederhana untuk satu universitas; semua jalur akses perlu policy & scoped query | Proposed |
| ADR-02 | organizational_units + unit_periods | Satu model untuk fakultas/prodi; hindari nullable faculty_id/study_program_id berulang | Proposed |
| ADR-03 | MySQL InnoDB; desain sintaks 8.0.16+ | CHECK/generated columns/composite FK; pilih rilis didukung, uji MySQL aktual | Proposed |
| ADR-04 | Laravel + Filament/Livewire/Blade | Efisien untuk dashboard/CRUD/form; versi & packages diputuskan M0 | Proposed |
| ADR-05 | documents dan document_versions bersama untuk PROPOSAL/LPJ | Shared lifecycle dan audit; jenis dokumen tetap dipisah dengan guards | Proposed |
| ADR-06 | Identity program tetap, baseline awal immutable | Addendum/version tidak menggandakan ID atau menghapus denominator | Proposed |
| ADR-07 | Snapshot canonical dan artefak final private | Historis stabil; finalisasi memerlukan dua artefak valid dan retry idempotent | Proposed |
| ADR-08 | Katalog indikator berversi, aggregation per definisi | Menjaga reproducibility dan mencegah rata-rata persentase yang keliru | Proposed |
| ADR-09 | Queue + transactional outbox | Konsistensi event pascacommit; tangani idempotency, retry, mandat ulang | Proposed |
| ADR-10 | UTC storage, WITA display | Konsistensi timestamp/cut-off | Proposed |
| ADR-11 | Seed pilot tanpa akun/data pribadi; private repo | Privasi dan pengelolaan akses; onboarding terpisah | Proposed |
| ADR-12 | 72 tabel domain sebagai referensi; migration Laravel sumber skema executable | Hindari dual schema dan konflik infra Laravel; dokumentasikan deviasi | Proposed |
| ADR-13 | M0 bootstrap sebelum M1; satu submilestone per PR | Mengurangi risiko code generation besar; tidak mengubah SRS | Proposed |

## Keputusan terbuka (OD-01–12 dari SRS)

| ID | Hal yang divalidasi | Pemilik validasi yang diusulkan | Gate |
|---|---|---|---|
| OD-01 | Branding resmi dan kode unit (nama proyek SI-PRODI telah ditetapkan pemrakarsa) | Fakultas/universitas | Sebelum rilis |
| OD-02 | Pejabat, urutan approval prodi dan fakultas; pemisahan tugas | Dekan, Kaprodi, pimpinan universitas | Sebelum pengajuan resmi |
| OD-03 | Template resmi usulan & LPJ prodi/fakultas; font, cover, penandatangan | Fakultas, Kaprodi | Sebelum ekspor resmi M4 |
| OD-04 | KPI resmi, target, tipe dan aggregation, denominator/overlap | Mutu, Kaprodi, Dekan | Sebelum capaian resmi M3/M4 |
| OD-05 | Kurikulum dan data akademik Sistem Informasi, alih jenjang | Kaprodi terkait | Sebelum impor data nyata M1 |
| OD-06 | Sumber data, akses PII, retensi, backup, bukti/file | Institusi, pengelola IT/data | Sebelum data nyata |
| OD-07 | Infra, SSO/akun, versi server, upload limit, NFR | Pengelola IT | M0 dan M5 |
| OD-08 | Penandatanganan basah/digital, mandat persetujuan elektronik internal | Pimpinan institusi | Sebelum pengesahan resmi |
| OD-09 | Addendum, pembatalan, penundaan, pengecualian LPJ | Dekan, Kaprodi, mutu | Sebelum approval perubahan M2/M4 |
| OD-10 | Matriks peran, siapa boleh verifikasi, delegasi dan separation of duties | Fakultas, mutu, pengelola IT | Sebelum akun nyata M1/M2 |
| OD-11 | Definisi status mahasiswa/rekap resmi | Kaprodi dan akademik | Sebelum impor nyata M1 |
| OD-12 | Peran universitas saat pilot vs ekspansi | Pimpinan universitas | Sebelum konfigurasi approval pusat |

## Rekonsiliasi desain yang harus diperhatikan

- SRS membuka pilihan MariaDB; DDL Tahap 4 secara spesifik memakai fitur/collation MySQL. Tahap 6 mengutamakan MySQL; porting MariaDB adalah pekerjaan tambahan, tidak interchangeable.
- Prototipe memperagakan Pimpinan Universitas sebagai approver fakultas. Ini bukan kebijakan. BR-09 mensyaratkan mandat eksplisit; blokir pengajuan/finalisasi resmi bila workflow belum ditetapkan. Tidak boleh menafsirkan A/P sebagai izin self-approve otomatis.
- Prototype menampilkan penyederhanaan status/preview dan hanya data in-memory. Produksi wajib mengikuti guard BR/WF, verifikasi, versioning, snapshot dan artefak DOCX/PDF. Data demo bukan master.
- FR-APR-06 dan FR-RPT-08 berprioritas S (konfigurasi lanjutan); kemampuan dasar menentukan mandat dan template sah diperlukan sejak M2/M4. Tidak menunda kontrol wajib sampai M6.
- Seed SQL awal bersifat one-time, hanya master organisasi/role/kategori; tidak menyediakan permissions, assignments, periode, official, workflow atau user. Buat seeder aplikasi idempotent dan proses provisioning aman, bukan menganggap seed tersebut dapat menjalankan aplikasi.
- Default Laravel `notifications` berbeda dari tabel domain; migration users juga berpotensi ganda. Selesaikan dalam M0 sebelum migrate. Infra tables boleh menambah jumlah fisik tabel.
- Validasi sebelumnya mencakup render diagram/statis schema/demo browser, belum pengujian Laravel/MySQL. Jangan mengubah status test menjadi lulus berdasarkan hasil demo.

## Format keputusan baru

ID, tanggal, konteks, opsi, keputusan, alasan, dampak FR/BR/WF/DB/UI/test, persetujuan, status. Simpan keputusan di version control. Jangan memasukkan credential, PII atau data rahasia. Jika perubahan berdampak aturan institusi, catat persetujuan pemilik kebijakan sebelum penerapan resmi.

## Revisi identitas 1.0.1 — 23 Desember 2026

- ADR-14 (Accepted by project initiator): nama proyek SI-PRODI. Nama lengkap menggunakan identitas awal Sistem Informasi Perencanaan dan Pelaporan Program Studi. Slug `si-prodi`, konfigurasi `config/siprodi.php`, prefix `SIPRODI_`, serta database usulan `siprodi` / `siprodi_test`.
- Tidak mengubah cakupan multi-fakultas, multi-prodi, FR/BR/WF, tabel domain, alur approval atau milestone. Logo institusi tetap menunggu validasi.
