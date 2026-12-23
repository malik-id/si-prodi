# UI/UX Specification — SI-PRODI

| Identitas | Keterangan |
|---|---|
| Institusi | Universitas Mega Buana Palopo |
| Pilot | FIKOM: Informatika dan Sistem Informasi |
| Versi | 1.0 / prototipe 0.5 |
| Tanggal | 23 Desember 2026 |
| Status | Draft desain untuk validasi institusi |
| Acuan | SRS v1.0; BUSINESS_RULES; WORKFLOW; USE_CASE; ACTIVITY_DIAGRAM; ERD; DATABASE_SCHEMA; DATABASE_INTEGRITY |

## 1. Tujuan dan batasan

Antarmuka memfasilitasi perencanaan, monitoring, evaluasi, verifikasi, pengesahan dan pelaporan semester. Data bersumber dari unit/semester yang diizinkan, bukan dari nama prodi yang ditanam dalam komponen UI produksi. Tampilan menggunakan pendekatan admin dashboard berbasis tugas. Prototipe HTML mandiri sengaja menggunakan seed simulasi FIKOM dan tidak terhubung ke MySQL/Laravel; seluruh perubahan hanya berada dalam memori halaman. Penggantian peran demo bukan autentikasi. Jangan memasukkan data asli ke prototipe. Seluruh kontrol demo hanya ilustrasi aturan, bukan pengamanan server.

## 2. Design system

| Token | Nilai | Penggunaan |
|---|---|---|
| primary | #17365D | Sidebar, heading, tombol primer |
| accent | #2563EB | Link, progress, fokus |
| background | #F5F7FB | Canvas |
| surface | #FFFFFF | Kartu, dialog, form |
| text | #1F2937 | Teks utama |
| muted | #64748B | Metadata dan penjelasan |
| border | #E0E6EF | Pemisah |
| success | #15803D | Status positif dengan label |
| warning | #B45309 | Status perhatian dengan label |
| danger | #B91C1C | Kesalahan, penolakan dengan label |

Tipografi produksi: sans-serif sistem (Inter opsional jika tersedia resmi), 14–16 px isi, 12–13 px metadata/tabel, 24–28 px H1, 16–18 px H2. Laporan mengikuti template Word/PDF masing-masing, bukan font UI; prototipe menggunakan Georgia pada pratinjau. Spacing grid 4/8/12/16/24/32 px; radius 7–12 px. Sidebar desktop 248 px; tablet 216 px; mobile drawer. Layout kartu 4 kolom desktop, 2 tablet/mobile; tabel dapat di-scroll horizontal, tetapi isi halaman tidak boleh overflow. Logo resmi dan identitas branding harus dipasok institusi; ikon centang pada demo hanya placeholder.

Komponen reusable: AppShell, ContextSwitcher, PeriodSwitcher, StatusChip, MetricCard, ProgressBar, DataTable, SearchFilter, EmptyState, ErrorSummary, PageHeader, DetailDrawer, ConfirmDialog, AuditTimeline, RevisionBanner, EvidenceList, ReportPreview, SourceReadinessPanel, ApprovalDecisionForm, KPIValueField, Pagination, AsyncJobStatus. Jangan memakai warna sebagai satu-satunya penanda status. Semua aksi primer harus berlabel; tombol ikon memiliki aria-label. Target produksi WCAG 2.2 AA (usulan desain; audit kepatuhan belum dilakukan): fokus terlihat, urutan tab logis, label form, pengumuman error dan status, navigasi keyboard, contrast diuji, target sentuh minimal 24 px dengan jarak memadai dan ideal 44 px, teks tidak terpotong pada zoom 200%.

## 3. Navigasi dan konteks

