# Software Requirements Specification (SRS)
## SI-PRODI — Sistem Informasi Perencanaan dan Pelaporan Program Studi

| Identitas | Keterangan |
|---|---|
| Institusi | Universitas Mega Buana Palopo |
| Implementasi awal | Fakultas Ilmu Komputer (FIKOM) |
| Program studi | S1 Informatika dan S1 Sistem Informasi |
| Jenis sistem | Aplikasi web terpusat |
| Versi dokumen | 1.0.1 (revisi identitas) |
| Tanggal | 23 Desember 2026 |
| Status | Draft untuk validasi pemangku kepentingan |
| Arsitektur usulan | Modular monolith dengan cakupan akses hierarkis antarunit |

> Dokumen ini adalah spesifikasi kebutuhan, bukan pernyataan bahwa aplikasi telah dibangun. Nama proyek SI-PRODI ditetapkan oleh pemrakarsa. Branding resmi institusi, pembagian peran, mekanisme persetujuan, target teknis, dan pilihan teknologi tetap memerlukan validasi sebelum produksi.

## 1. Pendahuluan

### 1.1 Latar belakang

Pengelolaan program kerja fakultas dan program studi membutuhkan perencanaan, pelaksanaan, monitoring, evaluasi, dokumentasi, dan pelaporan setiap semester. Penggunaan dokumen terpisah berpotensi menimbulkan penginputan berulang, ketidakkonsistenan data, kesulitan penelusuran bukti, dan keterlambatan evaluasi. SI-PRODI mengintegrasikan seluruh proses tersebut dalam satu aplikasi untuk mendukung akuntabilitas akademik dan manajerial serta perbaikan berkelanjutan.

### 1.2 Tujuan

1. Mendigitalisasi penyusunan usulan program kerja dan LPJ semester.
2. Mengintegrasikan data kondisi unit, rencana kegiatan, realisasi, indikator, dan bukti pendukung.
3. Memfasilitasi review dan monitoring fakultas terhadap program studi.
4. Menghasilkan dokumen usulan dan LPJ yang dapat diverifikasi dan diarsipkan.
5. Mendukung PPEPP dan Continuous Quality Improvement (CQI) melalui tindak lanjut yang dapat dipantau.
6. Menyediakan fondasi aplikasi yang dapat diperluas ke seluruh fakultas dalam satu universitas.

### 1.3 Lingkup dan batasan

Implementasi awal mencakup FIKOM, Informatika, dan Sistem Informasi. Sistem menyediakan usulan serta LPJ di tingkat program studi dan fakultas, termasuk program kerja fakultas sendiri, kegiatan bersama, dan rekapitulasi lintas program studi. Universitas menjadi induk hierarki dan dapat memperoleh akses monitoring sesuai kewenangan. Penambahan fakultas harus dapat dilakukan melalui konfigurasi tanpa perubahan source code inti.

Sistem bukan pengganti SIAKAD, sistem keuangan, sistem penggajian, LMS, atau aplikasi pengelolaan skripsi secara lengkap. Data akademik yang diperlukan untuk perencanaan dan pelaporan dapat diimpor atau diinput; integrasi langsung dengan SIAKAD merupakan pengembangan lanjutan. Kebutuhan dukungan sumber daya dan pendanaan dapat dicatat, tetapi transaksi dan pertanggungjawaban keuangan tidak dikelola dalam lingkup awal. Persetujuan elektronik internal berupa jejak keputusan pengguna tidak diklaim sebagai tanda tangan elektronik tersertifikasi.

### 1.4 Istilah

| Istilah | Definisi |
|---|---|
| Unit | Universitas, fakultas, atau program studi dalam hierarki organisasi |
| Periode | Kombinasi tahun akademik dan semester ganjil/genap |
| Usulan | Dokumen rencana program kerja satu unit pada satu periode |
| Program kerja | Kegiatan terencana dengan tujuan, jadwal, luaran, penanggung jawab, dan indikator yang relevan |
| PIC | Penanggung jawab pelaksanaan kegiatan |
| Realisasi | Catatan pelaksanaan aktual program kerja |
| Indikator | Ukuran kinerja dengan definisi, satuan, metode pengukuran, dan bila relevan target |
| Bukti | Berkas atau tautan yang mendukung realisasi atau capaian |
| LPJ | Laporan pertanggungjawaban akademik dan manajerial unit |
| RTL | Rencana tindak lanjut atas kendala atau temuan evaluasi |
| Baseline | Versi rencana yang telah disahkan sebagai dasar evaluasi |
| Snapshot | Salinan data pada waktu tertentu yang dipakai untuk menghasilkan dokumen historis |
| PPEPP | Penetapan, Pelaksanaan, Evaluasi, Pengendalian, dan Peningkatan |
| CQI | Continuous Quality Improvement |

## 2. Gambaran umum sistem

### 2.1 Hierarki organisasi

```mermaid
flowchart TD
    U[Universitas Mega Buana Palopo] --> F[Fakultas Ilmu Komputer]
    U --> O[Fakultas lain - ekspansi]
    F --> I[S1 Informatika]
    F --> S[S1 Sistem Informasi]
    O --> P[Program studi lainnya]
```

Satu aplikasi dan satu basis data terpusat digunakan untuk semua unit. Setiap data bisnis memiliki pemilik unit dan periode bila relevan. Akses ditentukan oleh peran, unit penugasan, objek, dan kondisi workflow; keanggotaan dalam satu fakultas tidak otomatis memberi hak mengubah seluruh data fakultas. Universitas tidak otomatis menjadi unit pelaksana usulan semester dalam MVP; kewenangan pusat pada tahap awal berfokus pada administrasi dan monitoring jika diaktifkan.

### 2.2 Aktor

| Aktor | Tanggung jawab utama |
|---|---|
| Super Admin | Mengelola organisasi, akun, peran, konfigurasi dan periode pusat |
| Pimpinan Universitas | Membaca rekap dan laporan fakultas yang berhak diakses |
| LPM / penjaminan mutu universitas | Membaca indikator, bukti, hasil evaluasi, dan memantau RTL sesuai penugasan |
| Dekan | Meninjau dan memutuskan pengajuan prodi; mengesahkan dokumen fakultas sesuai workflow |
| Admin Fakultas | Mengelola data dan menyusun dokumen fakultas; membantu review administratif tanpa otomatis memiliki hak keputusan |
| Penjaminan Mutu Fakultas | Memverifikasi indikator dan bukti, memberikan catatan evaluasi |
| Kaprodi | Mengelola rencana, realisasi, kinerja, dan LPJ prodi; mengajukan dokumen |
| Sekretaris / Admin Prodi | Membantu input data, menyusun draft dan mengelola dokumentasi prodi |
| Dosen / PIC | Mengusulkan kegiatan bila diberi izin; mengisi realisasi dan bukti kegiatan yang ditugaskan |

