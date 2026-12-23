# Use Case Specification — SI-PRODI

**Versi:** 1.0 (draft)  
**Institusi:** Universitas Mega Buana Palopo  
**Lingkup pilot:** Fakultas Ilmu Komputer, S1 Informatika dan S1 Sistem Informasi  
**Acuan:** SRS v1.0, BUSINESS_RULES.md dan WORKFLOW.md v1.0.  
**Status:** desain, belum diimplementasikan atau diuji pada aplikasi.

## 1. Konvensi

UC adalah tujuan pengguna/layanan, bukan tabel database atau menu wajib. Kode ACT-01–09 mengikuti urutan aktor SRS yang dipakai pada tahap sebelumnya. Aktor pertama pada setiap UC adalah aktor utama yang lazim; aktor lain berpartisipasi hanya pada aksi sesuai permission. Diagram asosiasi tidak memberikan kewenangan tambahan. Sistem internal (scheduler/queue/render engine) bukan aktor eksternal. Semua use case mengandaikan autentikasi dan otorisasi server-side per aksi, objek, unit, periode, status, versi dan mandat; login/pemulihan akses adalah pengecualian autentikasi. Deny by default. Catatan audit tidak menggantikan validasi. Aktor mutu tidak otomatis boleh mengubah data sumber, dan pimpinan universitas hanya dapat memutuskan jika mendapat mandat.

Prioritas diturunkan per FR asli: M (Must), S (Should), C (Could). UC campuran tidak menjadikan bagian S/C wajib pada MVP. `WF-00` adalah siklus lintas proses, bukan workflow tambahan. Diagram Graphviz memakai kotak berlabel aktor dan elips use case; sumber PlantUML dengan notasi aktor UML juga tersedia. Garis lebih tebal menunjukkan aktor utama, bukan hak tambahan. Asosiasi adalah komunikasi, bukan urutan proses. Detail aksi wajib dirujuk pada spesifikasi dan matriks Tahap 2.

## 2. Aktor

| ID | Aktor | Scope default |
|---|---|---|
| ACT-01 | Super Admin | Konfigurasi organisasi, akun, periode dan audit keamanan; bukan editor bisnis |
| ACT-02 | Pimpinan Universitas | Rekap unit yang diberi mandat; keputusan fakultas bila mandat aktif |
| ACT-03 | LPM | Kinerja, bukti dan RTL sesuai penugasan |
| ACT-04 | Dekan | Fakultas dan prodi bawahannya; keputusan sah |
| ACT-05 | Admin Fakultas | Data fakultas sendiri dan baca prodi sesuai izin |
| ACT-06 | Penjaminan Mutu Fakultas | Verifikasi bukti/KPI, review mutu dalam mandat |
| ACT-07 | Kaprodi | Kelola prodi dan ajukan dokumen prodi |
| ACT-08 | Sekretaris/Admin Prodi | Administrasi prodi, tanpa hak putus otomatis |
| ACT-09 | Dosen/PIC | Objek yang ditugaskan; kontribusi terbatas |

## 3. Diagram dan katalog use case

### 3.1 Organisasi, akses, periode dan akademik

![Use case Organisasi, akses, periode dan akademik](diagrams/UC-A.svg)

[Sumber PlantUML](diagrams/UC-A.puml) · [Sumber Graphviz](diagrams/UC-A.dot)

| ID | Use case | Aktor utama | Prioritas FR |
|---|---|---|---|
| UC-01 | Kelola organisasi dan profil unit | Super Admin | M |
| UC-02 | Autentikasi dan pemilihan konteks kerja | Kaprodi | M |
| UC-03 | Kelola pengguna, peran dan delegasi | Super Admin | M |
| UC-04 | Kelola periode akademik | Super Admin | M |
| UC-05 | Kelola data mahasiswa dan dosen | Kaprodi | M |
| UC-06 | Kelola kurikulum, mata kuliah dan RPS | Kaprodi | M, S |
| UC-07 | Impor dan rekap data akademik | Kaprodi | M |
| UC-08 | Kelola data pendukung tridharma dan integrasi | Kaprodi | S, C |
| UC-31 | Telusuri audit dan riwayat perubahan | Super Admin | M |

### 3.2 Perencanaan dan persetujuan

![Use case Perencanaan dan persetujuan](diagrams/UC-B.svg)

[Sumber PlantUML](diagrams/UC-B.puml) · [Sumber Graphviz](diagrams/UC-B.dot)

| ID | Use case | Aktor utama | Prioritas FR |
|---|---|---|---|
| UC-09 | Susun draft usulan program kerja | Kaprodi | M, S |
| UC-10 | Kelola kegiatan bersama lintas prodi | Admin Fakultas | M |
| UC-11 | Pratinjau, validasi dan ajukan usulan | Kaprodi | M |
| UC-12 | Review dan putuskan dokumen | Dekan | M, S |
| UC-13 | Buat draft revisi setelah review | Kaprodi | M |
| UC-14 | Ajukan addendum rencana yang disahkan | Kaprodi | M |

### 3.3 Pelaksanaan, kinerja dan evaluasi

![Use case Pelaksanaan, kinerja dan evaluasi](diagrams/UC-C.svg)

[Sumber PlantUML](diagrams/UC-C.puml) · [Sumber Graphviz](diagrams/UC-C.dot)

| ID | Use case | Aktor utama | Prioritas FR |
|---|---|---|---|
| UC-15 | Catat realisasi dan progress kegiatan | Dosen/PIC | M |
| UC-16 | Catat kontribusi kegiatan bersama | Dosen/PIC | M |
| UC-17 | Kelola bukti pendukung | Dosen/PIC | M |
| UC-18 | Verifikasi bukti dan hasil indikator | Penjaminan Mutu Fakultas | M |
| UC-19 | Konfigurasi katalog dan target KPI | Kaprodi | M |
| UC-20 | Input dan hitung capaian KPI | Kaprodi | M |
| UC-21 | Evaluasi capaian dan kesenjangan | Kaprodi | M, S |
| UC-22 | Kelola dan lanjutkan RTL antarsemester | Kaprodi | M |

### 3.4 Dashboard, pelaporan dan arsip

![Use case Dashboard, pelaporan dan arsip](diagrams/UC-D.svg)

[Sumber PlantUML](diagrams/UC-D.puml) · [Sumber Graphviz](diagrams/UC-D.dot)

| ID | Use case | Aktor utama | Prioritas FR |
|---|---|---|---|
| UC-23 | Lihat dashboard dan detail kinerja | Kaprodi | M, S |
| UC-24 | Susun dan pratinjau draft LPJ | Kaprodi | M |
| UC-25 | Ajukan LPJ dan finalisasi snapshot | Kaprodi | M |
| UC-26 | Konsolidasikan LPJ fakultas | Admin Fakultas | M |
| UC-27 | Ekspor dan akses arsip dokumen | Kaprodi | M |
| UC-28 | Revisi LPJ yang telah disahkan | Kaprodi | M |
| UC-29 | Kelola template dokumen dan bantuan narasi | Super Admin | M, S, C |
| UC-30 | Kelola notifikasi dan antrean tindakan | Kaprodi | M, S |

