# Integritas Database, Authorization dan Transaksi — SI-PRODI
Versi 1.0 | Draft desain | 23 Desember 2026

## 1. Pemisahan tanggung jawab DB dan aplikasi
DDL menyediakan PK, FK, UNIQUE, CHECK dan indeks. DB tidak mengetahui pengguna HTTP atau izin per unit. Laravel wajib menjalankan autentikasi, Policy, unit-scope resolver, validasi state transition, validasi domain, dan transaksi. Filter UI tidak cukup. Tidak ada klaim row-level security bawaan MySQL. Tidak boleh memakai input unit klien sebagai bukti otorisasi.

- Setiap permintaan: resolve actor user_id + role assignment aktif (valid_from <= now < valid_to; revoked_at NULL), permission aksi dan scope; verifikasi akses objek menggunakan owner unit atau unit_periods dan hierarki/partisipasi yang sah. Role DESCENDANTS dengan read tidak berarti edit. Untuk data historis gunakan unit periode dan kebijakan akses historis yang disahkan; pemindahan prodi tidak otomatis memperluas akses dokumen lama.
- Unit type dan organisasi: root universitas tidak mempunyai induk; faculty → university; study program → faculty. Tolak siklus, overlap histori efektif, hubungan lintas universitas. Lock unit ketika mengubah induk. Unit_period parent harus satu universitas/periode dan induk yang berlaku sesuai kebijakan. `valid_to` eksklusif; one-open-slot bukan pencegah seluruh overlap interval. Validasi interval semua histori (profil/jabatan/mandat) di service.
- Data akademik: master mahasiswa/kurikulum/prodi konsisten; mahasiswa satu status semester pada satu institusi, dosen unik meski lintas penugasan. Lecturer assignment harus institusi sama dengan unit_period. Kurikulum/mata kuliah hanya unit STUDY_PROGRAM. Jalur masuk dan status mahasiswa berdasarkan kamus resmi. Angkatan Informatika 2023–2025 → kurikulum 2023, angkatan 2026 → kurikulum 2026; jalur alih jenjang mengikuti keputusan resmi; jangan menyalin pemetaan ke SI tanpa verifikasi. Pemetaan angkatan/jalur masuk merupakan data, bukan kode aplikasi.
- Kategori, standar, template, KPI dan workflow dipilih dari unit sendiri atau ancestor yang sah; override kode terdekat dengan versi berlaku. Cek tipe template/versi workflow sesuai document_type. Dilarang referensi master lintas institusi. Role/grant assignment dibatasi mandat delegator, periode, scope dan izin; tidak boleh privilege escalation.
- Dokumen: proposal_document_id harus jenis PROPOSAL; baseline_version_id hanya versi usulan pertama disahkan dan tidak boleh berubah. active_version_id harus versi APPROVED yang sama dokumen. Semua versi/subrecord hanya editable saat DRAFT; konten setelah submit immutable; perubahan status hanya melalui state machine. Version kind sesuai jenis dokumen (ADDENDUM usulan, REVISION LPJ/usulan). Version_no dan sequence_no > 0, monotonik, ditetapkan di service (beberapa kolom unsigned saja belum cukup). Hapus draft via service setelah verifikasi tidak ada referensi resmi; master/final tidak dihapus rutin.
- Program: jadwal dan aktivitas terkait periode; pengecualian lintas tanggal sah dan diaudit. Peserta satu periode/institusi, prodi peserta di bawah fakultas yang diizinkan, tidak menggandakan pemilik. PIC aktif/berwenang pada owner atau participant. Kegiatan baseline selalu termasuk denominator meskipun dihapus dari rencana aktif; gunakan disposition atau versi tanpa keanggotaan; jangan DELETE identitas program. ADDENDUM bukan perubahan baseline.
- Realisasi: append-only sequence; pilih catatan terbaru yang resmi (official=TRUE) untuk dashboard resmi; draft tambahan tidak mengalahkan catatan resmi terakhir. Status selesai harus progress 100, hasil/luaran nonkosong dan bukti tersedia/pengecualian sah; status dalam proses umumnya <100, transisi harus sesuai WF-04; status tunda/batal punya alasan nonkosong. Batal, koreksi final, official promotion, perubahan target memerlukan otorisasi sesuai aturan. `official` ditetapkan server; jangan mempercayai nilai klien. Kontribusi peserta tidak boleh mengubah status kegiatan pemilik.
- Bukti: link harus diotorisasi berdasarkan relasi owner/participant/reviewer; file privat, scan malware, MIME dan hash; external URL divalidasi skema, akses/SSRF bila diambil server. Bukti hasil, kontribusi, RTL, standar dan snapshot harus berada pada konteks yang sah. Verified FILE harus CLEAN. Koreksi berkas membuat versi baru; revisi metadata substantif juga versi baru. `snapshot_evidences` memuat status saat snapshot sehingga revokasi berikutnya tidak mengubah dokumen lama.
- KPI: definisi dan target disahkan dan immutable; target baru melalui versi baru. Hasil terbaru adalah versi tertinggi pada assignment (target yang sah/aktif); bila hasil baru belum terverifikasi, label pending, jangan tampilkan hasil lama sebagai hasil terbaru tanpa label historis. Koreksi membuat versi hasil baru; review event append-only. Target kosong dibedakan dari 0. `UNMEASURED` tidak memiliki aktual; `MET`/`NOT_MET` hanya bila evaluabel. Rubrik dan formula harus kode metode yang di-whitelist, tidak menjalankan kode dari input. Jika denominator nol/null, N/A. Sumber dan unit konsisten, reviewer berbeda bila kebijakan berlaku; hasil resmi memerlukan validasi aktual dan bukti/pengecualian.
- Agregasi: gunakan ID program/orang/observasi yang stabil; observasi hanya gabung ketika definisi, satuan, populasi, periode, cut-off dan metode sebanding. Untuk populasi overlap, dedup observasi yang dapat dibuktikan; jika tidak, hasil manual terverifikasi atau N/A. Jangan SUM persentase. `academic_records` dengan data_level=AGGREGATE tidak boleh dijumlah tanpa pembuktian disjoint; identity_key untuk data ITEM.
- Evaluasi dan RTL: referensi kegiatan/hasil harus satu scope yang sah; jika keduanya NULL adalah temuan umum unit. Carry-over memakai ID follow_up_actions sama, buat follow_up_records baru pada unit/periode yang sah (default unit sama). Periode asal melalui evaluation. Overdue turunan; tidak menutup RTL secara otomatis. Bukti atau otorisasi penyelesaian, alasan batal/reopen.
- Penguncian LPJ (BR-13): saat submit, snapshot dibekukan; ruang kerja unit/periode dengan LPJ SUBMITTED/IN_REVIEW terkunci untuk koreksi data yang dicakup. Status APPROVED juga tidak mengizinkan koreksi substantif atas periode yang dilaporkan tanpa otorisasi revisi. Periksa relasi pemilik/kontribusi: perubahan kegiatan bersama tidak boleh mengubah data yang dibekukan unit peserta tanpa proses koordinasi/revisi. Snapshot historis tetap immutable. Buka koreksi yang diotorisasi pada versi revisi, bukan edit snapshot lama. Gunakan lock pada unit_period dan dokumen agar submit/ubah data tidak race.
- Konsolidasi: sumber LPJ adalah versi dokumen tipe LPJ dari prodi anak pada periode yang sama. Status FINAL harus pernah disahkan dan merupakan versi final yang dipilih; saat finalisasi baru cek apakah sumber masih final aktif atau telah berganti, minta refresh/pengecualian. Setelah fakultas final, sumber boleh SUPERSEDED tanpa mengubah arsip. EXCEPTION mensyaratkan authorization request APPROVED/CONSUMED yang sesuai objek, unit dan versi, alasan serta payload sementara yang dibekukan. MISSING hanya boleh pada draft; guard finalisasi wajib. Rekap kegiatan fakultas dari pemilik, bukan menjumlah partisipasi. Simpan source_versions dan cut-off dalam payload.
- Authorization requests: target yang diperlukan berdasarkan request_type, scope dan mandat diperiksa. Pemohon/approver terpisah bila diwajibkan. Status CONSUMED hanya setelah aksi sah berhasil dalam transaksi yang sama; audit mengaitkan request_id dengan objek/event. Pengecualian tidak boleh melewati authorization/security. Otorisasi penggunaan berulang harus spesifik secara kebijakan, bukan reuse otomatis. Penutupan/pembukaan periode memerlukan otorisasi dan audit; status unit/periode dan periode induk harus mengizinkan edit.
- Report artifacts: draft preview sebelum submit boleh dibuat sementara dari data live dengan watermark DRAFT; snapshot permanen dibuat pada submit. Preview setelah submit memakai snapshot. Final hanya ketika DOCX dan PDF READY, hash cocok, render tervalidasi, serta mandat approver saat commit sah. Staging private, retry idempotent. File READY final tidak ditimpa. Tidak ada hard-delete referensi final. Approval internal bukan tanda tangan elektronik tersertifikasi.
- Audit: riwayat append-only pada aplikasi, log tanpa password/token/PII berlebih; DB role aplikasi least privilege dan mekanisme backup/restore. Terapkan retensi, purging aman atas data sementara impor/file orphan sesuai kebijakan. Untuk audit tamper-evident/immutable storage produksi perlu kebijakan tambahan; DDL ini belum memberikan jaminan tamper-proof terhadap DB admin.

