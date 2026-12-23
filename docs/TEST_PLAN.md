# Test Plan — SI-PRODI

Status: rencana pengujian aplikasi. Belum terdapat hasil eksekusi Laravel/MySQL. Hasil demo tahap 5 berada di UI_VALIDATION.md dan bukan bukti kelulusan aplikasi produksi.

## 1. Strategi dan lingkungan

Gunakan dataset sintetis: UMBP, FIKOM (INF dan SI), fakultas uji ketiga dan prodi uji; dua semester terbuka dan satu tertutup; user super admin tanpa akses bisnis, dekan FIKOM, dekan lain, kaprodi INF/SI, admin prodi, mutu, PIC terbatas, pimpinan/LPM eksplisit, multi-role dan revoked user. Master kurikulum INF 2023/2026 sesuai ketentuan; data SI sintetis diberi label fixture. Siapkan dokumen draft/submitted/revision/final, bukti private valid/invalid, indikator min/max/zero/null/rubrik, kegiatan bersama, RTL carry-over, serta missing LPJ source. Jangan memasukkan data mahasiswa asli.

| Lapisan | Fokus | Runner yang direncanakan |
|---|---|---|
| Unit | kalkulasi, transisi, canonical snapshot, resolusi scope | PHPUnit/Pest |
| Feature | route/Filament action, policy, validation, auth, upload, import, export | Laravel testing |
| Integration | MySQL constraint, transaksi, race, queue/outbox, renderer, storage | MySQL asli dan workers |
| Browser | login, context, review, monitoring, LPJ, accessibility/mobile | Playwright/browser runner |
| Operasional | beban, recovery, security, staging smoke | tooling disepakati M0/M5 |
| UAT | end-to-end kedua prodi dan fakultas | peserta yang diberi mandat |

CI menggunakan DB test disposable; MySQL target wajib untuk CHECK, generated slot, composite FK, locking dan query aggregate. SQLite tidak menjadi bukti semantik MySQL. Jalankan race dengan koneksi/worker terpisah. Tidak menggunakan production database. Mail/file eksternal disimulasikan, tidak mengirim pesan nyata. Tulis test ID pada nama/deskripsi test. Tiap FR memiliki ID T-FR-* pada backlog; implementer wajib menulis test positive dan negative yang relevan, bukan hanya satu test per kelompok.

## 2. Prioritas pengujian berisiko tinggi

| ID | Skenario tambahan | Expected |
|---|---|---|
| SEC-01 | INF mengirim unit SI pada form, menebak object ID dan private URL | tidak bocor/berubah; policy menolak |
| SEC-02 | Dekan membaca child lalu mencoba edit tanpa permission; admin sistem baca konten | read/write terpisah; deny default |
| SEC-03 | Role dicabut saat async export/finalisasi dan pergantian konteks | recheck mandat; akses/commit ditolak |
| SEC-04 | Filament autocomplete, relation manager, bulk action dan export filter lintas unit | scope diterapkan setiap jalur |
| SEC-05 | MIME palsu, path traversal, oversized, malware, file quarantine | tidak tersedia sebelum aman; private storage |
| SEC-06 | Log/audit/CI artifact diperiksa | tidak ada secret/PII berlebih |
| WF-TEST-01 | Dua approver bersamaan pada tahap aktif, duplicate event | satu transisi sah, rollback/unique final/idempotency |
| WF-TEST-02 | Renderer DOCX/PDF gagal salah satu; job retry | versi lama tetap aktif, no partial final, retry aman |
| WF-TEST-03 | Edit snapshot, bukti atau master setelah final | hash dan artefak final tetap, akses historis benar |
| WF-TEST-04 | Addendum, pembatalan baseline, kegiatan tambahan | denominator baseline stabil dan tambahan terpisah |
| KPI-TEST-01 | target min/max/zero, actual null/0, qualitative, denominator zero | status dan perhitungan sesuai definisi, no divide by zero |
| KPI-TEST-02 | rasio disjoint 18/20 + 1/2; individu atau kegiatan overlap | 19/22 = 86,36%; distinct stable ID sesuai populasi |
| RPT-TEST-01 | LPJ fakultas source belum final/exception expired | finalisasi diblokir; exception sah ditandai |
| RPT-TEST-02 | LPJ prodi revisi setelah fakultas final | sumber versi fakultas tetap; tidak otomatis berubah |
| RPT-TEST-03 | DOCX TOC, PDF pagination, tabel panjang, heading, grafik, no target column | render diverifikasi manusia; angka dan indeks bukti sesuai snapshot |