## 4. Spesifikasi use case terperinci

### UC-01 — Kelola organisasi dan profil unit

- **Aktor utama:** ACT-01 (Super Admin).
- **Aktor pendukung/pengguna lain:** Tidak ada aktor tambahan.
- **Trace FR:** FR-ORG-01 (M), FR-ORG-02 (M), FR-ORG-03 (M).
- **Aturan bisnis:** BR-01, BR-02, BR-03, BR-06.
- **Workflow:** WF-01.
- **Prasyarat:** Super Admin aktif dengan organization.manage; organisasi induk valid.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Pilih universitas dan unit induk.
2. Tambah atau ubah fakultas/prodi beserta identitas, VMTS, logo dan pejabat efektif.
3. Validasi kode unik, hierarki tanpa siklus dan rentang jabatan.
4. Simpan konfigurasi kategori dan pewarisan/override template.
5. Rekam audit perubahan..

**Alur alternatif dan exception:**

- A1: Unit yang sudah dirujuk tidak dihapus, melainkan dinonaktifkan.
- E1: Kode duplikat atau induk tidak sah ditolak.
- E2: Perubahan unit tidak mengubah riwayat laporan final..

**Postcondition:** Unit baru tersedia sesuai izin; versi profil historis dipertahankan.

### UC-02 — Autentikasi dan pemilihan konteks kerja

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-01 (Super Admin), ACT-02 (Pimpinan Universitas), ACT-03 (LPM), ACT-04 (Dekan), ACT-05 (Admin Fakultas), ACT-06 (Penjaminan Mutu Fakultas), ACT-08 (Sekretaris/Admin Prodi), ACT-09 (Dosen/PIC).
- **Trace FR:** FR-ACC-01 (M), FR-ACC-02 (M), FR-ACC-03 (M).
- **Aturan bisnis:** BR-02, BR-03, BR-15.
- **Workflow:** WF-00.
- **Prasyarat:** Akun aktif dan penugasan sah untuk akses bisnis.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Masukkan kredensial.
2. Sistem memvalidasi akun dan membangun sesi.
3. Tampilkan pilihan konteks unit berdasarkan penugasan aktif.
4. Pilih unit dan buka menu sesuai permission.
5. Validasi ulang izin setiap permintaan.
6. Akhiri sesi saat logout..

**Alur alternatif dan exception:**

- A1: Lupa password melalui pemulihan aman.
- A2: Pengguna multiunit dapat berganti konteks tanpa memperluas izin.
- E1: Akun nonaktif/kredensial salah ditolak.
- E2: Akses dicabut berlaku pada permintaan berikutnya..

**Postcondition:** Sesi sah dengan konteks unit terotorisasi atau akses ditolak tanpa kebocoran data.

### UC-03 — Kelola pengguna, peran dan delegasi

- **Aktor utama:** ACT-01 (Super Admin).
- **Aktor pendukung/pengguna lain:** Tidak ada aktor tambahan.
- **Trace FR:** FR-ACC-01 (M), FR-ACC-02 (M), FR-ACC-03 (M), FR-ACC-04 (M).
- **Aturan bisnis:** BR-02, BR-03, BR-15.
- **Workflow:** WF-00.
- **Prasyarat:** Super Admin memiliki role.assign; role dan unit valid.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Buat atau nonaktifkan akun.
2. Tetapkan role, permission, unit dan masa berlaku.
3. Validasi mandat delegasi, konflik tugas dan tanggal.
4. Simpan penugasan.
5. Catat perubahan akses serta invalidasi izin lama..

**Alur alternatif dan exception:**

- A1: Pengguna memiliki beberapa penugasan terpisah.
- E1: Delegasi kedaluwarsa atau unit tidak sah ditolak.
- E2: Hak admin teknis tidak otomatis menjadi pengubah dokumen bisnis..

**Postcondition:** Penugasan aktif dapat digunakan; riwayat perubahan hak tersedia.

### UC-04 — Kelola periode akademik

- **Aktor utama:** ACT-01 (Super Admin).
- **Aktor pendukung/pengguna lain:** Tidak ada aktor tambahan.
- **Trace FR:** FR-PER-01 (M), FR-PER-02 (M).
- **Aturan bisnis:** BR-04, BR-05, BR-26.
- **Workflow:** WF-01.
- **Prasyarat:** Pengguna memiliki period.manage atau period.reopen sesuai aksi.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Buat tahun akademik/semester dan tenggat.
2. Validasi kombinasi unik dan tanggal.
3. Buka periode untuk aktivitas unit.
4. Tutup periode sesuai kebijakan setelah memeriksa pekerjaan tertunda.
5. Simpan log status..

**Alur alternatif dan exception:**

- A1: Periode paralel diizinkan.
- A2: Reopen memerlukan alasan dan otorisasi.
- E1: Periode tertutup menolak edit biasa.
- E2: Reopen tidak membuka versi final..

**Postcondition:** Periode berstatus draft, terbuka atau tertutup dengan riwayat audit.

### UC-05 — Kelola data mahasiswa dan dosen

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-08 (Sekretaris/Admin Prodi), ACT-05 (Admin Fakultas), ACT-04 (Dekan).
- **Trace FR:** FR-DAT-01 (M), FR-DAT-02 (M), FR-DAT-06 (M).
- **Aturan bisnis:** BR-01, BR-02, BR-03, BR-06, BR-07, BR-26.
- **Workflow:** WF-01.
- **Prasyarat:** academic.manage dan cakupan unit sah; periode memungkinkan perubahan data.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Input atau perbarui identitas minimum dan homebase.
2. Tetapkan angkatan, jalur masuk, kurikulum dan status mahasiswa per semester.
3. Catat penugasan dosen lintas unit.
4. Validasi identitas unik, periode dan referensi.
5. Simpan perubahan dan tampilkan rekap sesuai cut-off..

**Alur alternatif dan exception:**

- A1: Dosen lintas prodi dihitung unik pada fakultas.
- E1: Pengubahan data prodi oleh fakultas tanpa izin edit ditolak.
- E2: Data historis final tetap utuh..

**Postcondition:** Data valid dan rekap akademik konsisten.

### UC-06 — Kelola kurikulum, mata kuliah dan RPS

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-08 (Sekretaris/Admin Prodi).
- **Trace FR:** FR-DAT-03 (M), FR-DAT-04 (S).
- **Aturan bisnis:** BR-01, BR-02, BR-06, BR-26.
- **Workflow:** WF-01.
- **Prasyarat:** Program studi dan versi kurikulum tersedia; academic.manage sah.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Buat versi kurikulum dengan masa berlaku.
2. Petakan angkatan, mata kuliah, semester dan SKS.
3. Tetapkan penawaran mata kuliah per periode jika fitur tersedia.
4. Catat status ketersediaan dan validasi RPS.
5. Validasi pemetaan, tampilkan rekap dan simpan..

