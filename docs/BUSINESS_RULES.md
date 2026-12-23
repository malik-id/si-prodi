# Business Rules — SI-PRODI

| Atribut | Nilai |
|---|---|
| Institusi | Universitas Mega Buana Palopo |
| Pilot | FIKOM: S1 Informatika dan S1 Sistem Informasi |
| Versi | 1.0 — Draft untuk validasi |
| Tanggal | 23 Desember 2026 |
| Referensi | SRS SI-PRODI v1.0, `WORKFLOW.md` |

Dokumen ini memperinci 27 aturan BR yang sudah ditetapkan dalam SRS. ID tetap stabil; rincian merupakan usulan desain operasional, bukan kebijakan resmi universitas. Tidak mencakup transaksi atau LPJ keuangan. Jika kebijakan resmi berbeda, revisi SRS dan dokumen ini melalui version control.

## 1. Register aturan bisnis dan validasi

Setiap baris memuat aturan SRS, kondisi implementasi, hasil yang diharapkan, dan keterlacakan ke FR/AC. Notasi FR-ORG-01/02 merujuk FR-ORG-01 dan FR-ORG-02; AC-02/04 berarti AC-02 dan AC-04.

### 1.1 Organisasi, data dan periode

| ID | Aturan dari SRS | Validasi / implementasi | Hasil / penanganan | Trace |
|---|---|---|---|---|
| BR-01 | Satu prodi memiliki satu fakultas induk aktif pada satu waktu; perpindahan organisasi tidak mengubah riwayat dokumen yang telah disahkan. | Induk prodi aktif harus bertipe fakultas dan berada pada universitas yang sama; tolak siklus hierarki. | Simpan riwayat induk dan periode berlaku; jangan mengubah snapshot lama. | FR-ORG-01/02; AC-01 |
| BR-02 | Pemilik data ditetapkan oleh server berdasarkan unit kerja sah, bukan dipercaya dari parameter klien. | Resolusi unit dari penugasan aktif dan objek; validasi unit induk, peserta, dan periode di server. | Tolak permintaan jika unit di luar cakupan; jangan membocorkan keberadaan objek. | FR-ACC-02/03; AC-02/04 |
| BR-03 | Pengguna pada unit induk dapat membaca data anak bila diberi izin, tetapi perubahan isi memerlukan izin aksi yang eksplisit. | Pisahkan izin read, edit, approve, verify, export, dan download. Hak baca turunan bukan hak tulis. | Dekan FIKOM boleh membaca dua prodi sesuai izin; perubahan usulan prodi tanpa izin ditolak. | FR-ACC-02/03; AC-02/03 |
| BR-04 | Kombinasi universitas, tahun akademik dan semester unik. Satu unit memiliki maksimal satu usulan utama dan satu LPJ utama per periode; perubahan disimpan sebagai versi. | Keunikan periode dan dokumen utama ditegakkan melalui constraint; versi unik dalam dokumen. | Cegah dua usulan atau LPJ utama untuk unit/periode sama; simpan revisi pada versi baru. | FR-PER-01, FR-PLN-01, FR-RPT-01; AC-06/14 |
| BR-05 | Periode tertutup hanya dapat dibuka kembali oleh pejabat berwenang dengan alasan dan audit. Pembukaan tidak menghapus penguncian versi dokumen final. | Tutup setelah pemeriksaan dokumen, pekerjaan terbuka dan pengecualian; pembukaan memerlukan izin khusus dan alasan. | Buka kembali hanya ruang kerja yang diotorisasi; artefak final tetap terkunci. | FR-PER-02; AC-16 |
| BR-06 | Master data yang dirujuk dokumen final tidak dihapus permanen melalui operasi rutin; gunakan nonaktif atau perubahan versi. | Master yang dirujuk versi final tidak boleh dihapus melalui CRUD normal. | Gunakan status nonaktif atau versi efektif baru; akses historis tetap tersedia. | FR-ORG-02/03, FR-RPT-05; AC-14 |
| BR-07 | Rekap mahasiswa menggunakan identitas unik dan status semester; rekap dosen fakultas menghitung individu unik walaupun memiliki penugasan lintas prodi. | Gunakan ID orang yang stabil dan status per periode; agregasi dosen lintas homebase/penugasan memakai DISTINCT ID. | Status yang tidak tersedia dilaporkan sebagai belum diketahui, bukan aktif atau nol. | FR-DAT-01/02/06; AC-05/12 |