Hierarki: Universitas → Fakultas → Prodi. Header memuat identitas unit aktif, periode, notifikasi dan profil. Context switcher hanya menampilkan penugasan aktif yang sah. Perubahan konteks memuat ulang filter dan data; draft yang belum disimpan harus memicu konfirmasi pada produksi. Admin sistem tidak otomatis memiliki akses ke konten bisnis. Pimpinan/LPM memperoleh cakupan eksplisit; penjaminan mutu bukan approver kecuali ditugaskan terpisah. Admin fakultas hanya mengubah data milik fakultas; Kaprodi dan Admin Prodi hanya mengubah data prodi sendiri. PIC hanya melihat tugas yang ditugaskan dan dapat mengisi aksi sesuai izin. Cek scope, permission, status, periode dan objek dilakukan backend pada setiap aksi termasuk ekspor dan unduhan.

| Kelompok | Navigasi utama |
|---|---|
| Super Admin | Dashboard konfigurasi, organisasi, pengguna/peran, periode, konfigurasi, audit keamanan |
| Pimpinan universitas | Dashboard universitas, monitoring fakultas, laporan, review bila ditugaskan |
| LPM | Dashboard, bukti, indikator, evaluasi, arsip sesuai mandat |
| Dekan | Dashboard, master akademik baca, usulan fakultas/prodi, review, realisasi, bukti, KPI, evaluasi, LPJ, konsolidasi, arsip |
| Admin Fakultas | Dashboard, data unit, perencanaan fakultas, monitoring, LPJ dan konsolidasi; keputusan bukan hak default |
| Mutu Fakultas | Dashboard, review baca, verifikasi bukti/KPI, evaluasi/RTL, arsip |
| Kaprodi | Dashboard, akademik, usulan, realisasi, bukti, KPI, evaluasi/RTL, LPJ, arsip |
| Admin Prodi | Sama dengan Kaprodi untuk input yang diizinkan, tanpa hak pengajuan/keputusan otomatis |
| Dosen/PIC | Dashboard tugas, realisasi dan bukti sesuai penugasan |

## 4. Katalog layar dan desain interaksi

Status prototipe: I = interaksi simulasi; R = tampilan baca; S = spesifikasi saja. Kode UI-01–17 adalah layar utama; UI-18–24 adalah layar/fitur produksi pelengkap. Semua route berikut konseptual, bukan endpoint yang sudah ada.