**Alur alternatif dan exception:**

- A1: Satu prodi dapat memiliki beberapa kurikulum.
- E1: Kurikulum milik prodi lain atau SKS tidak sah ditolak.
- E2: Referensi historis tidak ditimpa..

**Postcondition:** Pemetaan kurikulum sah; penawaran/RPS tersedia sesuai prioritas SRS.

### UC-07 — Impor dan rekap data akademik

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-08 (Sekretaris/Admin Prodi), ACT-05 (Admin Fakultas).
- **Trace FR:** FR-DAT-05 (M), FR-DAT-06 (M).
- **Aturan bisnis:** BR-02, BR-03, BR-06, BR-07, BR-24, BR-26.
- **Workflow:** WF-01.
- **Prasyarat:** academic.import aktif dan file CSV/XLSX dapat dibaca.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Pilih jenis data dan unit.
2. Unggah berkas dan petakan kolom.
3. Sistem tampilkan preview, duplikasi dan kesalahan per baris.
4. Konfirmasi baris valid sesuai kebijakan impor.
5. Simpan batch dan hasil, lalu rekap sesuai cut-off..

**Alur alternatif dan exception:**

- A1: Pengguna memperbaiki baris gagal dan mengimpor ulang secara terlacak.
- E1: File berbahaya, format salah atau referensi lintas unit ditolak.
- E2: Impor ulang tidak menduplikasi identitas unik..

**Postcondition:** Batch tercatat, baris invalid tidak ditulis, ringkasan berhasil/gagal tersedia.

### UC-08 — Kelola data pendukung tridharma dan integrasi

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-08 (Sekretaris/Admin Prodi), ACT-05 (Admin Fakultas).
- **Trace FR:** FR-DAT-07 (S), FR-DAT-08 (C).
- **Aturan bisnis:** BR-02, BR-03, BR-06, BR-07, BR-24.
- **Workflow:** WF-01.
- **Prasyarat:** Fitur lanjutan diaktifkan; izin pengelolaan data atau adaptor resmi tersedia.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Pilih data skripsi, penelitian, publikasi, pengabdian, prestasi, mitra atau fasilitas.
2. Isi data/rekap dengan sumber dan periode.
3. Jika adaptor aktif, tarik data melalui koneksi resmi.
4. Preview rekonsiliasi dan validasi data.
5. Simpan data sah beserta sumber dan log..

**Alur alternatif dan exception:**

- A1: Input manual terverifikasi jika integrasi belum tersedia.
- E1: API gagal, catat kegagalan dan jangan timpa data valid.
- E2: Data tanpa sumber ditandai belum terverifikasi..

**Postcondition:** Data pendukung dapat direkap sesuai unit dan periode.

### UC-09 — Susun draft usulan program kerja

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-08 (Sekretaris/Admin Prodi), ACT-05 (Admin Fakultas), ACT-04 (Dekan), ACT-09 (Dosen/PIC).
- **Trace FR:** FR-PLN-01 (M), FR-PLN-02 (M), FR-PLN-03 (M), FR-PLN-05 (M), FR-PLN-08 (S), FR-PER-03 (S).
- **Aturan bisnis:** BR-02, BR-04, BR-08, BR-09, BR-10, BR-27.
- **Workflow:** WF-02.
- **Prasyarat:** Periode terbuka; unit sah; plan.edit atau tugas PIC terbatas.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Pilih periode dan unit, buat atau buka draft utama.
2. Tambahkan kegiatan, kategori, tujuan, jadwal, prioritas, PIC, target, luaran dan dukungan.
3. Hubungkan RTL sebelumnya dan sasaran strategis bila fitur tersedia.
4. Validasi target dan jadwal, simpan draft.
5. Tampilkan pratinjau program..

**Alur alternatif dan exception:**

- A1: Salin rencana sebelumnya menjadi draft tanpa hasil, bukti atau status persetujuan.
- A2: PIC hanya mengedit objek yang ditugaskan.
- E1: Draft terkunci atau unit tidak sah ditolak.
- E2: Nihil kegiatan memerlukan pernyataan dan otorisasi..

**Postcondition:** Draft utama unik dengan versi kerja aktif.

### UC-10 — Kelola kegiatan bersama lintas prodi

- **Aktor utama:** ACT-05 (Admin Fakultas).
- **Aktor pendukung/pengguna lain:** ACT-04 (Dekan), ACT-07 (Kaprodi), ACT-08 (Sekretaris/Admin Prodi), ACT-09 (Dosen/PIC).
- **Trace FR:** FR-PLN-04 (M), FR-EXE-05 (M).
- **Aturan bisnis:** BR-02, BR-03, BR-13, BR-14, BR-17, BR-21.
- **Workflow:** WF-02, WF-04.
- **Prasyarat:** Pemilik kegiatan sah dan peserta diizinkan; periode terbuka.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Buat satu program kerja milik fakultas atau unit sah.
2. Tetapkan PIC utama dan unit peserta.
3. Berikan izin kontribusi kepada peserta.
4. Simpan relasi kontribusi tanpa menyalin program.
5. Tampilkan kegiatan pada daftar kontribusi tiap prodi dan rekap unik fakultas..

**Alur alternatif dan exception:**

- A1: Prodi peserta mengubah kontribusi sendiri, bukan realisasi utama.
- E1: Duplikasi peserta atau program ID ditolak.
- E2: Berbagi kegiatan tidak memberi akses seluruh data unit pemilik..

**Postcondition:** Satu ID kegiatan dan satu owner dengan daftar peserta serta kontribusi.

### UC-11 — Pratinjau, validasi dan ajukan usulan

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-04 (Dekan).
- **Trace FR:** FR-PLN-06 (M), FR-APR-01 (M), FR-APR-03 (M), FR-APR-04 (M), FR-APR-07 (M), FR-RPT-01 (M).
- **Aturan bisnis:** BR-04, BR-08, BR-09, BR-10, BR-15, BR-24.
- **Workflow:** WF-02.
- **Prasyarat:** Draft aktif; pengaju sah; periode terbuka; approver aktif tersedia.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Buka pratinjau dokumen dan ringkasan kegiatan.
2. Validasi kelengkapan, template, PIC, jadwal dan target.
3. Konfirmasi pengajuan.
4. Bekukan isi dan sumber versi.
5. Simpan SUBMITTED, mandat tahap review dan event.
6. Kirim notifikasi internal setelah commit..

**Alur alternatif dan exception:**

- A1: Kegiatan nihil melalui pengecualian sah.
- E1: Validasi gagal, tetap DRAFT.
- E2: Versi usang atau approver kosong ditolak..

**Postcondition:** Versi SUBMITTED terkunci dan masuk antrean reviewer.

