# AGENTS.md — Instruksi pengembangan SI-PRODI

Berlaku untuk seluruh repositori. Instruksi ini ditujukan kepada Codex dan pengembang manusia. Bahasa UI dan dokumentasi pengguna: Indonesia; nama kelas, tabel, method dan identifier teknis: Inggris. Jangan menganggap data simulasi sebagai data resmi.

## 1. Konteks dan tujuan

SI-PRODI adalah aplikasi internal Universitas Mega Buana Palopo, pilot Fakultas Ilmu Komputer (S1 Informatika, S1 Sistem Informasi), siap ekspansi ke fakultas lain. Kelola usulan program kerja, realisasi, bukti, KPI, evaluasi/RTL, LPJ prodi dan fakultas, konsolidasi, arsip. Satu aplikasi, satu DB MySQL, organizational scoping hierarkis. Tidak mengelola transaksi keuangan, tidak membangun SIAKAD penuh. Jangan hardcode FIKOM/INF/SI kecuali seeder pilot dan fixture uji.

## 2. Baca sebelum menulis kode

1. `README.md`, `docs/SRS.md` (FR/BR/NFR/AC), `docs/BUSINESS_RULES.md`, `docs/WORKFLOW.md`.
2. `docs/USE_CASE.md`, `docs/ACTIVITY_DIAGRAM.md`, `docs/ERD.md`, `docs/DATABASE_SCHEMA.md`, `docs/DATABASE_INTEGRITY.md` untuk alur dan model data.
3. `docs/UI_UX.md`, `docs/UI_TRACEABILITY.md`, `prototype/index.html` hanya untuk pola antarmuka; prototipe tidak menyediakan otorisasi produksi.
4. `docs/ARCHITECTURE.md`, `docs/IMPLEMENTATION_ROADMAP.md`, `docs/IMPLEMENTATION_BACKLOG.md`, `docs/TEST_PLAN.md`, `docs/ENVIRONMENT.md`, `docs/DECISIONS.md`.

SRS + BR/WF menentukan perilaku bisnis. Desain SQL adalah acuan awal, bukan migration siap jalan. Jangan mengganti aturan bisnis secara diam-diam. Catat konflik/ketidakpastian, usulkan ADR, dan gunakan fail-closed untuk persetujuan/akses berisiko hingga disahkan. Perubahan resmi harus menyelaraskan SRS, BR, workflow, schema, UI dan test yang terdampak; ID lama stabil. Jangan mengklaim kepatuhan institusi berdasarkan contoh.

## 3. Cara mengerjakan tugas

- Mulai dengan `git status`, inventaris berkas dan kebutuhan FR/BR/UC/AC yang diminta; lindungi perubahan yang sudah ada.
- Buat rencana kecil per milestone/PR, dengan scope, acceptance criteria, berkas target, migration dan risiko.
- Gunakan versi framework dan package yang kompatibel, masih didukung, dan sudah dikunci. Jangan upgrade major, tambah dependency berat, atau ganti stack tanpa alasan terdokumentasi. Baca dokumentasi resmi versi yang dipasang.
- Implementasi satu vertical slice (schema/model, policy, service, UI, test) sebelum pindah ke fitur lain; jangan membuat puluhan resource CRUD tanpa guard.
- Tulis atau perbarui test untuk jalur sukses, invalid, akses silang, race/retry bila relevan. Jalankan test yang tersedia, lint dan build. Jika tidak dapat dijalankan, jelaskan penyebab serta perintah yang belum dijalankan. Jangan memalsukan hasil.
- Ubah status backlog hanya sesudah implementasi, test dan review; tautkan ID dan bukti pengujian. Laporkan file, keputusan teknis, test lulus/gagal, keterbatasan dan next step. Jangan commit/push/deploy tanpa permintaan dan izin pengguna.

## 4. Arsitektur dan gaya kode

Ikuti `docs/ARCHITECTURE.md`. Laravel conventions, PSR-12, Pint, class/method/field names English, messages Indonesia melalui translation. Controller/Filament resource/Livewire menangani input/output; Form Request atau validation rules memvalidasi input; Policies + ScopeResolver mengotorisasi; application Action/Service mengelola aturan bisnis dan transaksi; query object menangani dashboard dan agregasi; jobs mengelola proses lambat. Model Eloquent tidak menerima mass assignment atribut otorisasi (unit_id, approved_by, status final) dari request. Gunakan backed enum/cast yang sesuai nilai status DB, strict typing bila sesuai, DTO untuk input kompleks, decimal/rounding yang eksplisit. Hindari N+1, gunakan eager loading dan pagination. Jangan menyembunyikan logic perhitungan di Blade. Tidak perlu microservices atau generic repository atas semua model.

