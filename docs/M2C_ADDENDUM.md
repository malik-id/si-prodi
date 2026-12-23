# M2c — Proposal revision and addendum management

## Status and traceability

M2b.2 merged via PR #8 after CI 51245200873 passed 144 tests / 1107 assertions, 111 files Pint, MySQL migration rollback/reapply, real Word/PDF renderer and Composer audit. This slice implements FR-PLN-07, FR-APR-05/08, WF-03, TR-DOC-09/10, BR-10/11/12/15/16/17/26 and UC-14 subsets. AC-08 and actual baseline completion rates depend on M3. No requirements are declared fully complete without cross-module acceptance and institutional review.

## Pilot authorization and lifecycle

- A prodi proposal must already have an approved active version and an original baseline. Kaprodi with SELF plan.revise and current mandate requests an addendum against the exact active version and its lock_version. Reason required (3–4000 characters). Require open period/ancestor chain, verified source snapshot and actual private Word/PDF. No parallel working draft, pending request or unresolved latest REVISION_REQUIRED version.
- Explicit authorization request type ADDENDUM; one pending per unit period enforced by generated unique slot. Other request types except existing REOPEN_PERIOD remain blocked by CHECK. Request target is approved source version. Dean at current and period-snapshot faculty parent, plan.decide, different requester, authorizes or rejects with note. Authorization creates a new DRAFT from verified source and consumes the request atomically; rejecting creates no draft. Request, actor/mandate, reason, decision and time retained. No self-authorization even with dual assignments. No official faculty-level approval policy enabled.
- New migration adds document_versions.addendum_request_id (FK) and work_program_versions.removal_reason. Only ADDENDUM versions may/must have the request FK. Parent versions belong to same document; every addendum draft/revision rechecks consumed request, unit, active source, version lineage, current scope and period. Revision of an addendum preserves ADDENDUM kind and same request reference; previous submitted snapshot remains unchanged.
- Copy-on-write helper copies stable work_program_id and all versioned schedules, targets, participants and PICs; new version number monotonically increases across rejected versions too. Original plan remains APPROVED and executable pointer remains active while draft is edited, submitted, reviewed, revised or rejected. Only approved replacement becomes active. No hard delete of source or old artifacts.
- Addendum can modify existing activities (title/category/objective/schedule/target/PIC etc.), add activities with unique stable identity, remove with explicit reason or restore previously removed program. The application records REMOVED disposition, not cancellation of realization. A removed baseline activity is retained in original baseline and counted in its denominator; M3 will implement real cancellation and completion metrics. Pilot requires at least one included activity, and rejects no-op addenda (no program or narrative changes). No formal standalone cancellation request or emergency unplanned execution yet.
- Compare using stable IDs and semantic content (ignore new child row IDs and order). Classify ADDED / MODIFIED / REMOVED / RESTORED; indicate original-baseline membership and preserve removal reason. Show original baseline, source-active and proposed activity counts separately, never as realization percentages. Narrative-change flag. Full old and new program details can be viewed in respective versions. New snapshot pins authorization, source and baseline version IDs, reason, decision note, counts and change summary, and original academic snapshot rules. Historical snapshots without addendum metadata remain readable. HTML preview, DOCX and PDF include change summary; renderer QA rules remain unchanged.
- Final approval uses unchanged candidate-pair SHA-256/fingerprint + human Word/PDF QA, exact valid reviewer, non-self approval including original requester's identity, snapshot and current lineage checks. One transaction: old source APPROVED -> SUPERSEDED, new version IN_REVIEW -> APPROVED, review step PASSED, active_version_id becomes new version; baseline_version_id stays unchanged. Old approved_at, snapshot and original private archive stay intact. Notification and event/audit records committed with each authorized action. Existing initial approval remains unchanged. No final document replacement bypass. Repeated/stale actions fail.
- Requests and decisions use PeriodWriteGuard/university lock plus database unique constraints; true multi-connection concurrency testing remains pending. A new request can be made against the same still-active source after prior request or addendum rejection. An unresolved revision must be completed; explicit withdrawal/abandonment of draft or revision is not yet provided. Addendum changes are deliberately fail-closed if program_realizations schema exists or an LPJ identity for this unit exists until M3/M4 integrate actual realization/freeze constraints. Empty-pilot closure remains conservative.
- Still local/testing only. No real university data, production activation or certified digital signature. No schema baseline/design-file modifications or dependency changes. Addendum request policy, roles, deadlines, formal cancellation rules and approval template require institution review. Nonempty addendum history blocks routine migration rollback, preserving archival integrity; migrations tested on disposable MySQL only.

## Local use

```bash
git fetch origin
git switch feature/m2c-addendum
composer install
npm ci
php artisan migrate
php artisan db:seed --class=AccessCatalogSeeder
php artisan config:clear
npm run build
php artisan serve --host=127.0.0.1
```

Install renderer dependencies per [M2b.2 Export & Approval](M2B2_EXPORT_APPROVAL.md). Use only local development database. From an approved prodi plan, choose Rencana aktif yang disahkan / permohonan addendum. Kaprodi submits reason; Dean opens scoped notification or review page and authorizes draft (not final approval). Editor edits draft, enters removal reasons, checks comparison, then Kaprodi submits. Dean reviews, prepares candidate Word/PDF, checks both, and approves addendum as the active version. Follow historical baseline link for unchanged archived plan.

## Tests

Five additional scenarios in ProposalWorkflowTest (149 total planned): full authorized addendum including removal/change/new program, revision, real render and immutable baseline/archives; wrong actor, duplicate and self-authorization; rejected authorization and replay; no-op and missing removal reason; rejected addendum and subsequent new version. Regression suite includes prior M0–M2b.2. CI rolls back/reapplies eight migrations on empty disposable database; verify actual results at exact commit. M3 must integrate execution guards before allowing real data and addendum/realization coexistence.

## M3a.1 update
CI 51250567533 passed 149 tests / 1184 assertions and PR #9 merged. [M3a.1 Execution](M3A1_EXECUTION.md) replaces the schema-existence addendum block with same-owner actual-history detection; execution and pending addendum are mutually exclusive in pilot. Subject to M3a.1 CI gate.