### UC-12 — Review dan putuskan dokumen

- **Aktor utama:** ACT-04 (Dekan).
- **Aktor pendukung/pengguna lain:** ACT-06 (Penjaminan Mutu Fakultas), ACT-02 (Pimpinan Universitas), ACT-05 (Admin Fakultas).
- **Trace FR:** FR-APR-02 (M), FR-APR-03 (M), FR-APR-04 (M), FR-APR-06 (S), FR-APR-07 (M), FR-APR-08 (M), FR-RPT-04 (M), FR-RPT-05 (M).
- **Aturan bisnis:** BR-08, BR-09, BR-10, BR-15, BR-16, BR-25, BR-26.
- **Workflow:** WF-02, WF-07, WF-08, WF-09.
- **Prasyarat:** Versi SUBMITTED/IN_REVIEW; reviewer/approver memiliki mandat tahap aktif.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Buka snapshot versi dan mulai review.
2. Catat temuan administratif/mutu sesuai peran.
3. Approver sah memilih revisi, tolak atau setujui tahap.
4. Validasi mandat, pemisahan tugas dan version token.
5. Jika tahap nonakhir disetujui, lanjutkan tahap aktif berikutnya.
6. Jika tahap akhir disetujui, validasi artefak, commit final dan pointer aktif.
7. Rekam keputusan dan notifikasi..

**Alur alternatif dan exception:**

- A1: Revisi dengan alasan menghasilkan REVISION_REQUIRED, bukan edit versi lama.
- A2: Penolakan wajib alasan dan diarsipkan.
- A3: Ekspor gagal, tetap IN_REVIEW dan retry idempoten.
- E1: Self-approval terlarang, keputusan ganda atau mandat dicabut ditolak.
- E2: Admin/reviewer tanpa hak putus tidak boleh mengesahkan..

**Postcondition:** Status keputusan sah; APPROVED hanya jika semua guard dan artefak lulus.

### UC-13 — Buat draft revisi setelah review

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-08 (Sekretaris/Admin Prodi), ACT-05 (Admin Fakultas), ACT-04 (Dekan).
- **Trace FR:** FR-APR-03 (M), FR-APR-04 (M), FR-APR-05 (M).
- **Aturan bisnis:** BR-04, BR-10, BR-16.
- **Workflow:** WF-02, WF-07, WF-08.
- **Prasyarat:** Versi berstatus REVISION_REQUIRED; penyusun berhak; tidak ada draft aktif lain.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Baca catatan koreksi reviewer.
2. Buat salinan kerja DRAFT dengan parent_version.
3. Koreksi isi dan sumber sesuai izin.
4. Lakukan validasi ulang.
5. Siapkan untuk pengajuan ulang oleh pejabat berwenang..

**Alur alternatif dan exception:**

- A1: Koreksi sumber LPJ dibatasi ruang yang dikembalikan.
- E1: Versi REJECTED tidak dihidupkan kembali tanpa kebijakan sah.
- E2: Versi sumber tetap immutable..

**Postcondition:** Draft baru dapat diedit dan histori review tetap tersedia.

### UC-14 — Ajukan addendum rencana yang disahkan

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-04 (Dekan), ACT-05 (Admin Fakultas), ACT-08 (Sekretaris/Admin Prodi).
- **Trace FR:** FR-PLN-07 (M), FR-APR-05 (M), FR-APR-08 (M).
- **Aturan bisnis:** BR-05, BR-10, BR-11, BR-12, BR-16, BR-17, BR-26.
- **Workflow:** WF-03.
- **Prasyarat:** Rencana APPROVED aktif; otorisasi revisi dan alasan tersedia.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Identifikasi program yang ditambah, diubah, ditunda atau dibatalkan.
2. Buat versi addendum dengan referensi baseline awal.
3. Isi alasan dan dampak target/jadwal.
4. Ajukan melalui workflow sah.
5. Jika final disahkan, aktifkan rencana terkini secara atomik dan pertahankan baseline..

**Alur alternatif dan exception:**

- A1: Kegiatan darurat dapat dicatat sebagai draft nonresmi hingga otorisasi.
- A2: Pembatalan tetap ada pada denominator baseline.
- E1: Revisi belum sah tidak masuk rekap resmi.
- E2: Final lama tetap aktif jika review gagal..

**Postcondition:** Addendum sah atau draft tertunda; baseline awal tidak berubah.

### UC-15 — Catat realisasi dan progress kegiatan

- **Aktor utama:** ACT-09 (Dosen/PIC).
- **Aktor pendukung/pengguna lain:** ACT-07 (Kaprodi), ACT-08 (Sekretaris/Admin Prodi), ACT-05 (Admin Fakultas), ACT-04 (Dekan).
- **Trace FR:** FR-EXE-01 (M), FR-EXE-02 (M), FR-EXE-03 (M), FR-EXE-04 (M).
- **Aturan bisnis:** BR-11, BR-12, BR-13, BR-17.
- **Workflow:** WF-04.
- **Prasyarat:** Program sah atau draft darurat nonresmi; PIC ditugaskan; periode terbuka dan sumber tidak terkunci.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Pilih program, baca target dan status.
2. Catat tanggal, aktivitas, progress, luaran, kendala dan tindak lanjut.
3. Pilih transisi pelaksanaan sesuai TR-EXE.
4. Validasi progress, hasil dan bukti atau pengecualian.
5. Simpan riwayat realisasi dan perbarui status..

**Alur alternatif dan exception:**

- A1: Dalam proses bisa 100% jika menunggu validasi hasil.
- A2: Tunda/batal butuh alasan dan otorisasi sesuai transisi.
- A3: Koreksi selesai/batal melalui izin khusus dan verifikasi ulang.
- E1: Progress di luar 0–100 atau selesai tanpa syarat ditolak.
- E2: PIC lintas unit/tidak ditugaskan atau sumber terkunci ditolak..

**Postcondition:** Realisasi historis tercatat; status dan progress konsisten.

### UC-16 — Catat kontribusi kegiatan bersama

- **Aktor utama:** ACT-09 (Dosen/PIC).
- **Aktor pendukung/pengguna lain:** ACT-07 (Kaprodi), ACT-08 (Sekretaris/Admin Prodi), ACT-05 (Admin Fakultas).
- **Trace FR:** FR-EXE-05 (M).
- **Aturan bisnis:** BR-02, BR-03, BR-13, BR-14, BR-21.
- **Workflow:** WF-04.
- **Prasyarat:** Program bersama sah; pengguna ditugaskan pada owner atau unit peserta.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Pilih kegiatan bersama.
2. Isi kontribusi unit, jumlah peserta unik bila tersedia, luaran dan bukti kontribusi.
3. Validasi peserta dan izin objek.
4. Simpan kontribusi terkait ID program tunggal.
5. Tampilkan kontribusi terpisah dari realisasi utama..

**Alur alternatif dan exception:**

