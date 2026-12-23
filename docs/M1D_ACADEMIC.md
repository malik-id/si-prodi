# M1d.1 — Academic Master Data dan CSV

Slice pertama M1d, mengacu FR-DAT-01/02/03/05/06, UC-05/06/07, BR-02/03/06/07. Belum mengklaim FR selesai.

## Implementasi

- 10 tabel sesuai DDL baseline MySQL: curricula, curriculum_cohorts, students, student_semester_records, lecturers, lecturer_assignments, courses, curriculum_courses, import_batches, import_rows.
- Master insert-only dan idempotent untuk pengulangan identik. Catatan mahasiswa unik per institusi/NIM, fakta status unik per mahasiswa/periode, observed_at adalah waktu pencatatan UTC. Konflik nama, kurikulum, homebase, status atau atribut ditolak, tidak overwrite diam-diam. Koreksi terotorisasi, mutasi prodi dan histori perubahan perlu slice lanjutan.
- Kurikulum reguler ditentukan dari pemetaan eksplisit per prodi, cohort dan jalur. Alih jenjang membutuhkan kurikulum aktif yang dipilih eksplisit. Jangan menyalin pemetaan Informatika ke SI.
- Pilot status: ACTIVE, LEAVE, INACTIVE, GRADUATED, WITHDRAWN, UNKNOWN. Jalur REGULAR dan ALIH_JENJANG. Kamus resmi institusi masih perlu konfirmasi. Rekap adalah jumlah catatan yang tersedia; tidak menganggap populasi yang tidak tercatat sebagai nol.
- Dosen unik per universitas/personnel_code dan NIDN bila tersedia. Penugasan memakai ID dosen stabil dan qualification_snapshot. Fakultas menghitung DISTINCT lecturer_id, bukan penjumlahan per prodi. Cut-off awal berdasarkan observed_at/created_at; belum menjadi snapshot final LPJ.
- Starter grants: academic.read/manage/import/assign_lecturer SELF untuk Kaprodi/Admin Prodi. Dean/FacultyAdmin/FacultyQuality academic.read DESCENDANTS hanya rekap; FacultyAdmin punya permission terpisah academic.assign_lecturer pada unit asal dan tujuan. Super Admin tidak otomatis baca data pribadi. Scope memakai irisan hierarki efektif dan snapshot periode, validasi mandat setiap request.
- AcademicWriteGuard menggunakan PeriodWriteGuard dan transaksi yang sama. Seluruh write diblokir jika tabel documents sudah ada sampai guard LPJ terintegrasi. Closure pilot hanya untuk subtree tanpa catatan mahasiswa, penugasan dosen atau batch impor; tetap perlu pemeriksaan penutupan resmi.
- Audit hanya metadata, ID dan jumlah, tanpa NIM/nama/NIDN/file mentah. Belum ada export data pribadi atau upload ke GitHub. Aplikasi tetap dev/test-only.

## Menjalankan dan memasukkan konfigurasi

Gunakan branch feature/m1d-academic, database dev lokal, migration Laravel (bukan SQL baseline). Jalankan composer install, npm ci, php artisan migrate, php artisan db:seed --class=AccessCatalogSeeder, php artisan config:clear, npm run build, php artisan serve --host=127.0.0.1. Login melalui /admin; pilih penugasan Kaprodi/Admin Prodi yang dibuat melalui administrator. Buat dan buka periode dengan Super Admin terlebih dahulu. Buka menu Data akademik dan pilih unit/periode sendiri.

Untuk Informatika, input Kurikulum 2023 (kode K2023) dan Kurikulum 2026 (kode K2026), lalu mapping REGULAR: 2023/2024/2025 ke K2023, 2026 ke K2026. Kode tersebut adalah contoh, bukan kode resmi. Mapping disimpan pada tabel, bukan hardcode logika. Alih jenjang pilih kurikulum berdasarkan penetapan mahasiswa. Tidak ada data SI/mahasiswa asli yang disediakan.

## CSV

UTF-8, koma, header persis `nim,name,cohort_year,entry_path,curriculum_code,status`, maksimum 512 KiB / 250 baris. Contoh simulasi tersedia pada database/examples/students.csv. NIM harus berupa teks termasuk nol awal. Kosongkan curriculum_code untuk reguler dengan mapping; isi untuk alih jenjang.

Preview menyimpan batch dan hasil validasi per baris tanpa membuat mahasiswa. Duplikasi identik DB dilewati; NIM berulang dalam satu file atau konflik menghalangi commit. Commit hanya oleh pemohon pada unit yang sama, izin academic.manage dan academic.import aktif, periode terbuka, batch VALIDATED; revalidasi semua baris dalam transaksi. Bila satu baris konflik, rollback seluruh commit. Pengulangan batch COMMITTED tidak membuat data lagi. Hash SHA-256 file disimpan, file mentah tidak disimpan. Staged payload dibersihkan setelah commit; preview yang tidak dikomit masih memerlukan kebijakan retensi/purge sebelum produksi.

## Batasan

XLSX, impor dosen/kurikulum, koreksi status dan master, pengaturan kamus status resmi, rekap kelengkapan populasi, snapshot LPJ, course_offerings/RPS, bulk export, purge preview, pengujian E2E dan review institusi belum selesai. Jangan mulai M2 seolah semua FR M1d selesai. Lanjut M1d.2 untuk melengkapi impor XLSX, proses koreksi dan retensi, sebelum gate fondasi M1 ditutup.

## M1d.2 — Penyempurnaan impor dan koreksi status

Perluasan PR yang sama. Lihat [M1D2_IMPORT_CORRECTIONS.md](M1D2_IMPORT_CORRECTIONS.md) untuk perilaku terbaru, template dan batasan. Keterangan di atas adalah riwayat implementasi M1d.1; dukungan format, dataset, dan koreksi di bagian batasan diperbarui oleh dokumen M1d.2.