### 1.2 Usulan, realisasi dan keputusan

| ID | Aturan dari SRS | Validasi / implementasi | Hasil / penanganan | Trace |
|---|---|---|---|---|
| BR-08 | Usulan prodi diajukan oleh pejabat prodi yang berwenang dan diputuskan oleh pejabat fakultas yang berwenang. PIC bukan approver secara otomatis. | Pengajuan oleh Kaprodi/delegasi aktif; keputusan oleh Dekan/delegasi aktif pada fakultas induk. | Admin prodi menyusun draft; PIC hanya mengisi objek yang ditugaskan. | FR-APR-01/02; AC-06 |
| BR-09 | Usulan/LPJ fakultas menggunakan workflow fakultas yang disepakati; persetujuan tingkat universitas dapat ditambahkan. Tidak boleh mengklaim persetujuan universitas jika tahap tersebut belum ada. | Tetapkan reviewer dan approver fakultas secara eksplisit sebelum pengajuan. | Usulan default: Admin Fakultas menyusun, Dekan mengajukan/mengesahkan sesuai pemisahan tugas yang disepakati; bila diperlukan persetujuan atasan, tetapkan approver lain. Blokir finalisasi bila kebijakan belum ditetapkan. | FR-APR-01/06; AC-06 |
| BR-10 | Dokumen versi draft dapat diubah; versi diajukan, disetujui, dan digantikan tidak boleh diedit langsung. Revisi membuat versi baru atau salinan kerja terlacak. | Versi DRAFT dapat diubah; versi submitted/review/final/superseded immutable untuk isi. | Perbaikan menghasilkan salinan kerja baru; catatan review disimpan terpisah dari isi. | FR-APR-03/04/05; AC-06/14 |
| BR-11 | Program kerja yang disahkan dapat direalisasikan. Pencatatan darurat untuk kegiatan tambahan boleh dilakukan sebagai draft, tetapi masuk rekap resmi setelah perubahan rencana diotorisasi atau dicatat sesuai mekanisme khusus yang disetujui. | Realisasi resmi membutuhkan program pada baseline/rencana perubahan sah. | Kegiatan darurat dapat dicatat sementara, diberi label nonresmi; sahkan addendum atau pengecualian sebelum rekap resmi. | FR-PLN-07, FR-EXE-01; AC-08 |
| BR-12 | Program ditunda/dibatalkan memerlukan alasan; program yang sudah berada pada baseline tidak dihapus dari denominator secara diam-diam. | Penundaan/pembatalan membutuhkan alasan, aktor dan waktu; pembatalan memerlukan otorisasi. | Tidak menghapus program dari baseline awal; pembatalan tampil tersendiri. | FR-EXE-02/04, FR-PLN-07; AC-08/09 |
| BR-13 | Penanggung jawab hanya dapat mengubah realisasi dan bukti yang ditugaskan selama periode terbuka dan sebelum data dibekukan untuk review LPJ. | Validasi penugasan PIC, status periode, dan pembekuan ruang lingkup data LPJ sebelum menulis. | Setelah LPJ diajukan, koreksi data yang dicakup hanya melalui proses revisi berotorisasi. | FR-EXE-01/03, FR-EVD-01/03; AC-02/09/14 |
| BR-14 | Kegiatan lintas prodi memiliki satu ID unik, satu pemilik, daftar unit peserta, dan catatan kontribusi. Pada konsolidasi fakultas, kegiatan dihitung sekali. | Kegiatan bersama punya satu program_id dan owner_unit_id; peserta unik per program/unit. | Peserta mencatat kontribusi tanpa menduplikasi realisasi utama; agregasi menggunakan ID unik. | FR-PLN-04, FR-EXE-05, FR-RPT-06; AC-10 |
| BR-15 | Pemohon dan approver harus berbeda pada workflow yang mensyaratkan pemisahan peran; delegasi sah memiliki masa berlaku dan dicatat. | Pada tahap yang mensyaratkan pemisahan tugas, user_id approver berbeda dari pengaju; cek mandat aktif saat aksi. | Delegasi memiliki unit, izin, tanggal berlaku dan audit; tolak self-approval pada tahap tersebut. | FR-ACC-02, FR-APR-02/08; AC-04/06/07 |
| BR-16 | Perubahan keputusan final menggunakan proses pembukaan/revisi berotorisasi, bukan pengubahan status langsung. | Perubahan keputusan final hanya lewat permintaan revisi berotorisasi; transaksi dan kontrol versi wajib. | Satu final aktif; versi lama menjadi SUPERSEDED hanya setelah pengganti sah. | FR-APR-05/08; AC-07/14 |

