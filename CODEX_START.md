# Prompt awal Codex — SI-PRODI

Gunakan setelah paket diekstrak dan repositori dibuka di Codex. Jalankan satu milestone per tugas. `AGENTS.md` adalah instruksi kerja utama. Jangan menempelkan data produksi/credential ke prompt.

## Prompt 1 — M0: inisialisasi fondasi

```text
Anda adalah software engineer pada repositori SI-PRODI Universitas Mega Buana Palopo. Baca AGENTS.md, README.md, docs/SRS.md, BUSINESS_RULES.md, WORKFLOW.md, ARCHITECTURE.md, ENVIRONMENT.md, DECISIONS.md, IMPLEMENTATION_ROADMAP.md dan TEST_PLAN.md (semua dokumen di docs/). Jalankan python scripts/verify_design.py. Periksa git status dan file yang sudah ada.

Kerjakan hanya milestone M0: audit lingkungan PHP/Composer/Node/MySQL, pilih versi Laravel, Filament, Livewire dan dependensi yang masih didukung serta kompatibel, dokumentasikan versi dan keputusan. Jika belum ada Laravel, buat skeleton di direktori sementara, lalu gabungkan tanpa menimpa dokumen, SQL, prototype, tes atau perubahan pengguna. Jangan menjalankan SQL desain langsung, jangan migrate ke database produksi, jangan membuat credential default. Identifikasi tabrakan migration bawaan users/notifications dan tentukan strategi kompatibilitas. Siapkan konfigurasi dev/test, test baseline, formatter, CI dengan MySQL disposable, dan struktur modul minimal. Pastikan environment example tidak berisi secret; lockfile ditambahkan. Gunakan aplikasi kosong/smoke test saja, belum implementasi semua fitur bisnis.

Jika dependency atau server tidak tersedia, dokumentasikan blocker dan jalankan pemeriksaan yang mungkin; jangan memalsukan hasil. Jangan commit/push/deploy tanpa instruksi. Jangan berasumsi approver fakultas atau kebijakan resmi sudah disetujui. Akhiri dengan ringkasan perubahan, command verifikasi yang benar-benar dijalankan, hasil test, risiko, dan rekomendasi M1. Perbarui dokumen/backlog bila ada perubahan terotorisasi. Pertahankan ID FR/BR/UC/AC.
```

## Prompt 2 — M1: organisasi, akses, periode, akademik

```text
Baca AGENTS.md dan semua dokumen terkait M1. Verifikasi M0 lulus. Kerjakan M1 secara bertahap: M1a organisasi/hierarki/riwayat, M1b autentikasi, role-permission, assignment aktif dan isolasi unit, M1c periode, M1d master akademik serta impor. Mulai M1a saja dalam tugas ini, dengan migration MySQL sesuai manifest dan tests. Berikan mapping FR/BR/UC/AC, implementasi vertical slice dan test termasuk ekspansi fakultas serta parent yang salah. Jangan menambah modul berikutnya sebelum gate M1a lulus. Jangan seed data pribadi atau akun default; seed pilot hanya organisasi sah. Uji MySQL asli sebelum menyatakan constraint lulus. Ikuti semua aturan AGENTS.md.
```

## Prompt per submilestone berikutnya

```text
Lanjutkan submilestone [ID] dari docs/IMPLEMENTATION_ROADMAP.md. Periksa pekerjaan sebelumnya, baca FR/BR/UC/WF/AC yang terkait, pilih backlog belum selesai, dan jangan mengubah scope yang tidak relevan. Susun rencana singkat, implementasikan migration/model/policy/service/UI/test, verifikasi hasil aktual, dokumentasikan penyimpangan, dan perbarui status hanya berdasarkan bukti. Wajib uji akses lintas unit, invalid state, dan concurrency bila terkait keputusan. Jangan deploy, reset DB nyata, atau menggunakan data pribadi. Laporkan blocker/risiko secara eksplisit.
```

Ganti `[ID]` dengan submilestone yang akan dikerjakan. Jika ingin menerapkan desain ke repositori yang sudah ada, audit konflik terlebih dahulu, jangan overwrite otomatis.