- A1: PIC utama mencatat realisasi pemilik.
- E1: Peserta tidak boleh mengedit realisasi utama tanpa izin.
- E2: Penghitungan individu tumpang tindih memerlukan deduplikasi..

**Postcondition:** Kontribusi unit tersimpan tanpa menggandakan kegiatan.

### UC-17 — Kelola bukti pendukung

- **Aktor utama:** ACT-09 (Dosen/PIC).
- **Aktor pendukung/pengguna lain:** ACT-07 (Kaprodi), ACT-08 (Sekretaris/Admin Prodi), ACT-05 (Admin Fakultas), ACT-04 (Dekan).
- **Trace FR:** FR-EVD-01 (M), FR-EVD-03 (M), FR-EVD-04 (M).
- **Aturan bisnis:** BR-02, BR-03, BR-06, BR-13, BR-24, BR-26.
- **Workflow:** WF-05.
- **Prasyarat:** evidence.upload/read/download sesuai tindakan; objek sumber sah.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Pilih kegiatan atau indikator.
2. Unggah berkas privat atau tautan dan metadata sumber.
3. Validasi tipe, ukuran, keamanan dan relasi.
4. Simpan objek bukti serta kode lampiran.
5. Tampilkan pratinjau atau unduh setelah pemeriksaan akses..

**Alur alternatif dan exception:**

- A1: Tautan eksternal direkam sebagai referensi dan ketersediaannya diverifikasi.
- A2: Bukti koreksi membuat versi baru.
- E1: File berbahaya atau akses lintas unit ditolak.
- E2: Bukti final tidak dapat ditimpa/hapus langsung..

**Postcondition:** Bukti terversi, indeks konsisten dan akses privat.

### UC-18 — Verifikasi bukti dan hasil indikator

- **Aktor utama:** ACT-06 (Penjaminan Mutu Fakultas).
- **Aktor pendukung/pengguna lain:** ACT-03 (LPM).
- **Trace FR:** FR-EVD-02 (M), FR-KPI-06 (M).
- **Aturan bisnis:** BR-03, BR-13, BR-15, BR-22, BR-24, BR-26.
- **Workflow:** WF-05.
- **Prasyarat:** evidence.verify/kpi.verify sah; reviewer ditugaskan dan pemisahan tugas terpenuhi.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Buka bukti dan data aktual yang terkait.
2. Periksa relevansi, keaslian/keterbacaan, sumber dan metode.
3. Tentukan terverifikasi atau perlu perbaikan dengan catatan.
4. Simpan hasil verifikasi dan audit.
5. Perbarui label dashboard dan notifikasi koreksi..

**Alur alternatif dan exception:**

- A1: Koreksi mengulang verifikasi terhadap versi baru.
- E1: Verifikator tanpa mandat atau self-verification yang dilarang ditolak.
- E2: Bukti tidak dapat diakses tidak dinyatakan sah..

**Postcondition:** Status verifikasi tercatat; hasil resmi hanya yang memenuhi kebijakan.

### UC-19 — Konfigurasi katalog dan target KPI

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-05 (Admin Fakultas), ACT-04 (Dekan), ACT-06 (Penjaminan Mutu Fakultas).
- **Trace FR:** FR-KPI-01 (M), FR-KPI-02 (M), FR-KPI-05 (M), FR-KPI-08 (M).
- **Aturan bisnis:** BR-03, BR-10, BR-18, BR-19, BR-20, BR-21, BR-23, BR-26.
- **Workflow:** WF-05.
- **Prasyarat:** kpi.configure eksplisit untuk pengelola; unit dan periode sah; Mutu memberi masukan definisi sesuai mandat.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Definisikan indikator, satuan, sumber, arah dan metode agregasi.
2. Pilih jenis kuantitatif/kualitatif dan rubrik jika relevan.
3. Tetapkan indikator dan target per unit/periode.
4. Atur tampilan kolom target di template.
5. Validasi definisi dan simpan versi..

**Alur alternatif dan exception:**

- A1: Target nol memakai status, tanpa pembagian nol.
- A2: Perubahan target disahkan memerlukan versi dan alasan.
- E1: Definisi, populasi atau metode agregasi tidak jelas ditolak.
- E2: Menyembunyikan target tidak menghapus data..

**Postcondition:** KPI dan target berversi siap diukur.

### UC-20 — Input dan hitung capaian KPI

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-08 (Sekretaris/Admin Prodi), ACT-05 (Admin Fakultas), ACT-04 (Dekan), ACT-09 (Dosen/PIC).
- **Trace FR:** FR-KPI-03 (M), FR-KPI-04 (M), FR-KPI-05 (M), FR-KPI-07 (M).
- **Aturan bisnis:** BR-13, BR-18, BR-19, BR-20, BR-21, BR-22, BR-23, BR-24.
- **Workflow:** WF-05.
- **Prasyarat:** Indikator terdefinisi, izin kpi.input atau penugasan objek sah.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Pilih indikator dan periode.
2. Input aktual, pembilang/penyebut, sumber dan bukti.
3. Validasi tipe, satuan dan populasi.
4. Hitung status capaian sesuai arah/rumus atau rubrik.
5. Simpan hasil belum terverifikasi.
6. Tampilkan rasio dan agregasi yang diizinkan..

**Alur alternatif dan exception:**

- A1: Aktual nol sah dibedakan dari data kosong.
- A2: Denominator nol atau target tidak relevan tampil N/A.
- A3: Target maksimum memakai status kecuali metode khusus ditetapkan.
- E1: Data tidak valid ditolak.
- E2: KPI tidak sebanding tidak dirata-ratakan..

**Postcondition:** Hasil pengukuran terlacak; belum resmi sebelum verifikasi.

### UC-21 — Evaluasi capaian dan kesenjangan

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-08 (Sekretaris/Admin Prodi), ACT-05 (Admin Fakultas), ACT-04 (Dekan), ACT-06 (Penjaminan Mutu Fakultas).
- **Trace FR:** FR-EVL-01 (M), FR-EVL-04 (S).
- **Aturan bisnis:** BR-03, BR-17, BR-22, BR-24, BR-27.
- **Workflow:** WF-06.
- **Prasyarat:** evaluation.edit untuk pengelola; Mutu memberi catatan/verifikasi sesuai mandat.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Buka rekap realisasi dan indikator dengan cut-off.
2. Identifikasi gap, capaian, kendala dan akar penyebab.
3. Catat rekomendasi dan prioritas.
4. Hubungkan bukti serta standar mutu jika fitur tersedia.
5. Validasi konsistensi narasi dengan sumber..

**Alur alternatif dan exception:**

- A1: Data kosong diberi label keterbatasan.
- A2: Mutu memberi masukan tanpa mengubah data prodi tanpa izin.
- E1: Klaim capaian tanpa sumber ditandai atau ditolak sesuai kebijakan..

**Postcondition:** Evaluasi tersimpan dan siap menjadi dasar RTL.

