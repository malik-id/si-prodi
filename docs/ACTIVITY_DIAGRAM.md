# Activity Diagram Specification — SI-PRODI

**Versi:** 1.0 (draft)  
**Acuan:** SRS, Business Rules, Workflow dan Use Case tahap 3.  
**Lingkup:** seluruh proses utama FIKOM dan perluasan unit; tidak memodelkan transaksi keuangan.

## 1. Notasi dan konvensi

Diagram aktivitas bergaya UML: titik awal, aktivitas (persegi membulat), keputusan (belah ketupat), aliran berarah dengan guard, dan titik akhir. Aktor penanggung jawab dicantumkan pada label aktivitas, bukan swimlane formal. Diagram tidak menggantikan matriks transisi TR-DOC/TR-EXE. Aksi antaraktor selalu dibatasi izin dan scope. AD-03 merupakan subproses review yang dipanggil dalam diagram lain; pemanggil hanya meneruskan alur sesuai hasil keputusan bisnis yang benar-benar telah tersimpan. Aksi ditolak atau ekspor gagal tidak dianggap sebagai keputusan final. Status teknis retry tetap terpisah dari status bisnis. Diagram menyederhanakan penantian asynchronous sebagai aksi atau akhir sesi kerja; tidak berarti looping otomatis terus menerus. SVG dirender dengan Graphviz; Mermaid merupakan source preview ekuivalen yang belum dirender dalam lingkungan ini.

## 2. Katalog activity diagram

| ID | Proses | Workflow | Use case terkait |
|---|---|---|---|
| AD-01 | Persiapan dan penutupan periode | WF-01 | UC-04, UC-05, UC-06, UC-07, UC-08 |
| AD-02 | Penyusunan dan pengajuan usulan | WF-02 | UC-09, UC-10, UC-11, UC-12, UC-13 |
| AD-03 | Review dan keputusan dokumen | WF-02, WF-07, WF-08, WF-09 | UC-11, UC-12, UC-13, UC-25, UC-28 |
| AD-04 | Addendum rencana setelah pengesahan | WF-03 | UC-14, UC-12, UC-13 |
| AD-05 | Realisasi program kerja | WF-04 | UC-15, UC-17 |
| AD-06 | Kegiatan bersama lintas prodi | WF-02, WF-04 | UC-10, UC-16 |
| AD-07 | Unggah dan verifikasi bukti | WF-05 | UC-17, UC-18 |
| AD-08 | Pengukuran dan verifikasi KPI | WF-05 | UC-19, UC-20, UC-18 |
| AD-09 | Evaluasi dan tindak lanjut | WF-06 | UC-21, UC-22 |
| AD-10 | Penyusunan dan pengesahan LPJ prodi | WF-07 | UC-24, UC-25, UC-12, UC-13, UC-27 |
| AD-11 | Konsolidasi LPJ fakultas | WF-08 | UC-26, UC-24, UC-25, UC-12 |
| AD-12 | Revisi LPJ final dan arsip historis | WF-09 | UC-28, UC-27, UC-12 |

## 3. Diagram per proses

### AD-01 — Persiapan dan penutupan periode

**Trace:** WF-01; UC-04, UC-05, UC-06, UC-07, UC-08.

![Persiapan dan penutupan periode](diagrams/AD-01.svg)

[Sumber DOT](diagrams/AD-01.dot) · [Sumber Mermaid](diagrams/AD-01.mmd)

<details>
<summary>Diagram Mermaid (source preview)</summary>

```mermaid
flowchart TD
  a((Mulai))
  b["Super Admin - Buat periode dan tenggat"]
  c{"Sistem - Periode unik dan tanggal valid?"}
  d["Super Admin - Perbaiki konfigurasi"]
  e["Super Admin - Buka periode"]
  f["Admin unit - Kelola atau impor data"]
  g{"Sistem - Validasi data lulus?"}
  h["Admin unit - Koreksi data invalid"]
  i["Unit - Gunakan data dan jalankan siklus semester"]
  j{"Pejabat - Tutup periode?"}
  k["Sistem - Catat penutupan dan audit"]
  l{"Pejabat - Reopen diotorisasi?"}
  m["Sistem - Catat alasan dan buka periode tanpa membuka final"]
  n((Selesai))
  a --> b
  b --> c
  c -->|Tidak| d
  d --> b
  c -->|Ya| e
  e --> f
  f --> g
  g -->|Tidak| h
  h --> f
  g -->|Ya| i
  i --> j
  j -->|Belum| i
  j -->|Ya| k
  k --> l
  l -->|Ya| m
  m --> i
  l -->|Tidak| n
```