Satu akun dapat memiliki beberapa penugasan peran pada unit yang berbeda, dengan masa berlaku. Hak sensitif (misalnya keputusan persetujuan, akses berkas pribadi, pengubahan peran) diberikan eksplisit. Peran merupakan usulan awal dan harus disesuaikan dengan struktur organisasi serta kewenangan yang berlaku.

### 2.3 Matriks akses awal

Keterangan: K = kelola; A = ajukan; P = putuskan persetujuan; V = verifikasi; B = baca; — = tidak diberi secara default. Setiap hak dibatasi oleh unit, penugasan, periode, dan status dokumen. Hak gabungan dimungkinkan melalui penugasan terpisah.

| Modul / aksi | Super Admin | Pimpinan Univ. | LPM | Dekan | Admin Fak. | Mutu Fak. | Kaprodi | Admin Prodi | PIC |
|---|---|---|---|---|---|---|---|---|---|
| Organisasi & periode | K | B | B | B | B | B | B | B | B |
| Akun & peran | K | — | — | — | — | — | — | — | — |
| Master akademik unit | — | B* | B* | B | K** | B* | K | K | — |
| Usulan fakultas | — | B* | B* | B/A/P*** | K | B/V | B**** | — | K***** |
| Usulan prodi | — | B* | B* | B/P | B | B/V | K/A | K | K***** |
| Realisasi & bukti | — | B* | B* | B | K** | B/V | K | K | K***** |
| Kinerja dan RTL | — | B* | B/V | B | K** | B/V | K | K | K***** |
| LPJ fakultas | — | B* | B* | B/A/P*** | K | B/V | B**** | — | — |
| LPJ prodi | — | B* | B* | B/P | B | B/V | K/A | K | — |
| Audit keamanan | K | — | — | B****** | — | — | — | — | — |

\* Baca sesuai kewenangan, dengan data pribadi dibatasi; \** data milik fakultas, bukan otomatis mengubah data prodi; \*** sesuai tahap persetujuan yang dikonfigurasi, tanpa menyetujui pengajuan sendiri pada workflow yang memisahkan pemohon dan approver; \**** hanya kegiatan atau informasi fakultas yang dibagikan kepada prodi; \***** hanya objek yang ditugaskan dan aksi yang diizinkan; \****** hanya riwayat bisnis fakultas, bukan log keamanan seluruh sistem. Super Admin mengelola konfigurasi dan keamanan, bukan otomatis pengubah isi dokumen bisnis.

### 2.4 Siklus bisnis

```mermaid
flowchart TD
    A[Buka periode dan siapkan data unit] --> B[Susun usulan program kerja]
    B --> C[Ajukan dan review]
    C --> D{Keputusan}
    D -->|Perlu revisi| B
    D -->|Disetujui| E[Baseline rencana disahkan]
    E --> F[Pelaksanaan, monitoring, dan bukti]
    F --> G[Pengukuran indikator dan evaluasi]
    G --> H[Susun LPJ dan review]
    H --> I{Keputusan LPJ}
    I -->|Perlu revisi| H
    I -->|Disetujui| J[Finalisasi snapshot dan arsip]
    J --> K[Monitor RTL dan perencanaan periode berikutnya]
    K --> B
```

### 2.5 Bidang program kerja awal

Kategori bawaan mengacu pada lingkup LPJ Informatika sebelumnya dan dapat dikonfigurasi atau diturunkan ke fakultas/prodi: B01 Tata Kelola dan Manajemen; B02 Pendidikan dan Pembelajaran; B03 Skripsi dan Tugas Akhir; B04 Kemahasiswaan; B05 Pengembangan SDM; B06 Penelitian dan Publikasi Ilmiah; B07 Pengabdian kepada Masyarakat; B08 Kerja Sama; B09 Sarana dan Prasarana; B10 Promosi; B11 Penjaminan Mutu dan Akreditasi. Kode dan nama historis pada dokumen final harus tetap dipertahankan ketika konfigurasi berubah.

## 3. Spesifikasi kebutuhan fungsional

Prioritas: M = Must have (MVP), S = Should have (penguatan berikutnya), C = Could have (opsional). Setiap ID bersifat stabil untuk penelusuran ke desain, implementasi dan pengujian.

### 3.1 Organisasi, akses dan periode

| ID | Kebutuhan sistem | Prioritas |
|---|---|---|
| FR-ORG-01 | Admin dapat menambah, mengubah, menonaktifkan fakultas dan prodi serta menetapkan induk unit tanpa hardcoding. | M |
| FR-ORG-02 | Sistem menyimpan identitas unit, logo, VMTS, pejabat, dan masa berlaku penugasan; histori tetap dapat dibaca. | M |
| FR-ORG-03 | Sistem menyediakan kategori kegiatan dan konfigurasi template pada tingkat universitas, fakultas, dan prodi dengan aturan pewarisan/override yang jelas. | M |
| FR-ACC-01 | Pengguna dapat login, logout, dan memulihkan akses secara aman; akun dapat dinonaktifkan. | M |
| FR-ACC-02 | Admin mengatur peran, izin aksi dan penugasan unit; pengguna multiunit dapat memilih konteks kerja. | M |
| FR-ACC-03 | Backend memvalidasi akses setiap permintaan, termasuk API, pencarian, ekspor, berkas, dan pekerjaan latar belakang. | M |
| FR-ACC-04 | Sistem mencatat pengubahan hak, aktivasi/nonaktivasi akun, dan keputusan workflow. | M |
| FR-PER-01 | Admin membuat periode unik berdasarkan tahun akademik dan semester, dengan tanggal mulai/akhir, tenggat usulan, dan tenggat LPJ. | M |
| FR-PER-02 | Sistem mendukung periode paralel serta status draft, terbuka dan ditutup; perubahan data pada periode tertutup dibatasi. | M |
| FR-PER-03 | Pengguna berwenang dapat menyalin rencana periode sebelumnya sebagai draft baru tanpa menyalin status persetujuan, hasil aktual, atau bukti. | S |
| FR-PER-04 | RTL yang belum selesai dapat dibawa ke periode berikutnya dengan referensi ke sumber asli. | M |

### 3.2 Master data akademik dan profil unit

| ID | Kebutuhan sistem | Prioritas |
|---|---|---|
| FR-DAT-01 | Pengguna berwenang mengelola data mahasiswa (identitas minimum, prodi, angkatan, jalur masuk, kurikulum) dan status per semester. | M |
| FR-DAT-02 | Pengguna berwenang mengelola data dosen, homebase, penugasan lintas unit, pendidikan dan jabatan yang relevan untuk laporan. | M |
| FR-DAT-03 | Sistem mendukung beberapa kurikulum dalam satu prodi, pemetaan angkatan, mata kuliah, semester, dan SKS tanpa mengasumsikan kurikulum sama antarprodi. | M |
| FR-DAT-04 | Sistem mencatat penawaran mata kuliah per periode dan status ketersediaan/validasi RPS. | S |
| FR-DAT-05 | Sistem menyediakan impor CSV/XLSX dengan preview, validasi tipe data, pemeriksaan duplikasi, pesan kesalahan per baris dan ringkasan hasil. | M |
| FR-DAT-06 | Sistem menghasilkan rekap mahasiswa per angkatan, status, dan jalur masuk, dosen, dan kondisi akademik pada batas waktu laporan. | M |
| FR-DAT-07 | Sistem mencatat data atau rekap tugas akhir, penelitian, publikasi, pengabdian, prestasi mahasiswa, kemitraan, serta fasilitas beserta sumber dan periode. | S |
| FR-DAT-08 | Data akademik dapat disinkronkan dengan sumber resmi melalui API/adaptor dengan log impor dan rekonsiliasi. | C |