### UC-22 — Kelola dan lanjutkan RTL antarsemester

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-08 (Sekretaris/Admin Prodi), ACT-05 (Admin Fakultas), ACT-04 (Dekan), ACT-09 (Dosen/PIC), ACT-06 (Penjaminan Mutu Fakultas).
- **Trace FR:** FR-EVL-02 (M), FR-EVL-03 (M), FR-PER-04 (M).
- **Aturan bisnis:** BR-05, BR-13, BR-26, BR-27.
- **Workflow:** WF-06.
- **Prasyarat:** followup.manage/close sah; temuan atau program asal valid.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Buat RTL, PIC, tenggat dan referensi temuan.
2. Tetapkan status dan catat progress.
3. Sistem menandai keterlambatan.
4. Jika belum selesai, lanjutkan ke periode berikutnya dengan referensi asal.
5. Tutup RTL setelah bukti penyelesaian dan otorisasi..

**Alur alternatif dan exception:**

- A1: RTL tetap terbuka bila belum ada bukti.
- E1: Periode tujuan tidak sah atau referensi asal hilang ditolak.
- E2: Penutupan tanpa syarat bukti ditolak..

**Postcondition:** Riwayat RTL lintas periode dapat ditelusuri tanpa menghapus temuan asal.

### UC-23 — Lihat dashboard dan detail kinerja

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-04 (Dekan), ACT-02 (Pimpinan Universitas), ACT-03 (LPM), ACT-06 (Penjaminan Mutu Fakultas), ACT-05 (Admin Fakultas), ACT-08 (Sekretaris/Admin Prodi).
- **Trace FR:** FR-DSH-01 (M), FR-DSH-02 (M), FR-DSH-03 (M), FR-DSH-04 (S), FR-KPI-07 (M).
- **Aturan bisnis:** BR-02, BR-03, BR-07, BR-14, BR-17, BR-18, BR-21, BR-22, BR-24.
- **Workflow:** WF-00.
- **Prasyarat:** Pengguna aktif dan memiliki izin baca pada scope unit/periode.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Pilih konteks unit, semester, bidang dan status.
2. Hitung program baseline dan program tambahan terpisah.
3. Tampilkan capaian terverifikasi, status dokumen dan RTL.
4. Untuk fakultas, deduplikasi program/individu dan agregasi sesuai definisi.
5. Buka detail sumber sesuai izin.
6. Bandingkan periode jika fitur aktif..

**Alur alternatif dan exception:**

- A1: Denominator nol tampil N/A.
- A2: Data belum terverifikasi dilabeli.
- E1: Filter atau drill-down lintas unit tanpa izin ditolak.
- E2: KPI tidak sebanding tidak dirata-ratakan..

**Postcondition:** Dashboard konsisten dengan data sumber dan scope pengguna.

### UC-24 — Susun dan pratinjau draft LPJ

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-08 (Sekretaris/Admin Prodi), ACT-05 (Admin Fakultas), ACT-04 (Dekan).
- **Trace FR:** FR-RPT-01 (M), FR-RPT-02 (M), FR-RPT-04 (M), FR-KPI-08 (M).
- **Aturan bisnis:** BR-04, BR-10, BR-17, BR-18, BR-22, BR-23, BR-24, BR-26.
- **Workflow:** WF-07, WF-08.
- **Prasyarat:** report.edit sah; periode dan rencana/pengecualian valid.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Pilih unit, periode, baseline, perubahan sah dan cut-off.
2. Ambil profil, akademik, realisasi, KPI, evaluasi, RTL dan indeks bukti.
3. Isi narasi dan catatan keterbatasan.
4. Render pratinjau dengan template versi tertentu.
5. Validasi total, data kosong, bukti dan pengecualian..

**Alur alternatif dan exception:**

- A1: Kolom target LPJ prodi disembunyikan tanpa menghapus target.
- A2: Draft belum lengkap boleh disimpan dan diberi label DRAFT.
- E1: Data tidak konsisten tidak dapat difinalkan.
- E2: Template invalid dilaporkan..

**Postcondition:** Draft LPJ unik dan daftar validasi tersedia.

### UC-25 — Ajukan LPJ dan finalisasi snapshot

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-04 (Dekan).
- **Trace FR:** FR-APR-01 (M), FR-APR-03 (M), FR-APR-04 (M), FR-APR-07 (M), FR-APR-08 (M), FR-RPT-03 (M), FR-RPT-04 (M), FR-RPT-05 (M).
- **Aturan bisnis:** BR-08, BR-09, BR-10, BR-15, BR-16, BR-22, BR-24, BR-25, BR-26.
- **Workflow:** WF-07, WF-08.
- **Prasyarat:** LPJ DRAFT lengkap; pejabat pengaju dan approver aktif sah.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Validasi cakupan, cut-off, bukti, indikator dan pengecualian.
2. Konfirmasi pengajuan dan bekukan sumber yang dicakup.
3. Simpan snapshot, template version dan status SUBMITTED.
4. Reviewer/approver menjalankan UC review dan keputusan.
5. Pada persetujuan akhir siapkan Word/PDF privat, validasi dan commit final.
6. Simpan hash, indeks bukti dan referensi versi..

**Alur alternatif dan exception:**

- A1: Review meminta revisi, buat draft baru dan koreksi sumber yang diizinkan.
- A2: Kegagalan ekspor tetap dalam review, retry dengan pemeriksaan mandat.
- E1: Snapshot stale atau persetujuan ganda ditolak.
- E2: Sumber wajib belum final tanpa pengecualian blokir LPJ fakultas..

**Postcondition:** LPJ final immutable dengan artefak siap dan sumber terkunci; atau status review/revisi sah.

### UC-26 — Konsolidasikan LPJ fakultas

- **Aktor utama:** ACT-05 (Admin Fakultas).
- **Aktor pendukung/pengguna lain:** ACT-04 (Dekan).
- **Trace FR:** FR-RPT-06 (M), FR-KPI-07 (M), FR-RPT-04 (M), FR-RPT-05 (M).
- **Aturan bisnis:** BR-07, BR-09, BR-14, BR-17, BR-18, BR-21, BR-22, BR-24, BR-25, BR-26.
- **Workflow:** WF-08.
- **Prasyarat:** report.edit fakultas sah; periode dan daftar prodi wajib ditentukan.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Ambil referensi versi LPJ prodi yang disahkan.
2. Tambahkan data kegiatan fakultas sendiri.
3. Periksa kelengkapan sumber dan pengecualian.
4. Deduplikasi ID kegiatan dan individu menurut definisi.
5. Agregasi KPI sejenis sesuai metode.
6. Simpan draft konsolidasi, rekonsiliasi dan daftar sumber.
7. Ajukan melalui workflow fakultas..

**Alur alternatif dan exception:**

