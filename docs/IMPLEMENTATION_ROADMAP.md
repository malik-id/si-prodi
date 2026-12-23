# Roadmap implementasi SI-PRODI

Tahap 7 terdiri atas milestone M0–M7, mengikuti SRS §11 (M0 tambahan bootstrap). Urutan pekerjaan bukan estimasi waktu atau persentase aplikasi. `IMPLEMENTATION_BACKLOG.md` memberi milestone penyelesaian utama untuk setiap FR; suatu FR lintas modul baru Done setelah semua cakupannya selesai, bukan setelah komponen pertama hadir.

| ID | Fokus dan keluaran | Gate utama |
|---|---|---|
| M0 | Skeleton Laravel, audit versi/kompatibilitas, lockfile, environment, CI dan baseline tests | Aplikasi kosong berjalan; DB disposable terhubung; tests/lint/build sesuai stack lulus; dokumen desain utuh; tidak ada secret |
| M1 | Organisasi, user/role/scope, periode, akademik minimum dan impor | AC-01–05, 16 (guard awal), 22 (audit akses); uji direct ID antarprodi/fakultas dan MySQL |
| M2 | Usulan, program, kategori, target, PIC, partisipasi, baseline, review/addendum | AC-06–08 untuk usulan, AC-10 bagian planning; concurrency dan artefak pengesahan usulan |
| M3 | Realisasi, bukti, KPI, evaluasi/RTL | AC-09–12, 17, 19; upload privat, deduplikasi, verifikasi dan riwayat |
| M4 | Dashboard, LPJ, Word/PDF, arsip, konsolidasi | AC-13–15, 18; AC-06/07/22 lintas LPJ; hasil historis immutable |
| M5 | Verifikasi seluruh Must Have, UAT FIKOM, keamanan, performa, restore, kesiapan operasi | 60 FR M + 22 AC + NFR wajib terpenuhi; OD produksi disetujui; AC-20/21; UAT tertulis |
| M6 | Penguatan 9 FR S, sesuai prioritas pemilik sistem | Re-test regresi; perubahan workflow/template tidak merusak baseline |
| M7 | 2 FR C dan ekspansi ke fakultas lain bila disetujui | Integrasi resmi, approval privacy/AI, onboarding unit baru tanpa fork |

## M0 — Bootstrap dan kesiapan teknis

- M0a: periksa repo, PHP/Composer/Node/MySQL; pilih versi stabil didukung dan kompatibel menggunakan dokumentasi resmi; dokumentasikan ADR teknis dan lockfiles.
- M0b: scaffold Laravel terpisah, gabung dengan hati-hati; siapkan konfigurasi auth, panel, translation id, theme awal, env dev/test, private disk, queue. Tentukan benturan migrations bawaan users/notifications dan infra tables. Jangan menerapkan domain schema secara penuh dahulu.
- M0c: smoke test, CI dengan MySQL test disposable, Pint/lint/build. Buat baseline Git jika diminta. Verifikasi script desain. Hasil: working skeleton, bukan business MVP.

## M1 — Fondasi

- M1a (UC-01): universitas, organizational_units, hierarchy history, profile/official versions; pilot seeder tanpa akun; validasi tipe parent, satu root dan tidak ada siklus; uji fakultas baru.
- M1b (UC-02/03/31): auth, role/permission/assignment, context resolver, active mandates, policy, audit; test INF vs SI, fakultas ketiga, user multiple roles, revoked, admin system not business admin. Provision akun secara aman.
- M1c (UC-04): academic periods dan unit_periods, state/locks/deadline/reopen; role and authorization request; penutupan final dicek ulang saat M4/M5.
- M1d (UC-05/06/07): student/lecturer/curriculum/course minimum; preview CSV/XLSX dan validasi per baris; idempotent import, identity unik; historis semester. Pemetaan SI dan alih jenjang berdasarkan keputusan nyata, bukan tebakan.

## M2 — Perencanaan dan approval