Konfigurasi awal Informatika: angkatan 2026 menggunakan Kurikulum 2026; angkatan 2023–2025 menggunakan Kurikulum 2023. Data alih jenjang mengikuti hasil penetapan kurikulum mahasiswa, bukan disimpulkan dari tahun masuk. Pemetaan Sistem Informasi ditentukan berdasarkan data kurikulum resminya. Statistik historis berasal dari status semester/snapshot, bukan status mahasiswa terkini.

### 3.3 Usulan program kerja

| ID | Kebutuhan sistem | Prioritas |
|---|---|---|
| FR-PLN-01 | Sistem menyediakan satu usulan utama per unit dan periode, dengan versi revisi yang dapat ditelusuri. | M |
| FR-PLN-02 | Pengguna membuat, mengubah, menghapus draft program kerja menurut bidang, prioritas, tujuan, jadwal, PIC, luaran dan dukungan yang diperlukan. | M |
| FR-PLN-03 | Program kerja dapat memiliki beberapa target, indikator, dan jadwal; sistem memvalidasi kelengkapan dan kesesuaian periode. | M |
| FR-PLN-04 | Fakultas dapat membuat kegiatan sendiri dan kegiatan bersama dengan beberapa prodi tanpa menggandakan ID kegiatan. | M |
| FR-PLN-05 | Pengguna dapat mengaitkan program kerja dengan RTL periode sebelumnya dan melihat riwayatnya. | M |
| FR-PLN-06 | Sistem menyediakan pratinjau dokumen usulan dan daftar kegiatan sebelum pengajuan. | M |
| FR-PLN-07 | Kegiatan tambahan/perubahan rencana setelah pengesahan diajukan sebagai perubahan tercatat, bukan mengubah baseline diam-diam. | M |
| FR-PLN-08 | Sistem mendukung pemetaan program ke sasaran strategis/renstra dan standar mutu yang berlaku. | S |

### 3.4 Workflow persetujuan

| ID | Kebutuhan sistem | Prioritas |
|---|---|---|
| FR-APR-01 | Kaprodi atau pejabat berwenang mengajukan usulan/LPJ yang telah memenuhi validasi wajib. | M |
| FR-APR-02 | Reviewer pada cakupan unit yang sah dapat membaca dokumen, memberi catatan, meminta revisi atau membuat keputusan sesuai kewenangannya. | M |
| FR-APR-03 | Sistem mencatat status, versi, identitas aktor, catatan, serta waktu setiap transisi dan keputusan. | M |
| FR-APR-04 | Dokumen yang diajukan dibekukan untuk pengeditan hingga dikembalikan; dokumen disetujui dikunci sebagai versi final/baseline. | M |
| FR-APR-05 | Revisi pascapersetujuan menghasilkan versi baru dan melalui mekanisme otorisasi; versi lama tetap dapat ditelusuri. | M |
| FR-APR-06 | Sistem mendukung workflow fakultas/prodi yang dapat dikonfigurasi, termasuk tahap review mutu bila dibutuhkan. | S |
| FR-APR-07 | Sistem menampilkan daftar pengajuan yang menunggu tindakan dan notifikasi internal bagi aktor terkait. | M |
| FR-APR-08 | Sistem mencegah keputusan ganda dan transisi tidak sah, termasuk perubahan oleh pengguna yang kehilangan kewenangan. | M |

### 3.5 Realisasi dan bukti pendukung

| ID | Kebutuhan sistem | Prioritas |
|---|---|---|
| FR-EXE-01 | PIC dan pengguna berwenang mencatat tanggal, aktivitas aktual, progress, luaran, hasil, kendala dan catatan tindak lanjut. | M |
| FR-EXE-02 | Sistem menyediakan status belum terlaksana, dalam proses, selesai, ditunda dan dibatalkan, terpisah dari status dokumen. | M |
| FR-EXE-03 | Sistem mendukung beberapa catatan realisasi untuk satu program kerja dan menampilkan riwayatnya. | M |
| FR-EXE-04 | Sistem memvalidasi progress 0–100%; status selesai mensyaratkan progress 100%, deskripsi hasil dan bukti atau alasan pengecualian yang disetujui. | M |
| FR-EXE-05 | Kegiatan bersama memiliki pemilik tunggal dan kontribusi per unit peserta yang dapat dicatat tanpa menduplikasi realisasi utama. | M |
| FR-EVD-01 | Pengguna mengunggah bukti berkas atau mencatat tautan, jenis, judul, tanggal, sumber, dan relasi ke kegiatan atau indikator. | M |
| FR-EVD-02 | Reviewer dapat menandai bukti belum diperiksa, terverifikasi, atau perlu perbaikan dengan catatan. | M |
| FR-EVD-03 | Unduhan dan pratinjau bukti diperiksa hak aksesnya; bukti dokumen final tidak boleh diganti atau dihapus secara langsung. | M |
| FR-EVD-04 | Sistem menghasilkan indeks bukti yang konsisten dengan kode lampiran pada laporan. | M |

### 3.6 Indikator kinerja dan evaluasi

| ID | Kebutuhan sistem | Prioritas |
|---|---|---|
| FR-KPI-01 | Sistem menyediakan katalog indikator dengan definisi, unit, sumber data, tipe pengukuran, arah keberhasilan dan metode agregasi. | M |
| FR-KPI-02 | Indikator dapat ditetapkan pada unit/periode dengan target bila relevan; perubahan target yang disahkan memerlukan versi dan alasan. | M |
| FR-KPI-03 | Pengguna dapat mencatat nilai aktual, pembilang/penyebut bila relevan, sumber, bukti, dan catatan; nilai aktual nol dibedakan dari data kosong. | M |
| FR-KPI-04 | Sistem menghitung ketercapaian numerik sesuai definisi indikator dan menandai indikator tanpa data/target sebagai tidak dapat dievaluasi, bukan nol. | M |
| FR-KPI-05 | Sistem mendukung indikator kuantitatif dan kualitatif; indikator kualitatif dinilai berdasarkan rubrik atau status yang ditetapkan. | M |
| FR-KPI-06 | Reviewer dapat memverifikasi hasil indikator; hasil yang belum terverifikasi diberi label pada dashboard dan draft. | M |
| FR-KPI-07 | Rekap fakultas menggunakan agregasi yang ditetapkan per indikator (jumlah unik, rasio, rerata berbobot, atau nilai manual terverifikasi), bukan rata-rata otomatis semua persentase prodi. | M |
| FR-KPI-08 | Sistem menyediakan konfigurasi tampilan target pada laporan; default LPJ prodi menyembunyikan kolom target tanpa menghapus target tersimpan. | M |
| FR-EVL-01 | Pengguna mencatat capaian, gap, kendala, penyebab, rekomendasi dan prioritas evaluasi. | M |
| FR-EVL-02 | Pengguna membuat RTL terkait program/indikator, dengan penanggung jawab, tenggat, status, dan bukti penyelesaian. | M |
| FR-EVL-03 | Sistem melacak RTL lintas periode dan menandai keterlambatan berdasarkan tenggat. | M |
| FR-EVL-04 | Sistem menyediakan pemetaan indikator dan bukti ke standar mutu/akreditasi yang dapat dikonfigurasi. | S |

