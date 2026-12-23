# Workflow Specification — SI-PRODI

| Atribut | Nilai |
|---|---|
| Institusi | Universitas Mega Buana Palopo |
| Pilot | Fakultas Ilmu Komputer: S1 Informatika dan S1 Sistem Informasi |
| Versi | 1.0 — Draft untuk validasi |
| Tanggal | 23 Desember 2026 |
| Referensi | SRS SI-PRODI v1.0, `BUSINESS_RULES.md` |

Dokumen ini merupakan spesifikasi proses dan transisi status untuk desain Use Case, Activity Diagram, ERD, dan implementasi. Diagram Mermaid dapat dirender oleh GitHub/editor yang mendukung Mermaid. Kode WF/TR merupakan ID baru untuk tahap 2; tidak mengubah ID FR/BR/AC pada SRS. Semua alur tunduk pada otorisasi unit, izin aksi, status periode, versi, dan mandat. Pembagian pejabat persetujuan fakultas serta penjaminan mutu harus disahkan oleh institusi. Istilah persetujuan internal tidak berarti tanda tangan elektronik tersertifikasi.

## 1. Siklus bisnis (WF-00)

```mermaid
flowchart TD
  A[Siapkan organisasi, pengguna, periode, data] --> B[Susun usulan unit]
  B --> C[Ajukan dan review]
  C --> D{Keputusan}
  D -->|Revisi| B
  D -->|Tolak| X[Arsip penolakan]
  D -->|Setuju| E[Baseline awal disahkan]
  E --> F[Pelaksanaan dan monitoring]
  F --> G[Bukti, indikator, evaluasi dan RTL]
  G --> H[Draft LPJ unit]
  H --> I[Ajukan snapshot dan review]
  I --> J{Keputusan}
  J -->|Revisi| H
  J -->|Tolak| Y[Arsip penolakan LPJ]
  J -->|Setuju| K[Finalisasi artefak dan arsip]
  K --> L[Konsolidasi LPJ fakultas dari LPJ prodi final]
  K --> M[Monitor RTL]
  M --> N[Perencanaan semester berikutnya]
```

Prodi dan fakultas dapat menjalankan siklus secara paralel; fakultas memiliki program kerja sendiri dan konsolidasi laporan prodi. Tidak perlu menunggu penutupan satu semester untuk membuka semester lainnya. Penutupan periode tidak membatalkan atau mengubah dokumen yang telah final.

## 2. Daftar workflow

| ID | Nama | Aktor utama | Hasil | Trace |
|---|---|---|---|---|
| WF-01 | Persiapan dan penutupan periode | Super Admin, admin unit | Periode aktif, data siap, penutupan berotorisasi | FR-PER-01/02, BR-04/05 |
| WF-02 | Usulan program kerja | Kaprodi, Admin Prodi, Dekan, Admin Fakultas | Baseline awal / rencana pengganti sah | FR-PLN, FR-APR, BR-08/09/10 |
| WF-03 | Addendum dan revisi pascapengesahan | Pejabat unit, approver | Perubahan rencana terdokumentasi | FR-PLN-07, FR-APR-05, BR-11/12/16/17 |
| WF-04 | Realisasi dan kegiatan bersama | PIC, Kaprodi, admin | Riwayat aktual, kontribusi unit | FR-EXE, BR-11/12/13/14 |
| WF-05 | Bukti dan verifikasi KPI | PIC, admin, Kaprodi, Mutu | Hasil terverifikasi | FR-EVD, FR-KPI, BR-18–24 |
| WF-06 | Evaluasi dan RTL | Kaprodi, admin, Mutu, PIC | Temuan, RTL dan carry-over | FR-EVL, FR-PER-04, BR-27 |
| WF-07 | Pengajuan dan pengesahan LPJ prodi | Kaprodi, Dekan, Mutu | LPJ final berversi | FR-RPT-01–05/07, FR-APR, BR-10/26 |
| WF-08 | Konsolidasi LPJ fakultas | Admin Fakultas, Dekan, approver sah | LPJ fakultas dengan referensi sumber final | FR-RPT-06, BR-14/21/25/26 |
| WF-09 | Revisi LPJ final dan ekspor arsip | Pejabat berwenang, approver | Versi pengganti tanpa perubahan arsip lama | FR-APR-05, FR-RPT-05/07, BR-16/26 |

## 3. Model status dokumen dan aturan lintas workflow

### 3.1 State machine versi usulan dan LPJ

Status merupakan status versi dokumen, bukan status kegiatan. `DRAFT` adalah satu-satunya status dengan isi yang boleh diedit. `REVISION_REQUIRED` membekukan versi yang sudah diajukan; perbaikan melalui salinan kerja baru. Dokumen utama menyimpan tautan ke versi final aktif dan versi kerja jika ada.