## 5. Akses, tenancy dan data sensitif (WAJIB)

- Akses berdasarkan `user_role_assignments` aktif, unit, izin granular, periode, dan objek. Read tidak berarti write. Admin Sistem tidak otomatis membaca isi bisnis; Dekan hanya unit yang dimandatkan. PIC hanya kegiatan/kontribusi yang ditugaskan. Jangan menggunakan bypass global `Gate::before` yang memberikan semua hak bisnis kepada admin.
- Context switcher hanya memilih penugasan yang sah; context/session/query parameter tidak merupakan bukti izin. Resolve unit owner di server; validasi parent/child yang efektif pada periode, universitas sama, dan relasi objek. Scope setiap list, detail, route model binding, relation manager, search/autocomplete, bulk action, import/export, download, API dan job. Re-check pada eksekusi dan commit bila mandat bisa berubah.
- Deny by default. Jangan mengandalkan hide menu atau global scope saja. Ungkapkan 403/404 secara konsisten agar data unit lain tidak bocor. Gunakan permission + scope + workflow guard. Pengujian harus mencoba direct object ID, cross-unit filter, forged field, URL berkas, export job dan revoked assignment.
- Hindari PII dalam log, job payload dan laporan agregat; hanya simpan atribut yang diperlukan. Never log secret, token, raw password. Gunakan CSRF, hashing bawaan framework, session regeneration, rate limit, HTTPS produksi. Tidak membuat akun admin dengan password hardcoded.
- Bukti, snapshot dan artefak final berada di private disk/object storage. Gunakan nama acak, MIME + extension allowlist, ukuran configurable, pemeriksaan malware/quarantine sebelum akses. Jangan mempercayai external link sebagai bukti terverifikasi; jangan fetch arbitrary URL server-side. Authorized download endpoint; jangan gunakan public symlink untuk bukti. File historis immutable.

## 6. Database, seeder, versioning

- `organizational_units` adalah entitas organisasi utama, `unit_periods` ruang lingkup transaksi. Jangan menambahkan faculty/prodi redundan tanpa alasan. FK/composite FK menjaga konsistensi referensi; application services tetap wajib mengecek scope dan temporal validity.
- MySQL asli untuk integration test constraint dan konkurensi; SQLite hanya jika test tidak bergantung pada semantik MySQL. Jangan menonaktifkan foreign_key_checks untuk menutupi cacat schema.
- Buat migration dengan urutan dependensi; cyclic FK dokumen ditambahkan setelah kedua tabel tersedia. Cocokkan nama, tipe, nullability, generated slots, CHECK, indeks dan FK terhadap manifest desain. SQL desain bukan migration yang boleh dijalankan bersamaan. Tangani benturan tabel framework `users` dan `notifications` sebelum migrate; lihat `docs/ENVIRONMENT.md`. Tambahkan infra table framework dengan nama yang tidak bentrok.
- Seeder pilot harus idempotent dan terpisah dari fixture demo. Seed organisasi, role, permission, kategori default; periode/tanggal, pejabat, workflow dan akun nyata harus melalui konfigurasi sah. Jangan mengarang kurikulum SI atau data mahasiswa. Bootstrap admin melalui prosedur aman dengan secret input; reset akun nonaktif sesuai kebijakan.
- UTC untuk penyimpanan timestamp, Asia/Makassar untuk display operasional. Rekam periode/cut-off, jangan menghitung riwayat dari master terkini. Jangan hard-delete data yang dirujuk versi final.
- Usulan/LPJ: satu dokumen per unit-periode-jenis, versi append-only setelah submit. `baseline_version_id` tidak diubah oleh addendum; `active_version_id` mengacu final terkini. Satu final aktif dan satu versi kerja sesuai generated slot. Status dokumen tidak sama dengan status realisasi/bukti/KPI. Revisi dan addendum menggunakan versi baru + otorisasi.

## 7. Workflow, transaksi dan jobs