### 1.3 Pengukuran dan pelaporan

| ID | Aturan dari SRS | Validasi / implementasi | Hasil / penanganan | Trace |
|---|---|---|---|---|
| BR-17 | Tingkat keterlaksanaan = jumlah program baseline yang selesai / jumlah program baseline yang disahkan × 100%. Program tambahan yang telah disahkan dilaporkan terpisah; bila dipakai dalam metrik rencana terkini, denominator dan label harus dijelaskan. | Pembilang adalah ID program baseline selesai; penyebut semua ID program baseline awal yang sah, termasuk batal. | Kegiatan tambahan dilaporkan terpisah; metrik rencana terkini diberi label dan dasar hitung berbeda. | FR-DSH-01/02, FR-RPT-02/06; AC-08/10 |
| BR-18 | Jika denominator = 0, tampilkan N/A; jangan menampilkan 0% atau 100% tanpa dasar. | Jika penyebut nol atau tidak tersedia, return null dengan reason code, bukan angka buatan. | Tampilkan N/A / Tidak dapat dihitung; nilai aktual 0 dengan penyebut positif tetap 0%. | FR-KPI-04, FR-DSH-01; AC-11 |
| BR-19 | Untuk indikator target minimum positif, persentase pencapaian = aktual / target × 100%; status memenuhi bila aktual ≥ target. Nilai di atas 100% boleh ditampilkan; pembatasan skor, jika ada, harus dikonfigurasi dan diberi label. | Target minimum positif dan aktual valid: aktual/target × 100%; memenuhi bila aktual ≥ target. | Simpan nilai mentah; tampilkan pembulatan; skor capped hanya jika metode dikonfigurasi eksplisit. | FR-KPI-01/03/04; AC-11 |
| BR-20 | Indikator target maksimum dinilai memenuhi bila aktual ≤ target; persentase ketercapaian hanya dihitung bila metode khusus telah ditetapkan. Target nol menggunakan aturan status, bukan pembagian nol. | Target maksimum: aktual ≤ target; target nol menggunakan pembandingan arah. | Tidak menghitung persentase rasio jika target nol atau metode maksimum belum menetapkan formula; data kosong tidak dinilai. | FR-KPI-01/04/05; AC-11 |
| BR-21 | Rasio fakultas menggunakan total pembilang / total penyebut jika indikator sejenis dan populasi tidak tumpang tindih. Nilai aditif yang melibatkan orang/kegiatan yang sama harus dideduplikasi. Indikator tidak sebanding tidak dirata-ratakan. | Gabungkan hanya definisi/versi satuan dan periode sebanding. Rasio = total numerator / total denominator jika populasi tidak overlap. | Jika overlap, deduplikasi identitas/observasi atau gunakan hasil manual terverifikasi; jangan menjumlahkan persentase. | FR-KPI-07, FR-RPT-06; AC-10/12 |
| BR-22 | Jumlah indikator memenuhi = indikator terukur, terverifikasi dan memenuhi aturan target; denominator indikator yang dapat dievaluasi harus ditampilkan. Indikator yang belum terukur dilaporkan terpisah. | Denominator indikator memenuhi adalah hasil terverifikasi dengan target/rubrik sah dan data valid; numerator subset memenuhi. | Tampilkan jumlah total indikator, belum terukur, belum terverifikasi, tidak evaluabel dan yang dapat dievaluasi. | FR-KPI-06, FR-RPT-04; AC-11/15 |
| BR-23 | Target disimpan untuk evaluasi, meskipun kolom target tidak ditampilkan pada format LPJ tertentu. | Visibility target pada template terpisah dari data target. | Default LPJ prodi hide target; usulan dan evaluasi internal tetap menggunakan target yang sah. | FR-KPI-08; AC-13 |
| BR-24 | Narasi laporan harus sesuai data. Data belum tersedia diberi label, bukan diisi angka nol atau klaim capaian rekaan. | Narasi merujuk snapshot data; angka kosong diberi label belum tersedia, tidak diganti nol. | Validasi total dan narasi kuantitatif sebelum pengajuan; narasi manual/AI harus direview manusia. | FR-RPT-01/02/04/09; AC-14/18 |
| BR-25 | LPJ fakultas final mengacu pada versi LPJ prodi yang telah disahkan. Pengecualian data prodi yang belum final harus disetujui, dicatat, dan disebutkan dalam laporan. | LPJ fakultas memilih versi LPJ final tiap prodi aktif yang wajib melapor, ditambah data fakultas sendiri. | Jika belum lengkap, blokir finalisasi kecuali pengecualian sah menyebut unit, alasan, sumber, tanggal, cakupan dan penandaan laporan. | FR-RPT-04/06; AC-15 |
| BR-26 | Setiap laporan final menyimpan cut-off, referensi versi rencana, snapshot data, template, dan indeks bukti; perubahan master data tidak mengubah laporan lama. | Simpan cut-off, versi baseline dan perubahan, sumber, snapshot, template, indeks bukti, artefak serta hash final. | Arsip historis tidak dihitung ulang dari tabel live; perubahan versi prodi tidak menulis ulang LPJ fakultas final. | FR-RPT-05/07; AC-14/18 |
| BR-27 | RTL dapat dilanjutkan pada semester berikutnya tanpa menghapus evaluasi asal; penyelesaian harus memiliki catatan/bukti yang relevan. | RTL beridentitas stabil, merujuk temuan dan periode asal; catat perpanjangan/target periode baru. | Tidak duplikasi sebagai RTL independen; status selesai memerlukan hasil dan bukti/pengecualian yang sah. | FR-PER-04, FR-EVL-02/03; AC-17 |