</details>

### AD-02 — Penyusunan dan pengajuan usulan

**Trace:** WF-02; UC-09, UC-10, UC-11, UC-12, UC-13.

![Penyusunan dan pengajuan usulan](diagrams/AD-02.svg)

[Sumber DOT](diagrams/AD-02.dot) · [Sumber Mermaid](diagrams/AD-02.mmd)

<details>
<summary>Diagram Mermaid (source preview)</summary>

```mermaid
flowchart TD
  a((Mulai))
  b["Admin unit/Kaprodi - Susun draft"]
  c["Sistem - Validasi dan pratinjau"]
  d{"Lengkap dan pengaju/approver sah?"}
  e["Admin unit - Perbaiki draft"]
  f["Pejabat unit - Ajukan dokumen"]
  g["Sistem - Bekukan versi SUBMITTED"]
  h["Reviewer/approver - Jalankan AD-03"]
  i{"Status hasil review?"}
  j["Penyusun - Buat draft revisi baru"]
  k["Sistem - Simpan baseline awal dan rencana aktif"]
  l["Sistem - Arsip penolakan"]
  m((Selesai))
  a --> b
  b --> c
  c --> d
  d -->|Tidak| e
  e --> b
  d -->|Ya| f
  f --> g
  g --> h
  h --> i
  i -->|REVISION_REQUIRED| j
  j --> b
  i -->|APPROVED| k
  i -->|REJECTED| l
  k --> m
  l --> m
```

</details>

### AD-03 — Review dan keputusan dokumen

**Trace:** WF-02, WF-07, WF-08, WF-09; UC-11, UC-12, UC-13, UC-25, UC-28.

![Review dan keputusan dokumen](diagrams/AD-03.svg)

[Sumber DOT](diagrams/AD-03.dot) · [Sumber Mermaid](diagrams/AD-03.mmd)

<details>
<summary>Diagram Mermaid (source preview)</summary>

```mermaid
flowchart TD
  a((Mulai))
  b{"Sistem - Mandat, versi dan tahap aktif sah?"}
  c["Sistem - Tolak aksi, status tetap"]
  d["Reviewer - Mulai review dan catat temuan"]
  e{"Keputusan sesuai mandat tahap?"}
  f["Sistem - Catat REVISION_REQUIRED dan alasan"]
  g["Sistem - Catat REJECTED dan alasan"]
  h{"Sistem - Tahap akhir?"}
  i["Sistem - Aktifkan tahap berikutnya"]
  j["Sistem - Siapkan artefak dari snapshot"]
  k{"Artefak, guard final dan mandat masih sah?"}
  l{"Gagal teknis dan retry diizinkan?"}
  m["Sistem - Catat gagal, tetap IN_REVIEW"]
  n["Sistem - Retry idempoten"]
  o["Sistem - Commit APPROVED dan pointer final atomik"]
  p["Sistem - Audit dan notifikasi setelah commit"]
  q((Selesai))
  a --> b
  b -->|Tidak| c
  c --> q
  b -->|Ya| d
  d --> e
  e -->|Revisi| f
  e -->|Tolak| g
  e -->|Setuju| h
  h -->|Tidak| i
  i --> b
  h -->|Ya| j
  j --> k
  k -->|Ya| o
  k -->|Tidak| l
  l -->|Ya| m
  m --> n
  n --> j
  l -->|Tidak| c
  f --> p
  g --> p
  o --> p
  p --> q
```

</details>

### AD-04 — Addendum rencana setelah pengesahan

**Trace:** WF-03; UC-14, UC-12, UC-13.

![Addendum rencana setelah pengesahan](diagrams/AD-04.svg)

[Sumber DOT](diagrams/AD-04.dot) · [Sumber Mermaid](diagrams/AD-04.mmd)

<details>
<summary>Diagram Mermaid (source preview)</summary>

```mermaid
flowchart TD
  a((Mulai))
  b["Pejabat unit - Ajukan alasan perubahan"]
  c{"Otorisasi revisi dan periode sah?"}
  d["Sistem - Tolak, pertahankan final aktif"]
  e["Penyusun - Susun draft addendum, referensi baseline"]
  f["Pejabat - Ajukan dan jalankan AD-03"]
  g{"Keputusan?"}
  h["Penyusun - Buat draft revisi baru"]
  i["Sistem - Aktifkan versi sah, simpan baseline awal"]
  j["Sistem - Final lama tetap aktif, arsip penolakan"]
  k((Selesai))
  a --> b
  b --> c
  c -->|Tidak| d
  d --> k
  c -->|Ya| e
  e --> f
  f --> g
  g -->|Revisi| h
  h --> e
  g -->|Disetujui| i
  g -->|Ditolak| j
  i --> k
  j --> k
```