### 3.7 Dashboard, laporan dan arsip

| ID | Kebutuhan sistem | Prioritas |
|---|---|---|
| FR-DSH-01 | Dashboard prodi menyajikan jumlah program, status realisasi, keterlaksanaan, indikator terverifikasi, dokumen dan RTL sesuai periode. | M |
| FR-DSH-02 | Dashboard fakultas menyajikan program fakultas dan prodi secara terpisah dan konsolidasi unik, status pengajuan, serta capaian. | M |
| FR-DSH-03 | Pengguna dapat memfilter berdasarkan periode, unit, bidang dan status serta membuka rincian yang menjadi dasar angka. | M |
| FR-DSH-04 | Dashboard menampilkan perbandingan antarperiode dan pemantauan tingkat universitas sesuai kewenangan. | S |
| FR-RPT-01 | Sistem menghasilkan draft usulan dan LPJ prodi/fakultas dari data yang terstruktur dan narasi yang dapat diedit sebelum finalisasi. | M |
| FR-RPT-02 | LPJ memuat identitas, profil semester, realisasi, capaian indikator, evaluasi, RTL, penutup dan indeks bukti sesuai template. | M |
| FR-RPT-03 | Sistem menyediakan ekspor Word (.docx) dan PDF dengan cover, pengesahan, penomoran, tabel, dan daftar isi yang dapat diperbarui di Word; PDF final memiliki nomor halaman yang sesuai. | M |
| FR-RPT-04 | Sistem memvalidasi konsistensi total, data kosong, verifikasi, dan kelengkapan sebelum finalisasi; pengecualian harus tercatat dan disetujui. | M |
| FR-RPT-05 | Saat finalisasi, sistem menyimpan snapshot, versi template, waktu batas data, dan berkas hasil ekspor. Ekspor ulang versi historis memakai artefak atau snapshot yang sama. | M |
| FR-RPT-06 | LPJ fakultas mengonsolidasikan data prodi yang disahkan, kegiatan fakultas sendiri, dan program bersama tanpa hitung ganda; kelengkapan per prodi terlihat. | M |
| FR-RPT-07 | Pengguna berwenang mencari, membaca dan mengunduh arsip berdasarkan unit, semester, tipe dokumen dan versi. | M |
| FR-RPT-08 | Sistem mendukung templat tambahan per fakultas/prodi dengan pratinjau serta versi perubahan. | S |
| FR-RPT-09 | Sistem dapat membantu menyusun draft narasi berbasis data menggunakan AI, dengan review manusia dan tanpa mengarang capaian. | C |
| FR-NOT-01 | Sistem menyediakan notifikasi internal untuk pengajuan, permintaan revisi, keputusan, dan tenggat. | M |
| FR-NOT-02 | Sistem dapat mengirim pengingat melalui email sesuai pengaturan pengguna. | S |

## 4. Aturan bisnis

### 4.1 Organisasi, data dan periode

| ID | Aturan |
|---|---|
| BR-01 | Satu prodi memiliki satu fakultas induk aktif pada satu waktu; perpindahan organisasi tidak mengubah riwayat dokumen yang telah disahkan. |
| BR-02 | Pemilik data ditetapkan oleh server berdasarkan unit kerja sah, bukan dipercaya dari parameter klien. |
| BR-03 | Pengguna pada unit induk dapat membaca data anak bila diberi izin, tetapi perubahan isi memerlukan izin aksi yang eksplisit. |
| BR-04 | Kombinasi universitas, tahun akademik dan semester unik. Satu unit memiliki maksimal satu usulan utama dan satu LPJ utama per periode; perubahan disimpan sebagai versi. |
| BR-05 | Periode tertutup hanya dapat dibuka kembali oleh pejabat berwenang dengan alasan dan audit. Pembukaan tidak menghapus penguncian versi dokumen final. |
| BR-06 | Master data yang dirujuk dokumen final tidak dihapus permanen melalui operasi rutin; gunakan nonaktif atau perubahan versi. |
| BR-07 | Rekap mahasiswa menggunakan identitas unik dan status semester; rekap dosen fakultas menghitung individu unik walaupun memiliki penugasan lintas prodi. |

### 4.2 Usulan, realisasi dan keputusan

| ID | Aturan |
|---|---|
| BR-08 | Usulan prodi diajukan oleh pejabat prodi yang berwenang dan diputuskan oleh pejabat fakultas yang berwenang. PIC bukan approver secara otomatis. |
| BR-09 | Usulan/LPJ fakultas menggunakan workflow fakultas yang disepakati; persetujuan tingkat universitas dapat ditambahkan. Tidak boleh mengklaim persetujuan universitas jika tahap tersebut belum ada. |
| BR-10 | Dokumen versi draft dapat diubah; versi diajukan, disetujui, dan digantikan tidak boleh diedit langsung. Revisi membuat versi baru atau salinan kerja terlacak. |
| BR-11 | Program kerja yang disahkan dapat direalisasikan. Pencatatan darurat untuk kegiatan tambahan boleh dilakukan sebagai draft, tetapi masuk rekap resmi setelah perubahan rencana diotorisasi atau dicatat sesuai mekanisme khusus yang disetujui. |
| BR-12 | Program ditunda/dibatalkan memerlukan alasan; program yang sudah berada pada baseline tidak dihapus dari denominator secara diam-diam. |
| BR-13 | Penanggung jawab hanya dapat mengubah realisasi dan bukti yang ditugaskan selama periode terbuka dan sebelum data dibekukan untuk review LPJ. |
| BR-14 | Kegiatan lintas prodi memiliki satu ID unik, satu pemilik, daftar unit peserta, dan catatan kontribusi. Pada konsolidasi fakultas, kegiatan dihitung sekali. |
| BR-15 | Pemohon dan approver harus berbeda pada workflow yang mensyaratkan pemisahan peran; delegasi sah memiliki masa berlaku dan dicatat. |
| BR-16 | Perubahan keputusan final menggunakan proses pembukaan/revisi berotorisasi, bukan pengubahan status langsung. |

### 4.3 Pengukuran dan pelaporan

