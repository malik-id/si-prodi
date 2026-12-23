# SI-PRODI Tahap 5 — UI/UX

## Cara mencoba

1. Ekstrak ZIP. Buka `prototype/index.html` menggunakan Chrome, Edge atau Firefox modern. Tidak diperlukan server, database, instalasi atau koneksi internet. Alternatif: jalankan `python -m http.server 8000` di folder prototype dan buka `http://localhost:8000` jika browser membatasi file lokal.
2. Pilih peran simulasi pada header, misalnya Kaprodi Sistem Informasi, Dekan FIKOM, Penjaminan Mutu, atau Kaprodi Informatika. Pilih semester Genap untuk latihan atau Ganjil untuk contoh arsip read-only.
3. Ikuti skenario pada `docs/UI_UX.md` bagian 5. Seluruh perubahan data hanya berlaku selama sesi halaman; refresh atau Reset mengembalikan data awal.
4. Jangan gunakan data asli, karena prototipe ini bukan aplikasi produksi. Preview cetak hanya contoh layout, bukan dokumen Word/PDF resmi.

## Isi paket

- `prototype/index.html`: prototipe HTML, CSS dan JavaScript dalam satu file.
- `docs/UI_UX.md`: design system, sitemap, 24 spesifikasi layar (17 kelompok layar utama + 7 pelengkap produksi), form, keadaan UI, akses dan skenario.
- `docs/UI_TRACEABILITY.md`: pemetaan 71 FR terhadap 31 use case dan UI.
- `docs/UI_VALIDATION.md`: pengujian dan batasan.
- `preview/`: 9 screenshot hasil render browser.
- `tests/test_prototype.py`: skrip pengujian demo.

## Catatan keputusan

Palet navy dan ikon placeholder bukan identitas resmi UMB. Workflow demo memakai Dekan sebagai approver prodi dan Pimpinan Universitas sebagai approver fakultas; mandat final harus disahkan. Katalog awal dan struktur data mengikuti SRS v1.0 dan desain tahap 1–4. Tidak ada transaksi keuangan. Prototipe menyederhanakan field, metadata bukti, KPI rasio, status RTL, dan preview dokumen; aplikasi produksi mengikuti semua SRS dan aturan bisnis, termasuk UI pelengkap yang belum disimulasikan.

Tahap berikutnya: README.md dan AGENTS.md sebagai panduan implementasi Laravel/Filament dengan Codex, termasuk struktur modul, standar kode, migration, seeder, test plan, dan deployment.