- A1: Prodi belum final, draft diberi status belum lengkap.
- A2: Pengecualian sah mencatat sumber, alasan dan dampak.
- E1: Finalisasi tanpa sumber wajib/pengecualian ditolak.
- E2: Sumber prodi berubah setelah snapshot, review versi baru diperlukan..

**Postcondition:** LPJ fakultas dapat difinalkan setelah guard sah; sumber versi tepat dapat diaudit.

### UC-27 — Ekspor dan akses arsip dokumen

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-04 (Dekan), ACT-05 (Admin Fakultas), ACT-08 (Sekretaris/Admin Prodi), ACT-02 (Pimpinan Universitas), ACT-03 (LPM), ACT-06 (Penjaminan Mutu Fakultas).
- **Trace FR:** FR-RPT-03 (M), FR-RPT-05 (M), FR-RPT-07 (M), FR-EVD-03 (M).
- **Aturan bisnis:** BR-02, BR-03, BR-06, BR-10, BR-24, BR-26.
- **Workflow:** WF-07, WF-09.
- **Prasyarat:** report.export/read atau evidence.download sah; versi dokumen tersedia.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Cari unit, semester, tipe dan versi.
2. Pilih format Word/PDF atau lampiran berizin.
3. Validasi izin dan sumber dokumen.
4. Untuk final gunakan artefak/snapshot historis yang sama.
5. Untuk draft buat ekspor berlabel DRAFT.
6. Tampilkan status job dan sediakan unduhan privat setelah cek ulang izin..

**Alur alternatif dan exception:**

- A1: Job gagal dapat diulang idempoten.
- E1: Izin dicabut sebelum proses/unduh, akses ditolak.
- E2: Hash atau file arsip tidak valid, laporkan dan pulihkan tanpa merender dari data live..

**Postcondition:** Artefak sah tersedia atau kegagalan tercatat; arsip final tidak berubah.

### UC-28 — Revisi LPJ yang telah disahkan

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-04 (Dekan), ACT-05 (Admin Fakultas), ACT-08 (Sekretaris/Admin Prodi).
- **Trace FR:** FR-APR-05 (M), FR-APR-08 (M), FR-RPT-05 (M), FR-RPT-07 (M).
- **Aturan bisnis:** BR-05, BR-10, BR-16, BR-25, BR-26.
- **Workflow:** WF-09.
- **Prasyarat:** LPJ APPROVED; report.revise, alasan dan otorisasi sah; periode terbuka/reopen.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Pilih versi final aktif.
2. Ajukan alasan koreksi dan otorisasi.
3. Buat draft revisi dengan referensi versi asal.
4. Koreksi sumber dan narasi yang diizinkan.
5. Ajukan kembali melalui workflow.
6. Jika pengganti disahkan, pindahkan pointer final atomik dan tandai versi lama SUPERSEDED..

**Alur alternatif dan exception:**

- A1: LPJ fakultas yang memakai versi lama tidak berubah otomatis.
- A2: Revisi ditolak atau ekspor gagal, final lama tetap aktif.
- E1: Edit langsung terhadap versi final ditolak..

**Postcondition:** Versi final lama tetap dapat diakses dan versi baru aktif hanya setelah sah.

### UC-29 — Kelola template dokumen dan bantuan narasi

- **Aktor utama:** ACT-01 (Super Admin).
- **Aktor pendukung/pengguna lain:** ACT-05 (Admin Fakultas), ACT-07 (Kaprodi), ACT-04 (Dekan), ACT-08 (Sekretaris/Admin Prodi).
- **Trace FR:** FR-ORG-03 (M), FR-RPT-08 (S), FR-RPT-09 (C).
- **Aturan bisnis:** BR-03, BR-06, BR-23, BR-24, BR-26.
- **Workflow:** WF-02, WF-07.
- **Prasyarat:** Izin template/narasi eksplisit; fitur lanjutan diaktifkan.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Pilih template sesuai hierarki unit.
2. Buat versi baru dan atur bagian, kolom dan format.
3. Uji pratinjau dengan data contoh.
4. Jika AI aktif, susun draft narasi hanya dari data sah.
5. Pengguna memeriksa fakta dan menyunting.
6. Simpan versi template/draft yang disetujui..

**Alur alternatif dan exception:**

- A1: Gunakan template warisan jika override tidak ada.
- E1: Template rusak atau narasi tanpa sumber ditolak untuk finalisasi.
- E2: Data pribadi tidak dikirim ke penyedia AI tanpa kebijakan sah..

**Postcondition:** Template berversi atau draft narasi manusia-terverifikasi; final lama tetap utuh.

### UC-30 — Kelola notifikasi dan antrean tindakan

- **Aktor utama:** ACT-07 (Kaprodi).
- **Aktor pendukung/pengguna lain:** ACT-04 (Dekan), ACT-05 (Admin Fakultas), ACT-06 (Penjaminan Mutu Fakultas), ACT-08 (Sekretaris/Admin Prodi), ACT-09 (Dosen/PIC), ACT-01 (Super Admin), ACT-02 (Pimpinan Universitas), ACT-03 (LPM).
- **Trace FR:** FR-APR-07 (M), FR-NOT-01 (M), FR-NOT-02 (S).
- **Aturan bisnis:** BR-02, BR-03, BR-05, BR-08, BR-09, BR-15.
- **Workflow:** WF-00.
- **Prasyarat:** Akun aktif dan penerima/mandat sesuai event.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Sistem menerima event pengajuan, revisi, keputusan atau tenggat setelah commit.
2. Tentukan penerima berdasarkan penugasan aktif.
3. Buat notifikasi internal idempoten.
4. Pengguna membuka antrean dan menandai dibaca.
5. Jika email aktif, kirim pengingat menurut preferensi..

**Alur alternatif dan exception:**

- A1: Kegagalan email tidak membatalkan keputusan.
- E1: Event duplikat tidak membuat notifikasi ganda.
- E2: Tautan notifikasi tetap memeriksa izin saat dibuka..

**Postcondition:** Notifikasi/antrean sah tercatat dengan status baca.

### UC-31 — Telusuri audit dan riwayat perubahan

- **Aktor utama:** ACT-01 (Super Admin).
- **Aktor pendukung/pengguna lain:** ACT-04 (Dekan), ACT-07 (Kaprodi), ACT-03 (LPM), ACT-06 (Penjaminan Mutu Fakultas), ACT-02 (Pimpinan Universitas), ACT-05 (Admin Fakultas), ACT-08 (Sekretaris/Admin Prodi).
- **Trace FR:** FR-ACC-04 (M), FR-APR-03 (M), FR-RPT-07 (M).
- **Aturan bisnis:** BR-02, BR-03, BR-05, BR-06, BR-10, BR-15, BR-16, BR-26.
- **Workflow:** WF-00.
- **Prasyarat:** audit.security.read atau audit.business.read sesuai scope.
- **Pemicu:** Aktor membuka/memulai aksi terkait atau event sah memicu layanan (khusus notifikasi).