```mermaid
stateDiagram-v2
  [*] --> DRAFT
  DRAFT --> SUBMITTED: Ajukan
  SUBMITTED --> IN_REVIEW: Mulai review
  SUBMITTED --> REVISION_REQUIRED: Minta revisi
  IN_REVIEW --> REVISION_REQUIRED: Minta revisi
  IN_REVIEW --> IN_REVIEW: Setujui tahap nonfinal
  IN_REVIEW --> REJECTED: Tolak
  IN_REVIEW --> APPROVED: Pengesahan tahap akhir
  APPROVED --> SUPERSEDED: Versi pengganti disahkan
  note right of REVISION_REQUIRED
    Buat DRAFT baru dengan referensi versi lama.
    Versi lama tetap dalam riwayat.
  end note
  note right of APPROVED
    Ajukan revisi melalui DRAFT baru.
    Versi final lama tetap aktif sampai pengganti sah.
  end note
```

| Kode | Status UI | Edit isi versi? | Keterangan |
|---|---|---|---|
| DRAFT | Draft | Ya, oleh penyusun berwenang | Versi kerja |
| SUBMITTED | Diajukan | Tidak | Menunggu reviewer |
| IN_REVIEW | Dalam review | Tidak | Tahap aktif dan reviewer/approver tercatat |
| REVISION_REQUIRED | Perlu revisi | Tidak | Alasan dan temuan wajib, buat draft baru |
| APPROVED | Disetujui | Tidak | Versi final aktif jika belum digantikan |
| REJECTED | Ditolak | Tidak | Alasan wajib; versi tidak pernah menjadi baseline |
| SUPERSEDED | Digantikan versi baru | Tidak | Versi final lama dapat diunduh sesuai izin |

### 3.2 Matriks transisi dokumen (TR-DOC)

| ID | Dari | Aksi | Ke | Aktor / guard | Efek |
|---|---|---|---|---|---|
| TR-DOC-01 | Belum ada dokumen | Buat draft | DRAFT | Penyusun berizin, unit/periode sah | Buat dokumen utama unik + versi kerja |
| TR-DOC-02 | DRAFT | Ajukan | SUBMITTED | Pejabat pengaju sah, validasi lengkap, periode terbuka, approver tersedia | Bekukan isi dan sumber; catat versi/tahap; notifikasi reviewer |
| TR-DOC-03 | SUBMITTED | Mulai review | IN_REVIEW | Reviewer tahap aktif | Simpan review_started_at dan mandat |
| TR-DOC-04 | SUBMITTED / IN_REVIEW | Minta revisi | REVISION_REQUIRED | Reviewer berwenang, catatan wajib | Kembalikan ruang koreksi yang relevan; notifikasi penyusun |
| TR-DOC-05 | REVISION_REQUIRED | Buat draft revisi | DRAFT baru | Penyusun berizin, tidak ada draft aktif lain | Copy-on-write, versi asal tidak diubah |
| TR-DOC-06 | IN_REVIEW | Setujui tahap | IN_REVIEW | Approver sah tahap nonakhir, seluruh guard lulus | Tahap selesai; lanjutkan ke tahap berikutnya |
| TR-DOC-07 | IN_REVIEW | Setujui tahap akhir | APPROVED | Approver akhir sah, pemisahan tugas bila diwajibkan, validasi final dan artefak siap | Aktifkan versi final; jika usulan pertama, tetapkan baseline awal |
| TR-DOC-08 | IN_REVIEW | Tolak | REJECTED | Approver aktif, alasan wajib | Arsip keputusan; bukan dokumen sah |
| TR-DOC-09 | APPROVED | Otorisasi revisi | APPROVED + DRAFT baru | Pejabat berizin, alasan dan otorisasi, periode terbuka/reopen | Salinan revisi; final lama tetap aktif |
| TR-DOC-10 | APPROVED lama | Pengganti disahkan | SUPERSEDED | Sistem, atomik bersama TR-DOC-07 versi baru | Pindahkan pointer final aktif; jaga baseline awal dan arsip lama |

Keputusan ganda, self-approval yang dilarang, role kedaluwarsa, stage mismatch, dan versi usang ditolak. Tidak tersedia aksi ubah status manual. Pengajuan baru setelah penolakan hanya melalui kebijakan pembukaan ulang/permintaan baru yang disahkan; tidak menghidupkan versi ditolak. Pembatalan pengajuan sepihak tidak termasuk MVP; gunakan permintaan revisi sesuai otorisasi.

### 3.3 Pengelolaan finalisasi dan kegagalan teknis

- Gunakan version token/lock dan unique constraint untuk satu final aktif per dokumen. Pengecekan mandat dilakukan saat keputusan, bukan hanya ketika menu ditampilkan.
- Persetujuan tahap akhir memvalidasi snapshot yang diajukan, bukan data live. Siapkan artefak Word/PDF dengan snapshot itu. Jika ekspor panjang, gunakan job idempotent dengan status teknis `PENDING`, `RUNNING`, `FAILED`, `READY` terpisah dari status bisnis.
- Publikasi final efektif saat seluruh guard lulus dan artefak tervalidasi siap. Jika job gagal, dokumen tetap dalam review/terkunci, keputusan yang tertunda tercatat sebagai event, dan retry tidak menghasilkan final ganda. Cek ulang kewenangan, versi, dan status pada commit final; jangan membuat final jika akses dicabut.
- Perubahan status dan pointer final dilaksanakan dalam satu transaksi DB. File di staging privat sampai commit berhasil; artefak orphan dibersihkan dengan kebijakan retensi. Simpan hash, template_version, snapshot_id, cut-off dan referensi sumber.
- Notifikasi setelah commit; kegagalan notifikasi tidak membatalkan keputusan sah. Gunakan idempotency key per event/penerima.