| ID | Aturan |
|---|---|
| BR-17 | Tingkat keterlaksanaan = jumlah program baseline yang selesai / jumlah program baseline yang disahkan × 100%. Program tambahan yang telah disahkan dilaporkan terpisah; bila dipakai dalam metrik rencana terkini, denominator dan label harus dijelaskan. |
| BR-18 | Jika denominator = 0, tampilkan N/A; jangan menampilkan 0% atau 100% tanpa dasar. |
| BR-19 | Untuk indikator target minimum positif, persentase pencapaian = aktual / target × 100%; status memenuhi bila aktual ≥ target. Nilai di atas 100% boleh ditampilkan; pembatasan skor, jika ada, harus dikonfigurasi dan diberi label. |
| BR-20 | Indikator target maksimum dinilai memenuhi bila aktual ≤ target; persentase ketercapaian hanya dihitung bila metode khusus telah ditetapkan. Target nol menggunakan aturan status, bukan pembagian nol. |
| BR-21 | Rasio fakultas menggunakan total pembilang / total penyebut jika indikator sejenis dan populasi tidak tumpang tindih. Nilai aditif yang melibatkan orang/kegiatan yang sama harus dideduplikasi. Indikator tidak sebanding tidak dirata-ratakan. |
| BR-22 | Jumlah indikator memenuhi = indikator terukur, terverifikasi dan memenuhi aturan target; denominator indikator yang dapat dievaluasi harus ditampilkan. Indikator yang belum terukur dilaporkan terpisah. |
| BR-23 | Target disimpan untuk evaluasi, meskipun kolom target tidak ditampilkan pada format LPJ tertentu. |
| BR-24 | Narasi laporan harus sesuai data. Data belum tersedia diberi label, bukan diisi angka nol atau klaim capaian rekaan. |
| BR-25 | LPJ fakultas final mengacu pada versi LPJ prodi yang telah disahkan. Pengecualian data prodi yang belum final harus disetujui, dicatat, dan disebutkan dalam laporan. |
| BR-26 | Setiap laporan final menyimpan cut-off, referensi versi rencana, snapshot data, template, dan indeks bukti; perubahan master data tidak mengubah laporan lama. |
| BR-27 | RTL dapat dilanjutkan pada semester berikutnya tanpa menghapus evaluasi asal; penyelesaian harus memiliki catatan/bukti yang relevan. |

## 5. Model status dan alur dokumen

### 5.1 Status dokumen usulan dan LPJ

| Status asal | Aksi | Status tujuan | Aktor dan kondisi |
|---|---|---|---|
| Draft | Ajukan | Diajukan | Kaprodi/pejabat yang berwenang; validasi wajib lulus |
| Diajukan | Mulai review | Dalam review | Reviewer yang ditunjuk |
| Diajukan / Dalam review | Minta revisi | Perlu revisi | Reviewer berwenang; alasan wajib |
| Perlu revisi | Buat salinan kerja | Draft | Penyusun; versi sebelumnya tetap disimpan |
| Dalam review | Setujui tahap akhir | Disetujui | Approver sah; versi dibekukan |
| Dalam review | Tolak | Ditolak | Approver sah; alasan wajib, tidak dianggap program sah |
| Disetujui | Ajukan revisi | Disetujui + draft revisi | Pejabat berwenang; versi final tetap aktif sampai revisi disahkan |
| Disetujui | Sahkan versi pengganti | Digantikan | Otomatis pada versi lama ketika revisi baru disahkan |

Status penolakan dan revisi merupakan pilihan desain awal; kebijakan fakultas menentukan kapan digunakan. Jika workflow memiliki beberapa tahap, status Dalam review berisi tahap dan approver aktif. Aksi yang tidak tercantum ditolak. Persetujuan dilakukan secara atomik agar keputusan bersamaan tidak menghasilkan dua versi final aktif.

### 5.2 Status pelaksanaan kegiatan

| Status | Makna |
|---|---|
| Belum terlaksana | Belum ada pelaksanaan aktual, progress 0% |
| Dalam proses | Pelaksanaan dimulai tetapi hasil belum memenuhi kriteria selesai |
| Selesai | Luaran dicatat dan progress 100%; bukti atau pengecualian sah tersedia |
| Ditunda | Kegiatan ditangguhkan dengan alasan dan rencana berikutnya |
| Dibatalkan | Kegiatan tidak dilanjutkan dengan alasan dan otorisasi |

Realisasi dapat dikoreksi secara terlacak selama belum dibekukan oleh review LPJ. Koreksi status selesai/batal setelah verifikasi memerlukan otorisasi. Progress bukan persentase capaian indikator; keduanya tidak boleh disamakan.

### 5.3 Penguncian data ketika LPJ diajukan

Pengajuan LPJ membekukan salinan data yang menjadi isi pengajuan. Data kegiatan/indikator yang dicakup tidak dapat diam-diam mengubah isi dokumen yang sedang direview. Jika perlu perbaikan, reviewer mengembalikan dokumen; penyusun memperbarui data yang relevan dan membuat versi pengajuan baru. Saat disetujui, snapshot dan artefak final diarsipkan.

## 6. Spesifikasi data konseptual

Bagian ini menentukan entitas bisnis dan kepemilikan, bukan skema fisik final. Nama tabel definitif, indeks, tipe kolom dan migrasi ditetapkan pada tahap ERD.

| Entitas | Atribut inti / relasi |
|---|---|
| Unit organisasi | ID, kode, nama, tipe, parent_id, status |
| Profil unit dan pejabat | Unit, identitas, VMTS, logo, jabatan, masa berlaku |
| Pengguna dan penugasan peran | Pengguna, peran, unit, izin aksi, masa berlaku |
| Periode akademik | Tahun akademik, semester, tanggal, tenggat, status |
| Mahasiswa | ID, NIM, unit prodi, angkatan, jalur masuk, kurikulum |
| Status mahasiswa semester | Mahasiswa, periode, status, sumber, cut-off |
| Dosen dan penugasan | ID dosen, homebase, unit penugasan, periode, kualifikasi |
| Kurikulum dan mata kuliah | Prodi, versi kurikulum, kode MK, SKS, semester, pemetaan angkatan |
| Penawaran MK / RPS | Unit, periode, MK/kurikulum, status validasi RPS |
| Bidang kegiatan | Kode, nama, unit sumber, versi/status |
| Usulan program kerja | Pemilik unit, periode, status, versi dan baseline |
| Program kerja | ID unik, usulan, kategori, PIC, tujuan, prioritas, jadwal, luaran |
| Peserta kegiatan | Program kerja, unit peserta, kontribusi, hak akses |
| Target program dan realisasi | Program, target, satuan, catatan aktual, tanggal, progress, status |
| Bukti pendukung | ID, pemilik, metadata, lokasi privat, hash, status verifikasi, relasi |
| Indikator dan penetapan | Kode, definisi, metode, unit, arah, target per periode, versi |
| Hasil indikator | Nilai aktual, pembilang, penyebut, sumber, bukti, status verifikasi |
| Evaluasi dan RTL | Temuan, sumber, akar penyebab, aksi, PIC, tenggat, status, periode asal |
| LPJ | Unit, periode, versi, status, cut-off, referensi usulan, snapshot |
| Template / versi dokumen | Tipe, unit, versi, aturan tampilan, artefak, hash |
| Persetujuan | Dokumen dan versi, tahap, aktor, keputusan, waktu, catatan |
| Audit log | Aktor, unit, aksi, objek, waktu, perubahan relevan, correlation ID |
| Notifikasi | Penerima, tipe kejadian, objek, status baca |

