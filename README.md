# SI-PRODI — Sistem Informasi Perencanaan dan Pelaporan Program Studi

**Tahap 7: M0–M1c telah lulus CI dan merged. M1d menambahkan master akademik, rekap semester, impor CSV/XLSX dan koreksi status pada branch pengembangan.** Lihat [M1d Academic](docs/M1D_ACADEMIC.md) dan [M1d.2 Import & Correction](docs/M1D2_IMPORT_CORRECTIONS.md). Lihat [M1c Periods](docs/M1C_PERIODS.md), [M1b Access](docs/M1B_ACCESS.md), [M1a Organisasi](docs/M1A_ORGANIZATION.md), dan [M0 Bootstrap](docs/M0_BOOTSTRAP.md).

SI-PRODI mengelola satu siklus program kerja setiap semester: persiapan data, usulan, review, pengesahan, pelaksanaan, bukti, KPI, evaluasi, tindak lanjut, LPJ, konsolidasi fakultas dan arsip. Implementasi pertama adalah FIKOM dengan dua prodi; fakultas lain ditambahkan melalui master organisasi dan konfigurasi, tanpa fork aplikasi atau hardcode nama prodi. Universitas merupakan induk untuk akses monitoring yang dimandatkan. Sistem tidak menggantikan SIAKAD dan tidak menangani transaksi atau LPJ keuangan.

## Mulai dari sini

- Pengguna yang ingin melihat desain: buka `prototype/index.html` di browser. Pilih peran demo dan semester. Data hilang saat refresh; jangan masukkan data nyata.
- Pengembang: baca [AGENTS.md](AGENTS.md), [SRS](docs/SRS.md), [Business Rules](docs/BUSINESS_RULES.md), [Workflow](docs/WORKFLOW.md) dan [Roadmap](docs/IMPLEMENTATION_ROADMAP.md). Jalankan pemeriksaan paket sebelum mengubahnya.
- Codex: gunakan prompt di [CODEX_START.md](CODEX_START.md) untuk memulai milestone M0, kemudian kerjakan milestone secara bertahap. Jangan meminta pembuatan semua modul sekaligus.

```bash
python scripts/verify_design.py
```

Python 3 hanya dibutuhkan untuk pemeriksaan desain. Tidak diperlukan Composer atau MySQL untuk membuka prototipe. Perintah `artisan` memerlukan Composer dan dependensi yang telah terpasang; ikuti panduan M0.

## Dokumen acuan

| Tahap | Acuan |
|---|---|
| 1 | [SRS.md](docs/SRS.md): 71 FR, 27 BR, 18 NFR, 22 AC |
| 2 | [BUSINESS_RULES.md](docs/BUSINESS_RULES.md), [WORKFLOW.md](docs/WORKFLOW.md) |
| 3 | [USE_CASE.md](docs/USE_CASE.md), [ACTIVITY_DIAGRAM.md](docs/ACTIVITY_DIAGRAM.md), diagram SVG/source |
| 4 | [ERD.md](docs/ERD.md), [DATABASE_SCHEMA.md](docs/DATABASE_SCHEMA.md), [DATABASE_INTEGRITY.md](docs/DATABASE_INTEGRITY.md), [VALIDATION.md](docs/VALIDATION.md) |
| 5 | [UI_UX.md](docs/UI_UX.md), [UI_TRACEABILITY.md](docs/UI_TRACEABILITY.md), [UI_VALIDATION.md](docs/UI_VALIDATION.md), prototipe dan screenshot |
| 6 | [ARCHITECTURE.md](docs/ARCHITECTURE.md), [IMPLEMENTATION_ROADMAP.md](docs/IMPLEMENTATION_ROADMAP.md), [IMPLEMENTATION_BACKLOG.md](docs/IMPLEMENTATION_BACKLOG.md), [TEST_PLAN.md](docs/TEST_PLAN.md), [ENVIRONMENT.md](docs/ENVIRONMENT.md), [DECISIONS.md](docs/DECISIONS.md), [HANDOVER_VALIDATION.md](docs/HANDOVER_VALIDATION.md) |

Dokumen tahap 1–5 telah disatukan dan diperbarui untuk identitas SI-PRODI (revisi 1.0.1); kebutuhan dan aturan bisnis tetap. Baseline lama disimpan dalam paket sebelumnya. Ketika terdapat perbedaan, ikuti kebijakan yang telah divalidasi dan catat perubahan SRS/BR/WF terkait; sebelum kebijakan disahkan, gunakan aturan keamanan yang lebih ketat dan blokir tindakan resmi yang ambigu. Contoh di prototipe bukan sumber aturan bisnis produksi. SQL referensi (`database/schema.mysql.sql`, `database/schema_manifest.json`, `database/seed.pilot.sql`, `database/reporting_queries.sql`) belum diuji pada MySQL; setelah migration dibuat, migration merupakan sumber kebenaran skema yang dieksekusi. Setiap penyimpangan dari rancangan dicatat dan ditinjau.

