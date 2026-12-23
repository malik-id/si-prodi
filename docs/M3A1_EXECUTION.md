# M3a.1 — Program execution and monitoring

## Traceability and status

M2c merged after CI 51250567533 (149 tests / 1184 assertions, 114 Pint files). This slice implements FR-EXE-01/02/03/04 and FR-DSH-01 subsets, WF-04 TR-EXE-01/03/05, BR-11/12/13/17/18 and UC-15/23. It does not claim complete M3a, AC-08/09 or production readiness. Authorized cancellation and correction are M3a.2; verified completion is M3b.

## Data and lifecycle

- One additive MySQL migration uses the baseline program_realizations DDL plus actor_assignment_id FK, resume_on, and a pilot CHECK. Records are append-only, unique by stable work_program_id + sequence_no, linked to the specific approved program_version_id. NOT_STARTED is derived from absence of an official record, not fabricated history. IN_PROGRESS and POSTPONED are the only persisted statuses permitted in this slice; official means an authorized actual log against an approved plan, not verified completion.
- Load the current active APPROVED proposal and immutable original baseline from their verified snapshots. No draft or unapproved additional program can receive actual logs. Removed baseline activities stay visible/read-only to managers. Plan changes preserve identity. No data overwritten or hard-deleted; rollback refuses populated realization history.
- Start, update, postpone and resume append records. Actual date within semester, no future date (WITA), nondecreasing dates. Progress cumulative 0–100, max two decimals, nondecreasing; postponement preserves previous progress. Start/update/resume require actual notes. Postpone requires reason, follow-up and structured later resume date within semester. Result, output, obstacle and follow-up stored as text. 100% IN_PROGRESS is awaiting completion checks, never COMPLETED. Reject direct cancel/complete/correct actions. M3a.2 handles authorized cancellation/correction and M3b integrates evidence/verification.
- PeriodWriteGuard serializes writes with university/period locks, checks current role and open ancestor chain. The outer period.read check is not business-write permission. Kaprodi/Admin Prodi and faculty owner managers receive program.execute SELF; exact owner and role checked again within transaction. PIC grant is ASSIGNED only (not SELF); require current PIC mandate of owner and explicit owner PIC assignment in frozen active program snapshot. PIC gets assigned activities only, no unit-level summary or proposal narrative. Faculty managers/quality read scoped child monitoring through plan.read, never write child records without a separate appropriate assignment. Super Admin does not gain business privileges. Shared faculty activity participant contribution access deferred to M3e; faculty approval itself is not yet enabled.
- Expected active program-version ID and latest sequence prevent stale form writes and duplicates. Confirm row belongs to the exact owner and approved version before insert; audit actor, mandate, operation and version. No client-supplied owner, official flag or status accepted.
- Conservative coexistence: before execution logs, addenda work as M2c (scope actual rows instead of global table existence). During pending or working/revision-required addendum, pause new execution in that owner scope. Existing actual history blocks addendum in the same scope until reconciliation policy is implemented; other owners remain unaffected. LPJ identity in the scope blocks actual writes (and addenda) until freeze/revision policy is available. Empty-pilot closure still uses existing scoped documents/programs/academic facts; nonempty workspace remains blocked. Neither period reopen nor administrator mandate overrides final content.
- Monitoring reports count original baseline, active plan, active additions and removed baseline separately. TKP baseline = completed baseline / original baseline * 100%; no denominator => N/A. Completion is not implemented in this slice, so progress 100% remains outside numerator. No conflation with average progress or financial metrics.
- No emergency unapproved execution, cancellation, reversal, evidence, KPI, actual consolidation, or LPJ issuance. No data institution actual and no production deployment. Same-owner addendum reconciliation, official policy, full multi-connection concurrency and security review remain pending.

## Local use

```bash
git fetch origin
git switch feature/m3a-execution
composer install
npm ci
php artisan migrate
php artisan db:seed --class=AccessCatalogSeeder
php artisan config:clear
npm run build
php artisan serve --host=127.0.0.1
```

Use the same localhost development environment and renderer as prior milestones. Approve a synthetic prodi proposal using M2b.2. Open menu Realisasi program kerja under the appropriate mandate, select semester and an approved activity. Enter actual notes, progress, and optional output/obstacle/follow-up. To postpone, retain prior progress and supply reason and follow-up date; resume with new note. Inspect full append-only history and monitoring counts. Under a PIC mandate only assigned owner activities are visible.

## Validation

Five additional ProposalWorkflowTest scenarios (154 total planned): append-only progression/hold/resume and 100% not complete; draft/other-unit/unassigned/revoked PIC and faculty/admin write denials; invalid status/date/progress/stale sequence and version; pending addendum and LPJ blocks; actual history blocks same-owner addendum. Existing end-to-end addendum scenario checks original denominator vs active additions/removals in monitoring. CI rolls back/reapplies nine foundation migrations on disposable MySQL and runs renderer/regressions, lint, audit and design verifier. Exact latest CI must pass before merge. No dependencies or design baseline files changed.

## Security and next slice
CI 51286997787 passed 154 tests / 1250 assertions and 117 Pint files after formatting correction, but Composer audit found a new high OpenSpout advisory. PR #10 remains unmerged. See [M3a.2 authorization and security gate](M3A2_REALIZATION_AUTHORIZATION.md).