## 4. WF-01 — Periode dan persiapan data

**Pemicu:** pembukaan semester baru. **Prasyarat:** organisasi, role dan unit aktif sudah disiapkan. **Aktor:** Super Admin/pejabat berwenang, Admin Fakultas/Prodi.

```mermaid
flowchart TD
  A[Buat periode DRAFT] --> B[Isi tanggal dan tenggat]
  B --> C{Valid dan unik?}
  C -->|Tidak| B
  C -->|Ya| D[Buka periode OPEN]
  D --> E[Siapkan profil, mahasiswa, dosen, kurikulum]
  E --> F[Validasi impor dan rekap cut-off]
  F --> G[Susun usulan unit]
  D --> H[Ajukan penutupan periode]
  H --> I{Dokumen dan pengecualian lengkap?}
  I -->|Tidak| J[Perbaiki atau minta pengecualian]
  J --> H
  I -->|Ya| K[CLOSED]
  K --> L{Permintaan buka kembali sah?}
  L -->|Ya| D
```

| Dari | Aksi | Ke | Guard / efek |
|---|---|---|---|
| Tidak ada | Buat | DRAFT | Tahun akademik dan semester unik |
| DRAFT | Buka | OPEN | Tanggal, tenggat dan mandat valid |
| OPEN | Tutup | CLOSED | Review kelengkapan; pengecualian tercatat jika diizinkan |
| CLOSED | Buka kembali | OPEN | Izin `period.reopen`, alasan, cakupan dan audit; final tetap terkunci |

Data akademik menggunakan preview impor, validasi per baris, sumber, catatan batch dan hasil. Data historis berasal dari status semester atau snapshot. Tidak perlu memindahkan seluruh database dari semester lama; master data dapat digunakan ulang sementara hasil aktual dan dokumen baru tetap per periode. Pengaturan tenggat menggunakan WITA; lewat tenggat tidak otomatis membuka akses; keterlambatan diberi tanda dan diproses menurut kebijakan.

## 5. WF-02 — Usulan program kerja

### 5.1 Usulan prodi

| Langkah | Aktor | Proses | Keluaran |
|---|---|---|---|
| 1 | Admin Prodi/Kaprodi | Pilih periode dan unit; buat usulan utama | Draft unik |
| 2 | Admin Prodi/Kaprodi/PIC ditugaskan | Isi kegiatan, kategori, target, PIC, jadwal, luaran, dukungan dan hubungan RTL | Rincian usulan |
| 3 | Kaprodi | Validasi isi dan pratinjau dokumen | Daftar validasi |
| 4 | Kaprodi | Ajukan dokumen lengkap | Versi SUBMITTED, isi terkunci |
| 5 | Reviewer fakultas / Mutu bila ditetapkan | Review administrasi, kelayakan dan indikator; catat temuan | IN_REVIEW |
| 6 | Dekan atau pejabat delegasi aktif | Setuju, minta revisi, atau tolak | Keputusan tercatat |
| 7 | Penyusun | Jika revisi, buat versi kerja baru dan ajukan ulang | Riwayat versi utuh |
| 8 | Sistem | Jika disahkan, simpan baseline awal, versi rencana aktif, artefak dan notifikasi | APPROVED |

```mermaid
flowchart TD
  A[Admin/Kaprodi susun draft] --> B{Validasi wajib lulus?}
  B -->|Tidak| A
  B -->|Ya| C[Kaprodi ajukan]
  C --> D[Reviewer fakultas]
  D --> E{Keputusan approver}
  E -->|Revisi| F[Salinan kerja versi baru]
  F --> A
  E -->|Tolak| G[Arsip keputusan]
  E -->|Setuju| H[Finalisasi baseline dan rencana aktif]
```

### 5.2 Usulan fakultas

Admin Fakultas menyiapkan program kerja fakultas sendiri dan kegiatan bersama. Dekan mengoordinasikan pengajuan/keputusan sesuai mandat. Usulan awal untuk pilot: fakultas menetapkan pejabat pemohon, reviewer dan approver terpisah jika diwajibkan. Jika Dekan mengajukan pada alur dengan pemisahan tugas, harus ada approver lain yang berwenang. Jika universitas mensyaratkan persetujuan pimpinan universitas, aktifkan tahap tersebut; bila tidak, finalisasi fakultas diberi label pengesahan internal fakultas sesuai mandat. Jangan otomatis memberikan hak pengesahan universitas. Blokir pengajuan jika pejabat tahap wajib belum dikonfigurasi.

### 5.3 Validasi pengajuan

- Dokumen pada unit dan periode yang sah, versi kerja aktif, pejabat pengaju berwenang.
- Semua kegiatan memiliki bidang, nama, tujuan, jadwal, PIC, prioritas, target/luaran dan kebutuhan dukungan bila relevan; lintas semester ditandai dan jadwal tahap periode disepakati.
- PIC aktif dan peserta kegiatan bersama valid; tidak ada ID kegiatan duplikat.
- Pratinjau dan ringkasan usulan memakai data versi yang sama; konfigurasi template tersedia.
- Jika tidak ada program kerja, pengajuan harus menyatakan nihil secara eksplisit dan mengikuti kebijakan pengecualian, bukan akibat draft kosong tanpa pemeriksaan.

