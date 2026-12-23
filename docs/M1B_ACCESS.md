# M1b — Autentikasi dan otorisasi berbasis unit

## Status dan traceability

Slice M1b mengimplementasikan fondasi FR-ACC-01/02/03/04, UC-02/03/31, BR-02/03/15 dan UI organisasi terkait UC-01. Cakupan teknis AC-02/03/04/22 diuji dengan data fixture; bukan penyelesaian AC lintas seluruh modul bisnis. Audit dan aturan akses final harus diterapkan pada setiap modul berikutnya.

## Keputusan desain

- Lima tabel: roles, permissions, role_permissions, user_role_assignments, audit_logs. DDL sesuai baseline, kecuali FK audit_logs.unit_period_id ditunda sampai M1c membuat unit_periods. M1b selalu menyimpan NULL untuk kolom itu. Tambahkan constraint tersebut pada migration M1c.
- 9 role code dan 44 katalog izin. Starter matrix konservatif: organization.read dan period.read untuk semua peran dengan SELF atau DESCENDANTS menurut tipe unit; hanya Super Admin diberikan organization.manage, role.assign, account.manage, period.manage, audit.security.read. Izin account.manage adalah pemisahan eksplisit pengelolaan akun; role.assign tidak sendirian mengizinkan perubahan akun. period.* belum menjadi endpoint.
- Katalog memuat permission bisnis sebagai referensi, tetapi tidak memberi grant bisnis otomatis. Tetapkan grant dan guard objek pada modul yang diimplementasikan, dengan mandat institusi. Tidak ada bypass global Super Admin.
- Penugasan aktif menggunakan valid_from <= now < valid_to; revoked_at harus NULL. User, universitas, unit, dan seluruh jalur induk harus aktif; hierarki ambigu/invalid ditolak. Satu context = satu assignment milik user; tidak menggabungkan izin dari context lain.
- Resolver membaca database setiap permintaan, termasuk pengujian direct URL dan session lama. SELF dan DESCENDANTS untuk lingkup unit saat ini. ASSIGNED dan PARTICIPATING tidak pernah memberi akses unit secara umum; resolver objek kegiatan akan dibangun pada modul terkait.
- Akses metadata organisasi bisa mencakup unit nonaktif bagi root agar dapat direaktivasi dan mandat dicabut. Penugasan baru tetap memerlukan seluruh jalur unit aktif. Akses historis data bisnis berdasarkan unit_period dan versi sumber masih harus diselesaikan bersama M1c/M2/M4.
- Penetapan peran sesuai tipe unit; delegasi administratif harus menunjuk source assignment dengan role/unit sama, user berbeda, akhir finite yang tidak melebihi source, dan rantai source tetap aktif. Pencabutan source membuat semua turunannya invalid. Scope generic menolak cycle/malformed chain.
- Perubahan akun/penugasan dan perubahan organisasi lewat service actor-aware, transaction + locks + audit metadata. Root admin bootstrap hanya lewat CLI interaktif lokal, satu kali per institusi, tanpa akun/password bawaan. Pengelolaan root admin tambahan, pemulihan root admin dan akun lintas universitas memerlukan prosedur resmi terpisah; tidak dapat dilakukan dengan form umum. Seeder tidak membuat akun.
- Unit organization mutasi hanya via service yang memeriksa izin; service M1a lama tetap internal local/testing. Tidak ada route langsung ke service tersebut. Tidak ada delete endpoint.
- AuditTrail menerima ID/boolean whitelisted, tanpa email, nama, password, body request atau token. Event auth.credentials_accepted berarti credential benar, bukan grant akses panel. auth.failed dan auth.logout disimpan tanpa credential. Audit keamanan unit tampil hanya dalam cakupan assignment, log autentikasi tanpa unit belum punya UI global.
- Filament panel tetap opt-in lokal melalui SIPRODI_BOOTSTRAP_PANEL_ENABLED. Flag ini bukan role grant. Middleware autentikasi persistent pada Livewire; workspace routes memakai middleware tambahan, CSRF web Laravel, scoped query dan OrganizationalUnitPolicy. Belum membuka akses production.
- Antarmuka Blade responsif: konteks, list/detail unit, form tambah/ubah/nonaktif/pindah, profil dan pejabat, akun, assignment/delegation/revocation, audit metadata. Data uji bukan data institusi.

## Menjalankan lokal

Prasyarat dan konfigurasi MySQL lokal: lihat M0_BOOTSTRAP.md. Gunakan .env dengan APP_ENV=local, DB_DATABASE=siprodi pada localhost, kredensial yang dipilih sendiri, APP_DEBUG=false. Jangan jalankan seed/migrate pada database nyata. Instalasi memakai lockfile M0.

```bash
git clone -b feature/m1b-access https://github.com/malik-id/si-prodi.git
cd si-prodi
composer install
npm ci
php artisan migrate
php artisan db:seed --class=PilotOrganizationSeeder
php artisan db:seed --class=AccessCatalogSeeder
php artisan siprodi:bootstrap-admin UMBP
npm run build
```

Perintah bootstrap meminta nama, email, password dan konfirmasi secara interaktif. Password minimum 12 karakter dengan huruf/angka, maksimal 72 byte, di-hash oleh Laravel. Tidak memasukkan password sebagai CLI argument atau ke Git.

Atur SIPRODI_BOOTSTRAP_PANEL_ENABLED=true pada .env lokal, jalankan php artisan config:clear, kemudian php artisan serve --host=127.0.0.1. Login melalui /admin, pilih menu Ruang Kerja, lalu konteks administrator. Tambahkan akun dan penugasan demo menggunakan form. Jangan gunakan make:filament-user sebagai jalur pemberian hak akses: tanpa penugasan aktif akun tidak mendapat akses.

## Pengujian

CI MySQL 8.4 disposable: migration + rollback/reapply dua migration fondasi, baseline desain, build, tes M0/M1a dan AccessTest, Pint, audit dependensi dan lockfiles. Test fixture bertransaksi dengan rollback dan menggunakan database siprodi_test yang terpisah. Pengujian mencakup role catalog, bootstrap sekali, password hash, deny-by-default, direct ID prodi lain, Dekan read-only, forged context, context switching tanpa union, revoke/disable, expiry eksklusif, delegation bound/source revoke, ASSIGNED fail-closed, cross university, role type mismatch, duplikasi, audit dan HTTP form.

## Batasan sebelum M1c dan pilot

Belum ada reset password pengguna via email, MFA, recovery administrator, editor katalog permission, audit global UI, atau deployment; diperlukan kebijakan resmi, mail/SSO dan hardening sebelum pilot. Belum menguji browser E2E penuh, concurrency antar koneksi, dan akses API/queue/file ekspor yang belum dibuat. Logo privat belum dapat diunggah. Akses profil/metadata organisasi tidak sama dengan hak baca data akademik atau laporan historis. Rancangan pengujian lintas objek harus dilanjutkan pada setiap milestone. Tidak menandai FR Done hanya karena tes slice ini lulus.