## Teknologi yang direncanakan

Laravel (PHP), Filament/Livewire/Blade, Tailwind CSS, MySQL InnoDB, Laravel Policies, Queue, PHPWord, engine PDF yang telah lulus uji layout, library CSV/XLSX, PHPUnit/Pest, dan Playwright. Pilih versi stabil yang masih didukung dan kompatibel pada M0 berdasarkan PHP, server, dan dokumentasi resmi; kunci `composer.lock` dan lockfile frontend. Tidak memasang paket tenancy otomatis tanpa evaluasi kecocokan hierarki dan kebijakan akses. SQL desain menggunakan sintaks MySQL 8.0.16+, termasuk collation khusus MySQL; MariaDB memerlukan adaptasi dan pengujian tersendiri.

## Struktur repositori saat ini

```text
si-prodi/
├── README.md
├── AGENTS.md
├── CODEX_START.md
├── .gitignore
├── .github/pull_request_template.md
├── docs/                  # seluruh desain + pedoman implementasi
│   └── diagrams/          # SVG dan sumber diagram
├── database/              # SQL dan manifest desain, bukan migration Laravel
├── prototype/index.html  # demo offline
├── preview/               # tangkapan layar demo
├── tests/test_prototype.py
├── scripts/verify_design.py
└── README_TAHAP_*.md      # catatan paket sebelumnya
```

Struktur aplikasi yang akan dibuat pada M0/M1 dijelaskan di `docs/ARCHITECTURE.md`. Jangan menimpa direktori `database/`, `tests/`, atau `docs/` dengan skeleton framework; siapkan Laravel di direktori sementara lalu gabungkan secara terkontrol. Pastikan `.gitignore` Laravel digabung dengan aturan paket ini.

## Menyiapkan repositori lokal

Ekstrak ZIP ke folder `si-prodi`, buka terminal pada folder tersebut. Jika belum menjadi repositori Git:

```bash
git init
git add .
git commit -m "docs: initialize SI-PRODI design baseline"
git branch -M main
```

Jika Git meminta identitas, atur `user.name` dan `user.email` pada repositori sesuai identitas pengembang. Buat repositori **private** kosong melalui GitHub, lalu gunakan URL repo sendiri:

```bash
git remote add origin <URL_REPOSITORI_PRIVATE_ANDA>
git push -u origin main
```

Jangan gunakan placeholder URL secara literal. Jika repositori sudah ada, periksa `git status` dan remote sebelum menggabungkan; jangan force-push. Paket ini tidak berisi riwayat Git atau credential. Tidak ada repo remote yang dibuat otomatis.

## Milestone dan definisi selesai

M0 bootstrap → M1 fondasi → M2 perencanaan → M3 realisasi/KPI/RTL → M4 laporan → M5 pilot/UAT → M6 penguatan → M7 integrasi/ekspansi. M0 adalah penambahan teknis pada roadmap SRS; tidak mengubah kebutuhan bisnis. Seluruh 60 FR prioritas M harus lulus pengujian sebelum pilot resmi. Status desain lengkap tidak sama dengan implementasi selesai. Lihat backlog 71 ID; jangan mengubah status menjadi Done tanpa bukti test dan review.

## Lingkungan dan keamanan

Gunakan dev, test, staging dan production terpisah. Jangan memasukkan NIM/data mahasiswa, bukti kegiatan pribadi, password, token, backup, atau `.env` ke Git. Setiap akses harus diperiksa berdasarkan pengguna, penugasan aktif, izin aksi, unit target, periode, status dan objek. File berada pada storage privat; URL langsung tidak boleh melewati otorisasi. Dokumen final menggunakan snapshot dan artefak tetap; persetujuan internal bukan tanda tangan elektronik tersertifikasi.

## Pengujian dan rilis

Lihat [TEST_PLAN.md](docs/TEST_PLAN.md). Jalankan tes aplikasi dan uji MySQL asli setelah M0; cek demo terpisah dengan script Playwright yang disediakan pada tahap 5. UAT melibatkan kedua Kaprodi, Dekan, admin, mutu, PIC, serta pihak universitas bila diberi mandat. Sebelum go-live: validasi kebijakan, template, indikator, konfigurasi server, backup/restore dan hasil pengujian keamanan.

## Status validasi

Tahap 1–6: dokumen desain/draft tersedia. Tahap 7: M0–M1c teruji pada CI MySQL; M1d.2 siap divalidasi pada branch pengembangan. Belum ada deployment produksi. Lihat [DECISIONS.md](docs/DECISIONS.md) untuk asumsi yang perlu ditetapkan oleh institusi. Logo dan kode unit demo bukan identitas resmi yang sudah diverifikasi. Lisensi/distribusi kode dan pemilik repo perlu ditentukan oleh universitas; akses awal disarankan private.