```mermaid
flowchart LR
    U[Unit organisasi] --> P[Usulan per periode]
    T[Periode akademik] --> P
    P --> K[Program kerja]
    K --> M[Unit peserta]
    K --> R[Realisasi]
    R --> B[Bukti]
    U --> I[Penetapan indikator]
    T --> I
    I --> H[Hasil indikator]
    H --> B
    R --> E[Evaluasi]
    H --> E
    E --> X[RTL]
    P --> L[LPJ per periode]
    R --> L
    H --> L
    X --> L
    L --> S[Snapshot final dan versi]
```

## 7. Spesifikasi antarmuka dan keluaran

### 7.1 Antarmuka

Aplikasi berbasis browser dengan bahasa Indonesia dan tampilan responsif. Header menampilkan unit aktif, peran, dan periode. Pengguna multiunit dapat mengganti konteks kerja tanpa memperoleh akses tambahan. Form menampilkan label, petunjuk, kesalahan per kolom, dan konfirmasi untuk tindakan yang tidak dapat dibatalkan. Tabel mendukung pencarian, filter, pagination dan ekspor sesuai izin. Dashboard menampilkan definisi metrik, jumlah data, status verifikasi dan akses ke rincian.

Navigasi prodi: Dashboard; Profil dan Master Data; Akademik; Usulan Program Kerja; Realisasi; Capaian Kinerja; Bukti Pendukung; Evaluasi dan RTL; LPJ; Arsip. Navigasi fakultas: Dashboard; Program Studi; Master Data Fakultas; Program Kerja Fakultas; Review Usulan; Monitoring Prodi; Capaian Kinerja; Review LPJ; LPJ Fakultas; Arsip. Navigasi pusat: Organisasi; Pengguna dan Akses; Periode; Konfigurasi; Monitoring; Audit sesuai kewenangan.

### 7.2 Keluaran usulan

Usulan awal dihasilkan dalam struktur: cover, lembar pengesahan, ringkasan, pendahuluan, kondisi unit, prioritas dan sasaran, rincian program per bidang, jadwal dan PIC, target/luaran, kebutuhan dukungan, penutup dan lampiran bila relevan. Struktur ini masih perlu diselaraskan dengan format resmi usulan semester fakultas yang belum diverifikasi secara lengkap.

### 7.3 Keluaran LPJ

| Bagian | Sumber |
|---|---|
| Cover, pengesahan, kata pengantar | Profil unit, pejabat, periode, template/narasi |
| Ringkasan eksekutif dan daftar isi | Rekap realisasi, kinerja dan struktur dokumen |
| BAB I Pendahuluan | Narasi dan dasar pelaksanaan yang disahkan |
| BAB II Profil dan Kondisi Unit | Snapshot profil dan data akademik semester |
| BAB III Rencana dan Realisasi Program Kerja | Baseline, perubahan yang disahkan, catatan realisasi, bukti |
| BAB IV Capaian Kinerja | Indikator, hasil, status verifikasi, sumber bukti |
| BAB V Evaluasi dan Rencana Tindak Lanjut | Gap, kendala, rekomendasi, RTL |
| BAB VI Penutup | Kesimpulan dan saran yang ditinjau penyusun |
| Lampiran | Indeks bukti pendukung dan rekap relevan |

Format usulan/LPJ tingkat fakultas dapat disesuaikan; rekap fakultas membedakan program milik fakultas, program prodi, dan kegiatan bersama. Word menyediakan heading dan daftar isi yang bisa diperbarui; PDF final harus dirender dan diperiksa agar daftar isi, tabel, grafik dan halaman konsisten. File yang diekspor dari draft harus ditandai sebagai draft. Nama file memuat kode unit, periode, jenis dokumen, dan versi.

## 8. Kebutuhan nonfungsional

Seluruh ambang angka berikut adalah target awal yang diusulkan, bukan hasil pengujian atau SLA resmi. Validasi berdasarkan spesifikasi server, kapasitas penggunaan, dan kebijakan universitas sebelum produksi.

| ID | Aspek | Kebutuhan / kriteria ukur |
|---|---|---|
| NFR-01 | Keamanan akses | Semua route, API, ekspor, dan file privat dilindungi otorisasi sisi server. Pengujian akses silang antarprodi/fakultas wajib lulus tanpa kebocoran. |
| NFR-02 | Autentikasi | Password di-hash menggunakan algoritma adaptif yang aman; reset token terbatas waktu; rate limiting, proteksi sesi dan CSRF diterapkan. MFA diusulkan untuk admin/approver. |
| NFR-03 | Transport dan konfigurasi | Produksi memakai HTTPS, secret di luar repositori, mode debug nonaktif, cookie sesi aman, dan akses DB terbatas. |
| NFR-04 | File | Penyimpanan privat; whitelist tipe file, validasi MIME, batas awal 20 MB per file yang dapat dikonfigurasi, nama aman, dan pemeriksaan malware sebelum bukti tersedia. Tautan eksternal tidak dianggap tervalidasi otomatis. |
| NFR-05 | Privasi | Hanya data pribadi yang diperlukan dikumpulkan; laporan agregat tidak memuat daftar identitas mahasiswa/dosen tanpa kebutuhan dan izin; kebijakan retensi ditetapkan institusi. |
| NFR-06 | Integritas | Gunakan transaksi, foreign key, unique constraint dan kontrol konkurensi untuk persetujuan, versioning dan penghitungan data. |
| NFR-07 | Audit | Perubahan penting tercatat dengan aktor, waktu, unit, aksi dan versi; log terlindung dari perubahan pengguna biasa dan tidak menyimpan password/token. |
| NFR-08 | Kinerja | Target awal p95 halaman CRUD/dashboard ≤ 3 detik pada 50 pengguna bersamaan dengan dataset uji yang representatif, tidak termasuk ekspor besar dan jaringan klien. |
| NFR-09 | Ekspor | Target awal 95% ekspor laporan hingga 50 halaman selesai ≤ 60 detik pada lingkungan uji yang disepakati; pekerjaan panjang memiliki status proses dan mekanisme retry yang aman. |
| NFR-10 | Backup dan pemulihan | Backup otomatis DB dan berkas minimal harian; usulan RPO ≤ 24 jam, RTO ≤ 8 jam; pemulihan diuji dan dicatat. |
| NFR-11 | Ketersediaan | Target awal 99,5% per bulan di luar pemeliharaan terjadwal; monitoring kesehatan aplikasi, disk, DB dan pekerjaan antrean. |
| NFR-12 | Usability | Alur usulan, realisasi dan LPJ dapat dijalankan pengguna berwenang melalui browser desktop/mobile; pesan validasi jelas dan navigasi keyboard didukung. |
| NFR-13 | Kompatibilitas | Mendukung versi browser modern yang disepakati untuk Chrome, Edge, Firefox; diuji pada lebar layar desktop dan ponsel. |
| NFR-14 | Maintainability | Modul dipisahkan berdasarkan tanggung jawab; migrasi DB, konfigurasi lingkungan, dokumentasi setup, pengujian otomatis dan version control tersedia. |
| NFR-15 | Skalabilitas | Fakultas dan prodi baru dapat ditambah melalui master data dan konfigurasi akses/template tanpa perubahan kode inti; skenario ekspansi diuji. |
| NFR-16 | Portabilitas | Data yang boleh diakses dapat diekspor dalam format terbuka CSV serta dokumen Word/PDF; backup DB dan berkas dapat dipindahkan secara terkontrol. |
| NFR-17 | Waktu | Zona waktu operasional Asia/Makassar (WITA); timestamp disimpan secara konsisten dan ditampilkan sesuai zona waktu. |
| NFR-18 | Konsistensi dokumen | Hasil final tidak berubah karena data master/template diedit; riwayat versi dapat ditelusuri dan diverifikasi. |

