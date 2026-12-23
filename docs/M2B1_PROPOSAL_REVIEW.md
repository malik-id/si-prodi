# M2b.1 — Proposal submission, review and revision

## Status and traceability

M2a merged after CI 51236070571 (122 tests, 915 assertions). This slice implements FR-APR-01/02/03/04/07/08 and FR-NOT-01 subsets, WF-02 TR-DOC-02–05/08, BR-08/09/10/15/26, UC-12/13. AC-06/07 remain incomplete: final approval and verified artifacts are deliberately blocked. M2b.2 must implement real DOCX/PDF rendering, private storage and validation; M2c handles approved-plan addenda.

## Pilot workflow

- Explicit Super Admin configuration through Review & Notifikasi, per prodi. Requires open period root and child, current parent equal to frozen parent. Single step DEAN/PARENT, different requester. No implicit activation, no workflow for faculty proposals. Configuration is a local pilot assumption, not official mandate. Existing unsupported configurations cannot be overwritten. Multi-stage editor and official policy remain pending.
- Only Kaprodi with active SELF plan.submit may submit. Admin Prodi prepares draft; Dekan has plan.review and plan.decide DESCENDANTS, and exact matching step role/current and historical parent are rechecked on each action. Self-review prohibited even with another role assignment. Reviewer must exist with both permissions at submit. FacultyQuality reads only; Super Admin does not gain business edit or decision.
- Requires latest DRAFT, matching lock_version, open ancestor chain, active catalog/template, complete narrative/programs/schedules/targets and primary PIC, valid PICs and participants. Late submission explicitly flagged in pilot snapshot; no institutional deadline exception policy assumed. Academic summary records counts at cut-off, not complete population; current profile version and names pinned. Validation and write occur inside PeriodWriteGuard transaction.
- Submit creates a canonical JSON SHA-256 snapshot (document/version/unit, profile version and values, aggregate academic facts, template, narrative, program versions and children, actor and cutoff), active review step, status SUBMITTED and event. Frozen preview for all non-draft versions uses verified snapshot, never live names/academic facts. Historical versions addressable through scoped routes. No raw student identities in snapshot. If snapshot missing, mismatched or tampered, refuse read/review. The snapshot hash is an integrity check, not a digital signature.
- SUBMITTED -> IN_REVIEW; comment while IN_REVIEW; request revision from SUBMITTED/IN_REVIEW; reject from IN_REVIEW, with reasons 3–4000 chars. Terminal review step STOPPED on revision/reject. No edit of submitted version. REVISION_REQUIRED -> new DRAFT copied from verified frozen content, parent_version_id retained, version number incremented, stable work_program identities, new child rows. Rejected version cannot be revived. Latest version and lock_version prevent replay/stale decisions; database unique slots protect working/final version. No multi-connection race test yet.
- Approve action always fails closed, even for valid Dean/IN_REVIEW. No APPROVED status, baseline pointer or active final pointer set. report_artifacts and outbox_events schemas present for next slice; no fabricated READY artifacts. No official document issuance, signature, final decision or production deployment.
- Internal notification records use recipient/event unique key and are committed atomically with document events. No email/external delivery. Inbox and mark-read link enforce active plan.read scope and recipient. Outbox dispatch, deadline reminders, delivery retry and independent notification failure handling remain M2b.2/M4. Review notes stored as escaped text and only accessible in authorized document scope; audit metadata excludes narrative, notes and personal data.
- Eight baseline tables added via migration: workflow_definitions, workflow_steps, document_review_steps, document_events, document_snapshots, notifications, outbox_events, report_artifacts. Rollback/reapply seven domain migrations. Existing period empty-pilot closure still denies any document or academic facts in subtree. Existing global LPJ freeze placeholder remains. Design baseline and dependency locks unchanged.

## Local use

```bash
git fetch origin
git switch feature/m2b-review
composer install
npm ci
php artisan migrate
php artisan db:seed --class=AccessCatalogSeeder
php artisan config:clear
npm run build
php artisan serve --host=127.0.0.1
```

Use only localhost development database. Ensure open periods, prodi Kaprodi/Admin, faculty Dean and active PIC accounts. Initialize M2a catalog, then configure a prodi pilot workflow from Super Admin context in Review & Notifikasi. Complete draft, log in as Kaprodi and submit. Log in as Dean, use inbox to review, comment/request revision/reject. Create revised draft from original revision-required version as prodi editor. No real student or staff data, no production use.

## Validation

19 new ProposalWorkflowTest scenarios plus 122 prior tests. Covers explicit config, incomplete and unconfigured submission, unauthorized admin, snapshot creation and stable preview, duplicate submission, missing/revoked reviewer, comment/revise/reject, copy-on-write and re-submit, final approval block, self-review, faculty policy block, stale decision, tamper and HTTP scope/notification. Verify actual CI on exact commit before merge. Mandatory next gate: artifact generation and validation, final decision transaction, concurrent approval tests, formal policy and production security review.

## M2b.2 update
See [M2b.2 Export & Approval](M2B2_EXPORT_APPROVAL.md). M2b.1 final CI 51243845147 passed 141 tests (1051 assertions); PR #7 merged. Final approval limitation is addressed in the next development slice subject to its CI gate.