</details>

### AD-05 — Realisasi program kerja

**Trace:** WF-04; UC-15, UC-17.

![Realisasi program kerja](diagrams/AD-05.svg)

[Sumber DOT](diagrams/AD-05.dot) · [Sumber Mermaid](diagrams/AD-05.mmd)

<details>
<summary>Diagram Mermaid (source preview)</summary>

```mermaid
flowchart TD
  a((Mulai))
  b{"Program sah atau draft darurat, akses dan periode valid?"}
  c["Sistem - Tolak perubahan"]
  d["PIC - Input aktivitas, progress, luaran dan kendala"]
  e["PIC - Pilih status/transisi"]
  f{"Sistem - TR-EXE, progress, bukti dan alasan valid?"}
  g["PIC - Perbaiki data atau minta otorisasi"]
  h["Sistem - Simpan realisasi dan histori status"]
  i{"Program tambahan belum sah?"}
  j["Sistem - Tandai draft nonresmi"]
  k["Sistem - Perbarui rekap resmi sesuai baseline"]
  l((Selesai))
  a --> b
  b -->|Tidak| c
  c --> l
  b -->|Ya| d
  d --> e
  e --> f
  f -->|Tidak| g
  g --> d
  f -->|Ya| h
  h --> i
  i -->|Ya| j
  i -->|Tidak| k
  j --> l
  k --> l
```

</details>

### AD-06 — Kegiatan bersama lintas prodi

**Trace:** WF-02, WF-04; UC-10, UC-16.

![Kegiatan bersama lintas prodi](diagrams/AD-06.svg)

[Sumber DOT](diagrams/AD-06.dot) · [Sumber Mermaid](diagrams/AD-06.mmd)

<details>
<summary>Diagram Mermaid (source preview)</summary>

```mermaid
flowchart TD
  a((Mulai))
  b["Admin Fakultas - Buat satu ID kegiatan dan PIC"]
  c["Admin Fakultas - Tetapkan peserta dan izin kontribusi"]
  d{"Sistem - Owner dan peserta valid?"}
  e["Admin Fakultas - Perbaiki relasi"]
  f["PIC utama - Catat realisasi pemilik"]
  g["PIC peserta - Catat kontribusi per unit"]
  h{"Sistem - Akses, data dan relasi kontribusi valid?"}
  i["PIC - Koreksi kontribusi"]
  j["Sistem - Simpan kontribusi tanpa duplikasi program"]
  k["Sistem - Tampilkan kontribusi prodi dan rekap fakultas unik"]
  l((Selesai))
  a --> b
  b --> c
  c --> d
  d -->|Tidak| e
  e --> c
  d -->|Ya| f
  f --> g
  g --> h
  h -->|Tidak| i
  i --> g
  h -->|Ya| j
  j --> k
  k --> l
```

</details>

### AD-07 — Unggah dan verifikasi bukti

**Trace:** WF-05; UC-17, UC-18.

![Unggah dan verifikasi bukti](diagrams/AD-07.svg)

[Sumber DOT](diagrams/AD-07.dot) · [Sumber Mermaid](diagrams/AD-07.mmd)

<details>
<summary>Diagram Mermaid (source preview)</summary>

```mermaid
flowchart TD
  a((Mulai))
  b["PIC/Admin - Pilih objek dan unggah bukti"]
  c{"Sistem - Izin, tipe, ukuran dan relasi valid?"}
  d["Sistem - Tolak unggahan, catat alasan"]
  e["Sistem - Simpan privat, indeks dan versi"]
  f["Mutu - Buka bukti sesuai mandat"]
  g{"Bukti relevan dan sah?"}
  h["Mutu - Catat perlu perbaikan"]
  i["PIC - Buat versi bukti koreksi"]
  j["Mutu - Tandai terverifikasi"]
  k["Sistem - Audit dan perbarui label verifikasi"]
  l((Selesai))
  a --> b
  b --> c
  c -->|Tidak| d
  d --> b
  c -->|Ya| e
  e --> f
  f --> g
  g -->|Tidak| h
  h --> i
  i --> b
  g -->|Ya| j
  j --> k
  k --> l
```

</details>

### AD-08 — Pengukuran dan verifikasi KPI