## 2. Kebijakan organisasi dan konfigurasi

- Satu aplikasi dan basis data untuk seluruh universitas; akses berdasarkan unit, bukan sekadar filter UI. Universitas adalah akar; fakultas anak universitas; prodi anak fakultas. Unit baru harus dapat diaktifkan dari konfigurasi. Unit nonaktif tetap tampil pada arsip sesuai kewenangan.
- Data operasional menyimpan ID unit pemilik dan periode jika relevan. Data akademik mahasiswa memiliki prodi pemilik; dosen memiliki homebase dan dapat memiliki banyak penugasan. Riwayat perpindahan dipertahankan.
- Konfigurasi kategori, indikator, template, dan workflow memakai resolusi yang deterministik: override prodi yang sah → fakultas → default universitas. Konfigurasi wajib institusi tidak boleh dioverride. Simpan versi efektif dalam pengajuan. Untuk MVP, workflow dasar dapat berbentuk preset yang dipilih per unit; editor workflow dinamis merupakan FR-APR-06 (Should have).
- Seed kategori B01–B11 mengikuti SRS: Tata Kelola, Pendidikan dan Pembelajaran, Skripsi dan Tugas Akhir, Kemahasiswaan, Pengembangan SDM, Penelitian dan Publikasi, Pengabdian, Kerja Sama, Sarana Prasarana, Promosi, Penjaminan Mutu dan Akreditasi. Nama dan kode historis tidak berubah.
- Penugasan role berisi user, role, unit, effective_from, effective_to, status, pemberi mandat. Satu user dapat memiliki beberapa penugasan. Konteks aktif tidak menghilangkan validasi setiap permintaan. Hak gabungan hanya dari penugasan yang berlaku pada objek/unit yang diminta.

## 3. Matriks hak akses terinci (default usulan)

K = kelola objek milik unit; A = ajukan; P = putuskan tahap; V = verifikasi; B = baca; T = terbatas pada objek penugasan; – = tidak diberikan. Hak tindakan persis ditentukan oleh permission, scope, status, dan mandat.