**Alur utama:**

1. Pilih jenis log, unit, periode dan objek.
2. Sistem validasi permission audit dan klasifikasi data.
3. Tampilkan aktor, waktu, aksi, versi dan alasan sesuai izin.
4. Buka riwayat keputusan/revisi yang terkait.
5. Ekspor jika diberi izin eksplisit..

**Alur alternatif dan exception:**

- A1: Admin sistem hanya log keamanan secara default.
- E1: Pengguna biasa tidak dapat mengubah/menghapus log.
- E2: Informasi sensitif atau lintas unit disembunyikan/ditolak..

**Postcondition:** Riwayat dapat ditelusuri tanpa mengubah log.

## 5. Matriks ketertelusuran kebutuhan

Setiap FR asli dicantumkan minimal satu kali. Pemetaan ini menunjukkan cakupan desain, bukan bukti implementasi atau kelulusan pengujian. Kriteria penerimaan AC-01–22 tetap berlaku; AC-20/21 merupakan pengujian nonfungsional operasional, tidak perlu dipaksakan menjadi tujuan pengguna.

| FR | Prioritas | Use case |
|---|---|---|
| FR-ORG-01 | M | UC-01 |
| FR-ORG-02 | M | UC-01 |
| FR-ORG-03 | M | UC-01, UC-29 |
| FR-ACC-01 | M | UC-02, UC-03 |
| FR-ACC-02 | M | UC-02, UC-03 |
| FR-ACC-03 | M | UC-02, UC-03 |
| FR-ACC-04 | M | UC-03, UC-31 |
| FR-PER-01 | M | UC-04 |
| FR-PER-02 | M | UC-04 |
| FR-PER-03 | S | UC-09 |
| FR-PER-04 | M | UC-22 |
| FR-DAT-01 | M | UC-05 |
| FR-DAT-02 | M | UC-05 |
| FR-DAT-03 | M | UC-06 |
| FR-DAT-04 | S | UC-06 |
| FR-DAT-05 | M | UC-07 |
| FR-DAT-06 | M | UC-05, UC-07 |
| FR-DAT-07 | S | UC-08 |
| FR-DAT-08 | C | UC-08 |
| FR-PLN-01 | M | UC-09 |
| FR-PLN-02 | M | UC-09 |
| FR-PLN-03 | M | UC-09 |
| FR-PLN-04 | M | UC-10 |
| FR-PLN-05 | M | UC-09 |
| FR-PLN-06 | M | UC-11 |
| FR-PLN-07 | M | UC-14 |
| FR-PLN-08 | S | UC-09 |
| FR-APR-01 | M | UC-11, UC-25 |
| FR-APR-02 | M | UC-12 |
| FR-APR-03 | M | UC-11, UC-12, UC-13, UC-25, UC-31 |
| FR-APR-04 | M | UC-11, UC-12, UC-13, UC-25 |
| FR-APR-05 | M | UC-13, UC-14, UC-28 |
| FR-APR-06 | S | UC-12 |
| FR-APR-07 | M | UC-11, UC-12, UC-25, UC-30 |
| FR-APR-08 | M | UC-12, UC-14, UC-25, UC-28 |
| FR-EXE-01 | M | UC-15 |
| FR-EXE-02 | M | UC-15 |
| FR-EXE-03 | M | UC-15 |
| FR-EXE-04 | M | UC-15 |
| FR-EXE-05 | M | UC-10, UC-16 |
| FR-EVD-01 | M | UC-17 |
| FR-EVD-02 | M | UC-18 |
| FR-EVD-03 | M | UC-17, UC-27 |
| FR-EVD-04 | M | UC-17 |
| FR-KPI-01 | M | UC-19 |
| FR-KPI-02 | M | UC-19 |
| FR-KPI-03 | M | UC-20 |
| FR-KPI-04 | M | UC-20 |
| FR-KPI-05 | M | UC-19, UC-20 |
| FR-KPI-06 | M | UC-18 |
| FR-KPI-07 | M | UC-20, UC-23, UC-26 |
| FR-KPI-08 | M | UC-19, UC-24 |
| FR-EVL-01 | M | UC-21 |
| FR-EVL-02 | M | UC-22 |
| FR-EVL-03 | M | UC-22 |
| FR-EVL-04 | S | UC-21 |
| FR-DSH-01 | M | UC-23 |
| FR-DSH-02 | M | UC-23 |
| FR-DSH-03 | M | UC-23 |
| FR-DSH-04 | S | UC-23 |
| FR-RPT-01 | M | UC-11, UC-24 |
| FR-RPT-02 | M | UC-24 |
| FR-RPT-03 | M | UC-25, UC-27 |
| FR-RPT-04 | M | UC-12, UC-24, UC-25, UC-26 |
| FR-RPT-05 | M | UC-12, UC-25, UC-26, UC-27, UC-28 |
| FR-RPT-06 | M | UC-26 |
| FR-RPT-07 | M | UC-27, UC-28, UC-31 |
| FR-RPT-08 | S | UC-29 |
| FR-RPT-09 | C | UC-29 |
| FR-NOT-01 | M | UC-30 |
| FR-NOT-02 | S | UC-30 |

## 6. Hubungan use case

- UC-11 (pengajuan usulan) dan UC-25 (pengajuan LPJ) sama-sama memakai layanan validasi, version lock, pengajuan, review/keputusan (UC-12), notifikasi (UC-30) dan finalisasi sesuai TR-DOC. Ini reuse layanan; bukan klaim bahwa reviewer ikut setiap langkah pengajuan.
- UC-13 menangani permintaan revisi; UC-14 dan UC-28 menangani perubahan setelah pengesahan. Ketiganya adalah skenario kondisional, bukan langkah wajib pada setiap dokumen.
- UC-15 menggunakan aturan bukti UC-17; UC-18 memverifikasi bukti/KPI. Status kegiatan tidak sama dengan status verifikasi.
- UC-26 mengonsolidasikan LPJ fakultas; hasilnya menjalani pengajuan/finalisasi sesuai UC-25 dan mandat fakultas. UC-27 memakai artefak historis, tidak menghitung ulang angka final dari data live.

## 7. Keputusan terbuka dan batasan

Pengesahan fakultas (internal/tingkat universitas), review mutu wajib atau opsional, tipe bukti wajib, indikator resmi, template usulan dan LPJ fakultas, data kurikulum SI, serta kebijakan pengecualian tetap harus disahkan institusi. Tidak ada transaksi keuangan atau penggantian SIAKAD. Tidak ada pemberian izin baru dari diagram. Source PlantUML disediakan untuk editor UML; renderer PlantUML tidak tersedia di lingkungan ini, sehingga SVG dibuat dan diverifikasi kompilasinya dengan Graphviz, bukan PlantUML. Diagram aktivitas akan melengkapi urutan aksi dan guard; gunakan ERD pada tahap 4 untuk constraints, snapshot, relasi, dan audit.