## 6. WF-03 — Addendum dan revisi rencana disahkan

Pemicu: kegiatan tambahan, perubahan jadwal/PIC/target, atau perubahan signifikan setelah rencana disahkan. Program yang dibatalkan tetap tercatat dalam baseline. Perubahan resmi yang memengaruhi rencana harus melalui otorisasi, tidak mengedit versi final.

```mermaid
flowchart TD
  A[Rencana final aktif] --> B[Ajukan permintaan perubahan dan alasan]
  B --> C{Otorisasi revisi?}
  C -->|Tidak| D[Rencana aktif tetap]
  C -->|Ya| E[Buat draft addendum atau versi pengganti]
  E --> F[Review dan persetujuan]
  F -->|Revisi| E
  F -->|Tolak| D
  F -->|Setuju| G[Aktifkan versi baru secara atomik]
  G --> H[Baseline awal tetap untuk TKP]
  G --> I[Rekap program tambahan dan rencana terkini]
```

Pertahankan ID kegiatan yang sama untuk perubahan atas kegiatan yang sama; program tambahan mendapat ID baru. Perubahan data aktual mengikuti WF-04, bukan mengubah target tanpa persetujuan. Catatan darurat boleh dibuat sebagai draft nonresmi dan tidak masuk capaian resmi sampai otorisasi. Versi yang disetujui menggantikan rencana aktif, bukan baseline awal yang dipakai menghitung TKP. Riwayat PIC dan target sebelum perubahan tetap dapat dilihat.

## 7. WF-04 — Realisasi program kerja dan lintas prodi

**Prasyarat:** program pada rencana yang sah, atau draft nonresmi untuk kegiatan tambahan yang belum disahkan. **Aktor:** PIC, admin, Kaprodi/pejabat unit. **Hasil:** catatan aktual dan bukti yang dapat diverifikasi.

```mermaid
stateDiagram-v2
  [*] --> NOT_STARTED
  NOT_STARTED --> IN_PROGRESS: Mulai
  NOT_STARTED --> POSTPONED: Tunda
  NOT_STARTED --> CANCELLED: Batal berotorisasi
  IN_PROGRESS --> COMPLETED: Hasil dan bukti lengkap
  IN_PROGRESS --> POSTPONED: Tunda
  IN_PROGRESS --> CANCELLED: Batal berotorisasi
  POSTPONED --> IN_PROGRESS: Lanjutkan
  POSTPONED --> CANCELLED: Batal berotorisasi
  COMPLETED --> IN_PROGRESS: Koreksi berotorisasi
  CANCELLED --> NOT_STARTED: Aktifkan ulang berotorisasi
```

| ID | Dari | Ke | Syarat / pelaksana |
|---|---|---|---|
| TR-EXE-01 | NOT_STARTED | IN_PROGRESS | PIC berwenang, tanggal dan catatan aktual |
| TR-EXE-02 | IN_PROGRESS | COMPLETED | Progress 100%, deskripsi hasil, bukti atau pengecualian sah |
| TR-EXE-03 | NOT_STARTED / IN_PROGRESS | POSTPONED | Alasan, jadwal tindak lanjut; izin penundaan |
| TR-EXE-04 | NOT_STARTED / IN_PROGRESS / POSTPONED | CANCELLED | Alasan dan otorisasi pejabat unit |
| TR-EXE-05 | POSTPONED | IN_PROGRESS | Jadwal baru, catatan mulai/lanjut |
| TR-EXE-06 | COMPLETED | IN_PROGRESS | Koreksi sah, alasan, versi baru aktual, verifikasi ulang bila sebelumnya terverifikasi |
| TR-EXE-07 | CANCELLED | NOT_STARTED | Otorisasi pengaktifan kembali, riwayat dipertahankan, tanpa menghapus catatan aktual lama |

Status `NOT_STARTED` memiliki progress 0%; `IN_PROGRESS` dapat bernilai 0–99% atau 100% jika menunggu validasi hasil, dengan label belum selesai; `COMPLETED` wajib 100%. `POSTPONED` dan `CANCELLED` menyimpan progress aktual terakhir, bukan otomatis nol. Status kegiatan terpisah dari verifikasi bukti/indikator. Semua koreksi dibatasi pembekuan LPJ. Aktivitas satu hari dapat melalui mulai dan selesai dalam satu proses transaksional dengan kedua event tercatat.

### 7.1 Kegiatan bersama lintas prodi

```mermaid
flowchart TD
  A[Fakultas membuat satu kegiatan] --> B[Owner fakultas dan PIC utama]
  B --> C[Tambahkan peserta Informatika dan SI]
  C --> D[Informatika catat kontribusi]
  C --> E[SI catat kontribusi]
  C --> F[PIC utama catat realisasi dan bukti utama]
  D --> G[Rekap kontribusi per prodi]
  E --> G
  F --> H[Rekap fakultas berdasarkan ID kegiatan unik]
  G --> H
```