- M2a (UC-09/10/11): kategori/template dasar dan inheritance; document identity/version, draft programs, targets, schedules, PIC, participants; edit hanya DRAFT; preview dan mandatory fields.
- M2b (UC-12/13): workflow steps, submit, review, revise, reject/approve, append event, audit, internal notification; role/mandate, concurrent decision, idempotent transaction. Implementasikan snapshot + renderer awal untuk usulan agar syarat artefak READY dipenuhi, bukan shortcut approval.
- M2c (UC-14): addendum, authorization request, baseline immutable, active version, program tambahan/pembatalan dan jadwal; uji versi final tunggal. Link RTL disiapkan, integrasi selesai M3.

## M3 — Pelaksanaan dan evaluasi

- M3a (UC-15/16/17): realisasi append-only, transitions, progress, kontribusi, private uploads dan metadata, evidence versioning, MIME/size/quarantine; otorisasi unduhan.
- M3b (UC-18/19/20): verifikasi evidence dan hasil, katalog/target versi, min/max/zero/qualitative/NULL, aggregate per definisi, no self-verification default; TKP baseline vs tambahan. Uji populasi overlap/disjoint.
- M3c (UC-21/22): evaluasi/gap/penyebab/rekomendasi, RTL/riwayat/bukti/tenggat, carry-over ke semester baru, hubungan ke program baru. Notifikasi internal tenggat diselesaikan sesuai FR-NOT-01. Export evidence index siap untuk M4.

## M4 — Dashboard dan LPJ

- M4a (UC-23/24): scoped dashboard dan drill-down, filter, draft LPJ dari sumber versi/cut-off; bab I–VI, lampiran, narasi; target hidden default prodi.
- M4b (UC-25/27/28): submission freeze, verifikasi, review, finalisasi DOCX+PDF, immutable artifacts, retry, arsip, revisi pascafinal; same-hash historical retrieval. Test layout template, long tables, TOC, pagination; validate period close guard and audit.
- M4c (UC-26): daftar prodi wajib, source versions, dedup program/individual, aggregation per indicator, missing source exception, faculty workflow explicitly authorized, snapshot pinned. Test tambah fakultas dengan data terpisah.
- M4d: complete internal notifications, coverage cross-module FR/AC, standard reports and archive access. M2 workflow shared; no final approval without all specified guards.

## M5 — Validasi pilot

- M5a: coverage matrix, MySQL migration fresh & forward/rollback (disposable), DB-01–24, workflow and API access tests; concurrency, job fail/retry, storage and upload security.
- M5b: performance p95, load export, backup/restore DB+files, monitoring, deployment checklist on staging. No production use until controls pass.
- M5c: UAT INF/SI, Dekan, admin, mutu, PIC; reconcile output against approved templates, indicators, data, mandates. Resolve decisions in DECISIONS; record approval and known limitations. Conduct pilot only after approval.

## M6 — Should Have

FR-PER-03 copy plan; FR-DAT-04 course offering/RPS; FR-DAT-07 academic/tridharma records; FR-PLN-08 strategic mapping; FR-APR-06 configurable workflow expansion; FR-EVL-04 accreditation links; FR-DSH-04 comparative dashboards; FR-RPT-08 extra templates/versioning; FR-NOT-02 email reminders. Base safe workflow and template support already required earlier; this milestone extends configuration, not defers necessary guards.

## M7 — Could Have and expansion

FR-DAT-08 SIAKAD adapter/sync/reconciliation with actual API authorization. FR-RPT-09 AI draft narrative only from authorized scoped data, no fabrication, human review, privacy approval. Add faculties/prodi with validated master/mandates/indicators/templates; no code fork. Re-run cross-unit tests.

## Review per pull request

Each PR addresses a submilestone or one vertical slice, lists FR/BR/UC/AC and affected data, includes tests and migration impact, documents deviations and rollback, and leaves backlog status honest. User/stakeholder review required for policy changes. Gates above are proposed plan; test evidence must be generated during implementation.