## 2. Transaksi finalisasi dokumen (WF-02/WF-03/WF-07/WF-08/WF-09)
Pseudocode (bukan kode Laravel siap jalan):

```text
submit(draft, actor):
  begin
  lock unit_period, documents, draft_version (urut lock deterministik)
  authorize actor, state DRAFT, periode terbuka, template/mandat lengkap
  validasi isi, sumber, bukti dan pengecualian; recheck versi/lock_version
  hitung data, simpan snapshot canonical + sha256 + indeks bukti
  materialize review steps; set SUBMITTED; tulis event dan outbox
  commit

finalize(version, approval_actor, event_key):
  prepare private artifacts asynchronously from immutable snapshot
  begin
  lock unit_period, documents, version, active review step
  verify event_key, lock_version, IN_REVIEW, active last step
  verify current authority, separation of duties, guards, both artifacts READY
  if current approved exists: set old status SUPERSEDED
  set version APPROVED; set documents.active_version_id = version.id
  if PROPOSAL and baseline is NULL: set baseline_version_id = version.id
  mark last step PASSED; append document_event, audit, outbox
  commit
```

Urutan SUPERSEDED sebelum APPROVED baru diperlukan karena UNIQUE approved_slot. Semua perubahan tersebut di satu transaksi; jika gagal, rollback menjaga final lama aktif. Job ekspor gagal tidak mengubah status bisnis; event pending dan outbox diretry. Pada retry/commit cek kembali otorisasi dan versi. Versi kerja ditentukan oleh generated working_slot; versi REVISION_REQUIRED tidak dapat diedit dan draft baru boleh dibuat. Pada perubahan target KPI gunakan transaksi analog untuk menggantikan target APPROVED. Untuk beberapa unit (kegiatan bersama/konsolidasi), urutkan lock berdasarkan ID untuk mengurangi deadlock; retry transaksi dengan idempotency key yang sama.