Contoh workshop bersama: satu program fakultas, dua unit peserta. Prodi dapat melaporkan kontribusi (peserta, luaran, bukti kontribusi) dengan label kegiatan bersama; tidak mengubah realisasi utama tanpa izin pemilik. Konsolidasi fakultas menghitung satu program. Untuk TKP prodi, hitung hanya baseline program yang menjadi tanggung jawab unit; kontribusi kegiatan bersama disajikan terpisah, kecuali definisi baseline prodi secara sah mengaitkan ID yang sama. Dalam semua kasus agregasi fakultas harus deduplikasi.

## 8. WF-05 — Bukti dan KPI

### 8.1 Bukti pendukung

```mermaid
flowchart TD
  A[PIC unggah file atau masukkan tautan] --> B[Validasi tipe, ukuran, scope, scan file]
  B -->|Gagal| C[Tolak atau karantina]
  B -->|Lulus| D[UNVERIFIED]
  D --> E[Reviewer periksa relevansi dan sumber]
  E -->|Sah| F[VERIFIED]
  E -->|Perlu perbaikan| G[NEEDS_CORRECTION]
  G --> H[Unggah versi baru]
  H --> B
  F --> I[Referensi snapshot dan indeks bukti LPJ]
```

| Status verifikasi | Aksi yang sah | Guard |
|---|---|---|
| UNVERIFIED | Verifikasi atau minta perbaikan | Reviewer berizin, scope sah; file lulus validasi teknis |
| NEEDS_CORRECTION | Ajukan versi bukti baru | Penyusun/PIC, alasan perbaikan tercatat |
| VERIFIED | Koreksi/revokasi verifikasi berotorisasi | Alasan wajib, versi bukti baru atau event revokasi; verifikasi ulang |

Status teknis scan/karantina terpisah dari status verifikasi bisnis. Bukti privat tidak disajikan melalui URL publik. Tautan eksternal tidak otomatis dapat diakses atau diverifikasi. Bukti pada snapshot final tidak ditimpa atau dihapus langsung. Jika perlu koreksi, versi final lama tetap dengan indeks buktinya.

### 8.2 Indikator kinerja

| Langkah | Aktor | Proses |
|---|---|---|
| 1 | Unit/pejabat berizin | Pilih katalog indikator dan versi definisi |
| 2 | Kaprodi/Admin Fakultas sesuai unit | Tetapkan target/rumus/rubrik per semester, sahkan bila diperlukan |
| 3 | PIC/admin/Kaprodi | Input aktual, pembilang/penyebut, sumber, bukti |
| 4 | Sistem | Validasi, hitung preview, beri label belum terverifikasi |
| 5 | Mutu Fakultas/LPM sesuai mandat | Periksa sumber; verifikasi atau minta koreksi |
| 6 | Sistem | Hitung capaian resmi dari hasil terverifikasi; tampilkan coverage |
| 7 | Kaprodi/pejabat unit | Gunakan hasil sebagai dasar evaluasi dan LPJ |

```mermaid
flowchart TD
  A[Definisi dan target indikator sah] --> B[Input hasil aktual dan bukti]
  B --> C{Data valid?}
  C -->|Tidak| B
  C -->|Ya| D[Hitung preview dan label belum terverifikasi]
  D --> E[Review penjaminan mutu]
  E -->|Koreksi| B
  E -->|Verifikasi| F[Hasil terverifikasi]
  F --> G[Agregasi dan evaluasi sesuai definisi]
```

Gunakan status hasil `UNMEASURED` (belum ada), `UNVERIFIED`, `NEEDS_CORRECTION`, `VERIFIED`. Status evaluasi (`MET`, `NOT_MET`, `NOT_EVALUABLE`) adalah hasil aturan indikator terpisah; indikator terverifikasi belum tentu evaluabel, misalnya target belum ditetapkan. Nilai aktual 0 valid tidak sama dengan null. Penginput tidak otomatis menjadi verifikator; pemisahan tugas pada pilot disarankan untuk verifikasi resmi. Perubahan hasil yang telah diverifikasi membuat versi/koreksi baru berstatus belum terverifikasi. Perubahan definisi/target sah menghasilkan versi baru, bukan menimpa hasil historis. Formula dan agregasi merujuk BR-17–24 dalam `BUSINESS_RULES.md`.

## 9. WF-06 — Evaluasi dan rencana tindak lanjut

```mermaid
flowchart TD
  A[Realisasi dan hasil indikator] --> B[Identifikasi capaian dan gap]
  B --> C[Analisis kendala dan akar penyebab]
  C --> D[Tetapkan rekomendasi dan RTL]
  D --> E[PIC, target, tenggat dan bukti]
  E --> F[Pelaksanaan RTL]
  F --> G{Hasil memadai?}
  G -->|Ya| H[Verifikasi penutupan]
  G -->|Belum| I[Perbaiki atau lanjutkan]
  I --> J[Carry-over ke periode berikutnya bila perlu]
  J --> F
```

| Status RTL | Transisi | Guard |
|---|---|---|
| OPEN | → IN_PROGRESS | PIC mulai; catat aktual |
| IN_PROGRESS | → COMPLETED | Hasil dan bukti/pengecualian; pejabat yang berizin menutup |
| OPEN / IN_PROGRESS | → CANCELLED | Alasan dan otorisasi; riwayat tetap ada |
| COMPLETED | → IN_PROGRESS | Koreksi berotorisasi dengan alasan |