**Trace:** WF-05; UC-19, UC-20, UC-18.

![Pengukuran dan verifikasi KPI](diagrams/AD-08.svg)

[Sumber DOT](diagrams/AD-08.dot) · [Sumber Mermaid](diagrams/AD-08.mmd)

<details>
<summary>Diagram Mermaid (source preview)</summary>

```mermaid
flowchart TD
  a((Mulai))
  b["Pengelola - Pilih definisi KPI, target dan periode"]
  c["Pengelola - Input aktual, sumber dan bukti"]
  d{"Sistem - Data sesuai tipe dan populasi?"}
  e["Pengelola - Koreksi input"]
  f{"Data dan target/metode dapat dievaluasi?"}
  g["Sistem - Tandai N/A atau belum terukur"]
  h["Sistem - Hitung sesuai arah, rasio atau rubrik"]
  i["Mutu - Verifikasi sumber dan hasil"]
  j{"Verifikasi lulus?"}
  k["Mutu - Catat koreksi"]
  l["Sistem - Simpan hasil terverifikasi dan label capaian"]
  m((Selesai))
  a --> b
  b --> c
  c --> d
  d -->|Tidak| e
  e --> c
  d -->|Ya| f
  f -->|Tidak| g
  f -->|Ya| h
  g --> i
  h --> i
  i --> j
  j -->|Tidak| k
  k --> c
  j -->|Ya| l
  l --> m
```

</details>

### AD-09 — Evaluasi dan tindak lanjut

**Trace:** WF-06; UC-21, UC-22.

![Evaluasi dan tindak lanjut](diagrams/AD-09.svg)

[Sumber DOT](diagrams/AD-09.dot) · [Sumber Mermaid](diagrams/AD-09.mmd)

<details>
<summary>Diagram Mermaid (source preview)</summary>

```mermaid
flowchart TD
  a((Mulai))
  b["Kaprodi/Admin - Buka data realisasi dan KPI"]
  c["Pengelola - Catat capaian, gap, penyebab dan rekomendasi"]
  d["Pengelola - Buat RTL, PIC dan tenggat"]
  e["PIC - Jalankan RTL dan catat progress"]
  f{"RTL selesai dengan bukti sah?"}
  g["Pejabat - Tutup RTL sesuai izin"]
  h{"Periode berakhir?"}
  i["Sistem - Tandai terlambat jika lewat tenggat"]
  j["Pengelola - Lanjutkan RTL ke periode berikutnya dengan referensi asal"]
  k((Selesai))
  a --> b
  b --> c
  c --> d
  d --> e
  e --> f
  f -->|Ya| g
  g --> k
  f -->|Tidak| h
  h -->|Belum| i
  i --> e
  h -->|Ya| j
  j --> k
```

</details>

### AD-10 — Penyusunan dan pengesahan LPJ prodi

**Trace:** WF-07; UC-24, UC-25, UC-12, UC-13, UC-27.

![Penyusunan dan pengesahan LPJ prodi](diagrams/AD-10.svg)

[Sumber DOT](diagrams/AD-10.dot) · [Sumber Mermaid](diagrams/AD-10.mmd)

<details>
<summary>Diagram Mermaid (source preview)</summary>

```mermaid
flowchart TD
  a((Mulai))
  b["Kaprodi/Admin - Pilih periode, rencana dan cut-off"]
  c["Sistem - Rekap profil, realisasi, KPI, RTL dan bukti"]
  d["Penyusun - Lengkapi narasi dan pratinjau"]
  e{"Sistem - Guard kelengkapan dan konsistensi lulus?"}
  f["Penyusun - Perbaiki sumber atau ajukan pengecualian sah"]
  g["Kaprodi - Ajukan LPJ dan bekukan snapshot"]
  h["Reviewer/approver - Jalankan AD-03"]
  i{"Hasil review?"}
  j["Penyusun - Buat versi revisi dan koreksi yang diizinkan"]
  k["Sistem - Arsip final Word/PDF, snapshot dan indeks bukti"]
  l["Sistem - Arsip penolakan"]
  m((Selesai))
  a --> b
  b --> c
  c --> d
  d --> e
  e -->|Tidak| f
  f --> c
  e -->|Ya| g
  g --> h
  h --> i
  i -->|Revisi| j
  j --> c
  i -->|Disetujui| k
  i -->|Ditolak| l
  k --> m
  l --> m
```

</details>

### AD-11 — Konsolidasi LPJ fakultas

**Trace:** WF-08; UC-26, UC-24, UC-25, UC-12.