| Aksi | Super Admin | Pimpinan Univ. | LPM | Dekan | Admin Fak. | Mutu Fak. | Kaprodi | Admin Prodi | PIC |
|---|---|---|---|---|---|---|---|---|---|
| Organisasi/periode | K | B | B | B | B | B | B | B | B |
| Role/permission | K | – | – | – | – | – | – | – | – |
| Data akademik prodi | – | B* | B* | B* | B* | B* | K | K | – |
| Data akademik fakultas | – | B* | B* | B* | K | B* | B* | – | – |
| Draft usulan prodi | – | B* | B* | B | B | B/V | K | K | T |
| Ajukan usulan prodi | – | – | – | – | – | – | A | – | – |
| Review dan keputusan usulan prodi | – | – | – | P | B | V | B | B | – |
| Realisasi/bukti prodi | – | B* | B* | B | B | B/V | K | K | T |
| Input hasil indikator dan RTL prodi | – | B* | B* | B | B | B/V | K | K | T |
| Verifikasi hasil indikator prodi | – | B* | V* | B | B | V | B | B | – |
| Draft LPJ prodi | – | B* | B* | B | B | B/V | K | K | – |
| Ajukan LPJ prodi | – | – | – | – | – | – | A | – | – |
| Review dan keputusan LPJ prodi | – | – | – | P | B | V | B | B | – |
| Draft usulan/LPJ fakultas | – | B* | B* | K/B | K | B/V | B** | – | – |
| Ajukan/putuskan dokumen fakultas | – | P*** | – | A/P*** | – | V | – | – | – |
| Realisasi dan indikator fakultas | – | B* | B* | B/K | K | B/V | B** | – | T |
| Unduh dokumen/bukti | – | B* | B* | B* | B* | B* | B* | B* | T |
| Audit bisnis | – | B* | B* | B* | B* | B* | B* | B* | – |
| Audit keamanan | K | – | – | – | – | – | – | – | – |

\* Terbatas pada izin eksplisit, termasuk klasifikasi data pribadi dan izin unduh/ekspor. \** Hanya informasi/kegiatan yang dibagikan kepada prodi. \*** Sesuai konfigurasi workflow dan mandat; bukan izin otomatis untuk menyetujui dokumen sendiri. Bila tahap persetujuan universitas tidak digunakan, tidak boleh mengklaim pengesahan universitas. Admin Sistem tidak otomatis mendapat akses isi bisnis atau data pribadi.

### 3.1 Katalog izin konseptual

| Modul | Izin granular (contoh nama untuk desain teknis) |
|---|---|
| Organisasi | `organization.read`, `organization.manage`, `role.assign`, `period.manage`, `period.reopen` |
| Akademik | `academic.read`, `academic.manage`, `academic.import`, `academic.export_sensitive` |
| Usulan | `plan.read`, `plan.edit`, `plan.submit`, `plan.review`, `plan.decide`, `plan.revise` |
| Pelaksanaan | `program.execute`, `program.assign`, `program.cancel`, `program.correct`, `contribution.edit` |
| Bukti | `evidence.upload`, `evidence.read`, `evidence.download`, `evidence.verify`, `evidence.replace` |
| Kinerja | `kpi.configure`, `kpi.input`, `kpi.verify`, `kpi.read` |
| Evaluasi | `evaluation.edit`, `followup.manage`, `followup.close` |
| Pelaporan | `report.read`, `report.edit`, `report.submit`, `report.review`, `report.decide`, `report.revise`, `report.export`, `report.exception.approve` |
| Audit | `audit.business.read`, `audit.security.read` |

### 3.2 Algoritma keputusan akses

1. Autentikasi akun; pastikan aktif.
2. Temukan penugasan efektif dan permission tindakan saat ini; jangan hanya percaya peran yang tersimpan di sesi.
3. Tentukan unit pemilik objek dari data server. Cocokkan scope own unit, authorized descendant atau explicit shared assignment; izin berbagi tidak memberi akses ke seluruh unit lain.
4. Periksa klasifikasi data, periode, status/version lock, penugasan objek, pemisahan tugas dan syarat aksi.
5. Izinkan hanya jika seluruh syarat terpenuhi. Selain itu deny by default. Gunakan pola respons yang tidak membocorkan objek antarunit.
6. Terapkan pemeriksaan yang sama pada API, file privat, pencarian, dashboard, ekspor dan queue. Pekerjaan latar belakang memvalidasi ulang akses saat pemrosesan dan saat hasil diunduh.

## 4. Validasi data dan kelengkapan

