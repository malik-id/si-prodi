# Implementation backlog — SI-PRODI

71 FR asli SRS v1.0 (60 M, 9 S, 2 C). Prioritas dan UC/UI disalin dari desain. Milestone merupakan titik penyelesaian utama, bukan waktu pertama pengerjaan; kemampuan lintas modul (misalnya approval, evidence index) dikerjakan sejak milestone awal terkait. Semua status **TODO**: belum ada kode Laravel atau bukti kelulusan. `T-<FR>` adalah ID test plan yang harus diimplementasikan; detail perilaku persis mengikuti SRS dan BR/WF. Tidak berarti sudah ada test executable. Setiap ID harus diuji pada jalur positif dan jalur invalid/denied yang relevan.

| FR | Prioritas | Milestone selesai | Use case | UI | Test ID | Status |
|---|---|---|---|---|---|---|
| FR-ORG-01 | M | M1 | UC-01 | UI-04, UI-20 | T-FR-ORG-01 | TODO |
| FR-ORG-02 | M | M1 | UC-01 | UI-04, UI-20 | T-FR-ORG-02 | TODO |
| FR-ORG-03 | M | M2 | UC-01, UC-29 | UI-04, UI-14, UI-20 | T-FR-ORG-03 | TODO |
| FR-ACC-01 | M | M1 | UC-02, UC-03 | UI-05, UI-18, UI-24 | T-FR-ACC-01 | TODO |
| FR-ACC-02 | M | M1 | UC-02, UC-03 | UI-05, UI-18, UI-24 | T-FR-ACC-02 | TODO |
| FR-ACC-03 | M | M1 | UC-02, UC-03 | UI-05, UI-18, UI-24 | T-FR-ACC-03 | TODO |
| FR-ACC-04 | M | M4 | UC-03, UC-31 | UI-05, UI-17, UI-24 | T-FR-ACC-04 | TODO |
| FR-PER-01 | M | M1 | UC-04 | UI-06 | T-FR-PER-01 | TODO |
| FR-PER-02 | M | M4 | UC-04 | UI-06 | T-FR-PER-02 | TODO |
| FR-PER-03 | S | M6 | UC-09 | UI-08 | T-FR-PER-03 | TODO |
| FR-PER-04 | M | M3 | UC-22 | UI-13 | T-FR-PER-04 | TODO |
| FR-DAT-01 | M | M1 | UC-05 | UI-07 | T-FR-DAT-01 | TODO |
| FR-DAT-02 | M | M1 | UC-05 | UI-07 | T-FR-DAT-02 | TODO |
| FR-DAT-03 | M | M1 | UC-06 | UI-07 | T-FR-DAT-03 | TODO |
| FR-DAT-04 | S | M6 | UC-06 | UI-07 | T-FR-DAT-04 | TODO |
| FR-DAT-05 | M | M1 | UC-07 | UI-07, UI-19 | T-FR-DAT-05 | TODO |
| FR-DAT-06 | M | M1 | UC-05, UC-07 | UI-07, UI-19 | T-FR-DAT-06 | TODO |
| FR-DAT-07 | S | M6 | UC-08 | UI-07, UI-19 | T-FR-DAT-07 | TODO |
| FR-DAT-08 | C | M7 | UC-08 | UI-07, UI-19 | T-FR-DAT-08 | TODO |
| FR-PLN-01 | M | M2 | UC-09 | UI-08 | T-FR-PLN-01 | TODO |
| FR-PLN-02 | M | M2 | UC-09 | UI-08 | T-FR-PLN-02 | TODO |
| FR-PLN-03 | M | M2 | UC-09 | UI-08 | T-FR-PLN-03 | TODO |
| FR-PLN-04 | M | M2 | UC-10 | UI-08, UI-22 | T-FR-PLN-04 | TODO |
| FR-PLN-05 | M | M3 | UC-09 | UI-08 | T-FR-PLN-05 | TODO |
| FR-PLN-06 | M | M2 | UC-11 | UI-08, UI-09 | T-FR-PLN-06 | TODO |
| FR-PLN-07 | M | M2 | UC-14 | UI-08, UI-21 | T-FR-PLN-07 | TODO |
| FR-PLN-08 | S | M6 | UC-09 | UI-08 | T-FR-PLN-08 | TODO |
| FR-APR-01 | M | M4 | UC-11, UC-25 | UI-08, UI-09, UI-14, UI-23 | T-FR-APR-01 | TODO |
| FR-APR-02 | M | M4 | UC-12 | UI-09 | T-FR-APR-02 | TODO |
| FR-APR-03 | M | M4 | UC-11, UC-12, UC-13, UC-25, UC-31 | UI-08, UI-09, UI-14, UI-17, UI-23, UI-24 | T-FR-APR-03 | TODO |
| FR-APR-04 | M | M4 | UC-11, UC-12, UC-13, UC-25 | UI-08, UI-09, UI-14, UI-23 | T-FR-APR-04 | TODO |
| FR-APR-05 | M | M4 | UC-13, UC-14, UC-28 | UI-08, UI-09, UI-14, UI-21 | T-FR-APR-05 | TODO |
| FR-APR-06 | S | M6 | UC-12 | UI-09 | T-FR-APR-06 | TODO |
| FR-APR-07 | M | M4 | UC-11, UC-12, UC-25, UC-30 | UI-08, UI-09, UI-14, UI-17, UI-23 | T-FR-APR-07 | TODO |
| FR-APR-08 | M | M4 | UC-12, UC-14, UC-25, UC-28 | UI-08, UI-09, UI-14, UI-21, UI-23 | T-FR-APR-08 | TODO |
| FR-EXE-01 | M | M3 | UC-15 | UI-10 | T-FR-EXE-01 | TODO |
| FR-EXE-02 | M | M3 | UC-15 | UI-10 | T-FR-EXE-02 | TODO |
| FR-EXE-03 | M | M3 | UC-15 | UI-10 | T-FR-EXE-03 | TODO |
| FR-EXE-04 | M | M3 | UC-15 | UI-10 | T-FR-EXE-04 | TODO |
| FR-EXE-05 | M | M3 | UC-10, UC-16 | UI-08, UI-10, UI-22 | T-FR-EXE-05 | TODO |
| FR-EVD-01 | M | M3 | UC-17 | UI-11 | T-FR-EVD-01 | TODO |
| FR-EVD-02 | M | M3 | UC-18 | UI-11, UI-12 | T-FR-EVD-02 | TODO |
| FR-EVD-03 | M | M3 | UC-17, UC-27 | UI-11, UI-16, UI-23 | T-FR-EVD-03 | TODO |
| FR-EVD-04 | M | M4 | UC-17 | UI-11 | T-FR-EVD-04 | TODO |
| FR-KPI-01 | M | M3 | UC-19 | UI-12, UI-20 | T-FR-KPI-01 | TODO |
| FR-KPI-02 | M | M3 | UC-19 | UI-12, UI-20 | T-FR-KPI-02 | TODO |
| FR-KPI-03 | M | M3 | UC-20 | UI-12 | T-FR-KPI-03 | TODO |
| FR-KPI-04 | M | M3 | UC-20 | UI-12 | T-FR-KPI-04 | TODO |
| FR-KPI-05 | M | M3 | UC-19, UC-20 | UI-12, UI-20 | T-FR-KPI-05 | TODO |
| FR-KPI-06 | M | M3 | UC-18 | UI-11, UI-12 | T-FR-KPI-06 | TODO |
| FR-KPI-07 | M | M4 | UC-20, UC-23, UC-26 | UI-01, UI-02, UI-03, UI-12, UI-15 | T-FR-KPI-07 | TODO |
| FR-KPI-08 | M | M4 | UC-19, UC-24 | UI-12, UI-14, UI-20 | T-FR-KPI-08 | TODO |
| FR-EVL-01 | M | M3 | UC-21 | UI-13 | T-FR-EVL-01 | TODO |
| FR-EVL-02 | M | M3 | UC-22 | UI-13 | T-FR-EVL-02 | TODO |
| FR-EVL-03 | M | M3 | UC-22 | UI-13 | T-FR-EVL-03 | TODO |
| FR-EVL-04 | S | M6 | UC-21 | UI-13 | T-FR-EVL-04 | TODO |
| FR-DSH-01 | M | M4 | UC-23 | UI-01, UI-02, UI-03 | T-FR-DSH-01 | TODO |
| FR-DSH-02 | M | M4 | UC-23 | UI-01, UI-02, UI-03 | T-FR-DSH-02 | TODO |
| FR-DSH-03 | M | M4 | UC-23 | UI-01, UI-02, UI-03 | T-FR-DSH-03 | TODO |
| FR-DSH-04 | S | M6 | UC-23 | UI-01, UI-02, UI-03 | T-FR-DSH-04 | TODO |
| FR-RPT-01 | M | M4 | UC-11, UC-24 | UI-08, UI-09, UI-14 | T-FR-RPT-01 | TODO |
| FR-RPT-02 | M | M4 | UC-24 | UI-14 | T-FR-RPT-02 | TODO |
| FR-RPT-03 | M | M4 | UC-25, UC-27 | UI-09, UI-14, UI-16, UI-23 | T-FR-RPT-03 | TODO |
| FR-RPT-04 | M | M4 | UC-12, UC-24, UC-25, UC-26 | UI-09, UI-14, UI-15, UI-23 | T-FR-RPT-04 | TODO |
| FR-RPT-05 | M | M4 | UC-12, UC-25, UC-26, UC-27, UC-28 | UI-09, UI-14, UI-15, UI-16, UI-21, UI-23 | T-FR-RPT-05 | TODO |
| FR-RPT-06 | M | M4 | UC-26 | UI-15 | T-FR-RPT-06 | TODO |
| FR-RPT-07 | M | M4 | UC-27, UC-28, UC-31 | UI-14, UI-16, UI-17, UI-21, UI-23, UI-24 | T-FR-RPT-07 | TODO |
| FR-RPT-08 | S | M6 | UC-29 | UI-14, UI-20 | T-FR-RPT-08 | TODO |
| FR-RPT-09 | C | M7 | UC-29 | UI-14, UI-20 | T-FR-RPT-09 | TODO |
| FR-NOT-01 | M | M4 | UC-30 | UI-17 | T-FR-NOT-01 | TODO |
| FR-NOT-02 | S | M6 | UC-30 | UI-17 | T-FR-NOT-02 | TODO |