## 9. Arsitektur dan teknologi usulan

Arsitektur modular monolith dengan shared database dan hierarchical organizational scoping. Modul: Organization & Access, Academic Data, Planning, Approval, Execution & Evidence, Performance, Evaluation & Follow-up, Reporting, Audit & Notification. Implementasi akses melalui policies/authorization service dan query scoping pada setiap jalur, bukan sekadar filter menu.

| Komponen | Usulan |
|---|---|
| Backend | Laravel dengan versi yang masih didukung saat implementasi |
| Frontend/admin panel | Filament, Livewire, Tailwind CSS |
| Database | MySQL atau MariaDB; versi dipilih sesuai lingkungan dan dependensi |
| Penyimpanan | Private filesystem/object storage; akses melalui endpoint berotorisasi |
| Ekspor | PHPWord untuk DOCX; renderer PDF yang mendukung layout dokumen dan pagination, dipilih setelah uji template |
| Impor | Library CSV/XLSX yang sesuai dan mendukung validasi |
| Pekerjaan asinkron aplikasi | Queue untuk impor/ekspor besar dan notifikasi |
| Version control | Git/GitHub, CI untuk test dan pemeriksaan kualitas |
| Hosting | Server universitas atau VPS; lingkungan development, staging dan production terpisah |

Pemilihan versi framework, library, kapasitas server, integrasi SSO, dan layanan penyimpanan belum ditetapkan. Pilihan teknis tidak menggantikan kebutuhan fungsional di atas.

## 10. Kriteria penerimaan dan pengujian

Setiap kebutuhan Must have harus memiliki test case dan bukti kelulusan sebelum go-live. Pengujian mencakup unit/integration/feature test, workflow, otorisasi objek, keamanan unggahan, validasi laporan, performa, backup/restore dan User Acceptance Testing (UAT).

| ID | Skenario penerimaan | Hasil yang diharapkan | Traceability |
|---|---|---|---|
| AC-01 | Buat FIKOM, Informatika, Sistem Informasi dan satu fakultas uji baru. | Semua unit dapat digunakan tanpa ubah source code inti. | FR-ORG-01, NFR-15 |
| AC-02 | Kaprodi Informatika mencoba akses ID usulan, API, bukti dan ekspor Sistem Informasi. | Ditolak tanpa menampilkan data atau isi berkas. | FR-ACC-03, FR-EVD-03, NFR-01 |
| AC-03 | Dekan FIKOM melihat kedua prodi; mencoba mengubah data prodi tanpa izin edit. | Baca sesuai scope diizinkan; perubahan tidak sah ditolak. | FR-ACC-02/03, FR-DSH-02 |
| AC-04 | Pengguna memiliki peran berbeda di dua unit, berpindah konteks, lalu salah satu peran dinonaktifkan. | Akses mengikuti penugasan aktif; pencabutan akses berlaku pada permintaan berikutnya. | FR-ACC-01/02/03 |
| AC-05 | Impor mahasiswa dengan NIM valid, duplikat, kolom hilang dan pemetaan kurikulum salah. | Preview dan error per baris; data tidak valid tidak ditulis; hasil impor dapat dilacak. | FR-DAT-01/03/05 |
| AC-06 | Ajukan usulan lengkap, minta revisi, ajukan ulang, lalu setujui. | Transisi sah, catatan lengkap, versi final terkunci. | FR-APR-01/02/03/04/05 |
| AC-07 | Dua approver bertindak bersamaan pada pengajuan yang sama. | Hanya keputusan sah untuk tahap aktif yang berhasil; riwayat konsisten. | FR-APR-08, NFR-06 |
| AC-08 | Program tambahan disahkan setelah baseline; program baseline dibatalkan. | Baseline historis tidak hilang; tambahan dan pembatalan ditampilkan dengan alasan. | FR-PLN-07, BR-11/12/17 |
| AC-09 | PIC mengisi progress >100%, menyelesaikan tanpa bukti, lalu mengunggah bukti yang sah. | Nilai tidak valid ditolak; penyelesaian tunduk pada syarat; bukti dapat diverifikasi. | FR-EXE-04, FR-EVD-01/02 |
| AC-10 | Satu kegiatan fakultas melibatkan Informatika dan SI. | Kontribusi muncul per prodi; kegiatan konsolidasi dihitung sekali. | FR-PLN-04, FR-EXE-05, FR-RPT-06 |
| AC-11 | Target minimum 20, aktual 15; target maksimum 5, aktual 4; data aktual kosong; target nol. | Capaian 75% untuk kasus pertama; status memenuhi untuk kedua; data kosong/target nol ditangani tanpa pembagian nol. | FR-KPI-03/04/05, BR-18/19/20 |
| AC-12 | Prodi A 18/20 dan prodi B 1/2 untuk rasio sejenis dengan populasi tidak tumpang tindih. | Rasio fakultas 19/22 = 86,36%, bukan rerata 70%. | FR-KPI-07, BR-21 |
| AC-13 | Generate LPJ dengan kolom target disembunyikan. | Target tetap tersimpan, status capaian benar, kolom tidak muncul di laporan. | FR-KPI-08, FR-RPT-02 |
| AC-14 | Ajukan dan finalkan LPJ; ubah profil/indikator/template setelah final. | Arsip Word/PDF dan angka historis tetap sama; versi baru dapat dibuat melalui revisi sah. | FR-RPT-03/05/07, NFR-18 |
| AC-15 | Susun LPJ fakultas ketika salah satu LPJ prodi belum final. | Sistem menolak finalisasi atau meminta pengecualian berotorisasi dengan penandaan eksplisit. | FR-RPT-04/06, BR-25 |
| AC-16 | Tutup periode; coba ubah data, lalu lakukan pembukaan berotorisasi. | Perubahan tanpa izin ditolak; alasan pembukaan dicatat; versi final tetap terkunci. | FR-PER-02, BR-05 |
| AC-17 | Buat RTL belum selesai dan lanjutkan ke periode berikutnya. | Hubungan dengan temuan dan periode asal tetap ada. | FR-PER-04, FR-EVL-02/03 |
| AC-18 | Ekspor Word/PDF dengan tabel panjang, narasi dan grafik. | Tabel tidak terpotong, penomoran sesuai, daftar isi Word dapat diupdate, PDF final konsisten. | FR-RPT-03, NFR-09 |
| AC-19 | Unggah tipe file terlarang, file terlalu besar, dan coba unduh file privat lintas unit. | Ditolak, tanpa akses tidak sah. | FR-EVD-03, NFR-04 |
| AC-20 | Pulihkan backup DB dan berkas pada lingkungan uji. | Data, relasi bukti, dan arsip dapat dipulihkan dalam target yang disepakati. | NFR-10 |
| AC-21 | Uji beban pada skenario NFR-08/09 dengan data representatif. | Ambang performa tercapai atau temuan diperbaiki sebelum produksi. | NFR-08/09 |
| AC-22 | Audit akun, perubahan peran, keputusan dan revisi dokumen. | Log dapat ditelusuri; pengguna biasa tidak dapat mengubah log. | FR-ACC-04, NFR-07 |

