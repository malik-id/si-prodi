# Lingkungan pengembangan dan deployment

Status: rancangan sebelum M0, bukan petunjuk instalasi aplikasi yang telah tersedia.

## 1. Pemeriksaan awal

Di Windows disarankan WSL2 atau lingkungan PHP/Composer native yang konsisten; gunakan MySQL yang didukung, bukan MariaDB sebagai pengganti tanpa adaptasi. Periksa `php -v`, `composer --version`, `node --version`, `npm --version`, `mysql --version`, versi Git dan ekstensi PHP yang dipersyaratkan oleh Laravel/Filament serta renderer. Pilih versi stabil dan kompatibel saat M0, tulis versi nyata dalam README/ADR; jangan mengandalkan asumsi versi terkini. Jangan mengunduh installer atau package tidak tepercaya.

## 2. Bootstrap terkontrol (setelah keputusan versi)

1. Buat skeleton Laravel di folder sementara yang berbeda dari repositori nonkosong ini. Gunakan command resmi versi terpilih; audit daftar files. Gabungkan perubahan tanpa overwrite dokumen/SQL/prototype/tests. Periksa `git diff`.
2. Install Filament, auth stack, frontend, test tooling sesuai versi dan license; simpan lockfiles. Susun `config/siprodi.php`, locale `id`, timezone UTC untuk timestamp dengan konversi WITA di UI.
3. Review migration framework sebelum menjalankan: domain `users` memiliki active/email_verified_at/remember_token; jangan membuat tabel users dua kali. Domain `notifications` menggunakan bigint/recipient_user_id/event_key/payload dan bukan schema database notification Laravel default. Gunakan model/channel kustom atau pilih nama infra table berbeda dan dokumentasikan; jangan memanggil notification channel default ke schema yang tidak kompatibel. Infra queue, cache, session, reset token, migrations dapat ditambahkan terpisah. Tidak menjalankan SQL desain sekaligus dengan migration.
4. Siapkan `.env.example` dengan nilai nonsecret dan `.env.testing` lokal/secret CI. Buat `APP_KEY` unik melalui command framework; jangan commit `.env`. Gunakan DB dev/test terpisah, restricted user, cek host/database sebelum setiap migration.
5. Setelah migration direview: `composer install`, `npm ci`, `php artisan key:generate` (environment baru saja), `php artisan migrate` pada DB dev/test yang benar, seed pilot melalui class seeder yang sudah diuji. Jangan jalankan command ini sebelum app/migration benar-benar tersedia. Akun awal dibuat via interactive command/secret input yang dihash; tidak melalui password default atau file SQL.
6. Untuk dev: `php artisan serve`, `npm run dev` bila stack memerlukan, `php artisan queue:work` dan scheduler dev bila dibutuhkan. Produksi menggunakan web server/PHP-FPM atau deployment resmi, bukan dev server. Commands dapat berbeda mengikuti versi; dokumentasikan perintah nyata saat M0.

## 3. Konfigurasi environment yang diusulkan

| Variabel | Dev/test | Produksi |
|---|---|---|
| APP_ENV | local/testing | production |
| APP_DEBUG | true hanya dev | false |
| APP_KEY | secret lokal | secret unik, disimpan aman |
| APP_URL | localhost sesuai setup | URL HTTPS internal resmi |
| APP_LOCALE | id | id |
| DB_CONNECTION | mysql | mysql |
| DB_HOST/DB_PORT/DB_DATABASE | DB terpisah, disposable untuk test | host privat, DB resmi |
| DB_USERNAME/DB_PASSWORD | akun dev/test, bukan root | least privilege; credential via secret store |
| SESSION_DRIVER | database/redis sesuai stack | sesuai arsitektur; cookie secure + HTTP-only + SameSite |
| QUEUE_CONNECTION | database/redis sesuai stack | worker supervised |
| CACHE_STORE | sesuai stack | sesuai stack |
| MAIL_MAILER | log/array/sink | SMTP resmi hanya bila diotorisasi |
| SIPRODI_DISPLAY_TIMEZONE | Asia/Makassar | Asia/Makassar |
| SIPRODI_EVIDENCE_DISK | private | private encrypted storage sesuai kebijakan |
| SIPRODI_UPLOAD_MAX_MB | 20 usulan | ditetapkan institusi |
| SIPRODI_RENDERER | adapter setelah uji | renderer/version yang sama dengan staging |

Nama variabel SIPRODI_* adalah usulan konfigurasi aplikasi yang perlu dibuat, bukan fitur Laravel siap pakai. Gunakan UTC untuk DB/session timestamp. Jangan menjadikan file bukti/artefak tersedia melalui public symlink. File data asli dilarang dalam fixtures, logs, artifacts CI dan Git.

## 4. Rancangan CI (M0)

Workflow GitHub Actions dibuat setelah framework tersedia agar tidak mengklaim CI siap jalan. Pada PR: install versi PHP/Node yang dipin; composer validate/install dari lock; npm ci/build; Pint; MySQL service disposable dengan schema target; migrations + fixture sintetis, PHPUnit/Pest unit/feature/integration; validasi referensi desain; test browser aplikasi bila runner siap. Cache dependencies tanpa secrets. Hindari workflow dari fork yang memperoleh secret production; nonaktifkan mail eksternal. Unggah test reports/coverage tanpa PII. Uji race memakai dua koneksi/worker MySQL, bukan transaksi test tunggal. Jangan menjalankan migrasi destruktif di luar DB test.

## 5. Deployment dan rollback

Sebelum produksi: institusi menetapkan domain, akses, data retention, template, KPI, approver, storage dan backup. Staging memakai data sintetis atau data yang telah disetujui dan disanitasi. Backup DB dan file secara konsisten, enkripsi, uji restore; target awal SRS RPO <=24 jam dan RTO <=8 jam perlu validasi. Deploy release immutable dari commit yang lulus CI/UAT, install production dependencies from lock, build assets, maintenance bila dibutuhkan, migration forward yang telah diuji, clear/cache config sesuai versi, restart workers/scheduler, smoke test. Gunakan HTTPS, firewall, health checks, least privilege, rate limiting dan monitoring error/queue/disk. Penyimpanan privat dan scanner malware harus operasional sebelum fitur upload dibuka. Tidak mengaktifkan workflow faculty resmi sebelum mandat disahkan.

Rollback: catat release/commit, backup/schema version, migration reversibility, dan langkah restore. Jika migration destruktif atau tidak kompatibel, gunakan prosedur recovery terotorisasi, bukan `migrate:fresh`. Rollback kode dan DB harus kompatibel; jaga artefak historis. Uji pemulihan berkala pada lingkungan terisolasi. Laporan hasil deploy mencatat operator, waktu, versi, smoke test, perubahan DB, dan keputusan rollback. Tidak ada deployment yang dilakukan pada Tahap 6.