DB-01–24 ada di DATABASE_INTEGRITY.md; skenario workflow pada WORKFLOW.md. Pertahankan ID asli dan referensikan saat menulis test. Jangan menganggap pemeriksaan statis schema sebagai test runtime.

## 3. Kriteria penerimaan SRS (22 AC)

Disalin dari SRS agar QA dapat memakai ID yang sama. Semua berstatus NOT RUN untuk aplikasi Laravel.

| ID | Skenario penerimaan | Hasil yang diharapkan | Traceability | Status |
|---|---|---|---|---|
| AC-01 | Buat FIKOM, Informatika, Sistem Informasi dan satu fakultas uji baru. | Semua unit dapat digunakan tanpa ubah source code inti. | FR-ORG-01, NFR-15 | NOT RUN |
| AC-02 | Kaprodi Informatika mencoba akses ID usulan, API, bukti dan ekspor Sistem Informasi. | Ditolak tanpa menampilkan data atau isi berkas. | FR-ACC-03, FR-EVD-03, NFR-01 | NOT RUN |
| AC-03 | Dekan FIKOM melihat kedua prodi; mencoba mengubah data prodi tanpa izin edit. | Baca sesuai scope diizinkan; perubahan tidak sah ditolak. | FR-ACC-02/03, FR-DSH-02 | NOT RUN |
| AC-04 | Pengguna memiliki peran berbeda di dua unit, berpindah konteks, lalu salah satu peran dinonaktifkan. | Akses mengikuti penugasan aktif; pencabutan akses berlaku pada permintaan berikutnya. | FR-ACC-01/02/03 | NOT RUN |
| AC-05 | Impor mahasiswa dengan NIM valid, duplikat, kolom hilang dan pemetaan kurikulum salah. | Preview dan error per baris; data tidak valid tidak ditulis; hasil impor dapat dilacak. | FR-DAT-01/03/05 | NOT RUN |
| AC-06 | Ajukan usulan lengkap, minta revisi, ajukan ulang, lalu setujui. | Transisi sah, catatan lengkap, versi final terkunci. | FR-APR-01/02/03/04/05 | NOT RUN |
| AC-07 | Dua approver bertindak bersamaan pada pengajuan yang sama. | Hanya keputusan sah untuk tahap aktif yang berhasil; riwayat konsisten. | FR-APR-08, NFR-06 | NOT RUN |
| AC-08 | Program tambahan disahkan setelah baseline; program baseline dibatalkan. | Baseline historis tidak hilang; tambahan dan pembatalan ditampilkan dengan alasan. | FR-PLN-07, BR-11/12/17 | NOT RUN |
| AC-09 | PIC mengisi progress >100%, menyelesaikan tanpa bukti, lalu mengunggah bukti yang sah. | Nilai tidak valid ditolak; penyelesaian tunduk pada syarat; bukti dapat diverifikasi. | FR-EXE-04, FR-EVD-01/02 | NOT RUN |
| AC-10 | Satu kegiatan fakultas melibatkan Informatika dan SI. | Kontribusi muncul per prodi; kegiatan konsolidasi dihitung sekali. | FR-PLN-04, FR-EXE-05, FR-RPT-06 | NOT RUN |
| AC-11 | Target minimum 20, aktual 15; target maksimum 5, aktual 4; data aktual kosong; target nol. | Capaian 75% untuk kasus pertama; status memenuhi untuk kedua; data kosong/target nol ditangani tanpa pembagian nol. | FR-KPI-03/04/05, BR-18/19/20 | NOT RUN |
| AC-12 | Prodi A 18/20 dan prodi B 1/2 untuk rasio sejenis dengan populasi tidak tumpang tindih. | Rasio fakultas 19/22 = 86,36%, bukan rerata 70%. | FR-KPI-07, BR-21 | NOT RUN |
| AC-13 | Generate LPJ dengan kolom target disembunyikan. | Target tetap tersimpan, status capaian benar, kolom tidak muncul di laporan. | FR-KPI-08, FR-RPT-02 | NOT RUN |
| AC-14 | Ajukan dan finalkan LPJ; ubah profil/indikator/template setelah final. | Arsip Word/PDF dan angka historis tetap sama; versi baru dapat dibuat melalui revisi sah. | FR-RPT-03/05/07, NFR-18 | NOT RUN |
| AC-15 | Susun LPJ fakultas ketika salah satu LPJ prodi belum final. | Sistem menolak finalisasi atau meminta pengecualian berotorisasi dengan penandaan eksplisit. | FR-RPT-04/06, BR-25 | NOT RUN |
| AC-16 | Tutup periode; coba ubah data, lalu lakukan pembukaan berotorisasi. | Perubahan tanpa izin ditolak; alasan pembukaan dicatat; versi final tetap terkunci. | FR-PER-02, BR-05 | NOT RUN |
| AC-17 | Buat RTL belum selesai dan lanjutkan ke periode berikutnya. | Hubungan dengan temuan dan periode asal tetap ada. | FR-PER-04, FR-EVL-02/03 | NOT RUN |
| AC-18 | Ekspor Word/PDF dengan tabel panjang, narasi dan grafik. | Tabel tidak terpotong, penomoran sesuai, daftar isi Word dapat diupdate, PDF final konsisten. | FR-RPT-03, NFR-09 | NOT RUN |
| AC-19 | Unggah tipe file terlarang, file terlalu besar, dan coba unduh file privat lintas unit. | Ditolak, tanpa akses tidak sah. | FR-EVD-03, NFR-04 | NOT RUN |
| AC-20 | Pulihkan backup DB dan berkas pada lingkungan uji. | Data, relasi bukti, dan arsip dapat dipulihkan dalam target yang disepakati. | NFR-10 | NOT RUN |
| AC-21 | Uji beban pada skenario NFR-08/09 dengan data representatif. | Ambang performa tercapai atau temuan diperbaiki sebelum produksi. | NFR-08/09 | NOT RUN |
| AC-22 | Audit akun, perubahan peran, keputusan dan revisi dokumen. | Log dapat ditelusuri; pengguna biasa tidak dapat mengubah log. | FR-ACC-04, NFR-07 | NOT RUN |