UAT awal melibatkan Kaprodi Informatika, Kaprodi Sistem Informasi, Dekan atau perwakilan, admin fakultas/prodi, penjaminan mutu dan PIC. Pengujian fungsional tidak menggantikan persetujuan kebijakan organisasi dan format laporan.

## 11. Prioritas implementasi

| Milestone | Cakupan | Keluaran |
|---|---|---|
| M1 Fondasi | Organisasi, akses, periode, master data minimum | Unit dan role terisolasi, data dapat diimpor |
| M2 Perencanaan | Usulan, kategori, target, persetujuan | Usulan prodi dan fakultas yang disahkan dan berversi |
| M3 Pelaksanaan | Realisasi, bukti, indikator, RTL | Monitoring kegiatan dan capaian yang terverifikasi |
| M4 Pelaporan | Dashboard, LPJ, Word/PDF, konsolidasi dan arsip | Dokumen final historis dan rekap fakultas |
| M5 Validasi | Seluruh kebutuhan M, UAT dua prodi, keamanan, performa, backup | MVP layak pilot setelah kriteria penerimaan disetujui |
| M6 Penguatan | Kebutuhan S | Workflow dinamis, data akademik lebih detail, perbandingan dan pengingat |
| M7 Ekspansi | Kebutuhan C dan rollout fakultas lain | Integrasi sumber resmi dan fitur tambahan berdasarkan kebijakan |

M1–M5 mencakup seluruh kebutuhan berprioritas M. Milestone adalah urutan pekerjaan, bukan estimasi durasi. Fitur S/C dapat dipindah ke milestone sebelumnya berdasarkan keputusan pemangku kepentingan.

## 12. Asumsi, risiko, dan keputusan terbuka

| ID | Hal yang perlu diputuskan/divalidasi | Usulan sementara / mitigasi |
|---|---|---|
| OD-01 | Nama resmi aplikasi | SI-PRODI (nama kerja) |
| OD-02 | Pejabat dan alur persetujuan resmi fakultas dan prodi | Prodi → fakultas; fakultas menggunakan pejabat yang ditetapkan, universitas opsional |
| OD-03 | Format resmi usulan semester dan LPJ fakultas | Template awal berdasarkan struktur LPJ Informatika; format usulan resmi dan LPJ fakultas perlu diperoleh |
| OD-04 | Daftar indikator, target dan metode agregasi resmi | Katalog dapat dikonfigurasi; validasi bersama unit mutu sebelum evaluasi resmi |
| OD-05 | Data kurikulum dan akademik Sistem Informasi | Impor dari sumber resmi; tidak menyalin pemetaan Informatika secara otomatis |
| OD-06 | Sumber data, akses data pribadi, retensi dan backup | Tetapkan pemilik data, klasifikasi, kebijakan retensi dan pemulihan universitas |
| OD-07 | Infrastruktur, akun/SSO, ukuran berkas dan ambang performa | Validasi target nonfungsional dengan lingkungan staging |
| OD-08 | Mekanisme penandatanganan dokumen | Persetujuan internal dahulu; tanda tangan basah/digital sesuai kebijakan institusi |
| OD-09 | Kebijakan program tambahan, penundaan, pembatalan, pengecualian LPJ | Baseline historis tetap, perubahan berotorisasi dan transparan |
| OD-10 | Hak akses dan pemisahan tugas pada fakultas | Review matriks peran dengan Dekan dan Kaprodi; larang akses silang tak sah |
| OD-11 | Status dan kebijakan mahasiswa untuk rekap | Gunakan definisi status resmi; data tidak tersedia tidak diasumsikan nol |
| OD-12 | Apakah universitas membutuhkan dashboard dan pengesahan pusat saat pilot | Fondasi hierarki tersedia; fungsi pusat diaktifkan bertahap sesuai mandat |

Risiko utama: kebocoran data antarunit, penghitungan ganda kegiatan/dosen/mahasiswa, perubahan data historis setelah finalisasi, ketidaklengkapan data akademik, format ekspor yang tidak konsisten, dan workflow yang tidak sesuai kewenangan nyata. Mitigasinya adalah pengujian akses lintas unit, identitas unik dan aturan agregasi, snapshot/versioning, validasi impor, uji template, serta UAT pejabat berwenang.

## 13. Persetujuan dan tahap berikutnya

| Pihak | Peran validasi | Status |
|---|---|---|
| Dekan FIKOM | Ruang lingkup fakultas, otorisasi, workflow | Belum divalidasi |
| Kaprodi Informatika | Kebutuhan operasional dan struktur LPJ Informatika | Belum divalidasi |
| Kaprodi Sistem Informasi | Kebutuhan operasional dan struktur data SI | Belum divalidasi |
| Penjaminan mutu | Indikator, evaluasi, bukti dan RTL | Belum divalidasi |
| Tim pengembang / pengelola TI | Kelayakan teknis, keamanan dan infrastruktur | Belum divalidasi |

Tahap berikutnya adalah pematangan aturan bisnis dan workflow berdasarkan keputusan terbuka, kemudian perancangan Use Case, Activity Diagram, ERD dan skema basis data, UI/UX, dan pedoman implementasi (`README.md`, `AGENTS.md`). ID FR, BR, NFR dan AC dalam dokumen ini dipertahankan untuk traceability. Perubahan setelah validasi dikelola dalam versi SRS berikutnya.