## 3. Query operasional referensi
`database/reporting_queries.sql` memuat contoh query baseline, agregasi dan deteksi kelengkapan. Gunakan hanya setelah scope tervalidasi. Query live bukan sumber ekspor LPJ yang sudah final; ekspor historis memakai snapshot/artefak versi tetap.

## 4. Aturan bisnis dan implementasi
| ID | Tabel/guard utama |
|---|---|
| BR-01 | organizational_units, unit_hierarchy_history, unit_periods; guard tipe dan histori |
| BR-02 | user_role_assignments, role_permissions, unit_periods; policy server |
| BR-03 | permissions/scope per aksi dan policy setiap endpoint |
| BR-04 | academic_periods, documents, document_versions UNIQUE |
| BR-05 | academic_periods, unit_periods, authorization_requests, audit_logs |
| BR-06 | versi master, FK RESTRICT, nonaktif, snapshot |
| BR-07 | students, student_semester_records, lecturers, lecturer_assignments; dedup |
| BR-08 | workflow_steps, document_review_steps, document_events, guard mandat |
| BR-09 | workflow_definitions, workflow_steps; finalisasi fakultas dikonfigurasi |
| BR-10 | document_versions, work_program_versions, document_snapshots; guard immutable |
| BR-11 | work_programs, program_realizations.official, authorization_requests |
| BR-12 | baseline_version_id, program_realizations.reason, authorization_requests |
| BR-13 | program_pic_assignments, unit_periods, document_versions/snapshot; freeze service |
| BR-14 | work_programs, program_participants, program_contributions; distinct ID |
| BR-15 | user_role_assignments, document_review_steps, document_events; separation guard |
| BR-16 | authorization_requests, documents, document_versions; transaksi pointer |
| BR-17 | documents.baseline_version_id, work_program_versions, program_realizations |
| BR-18 | performance_results nullable, reason_code; NULLIF penyebut |
| BR-19 | indicator_versions, indicator_target_versions, performance_results |
| BR-20 | direction dan method_config; evaluasi tanpa pembagian nol |
| BR-21 | performance_observations, indicator_versions, report_sources; dedup/metode |
| BR-22 | performance_results.verification_status/evaluation_status; coverage |
| BR-23 | report_template_versions.display_config, indicator_target_versions |
| BR-24 | document_snapshots.payload, narrative_json, validasi narasi |
| BR-25 | report_sources, authorization_requests, finalisasi guard |
| BR-26 | document_snapshots, snapshot_evidences, report_artifacts, template_version |
| BR-27 | evaluations, follow_up_actions, follow_up_records, program_follow_up_links |