`OVERDUE` adalah flag turunan (tenggat lewat dan RTL belum selesai/batal), bukan status utama. Carry-over bukan penutupan atau pembuatan RTL terpisah: simpan referensi temuan, periode asal dan ID RTL, tambah catatan penugasan/tenggat untuk periode berikutnya. Jika RTL membutuhkan program kerja baru, buat program dengan tautan ke RTL yang sama. Jika LPJ asal telah final, progres RTL berikutnya tidak mengubah snapshot LPJ asal.

## 10. WF-07 — Penyusunan dan pengesahan LPJ prodi

### 10.1 Alur kerja

| Langkah | Aktor | Proses / keluaran |
|---|---|---|
| 1 | Kaprodi/Admin Prodi | Pilih periode, baseline, perubahan rencana sah dan cut-off |
| 2 | Sistem | Rekap profil/akademik, realisasi, KPI, evaluasi, RTL, indeks bukti |
| 3 | Kaprodi/Admin Prodi | Lengkapi narasi, kesimpulan, dan catatan keterbatasan |
| 4 | Sistem | Validasi kelengkapan, total, status bukti, sumber data dan pengecualian |
| 5 | Kaprodi | Pratinjau dan ajukan LPJ; snapshot terkunci |
| 6 | Reviewer Fakultas/Mutu | Periksa isi dan bukti sesuai mandat |
| 7 | Dekan/approver sah | Setujui, minta revisi, atau tolak |
| 8 | Penyusun | Jika revisi, buat draft baru dan perbaiki data yang diotorisasi |
| 9 | Sistem | Finalisasi snapshot dan artefak, simpan referensi versi dan audit |
| 10 | Fakultas | Gunakan LPJ versi final untuk konsolidasi |

```mermaid
flowchart TD
  A[Pilih periode dan cut-off] --> B[Generate draft LPJ dari data]
  B --> C[Lengkapi narasi dan evaluasi]
  C --> D{Validasi lengkap?}
  D -->|Tidak| C
  D -->|Ya| E[Kaprodi ajukan dan bekukan snapshot]
  E --> F[Review fakultas dan mutu]
  F --> G{Keputusan}
  G -->|Revisi| H[Buat draft versi baru dan koreksi sah]
  H --> B
  G -->|Tolak| I[Arsip keputusan]
  G -->|Setuju| J[Render dan validasi Word/PDF]
  J -->|Gagal teknis| K[Catat kegagalan dan retry]
  K --> J
  J -->|Berhasil| L[Publikasikan LPJ final dan indeks bukti]
```

### 10.2 Guard pengajuan dan finalisasi

- Dokumen merujuk rencana yang sah dan periode yang konsisten; program tanpa dasar rencana dilabeli sesuai mekanisme khusus. Statistik dan data akademik memakai cut-off yang sama atau perbedaan tanggal dijelaskan.
- Semua kegiatan memiliki status pelaksanaan; program ditunda/batal memiliki alasan. Nilai persentase dan jumlah konsisten dengan baseline. Data belum tersedia tidak ditampilkan sebagai angka nol.
- Hasil indikator yang belum diukur atau belum diverifikasi ditandai; finalisasi mengikuti ketentuan kelengkapan atau pengecualian yang telah disetujui. Bukti wajib harus tersedia dan sah menurut kebijakan.
- Tabel capaian indikator LPJ prodi secara default menyembunyikan target, tetapi target tetap menjadi bagian data evaluasi/snapshot.
- Dokumen memiliki template versi tertentu, narasi, pejabat yang benar, indeks bukti, serta ringkasan eksekutif konsisten. Draft ber-watermark/label DRAFT; Word dengan heading dan TOC yang dapat diperbarui; PDF final dirender dengan halaman dan TOC sesuai.
- Pengajuan membekukan cakupan data yang dicakup LPJ agar hasil tidak berubah diam-diam. Koreksi selama review dilakukan hanya setelah dikembalikan melalui versi kerja baru. Setelah final, data koreksi tidak menimpa snapshot; gunakan WF-09.

## 11. WF-08 — Konsolidasi LPJ fakultas

**Prasyarat:** periode fakultas ditentukan, unit prodi wajib melapor teridentifikasi, kegiatan fakultas tercatat. LPJ fakultas dapat disusun draft sambil menunggu LPJ prodi, tetapi tidak dapat final jika sumber wajib belum final tanpa pengecualian sah.

```mermaid
flowchart TD
  A[Admin Fakultas pilih periode] --> B[Daftar prodi wajib melapor]
  B --> C[Ambil versi LPJ prodi disahkan]
  C --> D{Semua sumber final?}
  D -->|Belum| E[Draft dan tandai data belum lengkap]
  E --> F{Pengecualian sah?}
  F -->|Tidak| C
  F -->|Ya| G[Rekam sumber dan catatan pengecualian]
  D -->|Ya| H[Tambahkan data fakultas sendiri]
  G --> H
  H --> I[Deduplikasi program dan individu]
  I --> J[Agregasi KPI sesuai metode]
  J --> K[Review rekap dan narasi fakultas]
  K --> L[Ajukan sesuai mandat]
  L --> M{Keputusan approver sah}
  M -->|Revisi| C
  M -->|Tolak| N[Arsip penolakan]
  M -->|Setuju| O[Finalisasi snapshot fakultas dan artefak]
```