| ID | Layar / route usulan | Isi / aksi dan validasi | Demo |
|---|---|---|---|
| UI-01 | Dashboard universitas `/dashboard` | Daftar fakultas, status per semester, drill-down sesuai scope; jangan merata-ratakan persentase tanpa aturan | R (satu fakultas) |
| UI-02 | Dashboard fakultas `/dashboard` | Baseline unik, selesai, proses, keterlaksanaan, status dua prodi dan fakultas, KPI terverifikasi, RTL | I |
| UI-03 | Dashboard prodi/PIC `/dashboard` | Baseline milik prodi; PIC hanya tugas; kontribusi terpisah dari total pemilik | I |
| UI-04 | Organisasi `/organization/units` | Pohon unit, profil/VMTS/pejabat, histori induk, aktif/nonaktif, konfigurasi turunan; kode unik | R |
| UI-05 | Pengguna dan peran `/access/assignments` | Daftar akun, role, unit, mandat efektif, nonaktif, pencabutan, audit | R |
| UI-06 | Periode `/periods` | Tahun dan semester unik; status; jendela tanggal, cut-off, tutup/buka kembali berotorisasi | R |
| UI-07 | Akademik `/academic` | Tabs mahasiswa, dosen, kurikulum, penawaran, RPS, tridharma, rekap; impor, preview kesalahan dan hasil | R |
| UI-08 | Usulan `/plans` | Header versi/status, program per kategori, tambah/edit draft, validasi, preview, submit, draft revisi | I |
| UI-09 | Review `/reviews` | Antrean dengan unit, tipe, status, versi, reviewer; preview, catatan, keputusan, histori | I |
| UI-10 | Realisasi `/programs` | Pencarian program, kategori, PIC, progress, hasil, luaran, kendala, bukti, histori, kontribusi | I |
| UI-11 | Bukti `/evidence` | Judul, jenis, sumber, program/indikator, tanggal, status, versi, indeks; upload privat, review | I (metadata saja) |
| UI-12 | KPI `/performance` | Definisi dan metode, target, aktual, pembilang/penyebut, satuan, bukti, status terverifikasi, rekap | I (rasio contoh) |
| UI-13 | Evaluasi/RTL `/follow-ups` | Temuan, gap, penyebab, aksi, PIC, tenggat, status, asal semester; bukti penyelesaian | I (tambah/edit RTL terbuka) |
| UI-14 | LPJ `/reports` | Status, versi, checklist, sumber, narasi, preview, catatan, submit, pengesahan, ekspor | I (preview cetak) |
| UI-15 | Konsolidasi `/reports/consolidation` | Kesiapan LPJ prodi, versi sumber, kegiatan unik, agregasi sesuai definisi, draft, finalisasi | I |
| UI-16 | Arsip `/archive` | Filter unit/semester/jenis/versi; preview snapshot, unduh artefak resmi | R |
| UI-17 | Notifikasi/audit bisnis `/notifications` | Antrean aksi, notifikasi internal, histori perubahan, link objek, akses sesuai scope | R (log sesi) |
| UI-18 | Login, logout, pemulihan `/login` | Form email/password, reset, sesi kedaluwarsa, pesan generik dan rate limit | S |
| UI-19 | Impor `/academic/import` | Upload → mapping kolom → preview baris valid/invalid → commit → laporan; hak akses dan duplikasi | S |
| UI-20 | Konfigurasi `/settings` | Kategori, standar mutu, indikator, template versi, workflow preset, penandatangan, pewarisan | S |
| UI-21 | Addendum/otorisasi `/authorizations` | Alasan, perubahan dibanding baseline, approver, status, jejak, hasil versi baru | S |
| UI-22 | Detail kegiatan bersama `/programs/{id}/contributions` | Satu pemilik, peserta yang ditugaskan, kontribusi unik, bukti dan indikator partisipasi | S (label bersama pada UI-10) |
| UI-23 | Ekspor `/reports/{id}/exports` | DOCX/PDF dari snapshot, antrean, status sukses/gagal, retry, artefak versi, unduh terotorisasi | S (browser print pada UI-14) |
| UI-24 | Audit keamanan `/audit` | Filter aktor/objek/jenis/tanggal, akses sensitif terpisah, data minimal, tidak mengubah log | S |

### 4.1 Dashboard dan indikator

Kartu program disahkan = jumlah ID unik baseline yang disahkan; selesai = program baseline selesai; keterlaksanaan = selesai / baseline ×100, denominator nol tampil N/A. Program tambahan dan dibatalkan ditampilkan terpisah pada produksi. Pada demo SI awal masih draft sehingga tidak masuk denominator. Grafik unit memakai denominator masing-masing. KPI rasio fakultas menjumlahkan pembilang dan penyebut dari populasi yang kompatibel dan dedup bila dibutuhkan; label data parsial dan status verifikasi wajib. Jangan menampilkan nilai nol jika data tidak tersedia. Filter semester mengubah seluruh data konsisten; filter bidang, status, pencarian, pagination, drill-down diterapkan produksi.

### 4.2 Form usulan, realisasi, bukti, KPI dan RTL

| Form | Field utama | Aturan |
|---|---|---|
| Program | kategori, nama, tujuan, latar belakang, prioritas, jadwal, PIC, target, luaran, kebutuhan dukungan, peserta | master aktif, periode terbuka, PIC sah, field wajib untuk submit; draft produksi boleh parsial |
| Pengajuan | versi, checklist, catatan | unit/mandat sah, versi dan snapshot dibekukan, konfirmasi |
| Review | preview versi, keputusan, catatan, reviewer, waktu | pemohon bukan approver bila pemisahan wajib; revisi/penolakan beralasan; tidak dapat klik ganda |
| Realisasi | tanggal, aktivitas, status, progress, hasil, kendala, bukti, kontribusi | status terpisah dari verifikasi; 0–100%; selesai 100%, hasil/bukti; ditunda/dibatalkan beralasan dan sesuai izin |
| Bukti | judul, jenis, sumber, tanggal, berkas/URL, relasi, klasifikasi | upload MIME/ukuran/scan; privat; versi final immutable; review beralasan |
| KPI | indikator versi, target versi, aktual, pembilang, penyebut, bobot, teks/rubrik, sumber, bukti | null ≠ 0; rasio valid; hasil koreksi membuat versi; hitung sesuai arah dan metode |
| Evaluasi/RTL | program/KPI asal, gap, penyebab, rekomendasi, PIC, prioritas, tenggat, status, bukti | RTL memiliki identitas stabil, carry-over tidak duplikasi; penutupan memerlukan bukti atau otorisasi |
| LPJ | periode, cut-off, template, sumber, narasi, checklist, pengecualian | finalisasi dari data dibekukan; agregat konsisten; verifikasi dan sumber wajib lengkap |

