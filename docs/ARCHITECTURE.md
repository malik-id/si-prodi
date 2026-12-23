# Arsitektur implementasi Laravel — SI-PRODI

Versi desain 1.0 (Tahap 6). Rancangan ini bukan klaim bahwa kelas atau endpoint sudah tersedia.

## 1. Bentuk aplikasi

Modular monolith, satu deployment web, satu MySQL, private storage, queue worker dan scheduler. Modul berbagi transaksi DB tetapi memiliki batas tanggung jawab. Hierarki organisasi direpresentasikan dalam data, bukan database per prodi. Gunakan unit/period scope yang eksplisit pada seluruh query bisnis. Hindari microservices pada MVP.

```mermaid
flowchart TD
    A[Browser / Filament / Livewire] --> B[Session dan autentikasi]
    B --> C[Context resolver dan Policy]
    C --> D[Actions / Application Services]
    C --> E[Scoped Query Objects]
    D --> F[(MySQL InnoDB)]
    E --> F
    D --> G[Private Storage]
    D --> H[Transactional Outbox]
    H --> I[Queue Worker]
    I --> C
    I --> J[DOCX / PDF renderer]
    J --> G
    I --> F
```

## 2. Struktur kode yang diusulkan

Gunakan konvensi Laravel. Nama berikut contoh lokasi; pilih sesuai versi Filament dan catat perubahan.

```text
app/
  Models/                     # Eloquent; relasi, cast
  Enums/                      # status sesuai schema
  Policies/                   # izin aksi + scope + objek
  Actions/
    Organization/
    Academic/
    Planning/
    Approval/
    Execution/
    Evidence/
    Performance/
    Evaluation/
    Reporting/
  Services/
    Access/                   # ScopeResolver, PermissionResolver
    Reporting/                # snapshot, rendering, consolidation
    Storage/                  # private files, validation
  Queries/                    # scoped read models / aggregates
  DTOs/                       # input kompleks
  Jobs/                       # imports, exports, outbox delivery
  Http/Controllers/           # endpoint non-panel (mis. private download)
  Http/Requests/
  Filament/                   # resources/pages/widgets per versi
  Providers/
config/
  siprodi.php                # nonsecret configuration defaults
lang/id/
resources/views/
routes/
database/
  migrations/                 # sumber skema executable setelah M0
  seeders/
  factories/
  schema.mysql.sql            # desain awal, bukan bagian migrate otomatis
  schema_manifest.json
  seed.pilot.sql
  reporting_queries.sql
tests/
  Unit/
  Feature/
  Integration/                # DB nyata, konkurensi, artefak
  Browser/                    # E2E app; pilih runner
  test_prototype.py           # demo saja
```

Tidak perlu membuat semua folder kosong. Buat kelas saat ada vertical slice. Gunakan DI dan API framework, bukan framework kedua di dalam Laravel.

## 3. Batas tanggung jawab modul

| Modul | Kebutuhan | Service/action contoh | Data utama |
|---|---|---|---|
| Organization | FR-ORG, FR-PER | RegisterUnit, ChangeUnitParent, OpenPeriod, ClosePeriod | organizational_units, unit_hierarchy_history, unit_periods |
| Access | FR-ACC | ResolveContext, AssignRole, RevokeRole | users, roles, permissions, user_role_assignments |
| Academic | FR-DAT | PreviewImport, CommitImport, AcademicRecap | students, curricula, lecturer_assignments, import_batches |
| Planning | FR-PLN | SaveDraftProgram, LinkParticipant, CreateAddendum | documents, work_programs, work_program_versions, program_targets |
| Approval | FR-APR | SubmitDocument, ReviewDocument, FinalizeDocument | document_versions, review_steps (document_review_steps), document_events, authorization_requests |
| Execution | FR-EXE | RecordRealization, RecordContribution, CancelProgram | program_realizations, program_contributions |
| Evidence | FR-EVD | UploadEvidence, VerifyEvidence, DownloadEvidence | evidences, evidence_versions, evidence_reviews, *_evidence_links |
| Performance | FR-KPI | AssignIndicator, CalculateAchievement, VerifyResult, AggregateKpi | indicator_assignments, indicator_target_versions, performance_results |
| Evaluation | FR-EVL, FR-PER-04 | RecordEvaluation, CarryForwardAction, CloseFollowUp | evaluations, follow_up_actions, follow_up_records |
| Reporting | FR-RPT, FR-DSH | BuildSnapshot, ConsolidateFaculty, RenderArtifacts, DashboardQuery | document_snapshots, report_sources, report_artifacts, snapshot_evidences |
| Audit/Notification | FR-ACC-04, FR-NOT | AppendAudit, DispatchOutbox, ListNotifications | audit_logs, notifications, outbox_events |