## 4. Kebutuhan nonfungsional (18 NFR)

Target awal dari SRS; validasi beban, SLA dan recovery dengan institusi sebelum go-live.

| ID | Aspek | Kebutuhan / kriteria ukur | Status |
|---|---|---|---|
| NFR-01 | Keamanan akses | Semua route, API, ekspor, dan file privat dilindungi otorisasi sisi server. Pengujian akses silang antarprodi/fakultas wajib lulus tanpa kebocoran. | NOT RUN |
| NFR-02 | Autentikasi | Password di-hash menggunakan algoritma adaptif yang aman; reset token terbatas waktu; rate limiting, proteksi sesi dan CSRF diterapkan. MFA diusulkan untuk admin/approver. | NOT RUN |
| NFR-03 | Transport dan konfigurasi | Produksi memakai HTTPS, secret di luar repositori, mode debug nonaktif, cookie sesi aman, dan akses DB terbatas. | NOT RUN |
| NFR-04 | File | Penyimpanan privat; whitelist tipe file, validasi MIME, batas awal 20 MB per file yang dapat dikonfigurasi, nama aman, dan pemeriksaan malware sebelum bukti tersedia. Tautan eksternal tidak dianggap tervalidasi otomatis. | NOT RUN |
| NFR-05 | Privasi | Hanya data pribadi yang diperlukan dikumpulkan; laporan agregat tidak memuat daftar identitas mahasiswa/dosen tanpa kebutuhan dan izin; kebijakan retensi ditetapkan institusi. | NOT RUN |
| NFR-06 | Integritas | Gunakan transaksi, foreign key, unique constraint dan kontrol konkurensi untuk persetujuan, versioning dan penghitungan data. | NOT RUN |
| NFR-07 | Audit | Perubahan penting tercatat dengan aktor, waktu, unit, aksi dan versi; log terlindung dari perubahan pengguna biasa dan tidak menyimpan password/token. | NOT RUN |
| NFR-08 | Kinerja | Target awal p95 halaman CRUD/dashboard ≤ 3 detik pada 50 pengguna bersamaan dengan dataset uji yang representatif, tidak termasuk ekspor besar dan jaringan klien. | NOT RUN |
| NFR-09 | Ekspor | Target awal 95% ekspor laporan hingga 50 halaman selesai ≤ 60 detik pada lingkungan uji yang disepakati; pekerjaan panjang memiliki status proses dan mekanisme retry yang aman. | NOT RUN |
| NFR-10 | Backup dan pemulihan | Backup otomatis DB dan berkas minimal harian; usulan RPO ≤ 24 jam, RTO ≤ 8 jam; pemulihan diuji dan dicatat. | NOT RUN |
| NFR-11 | Ketersediaan | Target awal 99,5% per bulan di luar pemeliharaan terjadwal; monitoring kesehatan aplikasi, disk, DB dan pekerjaan antrean. | NOT RUN |
| NFR-12 | Usability | Alur usulan, realisasi dan LPJ dapat dijalankan pengguna berwenang melalui browser desktop/mobile; pesan validasi jelas dan navigasi keyboard didukung. | NOT RUN |
| NFR-13 | Kompatibilitas | Mendukung versi browser modern yang disepakati untuk Chrome, Edge, Firefox; diuji pada lebar layar desktop dan ponsel. | NOT RUN |
| NFR-14 | Maintainability | Modul dipisahkan berdasarkan tanggung jawab; migrasi DB, konfigurasi lingkungan, dokumentasi setup, pengujian otomatis dan version control tersedia. | NOT RUN |
| NFR-15 | Skalabilitas | Fakultas dan prodi baru dapat ditambah melalui master data dan konfigurasi akses/template tanpa perubahan kode inti; skenario ekspansi diuji. | NOT RUN |
| NFR-16 | Portabilitas | Data yang boleh diakses dapat diekspor dalam format terbuka CSV serta dokumen Word/PDF; backup DB dan berkas dapat dipindahkan secara terkontrol. | NOT RUN |
| NFR-17 | Waktu | Zona waktu operasional Asia/Makassar (WITA); timestamp disimpan secara konsisten dan ditampilkan sesuai zona waktu. | NOT RUN |
| NFR-18 | Konsistensi dokumen | Hasil final tidak berubah karena data master/template diedit; riwayat versi dapat ditelusuri dan diverifikasi. | NOT RUN |