### 11.1 Tabel sumber konsolidasi

| Komponen | Sumber | Agregasi |
|---|---|---|
| Identitas/profil fakultas | Snapshot fakultas | Satu profil sesuai periode |
| Profil prodi | Versi final LPJ prodi | Ringkasan tiap unit, cut-off tercatat |
| Mahasiswa | Status semester/snapshot sumber | Hitung individu unik menurut definisi populasi |
| Dosen | Identitas stabil dan penugasan | Hitung DISTINCT individu; dapat tampil per unit |
| Program kerja | Baseline dan realisasi sumber prodi + fakultas sendiri | Union ID program; bedakan kontribusi dan pemilik |
| Program tambahan | Addendum sah tiap unit | Hitung terpisah dari baseline awal |
| Indikator jumlah | Hasil terverifikasi | Jumlah hanya jika objek/populasi tidak tumpang tindih; dedup bila overlap |
| Indikator rasio | Pembilang dan penyebut yang sebanding | Sum numerator / sum denominator bila populasi disjoint |
| Indikator berbeda | Definisi/rubrik versi sah | Tampilkan per unit; jangan rata-rata otomatis |
| Evaluasi/RTL | Temuan prodi dan fakultas | Rekap sumber, prioritas, tanggung jawab |

Pengecualian sumber belum final wajib mencatat unit, versi/sumber sementara, alasan, tanggal, approver dan batas penggunaan. Dokumen final harus menandai data tersebut secara eksplisit. Jika LPJ prodi direvisi setelah LPJ fakultas final, tampilkan notifikasi versi sumber berubah; jangan otomatis memperbarui arsip fakultas. Jika dampak material, lakukan WF-09 untuk fakultas.

### 11.2 Contoh konsolidasi (simulasi)

| Pemilik kegiatan | Baseline | Selesai |
|---|---:|---:|
| Informatika | 24 | 18 |
| Sistem Informasi | 16 | 11 |
| Fakultas | 6 | 3 |
| Total unik (tanpa overlap antar pemilik) | 46 | 32 |

TKP fakultas = 32/46 × 100% = 69,57%. Satu workshop milik fakultas yang melibatkan kedua prodi tetap dihitung sekali. Persentase ini bukan rata-rata tiga persentase unit. Data bukan capaian aktual FIKOM.

## 12. WF-09 — Revisi LPJ final dan arsip

```mermaid
flowchart TD
  A[LPJ final versi aktif] --> B[Permintaan koreksi dengan alasan]
  B --> C{Otorisasi revisi sah?}
  C -->|Tidak| D[Final lama tetap]
  C -->|Ya| E[Buat draft versi baru dan referensi asal]
  E --> F[Koreksi data sesuai scope dan periode]
  F --> G[Ajukan snapshot baru]
  G --> H{Review dan keputusan}
  H -->|Revisi| E
  H -->|Tolak| D
  H -->|Setuju| I[Validasi artefak dan commit versi pengganti]
  I --> J[Final lama SUPERSEDED; baru APPROVED]
  J --> K[Notifikasi unit induk bila sumber berubah]
```

Pengguna berwenang dapat memilih periode, unit, tipe dokumen dan nomor versi untuk mengunduh file Word/PDF yang tersimpan. Ekspor ulang final memakai artefak yang sama atau snapshot/template yang sama sesuai SRS; arsip final asli disimpan. Tidak meregenerasi dokumen lama dari master data terkini. Unduhan berkas dan laporan selalu diperiksa otorisasinya. Revisi tidak menghilangkan versi sumber historis. Jika periode tertutup, lakukan pembukaan kembali berotorisasi terlebih dahulu sesuai BR-05, tanpa membuka kunci isi versi final.

## 13. Notifikasi dan audit lintas workflow

| Event | Penerima default sesuai izin | Informasi |
|---|---|---|
| Usulan/LPJ diajukan | Reviewer tahap aktif | Unit, periode, versi, tautan tindakan |
| Permintaan revisi | Pengaju/penyusun | Catatan dan versi yang dikembalikan |
| Persetujuan/penolakan | Pengaju dan admin unit terkait | Keputusan, versi, alasan jika relevan |
| PIC ditugaskan | PIC | Kegiatan dan tenggat |
| Bukti/KPI perlu perbaikan | Penginput | Objek dan catatan reviewer |
| RTL atau tenggat dokumen | PIC/pejabat unit | Tenggat dan status |
| LPJ prodi versi baru disahkan | Fakultas yang memakai versi sebelumnya | Perubahan sumber; tidak mengubah arsip fakultas |
| Periode dibuka/ditutup/dibuka kembali | Unit terdampak | Status periode dan cakupan |

Notifikasi internal wajib pada kejadian pengajuan, revisi, keputusan dan tenggat; email adalah fitur Should have. Isi notifikasi tidak memuat data pribadi sensitif yang tidak diperlukan. Tautan selalu mengecek akses kembali. Audit mengikat event ke aktor, unit, versi objek, status asal/tujuan, tahap, waktu dan alasan.