## Ringkasan titik penyelesaian

| Milestone | Jumlah FR |
|---|---:|
| M1 | 11 |
| M2 | 7 |
| M3 | 19 |
| M4 | 23 |
| M6 | 9 |
| M7 | 2 |

M0 menyiapkan framework/CI, M5 memvalidasi semua M; tidak menambah FR baru.

## Target pengujian per FR

Persyaratan berikut disalin utuh dari SRS. Untuk setiap test, periksa hasil yang dinyatakan dan kasus penolakan yang relevan (data invalid, unauthorized unit, state/period lock, duplicate, missing source atau concurrency). Referensikan AC/DB/WF-TEST pada TEST_PLAN jika sesuai; pilih fixture dan assertion nyata sebelum eksekusi.

| Test ID | Perilaku wajib diuji |
|---|---|
| T-FR-ORG-01 | Admin dapat menambah, mengubah, menonaktifkan fakultas dan prodi serta menetapkan induk unit tanpa hardcoding. |
| T-FR-ORG-02 | Sistem menyimpan identitas unit, logo, VMTS, pejabat, dan masa berlaku penugasan; histori tetap dapat dibaca. |
| T-FR-ORG-03 | Sistem menyediakan kategori kegiatan dan konfigurasi template pada tingkat universitas, fakultas, dan prodi dengan aturan pewarisan/override yang jelas. |
| T-FR-ACC-01 | Pengguna dapat login, logout, dan memulihkan akses secara aman; akun dapat dinonaktifkan. |
| T-FR-ACC-02 | Admin mengatur peran, izin aksi dan penugasan unit; pengguna multiunit dapat memilih konteks kerja. |
| T-FR-ACC-03 | Backend memvalidasi akses setiap permintaan, termasuk API, pencarian, ekspor, berkas, dan pekerjaan latar belakang. |
| T-FR-ACC-04 | Sistem mencatat pengubahan hak, aktivasi/nonaktivasi akun, dan keputusan workflow. |
| T-FR-PER-01 | Admin membuat periode unik berdasarkan tahun akademik dan semester, dengan tanggal mulai/akhir, tenggat usulan, dan tenggat LPJ. |
| T-FR-PER-02 | Sistem mendukung periode paralel serta status draft, terbuka dan ditutup; perubahan data pada periode tertutup dibatasi. |
| T-FR-PER-03 | Pengguna berwenang dapat menyalin rencana periode sebelumnya sebagai draft baru tanpa menyalin status persetujuan, hasil aktual, atau bukti. |
| T-FR-PER-04 | RTL yang belum selesai dapat dibawa ke periode berikutnya dengan referensi ke sumber asli. |
| T-FR-DAT-01 | Pengguna berwenang mengelola data mahasiswa (identitas minimum, prodi, angkatan, jalur masuk, kurikulum) dan status per semester. |
| T-FR-DAT-02 | Pengguna berwenang mengelola data dosen, homebase, penugasan lintas unit, pendidikan dan jabatan yang relevan untuk laporan. |
| T-FR-DAT-03 | Sistem mendukung beberapa kurikulum dalam satu prodi, pemetaan angkatan, mata kuliah, semester, dan SKS tanpa mengasumsikan kurikulum sama antarprodi. |
| T-FR-DAT-04 | Sistem mencatat penawaran mata kuliah per periode dan status ketersediaan/validasi RPS. |
| T-FR-DAT-05 | Sistem menyediakan impor CSV/XLSX dengan preview, validasi tipe data, pemeriksaan duplikasi, pesan kesalahan per baris dan ringkasan hasil. |
| T-FR-DAT-06 | Sistem menghasilkan rekap mahasiswa per angkatan, status, dan jalur masuk, dosen, dan kondisi akademik pada batas waktu laporan. |
| T-FR-DAT-07 | Sistem mencatat data atau rekap tugas akhir, penelitian, publikasi, pengabdian, prestasi mahasiswa, kemitraan, serta fasilitas beserta sumber dan periode. |
| T-FR-DAT-08 | Data akademik dapat disinkronkan dengan sumber resmi melalui API/adaptor dengan log impor dan rekonsiliasi. |
| T-FR-PLN-01 | Sistem menyediakan satu usulan utama per unit dan periode, dengan versi revisi yang dapat ditelusuri. |
| T-FR-PLN-02 | Pengguna membuat, mengubah, menghapus draft program kerja menurut bidang, prioritas, tujuan, jadwal, PIC, luaran dan dukungan yang diperlukan. |
| T-FR-PLN-03 | Program kerja dapat memiliki beberapa target, indikator, dan jadwal; sistem memvalidasi kelengkapan dan kesesuaian periode. |
| T-FR-PLN-04 | Fakultas dapat membuat kegiatan sendiri dan kegiatan bersama dengan beberapa prodi tanpa menggandakan ID kegiatan. |
| T-FR-PLN-05 | Pengguna dapat mengaitkan program kerja dengan RTL periode sebelumnya dan melihat riwayatnya. |
| T-FR-PLN-06 | Sistem menyediakan pratinjau dokumen usulan dan daftar kegiatan sebelum pengajuan. |
| T-FR-PLN-07 | Kegiatan tambahan/perubahan rencana setelah pengesahan diajukan sebagai perubahan tercatat, bukan mengubah baseline diam-diam. |
| T-FR-PLN-08 | Sistem mendukung pemetaan program ke sasaran strategis/renstra dan standar mutu yang berlaku. |
| T-FR-APR-01 | Kaprodi atau pejabat berwenang mengajukan usulan/LPJ yang telah memenuhi validasi wajib. |
| T-FR-APR-02 | Reviewer pada cakupan unit yang sah dapat membaca dokumen, memberi catatan, meminta revisi atau membuat keputusan sesuai kewenangannya. |
| T-FR-APR-03 | Sistem mencatat status, versi, identitas aktor, catatan, serta waktu setiap transisi dan keputusan. |
| T-FR-APR-04 | Dokumen yang diajukan dibekukan untuk pengeditan hingga dikembalikan; dokumen disetujui dikunci sebagai versi final/baseline. |
| T-FR-APR-05 | Revisi pascapersetujuan menghasilkan versi baru dan melalui mekanisme otorisasi; versi lama tetap dapat ditelusuri. |
| T-FR-APR-06 | Sistem mendukung workflow fakultas/prodi yang dapat dikonfigurasi, termasuk tahap review mutu bila dibutuhkan. |
| T-FR-APR-07 | Sistem menampilkan daftar pengajuan yang menunggu tindakan dan notifikasi internal bagi aktor terkait. |
| T-FR-APR-08 | Sistem mencegah keputusan ganda dan transisi tidak sah, termasuk perubahan oleh pengguna yang kehilangan kewenangan. |
| T-FR-EXE-01 | PIC dan pengguna berwenang mencatat tanggal, aktivitas aktual, progress, luaran, hasil, kendala dan catatan tindak lanjut. |
| T-FR-EXE-02 | Sistem menyediakan status belum terlaksana, dalam proses, selesai, ditunda dan dibatalkan, terpisah dari status dokumen. |
| T-FR-EXE-03 | Sistem mendukung beberapa catatan realisasi untuk satu program kerja dan menampilkan riwayatnya. |
| T-FR-EXE-04 | Sistem memvalidasi progress 0–100%; status selesai mensyaratkan progress 100%, deskripsi hasil dan bukti atau alasan pengecualian yang disetujui. |
| T-FR-EXE-05 | Kegiatan bersama memiliki pemilik tunggal dan kontribusi per unit peserta yang dapat dicatat tanpa menduplikasi realisasi utama. |
| T-FR-EVD-01 | Pengguna mengunggah bukti berkas atau mencatat tautan, jenis, judul, tanggal, sumber, dan relasi ke kegiatan atau indikator. |
| T-FR-EVD-02 | Reviewer dapat menandai bukti belum diperiksa, terverifikasi, atau perlu perbaikan dengan catatan. |
| T-FR-EVD-03 | Unduhan dan pratinjau bukti diperiksa hak aksesnya; bukti dokumen final tidak boleh diganti atau dihapus secara langsung. |
| T-FR-EVD-04 | Sistem menghasilkan indeks bukti yang konsisten dengan kode lampiran pada laporan. |
| T-FR-KPI-01 | Sistem menyediakan katalog indikator dengan definisi, unit, sumber data, tipe pengukuran, arah keberhasilan dan metode agregasi. |
| T-FR-KPI-02 | Indikator dapat ditetapkan pada unit/periode dengan target bila relevan; perubahan target yang disahkan memerlukan versi dan alasan. |
| T-FR-KPI-03 | Pengguna dapat mencatat nilai aktual, pembilang/penyebut bila relevan, sumber, bukti, dan catatan; nilai aktual nol dibedakan dari data kosong. |
| T-FR-KPI-04 | Sistem menghitung ketercapaian numerik sesuai definisi indikator dan menandai indikator tanpa data/target sebagai tidak dapat dievaluasi, bukan nol. |
| T-FR-KPI-05 | Sistem mendukung indikator kuantitatif dan kualitatif; indikator kualitatif dinilai berdasarkan rubrik atau status yang ditetapkan. |
| T-FR-KPI-06 | Reviewer dapat memverifikasi hasil indikator; hasil yang belum terverifikasi diberi label pada dashboard dan draft. |
| T-FR-KPI-07 | Rekap fakultas menggunakan agregasi yang ditetapkan per indikator (jumlah unik, rasio, rerata berbobot, atau nilai manual terverifikasi), bukan rata-rata otomatis semua persentase prodi. |
| T-FR-KPI-08 | Sistem menyediakan konfigurasi tampilan target pada laporan; default LPJ prodi menyembunyikan kolom target tanpa menghapus target tersimpan. |
| T-FR-EVL-01 | Pengguna mencatat capaian, gap, kendala, penyebab, rekomendasi dan prioritas evaluasi. |
| T-FR-EVL-02 | Pengguna membuat RTL terkait program/indikator, dengan penanggung jawab, tenggat, status, dan bukti penyelesaian. |
| T-FR-EVL-03 | Sistem melacak RTL lintas periode dan menandai keterlambatan berdasarkan tenggat. |
| T-FR-EVL-04 | Sistem menyediakan pemetaan indikator dan bukti ke standar mutu/akreditasi yang dapat dikonfigurasi. |
| T-FR-DSH-01 | Dashboard prodi menyajikan jumlah program, status realisasi, keterlaksanaan, indikator terverifikasi, dokumen dan RTL sesuai periode. |
| T-FR-DSH-02 | Dashboard fakultas menyajikan program fakultas dan prodi secara terpisah dan konsolidasi unik, status pengajuan, serta capaian. |
| T-FR-DSH-03 | Pengguna dapat memfilter berdasarkan periode, unit, bidang dan status serta membuka rincian yang menjadi dasar angka. |
| T-FR-DSH-04 | Dashboard menampilkan perbandingan antarperiode dan pemantauan tingkat universitas sesuai kewenangan. |
| T-FR-RPT-01 | Sistem menghasilkan draft usulan dan LPJ prodi/fakultas dari data yang terstruktur dan narasi yang dapat diedit sebelum finalisasi. |
| T-FR-RPT-02 | LPJ memuat identitas, profil semester, realisasi, capaian indikator, evaluasi, RTL, penutup dan indeks bukti sesuai template. |
| T-FR-RPT-03 | Sistem menyediakan ekspor Word (.docx) dan PDF dengan cover, pengesahan, penomoran, tabel, dan daftar isi yang dapat diperbarui di Word; PDF final memiliki nomor halaman yang sesuai. |
| T-FR-RPT-04 | Sistem memvalidasi konsistensi total, data kosong, verifikasi, dan kelengkapan sebelum finalisasi; pengecualian harus tercatat dan disetujui. |
| T-FR-RPT-05 | Saat finalisasi, sistem menyimpan snapshot, versi template, waktu batas data, dan berkas hasil ekspor. Ekspor ulang versi historis memakai artefak atau snapshot yang sama. |
| T-FR-RPT-06 | LPJ fakultas mengonsolidasikan data prodi yang disahkan, kegiatan fakultas sendiri, dan program bersama tanpa hitung ganda; kelengkapan per prodi terlihat. |
| T-FR-RPT-07 | Pengguna berwenang mencari, membaca dan mengunduh arsip berdasarkan unit, semester, tipe dokumen dan versi. |
| T-FR-RPT-08 | Sistem mendukung templat tambahan per fakultas/prodi dengan pratinjau serta versi perubahan. |
| T-FR-RPT-09 | Sistem dapat membantu menyusun draft narasi berbasis data menggunakan AI, dengan review manusia dan tanpa mengarang capaian. |
| T-FR-NOT-01 | Sistem menyediakan notifikasi internal untuk pengajuan, permintaan revisi, keputusan, dan tenggat. |
| T-FR-NOT-02 | Sistem dapat mengirim pengingat melalui email sesuai pengaturan pengguna. |

## Aturan perubahan status

TODO → IN PROGRESS → REVIEW → DONE, atau BLOCKED dengan alasan. Status DONE hanya jika semua scope FR selesai, test terkait lulus, review selesai, dokumentasi diperbarui, dan keputusan institusi yang dibutuhkan telah disahkan. Catat commit/test run dan tautan PR sebagai evidence.