Demo hanya mengimplementasi subset field sesuai tampilan; form produksi harus mengikuti SRS, aturan bisnis, dan DB. Label required, inline error dan summary error; field tidak hilang saat error. Dalam review/approved, tombol edit tidak tersedia dan tampil alasan lock. Penolakan bersifat historis; perubahan versi final melalui addendum/revisi berotorisasi (tidak disimulasikan). Status doc: DRAFT, SUBMITTED, IN_REVIEW, REVISION_REQUIRED, APPROVED, REJECTED, SUPERSEDED. Status realisasi: NOT_STARTED, IN_PROGRESS, COMPLETED, POSTPONED, CANCELLED. Label Indonesia digunakan secara konsisten. Status verifikasi terpisah (PENDING, VERIFIED, CORRECTION). Status RTL terbuka/berjalan/selesai sesuai workflow; demo hanya input terbuka.

### 4.3 Pratinjau LPJ dan konsolidasi

Panel kiri: status dokumen, versi, data sumber, validasi, riwayat keputusan, aksi yang tersedia; kanan: preview halaman. Isi produksi: cover, pengesahan, kata pengantar, ringkasan eksekutif, daftar isi yang dapat diperbarui di Word, BAB I–VI, lampiran. Data profil/pejabat, periode, realisasi, indikator, RTL dan bukti berasal dari snapshot. Kolom target indikator default tidak tampil di LPJ, tetap disimpan dan digunakan untuk evaluasi. Tombol preview cetak demo menggunakan print browser, bukan ekspor resmi. LPJ fakultas mengambil LPJ prodi final dan program fakultas sendiri; aktivitas bersama milik fakultas dihitung satu kali. Bila sumber belum final, panel menunjukkan sumber kurang dan hanya draft yang diizinkan. Pengecualian membutuhkan otorisasi; demo memilih guard ketat tanpa pengecualian. Versi LPJ prodi tidak otomatis mengubah LPJ fakultas final.

### 4.4 Keadaan antarmuka dan umpan balik

| Keadaan | Tampilan |
|---|---|
| Loading | Skeleton dan aria-busy; tombol tindakan dimatikan |
| Empty | Pesan spesifik unit/periode/filter; CTA jika diizinkan |
| Validation error | Pesan inline dan ringkasan; fokus ke error pertama |
| Permission error | Pesan umum tidak mengungkap data unit lain; tindakan ditolak |
| Konflik versi | Peringatan versi berubah, refresh dan rekonsiliasi draft |
| Periode tertutup | Banner read-only, tombol perubahan hilang, arsip dapat dibaca |
| Approval success | Status, versi, waktu, aktor dan catatan tercatat |
| Export queued/failed | Status antrean; retry idempotent; tidak mengubah versi final |
| Offline/timeout | Pesan koneksi dan opsi coba ulang; jangan mengklaim tersimpan sebelum server mengonfirmasi |

## 5. Alur demonstrasi

