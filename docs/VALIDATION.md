# Pemeriksaan rancangan tahap 4

- Lulus pemeriksaan statis: 72 tabel, 148 FK (termasuk 2 FK siklik deferred), 95 unique keys selain PK; seluruh FK memiliki kolom target unik dengan tipe identik; indeks merujuk kolom yang tersedia.
- 7 SVG berhasil dirender Graphviz dan terurai sebagai XML; tautan relatif dokumen diperiksa. Diagram modular menyederhanakan relasi eksternal.
- 27 BR dari SRS terpetakan dalam DATABASE_INTEGRITY.md.
- Simulasi terbatas SQLite atas pola generated slot: menolak duplikasi APPROVED dan working version, mengizinkan beberapa SUPERSEDED, mengganti final tanpa final ganda. Ini **bukan** pengujian DDL MySQL.
- Tidak tersedia server MySQL pada lingkungan penyusunan; DDL, seed, query belum diuji di MySQL. Tidak ada klaim runtime, keamanan, performa, concurrency, atau kelulusan uji aplikasi. Jalankan 24 skenario di DATABASE_INTEGRITY.md setelah migration/service.

## Pemetaan kelompok FR (acuan, bukan hasil implementasi)

| Kelompok | ID SRS | Tabel dan mekanisme |
|---|---|---|
| FR-ORG | FR-ORG-01, FR-ORG-02, FR-ORG-03 | universities, organizational_units, unit_hierarchy_history, unit_profile_versions, unit_officials, program_categories, report_templates |
| FR-ACC | FR-ACC-01, FR-ACC-02, FR-ACC-03, FR-ACC-04 | users, roles, permissions, role_permissions, user_role_assignments, audit_logs; policies |
| FR-PER | FR-PER-01, FR-PER-02, FR-PER-03, FR-PER-04 | academic_periods, unit_periods, authorization_requests, documents, follow_up_records |
| FR-DAT | FR-DAT-01, FR-DAT-02, FR-DAT-03, FR-DAT-04, FR-DAT-05, FR-DAT-06, FR-DAT-07, FR-DAT-08 | students, student_semester_records, lecturers, lecturer_assignments, curricula, curriculum_cohorts, courses, curriculum_courses, course_offerings, rps_versions, academic_records, import_batches, import_rows |
| FR-PLN | FR-PLN-01, FR-PLN-02, FR-PLN-03, FR-PLN-04, FR-PLN-05, FR-PLN-06, FR-PLN-07, FR-PLN-08 | documents, document_versions, work_programs, work_program_versions, program_targets, program_schedules, program_participants, program_pic_assignments, program_standard_links, program_follow_up_links |
| FR-APR | FR-APR-01, FR-APR-02, FR-APR-03, FR-APR-04, FR-APR-05, FR-APR-06, FR-APR-07, FR-APR-08 | workflow_definitions, workflow_steps, document_review_steps, document_events, authorization_requests, document_versions, outbox_events |
| FR-EXE | FR-EXE-01, FR-EXE-02, FR-EXE-03, FR-EXE-04, FR-EXE-05 | work_programs, work_program_versions, program_realizations, program_contributions, program_pic_assignments |
| FR-EVD | FR-EVD-01, FR-EVD-02, FR-EVD-03, FR-EVD-04 | evidences, evidence_versions, evidence_reviews, realization_evidence_links, contribution_evidence_links, snapshot_evidences |
| FR-KPI | FR-KPI-01, FR-KPI-02, FR-KPI-03, FR-KPI-04, FR-KPI-05, FR-KPI-06, FR-KPI-07, FR-KPI-08 | performance_indicators, indicator_versions, indicator_assignments, indicator_target_versions, performance_results, performance_observations, performance_reviews, performance_evidence_links, report_template_versions |
| FR-EVL | FR-EVL-01, FR-EVL-02, FR-EVL-03, FR-EVL-04 | evaluations, follow_up_actions, follow_up_records, follow_up_evidence_links, program_follow_up_links, strategic_standards, indicator_standard_links, evidence_standard_links |
| FR-DSH | FR-DSH-01, FR-DSH-02, FR-DSH-03, FR-DSH-04 | unit_periods, documents, work_programs, program_realizations, indicator_assignments, performance_results, follow_up_records; queries + policies |
| FR-RPT | FR-RPT-01, FR-RPT-02, FR-RPT-03, FR-RPT-04, FR-RPT-05, FR-RPT-06, FR-RPT-07, FR-RPT-08, FR-RPT-09 | documents, document_versions, document_snapshots, report_sources, report_artifacts, report_templates, report_template_versions, snapshot_evidences, authorization_requests; render/service |
| FR-NOT | FR-NOT-01, FR-NOT-02 | notifications, outbox_events; notification job |

Total 71 ID kebutuhan fungsional terkelompok. Kebutuhan UI, integrasi, AI, keamanan, rendering, dan pengiriman notifikasi tidak selesai hanya karena tabel tersedia.