## 5. Rencana uji DB dan service (belum dieksekusi di MySQL)
| ID | Skenario | Hasil |
|---|---|---|
| DB-01 | Dua unit dengan kode sama di universitas sama | UNIQUE menolak |
| DB-02 | Periode unit lintas institusi | FK menolak |
| DB-03 | Relasi unit anak ke diri sendiri, induk salah tipe, interval overlap | Guard menolak |
| DB-04 | Dua PROPOSAL unit/periode sama | UNIQUE menolak |
| DB-05 | Dua DRAFT atau APPROVED pada dokumen sama | UNIQUE generated slot menolak |
| DB-06 | Pointer final ke versi dokumen lain | FK menolak |
| DB-07 | Versi program dari proposal berbeda | FK menolak |
| DB-08 | Program peserta semester berbeda | Guard menolak |
| DB-09 | Update isi SUBMITTED/APPROVED lewat API/job | Guard menolak |
| DB-10 | Progress -1 atau 101, selesai 80% | CHECK menolak |
| DB-11 | Selesai tanpa bukti/otorisasi | Guard menolak |
| DB-12 | Dua finalisasi paralel pada versi yang sama | Satu commit; event idempotent; final tunggal |
| DB-13 | Pengguna INF mengakses berkas SI langsung | Policy menolak tanpa bocor metadata |
| DB-14 | Kegiatan bersama dua prodi | Satu ID pada rekap fakultas |
| DB-15 | Tambah kegiatan setelah persetujuan | Baseline awal tidak berubah |
| DB-16 | Denominator nol, aktual NULL dan aktual 0 | N/A, belum terukur dan 0 dibedakan |
| DB-17 | 18/20 dan 1/2 populasi disjoint | 19/22 = 86,36% |
| DB-18 | Perubahan master setelah laporan final | Hash snapshot dan file tetap |
| DB-19 | LPJ fakultas dengan sumber MISSING | Finalisasi ditolak tanpa pengecualian sah |
| DB-20 | Carry-over RTL | ID asal tetap dan catatan semester baru dibuat |
| DB-21 | Upload bukti versi pengganti | Snapshot lama masih menunjuk versi asli |
| DB-22 | Revisi hasil KPI terverifikasi | Versi baru belum terverifikasi; lama tetap historis |
| DB-23 | Role dicabut saat job finalisasi berjalan | Commit final ditolak |
| DB-24 | Kegagalan render PDF | Status IN_REVIEW dan artefak retry tanpa final ganda |

## 6. Referensi teknis
- MySQL 8.0 Reference Manual: CHECK Constraints: https://dev.mysql.com/doc/refman/8.0/en/create-table-check-constraints.html
- Foreign Key Constraints: https://dev.mysql.com/doc/refman/8.0/en/create-table-foreign-keys.html
- Generated Columns: https://dev.mysql.com/doc/refman/8.0/en/create-table-generated-columns.html

CHECK enforced sejak 8.0.16; gunakan rilis MySQL yang masih didukung dan uji di versi server produksi. FK default NO ACTION/RESTRICT; tidak ada cascade. DDL tidak dirancang sebagai migration MariaDB tanpa adaptasi, khususnya collation dan generated column. Tidak menonaktifkan foreign_key_checks.