Names are illustrative; use exact physical table names in schema manifest. Cross-module writes go through action/service contracts; no direct state mutation from UI. Shared audit/outbox persisted in the same transaction as business state. Document and workflow states shared across planning and reporting.

## 4. Kontrak akses dan request

1. Authenticate account; reject inactive/revoked session.
2. Resolve selected active role assignment and allowed unit scope on server. Effective hierarchy/mandate uses date or period as required by BR. Do not union unrelated permissions from another unit to form a stronger grant.
3. Load target via scoped query. Check policy for action and exact object; validate period and workflow guards inside action. Server derives owner/audit fields. Filament relationship search and bulk actions use the same scope.
4. Return UI/result without unauthorized fields. Record appropriate audit events. On job execution, reconstruct authorized context and revalidate authority where required.

Illustrative endpoint contracts (not mandatory REST for all panel actions):

| Operation | Contract | Authorization |
|---|---|---|
| Context | POST selection of assignment, period | active assignment + allowed period |
| Plan submit | POST document version action; expected lock_version | plan.submit + owner + DRAFT + open period |
| Decision | POST version/step decision; expected lock_version + event key | plan.decide/report.decide + active review step + mandate |
| Evidence download | GET by evidence version identifier | evidence.download + owner/shared access + verified availability as policy permits |
| Export | POST request by document version | report.export + scope + immutable snapshot where final |
| Artifact download | GET artifact ID | report.read/export policy + source version access |

Error mapping proposed: invalid fields 422; denied 403 or scoped not-found 404 (consistent); stale version/transition conflict 409; async accepted 202 with job state when API used. Do not return storage paths or sensitive error trace. UI maps errors to Indonesian text. In all mutations with concurrency use transaction and stable event/idempotency key where specified.

## 5. Persistence and migration strategy

Start from `database/schema_manifest.json` and `schema.mysql.sql`; confirm target MySQL version. Generate/review migrations module by module, including generated columns, CHECK, composite FK, and unique keys; defer cyclic FKs until both sides exist. Use raw SQL within migration only when schema builder cannot express exact semantics, document rollback and test. Framework infra migrations for sessions/cache/jobs/password_reset_tokens may add tables; count of 72 is domain design, not maximum production count. Do not duplicate users or notifications. Use canonical migration path only. Capture schema diff against manifest with approved deviations; run `information_schema` checks on clean disposable MySQL. SQL sample seed is one-time and contains no users/permissions; implement idempotent seeder with permission mapping reviewed by institution.

## 6. Reporting pipeline

`BuildSnapshot` resolves approved baseline/active versions, exact data cut-off, verified KPI, evaluations, RTL, sources, evidence versions and template. Serialize canonical JSON deterministically (stable key and array ordering, decimal representation, timestamps); record SHA-256. Store source refs, not live mutable objects. Render with adapters `DocxRenderer`/`PdfRenderer` from same snapshot; use pinned template version and renderer version, private staging, checksum and layout checks. Record READY/FAILED independently of business status. Finalize only after both required formats are ready and workflow guards are valid. A final artifact is never overwritten. Retry job via outbox with stable key; orphan staging cleanup via controlled retention. Historical download serves saved artifact. If regenerating, use same snapshot/template and label separately; do not assume byte-identical renderer output if environment differs. Preserve originals.

## 7. Security and operational topology

Production: HTTPS reverse proxy → PHP application (least privilege) → MySQL restricted network; queue and scheduler; private object/filesystem storage; encrypted backups of DB and files. Dev/test/staging separated. Never expose storage root or backup to public. Set app debug false; secrets outside repo. Malware scanner and quarantine must be operational before user evidence uploads go live. Health checks must not expose internal data. Add metrics for queue failures, DB performance, disk, render failures and authorization errors; do not log sensitive payloads. See ENVIRONMENT and TEST_PLAN.