| Objek | Syarat sebelum pengajuan/penyelesaian | Penanganan |
|---|---|---|
| Periode | Tahun akademik, semester, awal ≤ akhir, tenggat yang konsisten, kombinasi unik | Tolak konflik; dua periode dapat terbuka dengan cut-off masing-masing |
| Mahasiswa | Identitas unik, NIM valid, prodi, angkatan, jalur masuk, kurikulum milik prodi; status per semester jika dilaporkan | Preview impor; baris invalid ditolak dan diberi pesan; tidak menciptakan data fiktif |
| Dosen | Identitas stabil, homebase sah, penugasan valid dan sumber data | Dedup individu; rekam penugasan lintas prodi |
| Kurikulum | Versi, prodi, pemetaan angkatan, mata kuliah, SKS dan semester valid | Informatika 2026 → Kurikulum 2026; 2023–2025 → Kurikulum 2023; alih jenjang sesuai penetapan; SI tidak diasumsikan sama |
| Usulan | Profil/cut-off, periode, kategori aktif, nama, tujuan, PIC sah, prioritas, jadwal, target/luaran, kebutuhan dukungan bila ada | Draft boleh belum lengkap; pengajuan ditolak jika wajib kosong atau konfigurasi approver belum sah |
| Program bersama | Pemilik, daftar peserta unik, PIC utama, kontribusi masing-masing | Tolak ID peserta duplikat dan peserta di luar izin |
| Realisasi | Program sah, tanggal aktual, aktivitas, progress 0–100, status, PIC sah | Selesai membutuhkan 100%, deskripsi hasil, bukti atau pengecualian berotorisasi; pending verifikasi ditandai |
| Bukti | Judul, tipe, tanggal, sumber, pemilik, relasi, file/tautan | MIME/ukuran/scan file; simpan privat; tautan tidak otomatis terverifikasi |
| Indikator | Kode, definisi versi, unit, tipe, arah, agregasi, nilai aktual dan target jika relevan, sumber | Validasi rasio dan numerik; nilai null berbeda dari nol |
| RTL | Temuan asal, aksi, PIC, tenggat, status, bukti ketika selesai | Tanggal harus konsisten; carry-over mempertahankan ID dan periode asal |
| LPJ | Usulan sah, snapshot data, realisasi, hasil indikator, evaluasi/RTL, indeks bukti, template | Validasi total, data kosong, verifikasi dan pengecualian; final dibekukan |

## 5. Decision tables

### 5.1 Akses objek

| Akun aktif | Izin aksi | Scope objek | Status/mandat valid | Hasil |
|---|---|---|---|---|
| Ya | Ya | Ya | Ya | Izinkan |
| Tidak | * | * | * | Tolak |
| Ya | Tidak | * | * | Tolak |
| Ya | Ya | Tidak | * | Tolak |
| Ya | Ya | Ya | Tidak | Tolak |

`*` = tidak memengaruhi hasil karena syarat sebelumnya gagal.

### 5.2 Penetapan status KPI

| Kondisi | Status evaluasi | Persentase |
|---|---|---|
| Aktual belum ada | Belum terukur | N/A |
| Aktual ada, belum diverifikasi | Sementara/belum terverifikasi | Boleh preview dengan label, tidak dihitung dalam capaian resmi |
| Aktual valid, target minimum > 0 | Memenuhi jika aktual ≥ target; selain itu belum memenuhi | Aktual/target × 100% |
| Target maksimum | Memenuhi jika aktual ≤ target | N/A kecuali rumus khusus disahkan |
| Target nol | Bandingkan aktual dengan target menurut arah | N/A |
| Kualitatif | Sesuai rubrik/status sah | N/A kecuali ada metode skor |
| Target/rubrik yang diwajibkan tidak tersedia | Tidak dapat dievaluasi | N/A |
| Rasio dengan penyebut 0 atau hilang | Tidak dapat dihitung | N/A |

Urutan: validasi data → hitung nilai aktual → cek target/rubrik → verifikasi → status resmi. Jangan memasukkan indikator yang tidak sebanding ke satu rerata tanpa metode yang disepakati.

### 5.3 Finalisasi LPJ fakultas

| Semua LPJ prodi wajib final? | Pengecualian sah? | Validasi lain dan approver sah? | Hasil |
|---|---|---|---|
| Ya | Tidak diperlukan | Ya | Boleh finalisasi |
| Tidak | Tidak | Ya | Blokir finalisasi; draft tetap dapat dibuat |
| Tidak | Ya | Ya | Finalisasi dengan catatan eksplisit unit yang belum final dan sumber data |
| * | * | Tidak | Blokir finalisasi |

## 6. Contoh perhitungan (data simulasi)