- Semua transisi lewat action/service eksplisit. Lock record unit_period → document → version → review step (urut ID bila banyak), recheck actor/state/lock_version, write event + audit + outbox satu transaksi. Tidak mengandalkan check-then-update tanpa lock/constraint.
- Ajukan hanya jika data valid dan mandat tersedia; freeze snapshot dan review steps. Persetujuan memerlukan pemisahan tugas dan mandat masih aktif. Catatan revisi/penolakan wajib. Kebijakan fakultas belum disahkan: jangan memberi Dekan hak self-approve atau mengklaim persetujuan universitas tanpa konfigurasi.
- Finalisasi sesuai `DATABASE_INTEGRITY.md`: render DOCX/PDF dari snapshot immutable, private staging, status job terpisah dari status bisnis; validasi hash dan kedua artefak READY; lock + recheck; supersede versi lama sebelum approve versi baru dalam transaksi. Jika gagal, versi lama tetap aktif; retry idempotent. Outbox dikonsumsi setelah commit; job membawa identifier, bukan objek berisi PII. Periksa mandat dan otorisasi saat eksekusi/commit. Hindari deadlock dengan urutan lock konsisten.
- Periode ditutup tidak dapat diubah tanpa pembukaan berotorisasi dan audit; final tetap immutable. Perubahan berpengaruh pada LPJ yang sedang direview harus melalui revisi sah sesuai WF.

## 8. Perhitungan dan pelaporan

- TKP = kegiatan baseline selesai / jumlah baseline awal; N/A bila denominator 0. Tambahan dilaporkan terpisah, pembatalan tidak menghapus denominator baseline. Deduplikasi dengan stable program ID; kontribusi tidak menggandakan program.
- KPI: bedakan actual NULL/0, target min/max/0, denominator 0, kualitatif dan not evaluable. Jangan paksa semua nilai menjadi persentase atau cap 100% tanpa aturan definisi. Rekap fakultas sesuai metode indikator, bukan rerata sederhana. Data unik dihitung dengan stable ID dan populasi sah, jangan dedup berdasarkan nama. Gunakan verifikasi dan label data provisional. Simpan target; default LPJ prodi sembunyikan kolom target, bukan hapus nilai.
- LPJ fakultas mengacu versi LPJ prodi final yang eksplisit, ditambah data fakultas; sumber kurang memblokir finalisasi kecuali pengecualian sah. Snapshot menyimpan cut-off, data, template, baseline/versi sumber, indeks bukti dan hash. Ekspor ulang final menggunakan artefak/snapshot sama, bukan data live. Uji cover, tabel panjang, heading, nomor halaman, daftar isi Word yang dapat diperbarui, dan pagination PDF. Laporan tidak mengarang capaian. Persetujuan internal bukan tanda tangan tersertifikasi.

## 9. UI, kualitas dan rilis

Filament + Blade/Livewire sesuai versi kompatibel. Ikuti palet/UI spec, desain responsif, empty/loading/error/denied states, label aksesibilitas, fokus keyboard, status dengan teks, pagination/filter, dan konfirmasi tindakan berdampak. Ganti peran demo bukan login produksi. Validasi client hanya pelengkap backend. Jangan menyebar fixture demo ke staging/production.

Setelah M0, perintah standar (sesuaikan runner yang dipilih):

```bash
composer validate --strict
php artisan test
vendor/bin/pint --test
npm ci
npm run build
```

Jalankan pada environment yang tepat, dengan dependencies tersedia. Sebelum migration, verifikasi target DB dan backup. Dilarang `migrate:fresh`, `db:wipe`, force push, reset destruktif, drop database, atau menjalankan seed demo pada data nyata. Hanya DB disposable yang secara eksplisit diidentifikasi boleh di-reset untuk test. Jangan deploy atau mengirim notifikasi eksternal sungguhan tanpa otorisasi. CI dan staging gate mengikuti TEST_PLAN. Produksi memerlukan validasi institusi/UAT, audit akses, backup restore, HTTPS, queue worker/scheduler dan rollback plan.

## 10. Definition of Done

FR/BR/UC/AC ditelusuri; desain dipatuhi atau ADR disetujui; migration+rollback aman diuji pada MySQL target; policy dan scope diuji termasuk negative case; UI berfungsi; test & lint/build lulus atau kendala terdokumentasi (belum Done bila gate wajib gagal); tidak ada credential/PII; dokumen dan backlog diperbarui; review manusia. Jangan menyatakan aplikasi siap produksi hanya karena demo HTML berhasil atau seluruh tabel tersedia.