## 5. Pelaksanaan UAT dan gate rilis

| UAT | Peserta | Skenario |
|---|---|---|
| UAT-01 | Super Admin/IT | tambah fakultas uji, role, periode, revoke |
| UAT-02 | Kaprodi INF dan SI, admin masing-masing | impor, draft, pengajuan, revisi usulan, validasi akademik |
| UAT-03 | Dekan dan admin FIKOM | review, approve sesuai mandat, program fakultas, shared activity |
| UAT-04 | PIC kedua prodi, mutu | realisasi, bukti, KPI dan RTL; verification dan isolation |
| UAT-05 | Kaprodi dan Dekan | LPJ masing-masing, review, Word/PDF, kolom target hidden, archive |
| UAT-06 | Fakultas, mutu, pimpinan sesuai mandat | konsolidasi lengkap/kurang sumber, dedup, snapshot pinned |
| UAT-07 | IT dan perwakilan unit | backup-restore, mobile/browser, beban, akses silang |

Gunakan data uji yang diketahui hasilnya dan format dokumen yang disahkan; catat expected vs actual, bukti, defect/severity, peserta, tanggal, versi commit dan persetujuan. Uji restore meliputi DB+file+checksum dan relasi bukti, bukan hanya backup berhasil. NFR performa dieksekusi di staging dengan dataset representatif, ukur p95, error, queue latency, resource, jumlah pengguna, dan spesifikasi mesin. Uji visual DOCX/PDF termasuk render halaman, TOC dan tabel panjang; jangan menilai file hanya dari keberadaan output.

Gate M5: seluruh 60 FR M memiliki bukti kelulusan dan review; 22 AC serta 18 NFR diperiksa sesuai kebijakan; tidak ada defect critical/high yang terbuka pada otorisasi, integritas, privasi, finalisasi atau laporan; restore lulus; mandat/format/KPI/retensi divalidasi; UAT ditandatangani. Kebutuhan S/C belum implementasi ditandai terbuka dan tidak dipasarkan sebagai tersedia.

## 6. Template hasil test

| Test ID | FR/BR/UC/AC | Commit/environment | Input fixture | Expected | Actual | Status | Evidence/defect |
|---|---|---|---|---|---|---|---|
| T-FR-ORG-01 | FR-ORG-01 / BR-01 / UC-01 / AC-01 | TBD | synthetic | tambah fakultas tanpa ubah core | TBD | NOT RUN | TBD |

Status: NOT RUN, PASS, FAIL, BLOCKED, SKIPPED (dengan alasan). PASS hanya setelah eksekusi aktual. Tautkan bukti test/CI yang tidak memuat data pribadi. Backlog boleh Done hanya setelah seluruh gate fitur terpenuhi.