![Konsolidasi LPJ fakultas](diagrams/AD-11.svg)

[Sumber DOT](diagrams/AD-11.dot) · [Sumber Mermaid](diagrams/AD-11.mmd)

<details>
<summary>Diagram Mermaid (source preview)</summary>

```mermaid
flowchart TD
  a((Mulai))
  b["Admin Fakultas - Pilih periode dan prodi wajib"]
  c["Sistem - Ambil LPJ prodi final dan data fakultas"]
  d{"Semua sumber wajib final?"}
  e["Admin - Simpan draft belum lengkap"]
  f{"Pengecualian sah tersedia?"}
  g["Admin - Catat sumber, alasan dan dampak pengecualian"]
  h["Sistem - Deduplikasi kegiatan dan individu"]
  i["Sistem - Agregasi KPI sesuai definisi"]
  j["Admin/Dekan - Review konsolidasi dan narasi"]
  k["Pejabat - Ajukan sesuai mandat, jalankan AD-03"]
  l{"Keputusan?"}
  m["Penyusun - Buat draft revisi baru"]
  n["Sistem - Simpan final fakultas dengan referensi versi"]
  o["Sistem - Arsip penolakan"]
  p((Selesai))
  a --> b
  b --> c
  c --> d
  d -->|Tidak| e
  e --> f
  f -->|Tidak - tunggu sumber final| p
  f -->|Ya| g
  d -->|Ya| h
  g --> h
  h --> i
  i --> j
  j --> k
  k --> l
  l -->|Revisi| m
  m --> c
  l -->|Disetujui| n
  l -->|Ditolak| o
  n --> p
  o --> p
```

</details>

### AD-12 — Revisi LPJ final dan arsip historis

**Trace:** WF-09; UC-28, UC-27, UC-12.

![Revisi LPJ final dan arsip historis](diagrams/AD-12.svg)

[Sumber DOT](diagrams/AD-12.dot) · [Sumber Mermaid](diagrams/AD-12.mmd)

<details>
<summary>Diagram Mermaid (source preview)</summary>

```mermaid
flowchart TD
  a((Mulai))
  b["Pejabat - Pilih final aktif dan alasan koreksi"]
  c{"Otorisasi revisi, periode dan scope sah?"}
  d["Sistem - Tolak tanpa mengubah final"]
  e["Sistem - Buat draft baru dari snapshot historis"]
  f["Penyusun - Koreksi sumber/narasi yang diizinkan"]
  g["Pejabat - Ajukan revisi, jalankan AD-03"]
  h{"Pengganti disahkan?"}
  i["Sistem - Final lama tetap aktif"]
  j["Sistem - Aktifkan final baru dan tandai lama SUPERSEDED secara atomik"]
  k["Pengguna - Unduh arsip sesuai versi dan izin"]
  l((Selesai))
  a --> b
  b --> c
  c -->|Tidak| d
  d --> l
  c -->|Ya| e
  e --> f
  f --> g
  g --> h
  h -->|Tidak| i
  i --> k
  h -->|Ya| j
  j --> k
  k --> l
```

</details>

## 4. Guard lintas diagram dan handoff

- Setiap perubahan data memeriksa akun/penugasan efektif, permission, scope, lock versi, periode dan objek; aksi yang tidak sah tidak mengubah status.
- Status versi dokumen hanya mengikuti TR-DOC-01–10; setiap revisi menggunakan salinan kerja; keputusan final tidak aktif sebelum artefak dan guard selesai. Keputusan ganda ditolak secara atomik.
- Aktivitas pelaksanaan mengikuti TR-EXE-01–07; diagram AD-05 merangkum pemilihan transisi, tidak menambah transisi baru. Status bukti, KPI dan pelaksanaan independen.
- LPJ fakultas memakai referensi versi prodi yang telah disahkan atau pengecualian berotorisasi. Perubahan sumber setelah finalisasi tidak mengubah laporan lama. Deduplikasi berdasarkan identitas kanonik dan definisi populasi.
- Pengajuan LPJ membekukan data yang dicakup snapshot; revisi membuka ruang koreksi yang sah. Retry teknis harus idempoten, otorisasi diperiksa saat commit. Notifikasi setelah commit.
- Diagram memodelkan logika, bukan layout final UI atau desain database. Swimlane formal/sequence diagram dapat ditambahkan saat desain teknis bila diperlukan. Tahap 4 harus menegakkan aturan melalui constraint, policy, versi dan transaksi, bukan semata kontrol tampilan.