1. Pilih Kaprodi Sistem Informasi pada Semester Genap; buka Usulan, tambahkan program baru atau edit draft. Ajukan dan pastikan edit terkunci.
2. Pilih Dekan FIKOM; Review dokumen → minta revisi dengan catatan. Pilih Kaprodi SI → Buat revisi → ajukan ulang. Dekan setujui; dashboard baseline bertambah. Pengajuan belum disetujui tidak dihitung.
3. Pilih Kaprodi Informatika → Realisasi → ubah kegiatan dalam proses menjadi selesai. Uji progress 80% (gagal); gunakan 100%, hasil, dan metadata bukti (berhasil).
4. Pilih Mutu FIKOM → Bukti pendukung → verifikasi bukti baru; Indikator kinerja → verifikasi KPI yang masih pending. Ubah nilai KPI dengan Kaprodi jika diperlukan; status kembali pending.
5. Kaprodi Informatika → LPJ → Buka LPJ → Edit narasi → ajukan. Dekan → Review → Setujui. Realisasi/KPI prodi menjadi read-only setelah pengajuan/finalisasi. Ulangi untuk SI.
6. Dekan → Konsolidasi fakultas. Saat LPJ prodi belum lengkap, finalisasi diblokir; setelah dua prodi final, lengkapi narasi fakultas dan ajukan. Pilih Pimpinan Universitas untuk keputusan contoh; ini asumsi konfigurasi demonstrasi, bukan mandat resmi.
7. Ganti periode ke Ganjil (arsip); lihat dokumen final tanpa aksi edit. Ganti ke PIC; menu terbatas. Reset data demo atau muat ulang halaman untuk mengembalikan seed awal.

## 6. Arah implementasi Laravel

AppShell/Blade layout dengan Tailwind dan komponen Livewire/Filament. Route groups berbasis autentikasi, assignment context, policy; middleware konteks unit bukan otorisasi tunggal. Gunakan Eloquent/queries scoped, service layer untuk workflow, transaksi dan snapshot, private storage untuk bukti, job queue untuk ekspor. Form request/Livewire rules dan validasi domain mengikuti BR. Jangan menyalin data dummy sebagai data resmi. Gunakan seed pilot dari Tahap 4 untuk organisasi (validasi kode resmi terlebih dahulu). Kontrol disabled/hidden hanya bantuan UX. API/queue/unduh harus cek izin server. Gunakan pagination dan indexed queries; jangan kirim seluruh data universitas ke browser.

## 7. Traceability UI terhadap use case

Pemetaan ini menunjukkan cakupan desain, bukan bahwa semua FR sudah diimplementasikan. Matriks lengkap kebutuhan fungsional ada pada UI_TRACEABILITY.md.

| Use Case | Layar |
|---|---|
| UC-01 | UI-04, UI-20 |
| UC-02 | UI-18, UI-05 |
| UC-03 | UI-05, UI-24 |
| UC-04 | UI-06 |
| UC-05 | UI-07 |
| UC-06 | UI-07 |
| UC-07 | UI-07, UI-19 |
| UC-08 | UI-07, UI-19 |
| UC-09 | UI-08 |
| UC-10 | UI-08, UI-22 |
| UC-11 | UI-08, UI-09 |
| UC-12 | UI-09 |
| UC-13 | UI-08, UI-09, UI-14 |
| UC-14 | UI-21, UI-08 |
| UC-15 | UI-10 |
| UC-16 | UI-22, UI-10 |
| UC-17 | UI-11 |
| UC-18 | UI-11, UI-12 |
| UC-19 | UI-12, UI-20 |
| UC-20 | UI-12 |
| UC-21 | UI-13 |
| UC-22 | UI-13 |
| UC-23 | UI-01, UI-02, UI-03 |
| UC-24 | UI-14 |
| UC-25 | UI-14, UI-09, UI-23 |
| UC-26 | UI-15 |
| UC-27 | UI-16, UI-23 |
| UC-28 | UI-21, UI-14 |
| UC-29 | UI-20, UI-14 |
| UC-30 | UI-17 |
| UC-31 | UI-17, UI-24 |

## 8. Keputusan terbuka

Validasi logo/warna resmi, template usulan dan LPJ fakultas, peran approver fakultas, review mutu, indikator resmi, kurikulum SI dan klasifikasi bukti. UI tidak menggantikan SRS; perubahan kebutuhan harus memperbarui dokumen acuan.
