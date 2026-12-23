# M0 — Bootstrap SI-PRODI

**Status: source code awal tersedia, belum dinyatakan lulus M0.** Tidak untuk deployment produksi. Seluruh FR/BR, skema SQL referensi dan dokumen Tahap 1–6 tetap berlaku. M1 tidak dimulai sebelum gate M0 ditutup.

## ADR-M0-01 — Stack

- Laravel 13.x, Filament 5.x, PHP 8.4, Composer 2, Livewire 4 via Filament, Tailwind 4.1+, Vite 7, Node 22 (>=22.12), MySQL 8.4 LTS. Gunakan release stabil; Composer/npm harus menyelesaikan dependensi dan menghasilkan lockfile yang ditinjau.
- Source skeleton dasar diadaptasi dari [laravel/laravel v13.0.0](https://github.com/laravel/laravel/tree/v13.0.0) (upstream MIT); panel memakai pola generator Filament 5.12.7. Lisensi kode proyek belum ditetapkan institusi; hak dan lisensi dependensi upstream tetap berlaku.
- Referensi: [Laravel release policy](https://laravel.com/docs/13.x/releases), [Laravel deployment requirements](https://laravel.com/docs/13.x/deployment), [Filament 5 installation](https://filamentphp.com/docs/5.x/introduction/installation).

## M0 — Lingkup source code

- Skeleton aplikasi, public landing, health route `/up`, Filament `/admin`, konfigurasi locale dan display timezone, disk `private`, env example, PHPUnit, CI.
- Migration domain awal hanya `users`, diselaraskan dengan tipe dan kolom desain, ditambah infra `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` dan tabel `migrations` yang dikelola framework. MySQL aktual masih perlu validasi, termasuk DATETIME(6) dan default timestamp.
- Tidak membuat migration `notifications` bawaan Laravel: tabel domain berbeda dan akan diterapkan pada milestone berikutnya. Jangan mengeksekusi `database/schema.mysql.sql` dan migration Laravel bersama.
- Seeder kosong. Tidak ada akun default. Panel M0 ditolak di production dan secara default di local/test. Opt-in lokal memerlukan `SIPRODI_BOOTSTRAP_PANEL_ENABLED=true`; hanya user aktif yang dapat masuk. Belum ada role/assignment/unit scope atau fitur bisnis. M1 mengganti guard sementara dengan otorisasi penuh.

## Prasyarat instalasi lokal

PHP 8.4 dengan ekstensi Laravel/Filament (terutama curl, dom, mbstring, intl, gd, xml, zip, pdo_mysql); Composer 2; Node 22.12+; MySQL 8.4; Git; Python 3 untuk verifikasi desain. Buat database `siprodi` dan `siprodi_test` yang terpisah, dengan akun lokal berizin hanya pada schema masing-masing. Gunakan kata sandi yang dipilih operator, tidak disimpan di Git.

```bash
git clone --branch feature/m0-bootstrap https://github.com/malik-id/si-prodi.git
cd si-prodi
python scripts/verify_design.py
php -v
composer --version
node -v
npm -v
mysql --version
```

Salin `.env.example` menjadi `.env` (PowerShell: `Copy-Item .env.example .env`; Bash: `cp .env.example .env`). Isi konfigurasi MySQL lokal sebelum menjalankan migrasi. Jangan salin env production.

```bash
# Resolusi awal SAAT lockfile belum tersedia
composer update
npm install
# Setelah kedua lockfile disimpan di Git, gunakan composer install / npm ci
php artisan key:generate
php artisan migrate
npm run build
php artisan serve --host=127.0.0.1
```

Pastikan `php artisan migrate` benar-benar mengarah ke DB dev milik Anda; jangan gunakan `--force` atau `migrate:fresh` pada DB nyata. Buka `http://127.0.0.1:8000`.

Untuk menguji panel lokal saja: atur `SIPRODI_BOOTSTRAP_PANEL_ENABLED=true` pada `.env`, jalankan `php artisan config:clear`, lalu `php artisan make:filament-user` dan isi kredensial sendiri secara interaktif. Buka `http://127.0.0.1:8000/admin`. Tidak ada default password. Jangan aktifkan panel ini di production; guard production tetap menolak akses.

## Pengujian

Salin `.env.testing.example` menjadi `.env.testing`, isi kredensial database disposable `siprodi_test`, pastikan host/schema benar; jalankan `php artisan key:generate --env=testing` untuk env baru. Jangan menggunakan database produksi.

```bash
php artisan config:clear
php artisan migrate --env=testing
php artisan test
vendor/bin/pint --test
npm run build
composer audit --locked
python scripts/verify_design.py
```

CI GitHub Actions menyediakan service MySQL 8.4 disposable, dependency install, PHP syntax, design check, build, migration, 7 feature tests, Pint, audit, dan artefak lockfile awal. Kredensial CI dibuat khusus service ephemeral dari run ID; tidak ada secret universitas. Workflow read-only dan tidak melakukan deploy atau auto-merge. Jika lockfile belum di-commit, langkah gate terakhir sengaja gagal. Download artefak `m0-dependency-lockfiles` dari run yang valid, review, commit kedua lockfile dan jalankan ulang CI.

## Bukti dan gate M0

| Pemeriksaan | Status awal |
|---|---|
| Design baseline 92 files, 71 FR, 27 BR, 72 tabel, 23 diagram | Lulus pada paket lokal sebelum scaffold; CI memeriksa ulang |
| PHP 8.4 / Node 22 / npm / Git | Terdeteksi pada lingkungan penyusunan |
| Composer, MySQL, ekstensi lengkap, akses dependency network | Tidak tersedia pada lingkungan penyusunan |
| Source skeleton dan konfigurasi | Disiapkan pada branch M0 |
| Resolusi dependency dan lockfiles | Pending, tidak dibuat palsu |
| Migration MySQL, PHPUnit, Pint, build, audit | Pending hasil CI/runtime aktual |
| Approval institusi, deployment, akun dan data aktual | Di luar M0 |

Gate M0 baru PASS setelah aplikasi berjalan, MySQL disposable, semua tes/CI lulus, lockfile committed, dan review. Tidak ada perubahan status FR atau klaim MVP.

## Rollback

Branch `main` tetap pada desain Tahap 1–6 sampai M0 direview. Revert atau tutup PR bila tidak sesuai. Tidak ada deployment atau migrasi produksi yang dijalankan. Jangan memodifikasi baseline tanpa proses review.
