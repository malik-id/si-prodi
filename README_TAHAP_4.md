# SI-PRODI — Tahap 4
Rancangan ERD dan database schema v1.0 — 23 Desember 2026.

Pilot: Universitas Mega Buana Palopo, FIKOM, S1 Informatika dan S1 Sistem Informasi. Mendukung penambahan fakultas/prodi. Paket desain untuk repositori, bukan aplikasi siap produksi.

## Isi paket
- `docs/ERD.md`: model dan relasi, 7 SVG serta sumber Graphviz di `docs/diagrams/`.
- `docs/DATABASE_SCHEMA.md`: kamus data fisik 72 tabel, tipe, nullability, FK, unique, check, indeks.
- `docs/DATABASE_INTEGRITY.md`: guard Laravel, transaksi, BR-01–BR-27, 24 skenario uji DB/service, keputusan desain.
- `database/schema.mysql.sql`: DDL skema baru (72 tabel, 148 FK, 95 unique key selain PK), target MySQL 8.0.16+ InnoDB/utf8mb4_0900_ai_ci.
- `database/schema_manifest.json`: metadata mesin untuk referensi pembuatan migration; bukan data aktual.
- `database/seed.pilot.sql`: master institusi, empat unit, tiga relasi hierarki, sembilan role dan sebelas bidang FIKOM. Tidak membuat akun/password, tidak memberi izin role secara otomatis, tidak mengarang tanggal semester.
- `database/reporting_queries.sql`: contoh query dengan konteks yang wajib diotorisasi; bukan sumber LPJ final.
- `docs/VALIDATION.md`: hasil pemeriksaan statis dan keterbatasan.

## Cara penggunaan
1. Gabungkan folder `docs` dengan dokumen tahap 1–3 (jangan timpa SRS/BR/WF). Gunakan source control.
2. Buat database uji MySQL yang kosong; gunakan akun migrasi terpisah. Jalankan schema hanya pada database uji yang telah dipilih. Contoh `mysql -u migration_user -p siprodi_test < database/schema.mysql.sql`. Tidak ada DROP/CREATE DATABASE otomatis.
3. Jalankan seed sekali pada database baru: `mysql -u migration_user -p siprodi_test < database/seed.pilot.sql`. Kode unit adalah usulan. Buat akun admin via mekanisme bootstrap aman Laravel setelah otorisasi permission disepakati; jangan menanam password. Tetapkan periode dan data kurikulum dari sumber resmi.
4. Tahap implementasi: terjemahkan DDL ke migration Laravel (termasuk FK siklik melalui migration akhir, generated slot dan indexes), implementasikan policy, service, job/outbox, transaksi dan guard. Jangan jalankan DDL manual sekaligus migration yang membuat tabel sama.
5. Jalankan integration test pada MySQL nyata, terutama concurrency, negative FK/CHECK, role scope, snapshot, restore backup, dan artefak laporan. Tahap ini belum melakukan eksekusi SQL MySQL atau pengujian aplikasi.

## Keputusan yang masih perlu validasi
Mandat approver fakultas; definisi indikator dan metode agregasi resmi; format template fakultas/prodi; kurikulum Sistem Informasi dan alih jenjang; nomenklatur, periode, retensi dan target kapasitas server. Struktur tabel pendukung akademik JSON adalah kompromi MVP, wajib schema validation dan normalisasi lanjutan jika kebutuhan domain meningkat.
