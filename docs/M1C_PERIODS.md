# M1c — Academic Period Management

## Status dan traceability

FR-PER-01/02, UC-04, WF-01, BR-04/05/26, AC-16 (sebagian). Implementasi fondasi periode pada lingkungan local/testing; bukan kelulusan seluruh AC-16 lintas versi dokumen. FR-PER-03 penyalinan rencana dan FR-PER-04 carry-over RTL mengikuti milestone perencanaan/evaluasi.

## Skema dan keputusan

- `academic_periods` unik per universitas, start_year, semester. `unit_periods` unik per unit dan periode, memiliki parent_unit_period_id satu periode, kewajiban usulan/LPJ, dan status independen.
- `authorization_requests` dari desain baseline diimplementasikan untuk REOPEN_PERIOD. Constraint ck_65_m1c_reopen_only menolak tipe/target lain. FK fk_65_2–fk_65_7 ditunda hingga tabel target tersedia; migrasi lanjutan harus memasang FK dan menghapus pembatas sementara setelah service tiap tipe siap. FK fk_70_2 pada audit_logs telah dipasang. Kolom baseline dan lockfile tetap.
- Periode draft memiliki jadwal yang dapat diubah. Dua deadline wajib sebelum pembukaan awal; input waktu WITA dikonversi UTC, tanggal kalender tidak dikonversi zona waktu. Tahun awal 1900–2199; rentang mulai/akhir berada dalam dua tahun kalender akademik; tenggat LPJ tidak sebelum mulai atau tenggat usulan. Tenggat usulan boleh sebelum mulai; LPJ boleh setelah akhir. Melewati deadline hanya flag. Ini validasi sementara, bukan kalender resmi.
- Saat pembukaan awal, semua unit aktif yang sah pada waktu aktual pembukaan mendapat snapshot parent; root universitas tidak wajib usulan/LPJ, fakultas/prodi wajib. Pembukaan seluruh snapshot secara atomik. Tidak ada rekonstruksi otomatis hierarki lampau, penambahan unit ke snapshot yang sudah terbuka, atau pengaturan pengecualian kewajiban pada slice ini. Untuk migrasi historis diperlukan kebijakan cut-off resmi.
- Status DRAFT → OPEN → CLOSED; CLOSED → OPEN hanya via permintaan dan keputusan. Status global mengikuti root unit period; unit anak bisa ditutup terpisah; tutup bottom-up, buka kembali top-down. Tidak ada cascade reopen. Beberapa periode OPEN diizinkan.
- Hak `period.manage` untuk create/update/open/close/request, `period.reopen` untuk keputusan. Starter catalog menambah period.reopen kepada Super Admin universitas saja (jalankan ulang AccessCatalogSeeder). Mandat root harus aktif; bukan akses bisnis otomatis. Pengelola yang sama boleh meminta dan memutuskan dalam pilot lokal karena satu root admin; kebijakan pemisahan tugas produksi belum ditetapkan. Keputusan approve langsung CONSUMED dalam satu transaksi, reject REJECTED, satu pending per unit, tidak ada reuse. Audit actor, assignment, unit period, status, request ID; alasan dan catatan permintaan di authorization_requests. Alasan penutupan pada audit metadata, jangan masukkan data pribadi atau rahasia.
- Penutupan membutuhkan semua anak closed, tidak ada permintaan pending pada subtree dan pemeriksaan eksplisit periode pilot kosong. PeriodClosureGuard menolak penutupan ketika tabel bisnis terkait sudah ada, sampai guard kelengkapan dokumen, pekerjaan tertunda dan pengecualian terintegrasi pada M2–M4. Tidak boleh melewati guard untuk penggunaan nyata.
- PeriodAccess mengiris scope assignment aktif saat ini dan parent snapshot periode. Fakultas baru tidak otomatis mendapat akses riwayat prodi yang pindah; fakultas lama juga tidak memperoleh akses jika mandat saat ini tidak mencakup prodi. Root admin dapat membaca/mengelola penutupan unit nonaktif dalam institusi, tetapi reopen memerlukan jalur aktif. Kebijakan akses arsip final resmi tetap menunggu M4.
- Session `siprodi.unit_period_id` hanya pilihan UI. Clear saat ganti konteks/login/logout; recheck assignment, scope, status setiap tindakan. PeriodWriteGuard mengunci universitas → aktor → academic_period → unit_periods, memeriksa izin tindakan dan semua status ancestor. Callback bisnis wajib memeriksa objek, versi final, pembekuan LPJ, penugasan dan workflow sendiri. Reopen tidak menyentuh dokumen/snapshot final.
- Semua operasi masih development-only; tidak ada akun/data resmi, deploy, perubahan production, atau notifikasi email.

## Instalasi lokal

Gunakan branch `feature/m1c-periods`, MySQL 8.4 lokal `siprodi` dan .env pengembangan yang benar. Ikuti M1B_ACCESS.md untuk akun dan panel lokal. Untuk database yang sudah memiliki pilot dan akun, tidak perlu bootstrap ulang.

```bash
git fetch origin
git switch feature/m1c-periods
composer install
npm ci
php artisan migrate
php artisan db:seed --class=AccessCatalogSeeder
php artisan config:clear
npm run build
php artisan serve --host=127.0.0.1
```

Pada instalasi baru, jalankan PilotOrganizationSeeder dan siprodi:bootstrap-admin UMBP sesuai M1b. Login /admin, pilih Ruang Kerja dan konteks administrator, lalu Periode Akademik. Isi tanggal resmi bila sudah disetujui; untuk test gunakan simulasi, tidak ada periode resmi yang disediakan seeder.

## Validasi dan tindak lanjut

CI memeriksa baseline, migration MySQL + rollback/reapply tiga migration fondasi, regresi M0/M1a/M1b dan PeriodTest, Pint, Composer audit, lockfile. Skenario: duplikasi semester, tanggal/tenggat WITA, periode paralel, snapshot parent, scope cross-unit/institution, status dan pembukaan kembali, izin khusus, alasan, consume satu kali, audit FK, write guard, sesi dan akses historis setelah pindah.

Belum ada uji concurrency antar koneksi, browser E2E, pemeriksaan dokumen final, pembekuan isi LPJ, notifikasi deadline, kebijakan penutupan resmi, recovery/MFA produksi, maupun deployment. Semua FR belum dinyatakan Done sampai pengujian lintas modul dan review institusi.