## 14. Skenario uji transisi (draft untuk tahap Test Plan)

| ID | Kasus | Ekspektasi | Trace SRS |
|---|---|---|---|
| WT-01 | Buat periode duplikat | Ditolak | BR-04, FR-PER-01 |
| WT-02 | Kaprodi Informatika mengakses draft atau bukti SI tanpa mandat | Ditolak | AC-02 |
| WT-03 | Admin Prodi mengajukan tanpa mandat | Ditolak, status draft tetap | BR-08, FR-APR-01 |
| WT-04 | Dekan menyetujui tahap sah setelah review | Final berversi, baseline dibuat jika pertama | AC-06 |
| WT-05 | Ubah isi usulan SUBMITTED | Ditolak | BR-10, AC-06 |
| WT-06 | Review meminta revisi; ajukan ulang | Draft versi baru, versi lama tetap | AC-06 |
| WT-07 | Approver menekan tombol setuju dua kali atau dua approver bertindak bersamaan | Satu keputusan sah; tidak ada final ganda | AC-07 |
| WT-08 | Mandat approver kedaluwarsa setelah dokumen diajukan | Keputusan ditolak, tahap perlu penugasan sah | FR-APR-08, AC-04 |
| WT-09 | Tambahan kegiatan belum sah | Tidak masuk rekap resmi | AC-08 |
| WT-10 | Baseline dibatalkan | Tetap dalam denominator; alasan tercatat | AC-08 |
| WT-11 | PIC menyelesaikan tanpa hasil/bukti/pengecualian | Ditolak | AC-09 |
| WT-12 | Workshop fakultas dengan dua prodi peserta | Rekap fakultas menghitung satu ID | AC-10 |
| WT-13 | Bukti privat diminta dari unit tak sah | Ditolak | AC-19 |
| WT-14 | KPI aktual kosong atau target nol | N/A/status tepat, tidak membagi nol | AC-11 |
| WT-15 | KPI hasil koreksi setelah verifikasi | Verifikasi ulang; riwayat tetap ada | FR-KPI-06 |
| WT-16 | Rasio prodi berbeda denominator | Agregasi sesuai definisi, 19/22 bukan rerata | AC-12 |
| WT-17 | Ajukan LPJ dengan target disembunyikan | Target tetap ada di snapshot dan evaluasi | AC-13 |
| WT-18 | Ubah data yang tercakup LPJ selama review | Ditolak atau diproses lewat revisi sah, snapshot tidak berubah | FR-APR-04, BR-13 |
| WT-19 | Render PDF final gagal | Status teknis gagal; retry, tanpa final ganda | NFR-09, FR-RPT-03/05 |
| WT-20 | Salah satu LPJ prodi belum final | Draft boleh, finalisasi ditolak tanpa pengecualian sah | AC-15 |
| WT-21 | LPJ prodi disahkan ulang setelah fakultas final | Notifikasi; snapshot fakultas lama tidak berubah | AC-14, BR-26 |
| WT-22 | Tutup lalu buka kembali periode | Hanya pejabat sah; final lama terkunci | AC-16 |
| WT-23 | Carry-over RTL | ID dan periode asal dipertahankan | AC-17 |
| WT-24 | Ekspor final setelah template master berubah | Arsip tetap mengacu versi template/snapshot lama | AC-14/18 |
| WT-25 | Self-approval pada tahap yang memisahkan tugas | Ditolak | BR-15 |
| WT-26 | Fakultas belum mempunyai approver sah | Pengajuan/finalisasi terblokir sesuai tahap | BR-09 |
| WT-27 | Pengguna kehilangan akses sebelum job ekspor selesai | Hasil tidak dipublikasikan ke pengguna tanpa izin | FR-ACC-03, NFR-01 |

Daftar ini adalah desain skenario, bukan hasil uji aplikasi. Test Plan lengkap pada tahap berikutnya akan menelusuri seluruh 71 FR dan 18 NFR, bukan hanya 27 skenario di atas.

## 15. Keputusan terbuka dan handoff

1. Validasi mandat persetujuan prodi/fakultas, kebutuhan review mutu sebagai tahap wajib, dan delegasi pejabat. Konfigurasi MVP menggunakan preset workflow yang disahkan; editor workflow dinamis dapat menyusul.
2. Validasi definisi kelengkapan LPJ, tipe bukti wajib, kebijakan pengecualian, keterlambatan, penutupan semester dan revisi final.
3. Validasi katalog KPI, target, populasi dan metode agregasi dengan penjaminan mutu.
4. Validasi template usulan dan LPJ fakultas serta pemetaan kurikulum Sistem Informasi berdasarkan dokumen resmi.
5. Lanjutkan tahap 3: spesifikasi Use Case per aktor dengan precondition, main flow, alternate flow, exception dan postcondition; Activity Diagram per proses; gunakan ID WF/TR/BR/FR dari dokumen ini. ERD dan skema DB pada tahap 4 akan menegakkan status, relasi dan constraints yang telah ditetapkan.

Dokumen ini berstatus draft untuk validasi; belum ada aplikasi, migration atau pengujian sistem yang dijalankan.
