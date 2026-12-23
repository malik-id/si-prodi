# M2a — Planning Management (draft usulan)

## Status and traceability

M0–M1d merged after CI 51234970677 (100 tests / 748 assertions). M2a adds the first planning slice: FR-ORG-03, FR-PLN-01/02/03/04/06, UC-09/10/11, WF-02 TR-DOC-01, BR-02/03/04/06/10/14 and AC-02/06/10/16/22 subsets. No FR is marked Done until the complete cross-module acceptance tests and institutional review.

## Database

Eleven baseline tables: program_categories, report_templates, report_template_versions, documents, document_versions, work_programs, work_program_versions, program_schedules, program_targets, program_participants, program_pic_assignments. Restores deferred same-document baseline/active pointer FKs and authorization_requests document/program target FKs. The existing authorization request CHECK still restricts requests to REOPEN_PERIOD. New tables use baseline MySQL DDL and migration is canonical. Rollback removes dependent FKs in reverse order. Existing design files and dependency locks are preserved.

## Pilot rules and scope

- Root Super Admin has a separate plan.catalog.manage SELF permission (47 catalog permissions total), no automatic plan.read or plan.edit. Initialize via an open university unit period, idempotent. Seed B01–B11 version 1 (including Kemahasiswaan, not alumni), plus PROPOSAL-PILOT template version 1. Existing differing content is rejected, not overwritten. Default categories and template inherited by faculty/prodi via frozen period root. These categories are treated as institutional mandatory defaults for pilot; local override/extra category administration, template editor, and official template approval pending. JSON template resource hash pinned. No actual document signing or DOCX/PDF export; printable HTML preview only.
- Kaprodi/Admin Prodi read/edit SELF; Dekan/Admin Fakultas read DESCENDANTS, edit SELF; Penjaminan Mutu Fakultas read DESCENDANTS only. No plan submit/review/decide/revise permission is granted yet; only future workflow can transition status. PIC has no unit-wide plan read/edit. Scope intersection uses current mandate and period hierarchy. Catalog init and all writes run through PeriodWriteGuard, transactions and organization locks. Server resolves owner, period, document and version; never trusts ownership fields from form.
- One unique PROPOSAL identity per unit_period. Only initial DRAFT created; repeat create returns same draft. Parent references/version numbers and unique working/final slots enforce versioning foundation. baseline_version_id and active_version_id remain NULL until actual approval. Later revision/addendum copies prior versions through M2b/M2c; no revision simulation here.
- DRAFT only may edit content. Every write requires expected lock_version and increments it when content changes; stale form denied. Save title/objective/output plus category, code (stable, unique per unit_period), priority, optional background and resource support. No financial transactions. Removed draft programs marked REMOVED, not hard deleted; restoration retains same identity. Draft children may be replaced atomically within draft only. Final records are not mutable through this service.
- Multiple schedules, targets and PICs (up to 20 rows each); dates within academic semester; numeric nonnegative target (including zero) requires unit, or qualitative target text only. This is a provisional planning field rule; approved exceptions for activities outside semester and KPI definitions follow later. Target fields remain stored even if LPJ hides target columns.
- Shared activity is owned by faculty, one stable work_program ID with distinct child prodi participants in the same OPEN snapshot period and current scope. Participant contribution planned text. Active explicit PIC role mandate at owner or selected participant is checked on save; one primary owner PIC required for completeness preview. Participant-facing contribution access, shared-activity approval and actual consolidation follow M2b/M3/M4. Prodi cannot forge sibling participants or read entire faculty proposal by being a participant.
- Draft preview uses template sections and stored plan content. Academic context entered manually with verified data; no fabricated counts, auto snapshot or official data prefilled. Completeness checklist includes narrative, included activities, schedules, targets, main PIC and current eligible PIC/participants. It is not submission authorization. Only HTML/print preview with DRAFT/pilot label; no official signature, document issuance or PDF generation service.
- Academic writes continue with proposal drafts. Until scoped LPJ freeze guard is integrated, existence of any LPJ identity anywhere blocks academic writes conservatively. Empty-pilot period closure requires no document, program, student/lecturer semester facts or import batches in selected subtree. Unknown downstream business tables still block closure until actual completeness guard exists.
- Development/testing only. No data institution actual, production activation, no dependency changes. Institution approval of workflow, category/template override, deadline exceptions, eligibility policy, full concurrency/browser E2E/security tests remain pending.

## Local use

```bash
git fetch origin
git switch feature/m2a-planning
composer install
npm ci
php artisan migrate
php artisan db:seed --class=AccessCatalogSeeder
php artisan config:clear
npm run build
php artisan serve --host=127.0.0.1
```

Use the existing localhost development DB and M1 account/period workflow, not production. Open calendar via Super Admin, select root mandate, go to Usulan program kerja and initialize catalog using an OPEN root period. Log in as Kaprodi/Admin Prodi or Dekan/Admin Fakultas, select own assignment, choose unit and semester, create draft, add narrative and activities. Create active PIC accounts/mandates in M1b workspace first if needed. Use faculty context for shared activities. Preview and print are for review only. No submit button yet.

## Testing and remaining scope

22 PlanningTest scenarios exercise catalog inheritance/idempotency, unique draft, role/scope, narrative/preview, multiple schedules/targets including zero, stale lock, invalid category/schedule/target, remove/restore, non-draft immutability, faculty/shared ownership, PIC mandate, closed unit, academic regression, same-document FK, parallel periods, expired mandate readiness, foreign program ID and HTTP form/preview. CI runs all previous 100 + 22 new tests, rollback/reapply six migrations, Pint, audit and locked dependencies. Verify exact CI result before merge. M2b: submission/review/decision, authorization, notifications and copy-on-write; M2c: approved baseline/addendum and workflow history. Later RTL links, strategic mapping, automatic academic snapshot, final exports and institutional overrides remain.