- **Baseline:** 24 program disahkan, 18 selesai, 4 berjalan, 1 ditunda, 1 batal. Keterlaksanaan = 18/24 × 100% = 75%. Jika ada 2 program tambahan disahkan dan keduanya selesai, laporkan tambahan 2/2 terpisah; metrik rencana terkini 20/26 = 76,92%, bukan mengganti nilai baseline 75%.
- **Konsolidasi:** Informatika memiliki 24 kegiatan sendiri, SI 16 kegiatan sendiri, fakultas 6 kegiatan sendiri (termasuk 1 workshop bersama). Total unik 46. Workshop ditampilkan sebagai partisipasi kedua prodi, bukan menambah total menjadi 48. Jika sumber rekap sudah memasukkan workshop di dua prodi, gunakan union ID program, bukan penjumlahan tabel.
- **Rasio:** RPS tervalidasi Informatika 18/20 dan SI 1/2 (populasi tidak tumpang tindih): capaian fakultas 19/22 = 86,36%, bukan (90% + 50%)/2 = 70%.
- **Dosen:** 12 dosen terdata di Informatika, 10 di SI, 3 individu yang sama ditugaskan di kedua prodi. Total individu unik = 19, bukan 22.
- **Indikator:** 12 indikator ditetapkan, 8 terukur dan terverifikasi serta memiliki target/rubrik valid, 6 memenuhi, 2 belum memenuhi; 2 belum terukur, 1 belum terverifikasi, 1 tidak evaluabel. Tingkat memenuhi = 6/8 = 75%; kelengkapan evaluasi = 8/12 = 66,67%. Jangan menyatakan 75% dari seluruh 12 indikator.

## 7. Integritas, audit, dan pengecualian

- Aksi persetujuan, perpindahan versi final, pembekuan snapshot, pembatalan, perubahan target, pembukaan periode dan pengecualian dijalankan secara transaksional. Gunakan lock/optimistic version dan idempotency untuk mencegah keputusan atau efek ganda. Artefak eksternal memakai proses staging dan retry; publikasi versi final hanya setelah validasi artefak berhasil.
- Audit event menyimpan waktu, actor_id, unit, aksi, object_id/version, status lama/baru, alasan, correlation_id dan perubahan yang relevan. Jangan mencatat password, token atau isi data sensitif yang tidak perlu.
- Koreksi hasil terverifikasi membuat catatan revisi dan memerlukan verifikasi ulang. Bukti yang telah dirujuk versi final tidak boleh ditimpa; simpan versi objek dan hash, serta indeks snapshot.
- Pengecualian bukan pengabaian validasi akses. Pengecualian data/bukti/LPJ hanya jika jenisnya diizinkan kebijakan, approver berbeda bila pemisahan tugas diwajibkan, alasan dan sumber tercatat, serta ditampilkan pada laporan. Tidak boleh melewati scope, autentikasi atau integritas versi.
- Status dan aturan transisi definitif untuk desain berikutnya dijelaskan dalam `WORKFLOW.md`.

## 8. Keputusan yang perlu validasi institusi

| ID SRS | Keputusan | Usulan sementara |
|---|---|---|
| OD-02/10/12 | Mandat pengajuan dan pengesahan fakultas, review mutu, delegasi, akses pusat | Prodi → Dekan; fakultas pilih pejabat pengesah yang sah. Blokir finalisasi fakultas jika mandat belum dikonfigurasi. Review mutu dapat menjadi tahap wajib sesuai kebijakan. |
| OD-03/08 | Format usulan dan LPJ fakultas, penandatanganan | Template dapat dikonfigurasi; approval internal bukan tanda tangan elektronik tersertifikasi. |
| OD-04 | Definisi indikator, target dan metode agregasi | Katalog dan versi indikator terkelola; tidak menganggap semua indikator prodi identik. |
| OD-05/11 | Kurikulum SI dan status mahasiswa | Verifikasi dari data resmi; jangan menyalin aturan Informatika ke SI. |
| OD-06/07 | Retensi, klasifikasi data, infrastruktur | Penyimpanan privat, izin granular, backup; tetapkan masa retensi bersama universitas. |
| OD-09 | Addendum, pembatalan, pengecualian, periode terlambat | Baseline awal tetap; perubahan dan pengecualian membutuhkan otorisasi serta audit. |

## 9. Kriteria selesai tahap 2

- BR-01 sampai BR-27 memiliki implementasi konseptual, validasi dan referensi FR/AC.
- Matriks hak akses mencakup pemilik unit, role, pembatasan status, kegiatan bersama, ekspor dan bukti.
- Aturan baseline, KPI, deduplikasi, finalisasi dan historisasi terdokumentasi.
- Workflow dan acceptance scenario konsisten dengan SRS. Validasi pemangku kepentingan belum dilakukan; dokumen bukan bukti implementasi atau kelulusan pengujian.
