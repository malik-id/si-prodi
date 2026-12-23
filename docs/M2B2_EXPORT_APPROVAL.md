# M2b.2 — Document export and first baseline approval

## Gate

M2b.1 initially had 132 passed / 9 failed. Missing closure capture and obsolete M0 notification schema assertion were fixed in 87d7ad7; CI 51243845147 passed 141 tests / 1051 assertions and PR #7 merged. This slice adds real export and first pilot approval, not addenda. FR-APR-02/03/04/08, FR-RPT-03/05/07, WF-02 TR-DOC-07, BR-10/15/26, AC-06/07/14/18 subsets. Full UAT and multi-connection race tests remain pending.

## Renderer

- Decision: use Python python-docx 1.2.0, LibreOffice Writer and Poppler CLI rather than add unvalidated PHPWord/PDF Composer dependencies. Python requirements are version pinned in scripts/requirements-renderer.txt; apt renderer/font versions depend on the platform. Production needs reproducible isolated renderer image, OS/Python dependency scanning, resource limits and security review. PHP/Node dependency lockfiles and all 92 design baseline files unchanged.
- scripts/render_proposal.py takes only trusted server snapshot JSON and a newly created private temporary working directory. No user paths, formula evaluation, macro, remote image or external link generation. Max snapshot 2 MiB, 50 pages, 10 MiB each output. Process bounded by timeout (160s overall); isolated LibreOffice profile; cleanup in finally. This is synchronous local pilot, not a production job queue; web server must allow the bounded request time. Long rendering is outside application transaction. No upload of actual student or staff data.
- A4, Times New Roman body 12 pt (compatible font fallback on Linux), cover unit/faculty/university/period, version marker, real Word TOC field with cached page entries (Word Update Field), PAGE field, profile, narrative, recorded academic aggregate table, plan table and details/schedules/targets/output/PIC/participants. PDF generated from the DOCX, then re-render after deriving page numbers; checks ZIP validity, PDF page count and stable section positions, content anchors, output size and type. Does not automatically prove visual correctness of every possible input. Approver must inspect **both** generated files; excessive or unsupported content fails closed. Candidate files contain no preemptive approval or signature claim. A SHA-256 fingerprint is not an electronic signature. Word may recalculate fields on open; downloaded edits are not the archived bytes.
- Local synthetic fixture was rendered to four pages and all pages visually inspected; actual PDF and independently re-rendered DOCX had identical raster images. Uploaded script Git blob 946bc9a1b5cf1bf24d9417a70d2b6cba21edfc07 equals tested local file. No actual institution document was issued.
- Snapshot capture additionally pins university name. Existing version-1 snapshots without that optional field remain readable.

## Lifecycle and security

1. Only exact active Dean review-step mandate with plan.decide, different requester, current/frozen parent, open period and latest IN_REVIEW version may prepare candidate artifacts. Under PeriodWriteGuard reserve two report_artifacts FINAL rows RUNNING; attempt number binds render; no user file path or arbitrary format. Existing verified READY pair reused; corrupt READY pair fails closed and is never silently overwritten.
2. Render outside lock; re-enter authorized transaction, recheck state, version, mandate, snapshot integrity/hash and attempt numbers. Store both files on private disk using server-generated content-addressed keys proposals/snapshot-ID/SHA256.ext. Verify actual bytes and size. Both rows READY atomically. Failure records FAILED if same authorized attempt still current; if state/mandate changed, obsolete RUNNING may remain. Retry after five minutes only for current valid review. No overwrite of READY file. Database rollback may leave private orphan bytes; retention/reconciliation and worker supervision remain production tasks.
3. Scoped download by document/version/format. Check current plan.read, verified snapshot, allowed version status IN_REVIEW/APPROVED/SUPERSEDED, both READY actual files, sizes, SHA-256 and format. Return exactly verified bytes, attachment and no-store; no public storage link. Candidate may be inspected but is not final until APPROVED.
4. Dean checks actual Word and PDF and confirms in form with current snapshot+pair fingerprint and note. Recheck both files/hash and current role/status/version at commit; require QA confirmation and fingerprint match. Confirmation records reviewer attestation, not automated proof they opened every page. Atomic first approval: review step PASSED, version APPROVED and approved_at, both baseline_version_id and active_version_id set to this version, lock increment, append event and audit, scoped notification. Duplicate/stale decision blocked; unique approved slot protects one final. No second approval/approved replacement path until M2c. Existing submitted/final content stays frozen.
5. Prodi-only pilot. No formal institution policy, certified signature, faculty approval, automatic notification scheduling, LPJ report export, full render QA of all inputs, production activation, or actual deployment. Approved output is an internal pilot baseline, not an official university-issued signed document. Closure/freeze guards remain conservative. Existing internal notifications remain transactional, outbox worker not enabled.

## Local installation

Recommended Linux / WSL2 Ubuntu development environment, PHP/Composer/Node/MySQL setup from prior milestones. Install renderer system dependencies (packages vary by OS):

```bash
sudo apt-get update
sudo apt-get install libreoffice-writer poppler-utils fonts-liberation fonts-croscore python3 python3-venv
python3 -m venv .venv-renderer
.venv-renderer/bin/python -m pip install -r scripts/requirements-renderer.txt
```

Python 3.13 used in CI. Set SIPRODI_RENDERER_PYTHON in local .env to absolute path to venv Python; ensure libreoffice, pdfinfo, pdftotext on PATH for PHP server user. Do not commit .env or artifacts. Use localhost development database only.

```bash
git fetch origin
git switch feature/m2b-final-approval
composer install
npm ci
php artisan migrate
php artisan db:seed --class=AccessCatalogSeeder
php artisan config:clear
npm run build
php artisan serve --host=127.0.0.1
```

Open Review & Notifikasi as Dean after Kaprodi submits; start review; prepare Word/PDF; download and inspect both; confirm layout/contents and add note; approve. Prodi sees notification and can download archived bytes. Local application still denies production.

## Validation

CI installs Python 3.13 and renderer dependencies, runs py_compile plus 141 previous tests and 3 new workflow tests (144 planned). Real renderer integration test (not mocked): both format signatures, TOC XML, content hashes, idempotent prepare, HTTP download/cross-scope denial, wrong fingerprint/unchecked QA/tampering denied, first baseline+active pointers, notification, duplicate approval and immutable final. Additional tests cover missing renderer, retries, wrong status and revoked mandate. Verify exact final CI result before merge. M2c must implement authorization and supersession of previous approved version without replacing original baseline; M3 may only execute authorized plan.

## M2c update
M2b.2 CI 51245200873 passed 144 tests (1107 assertions), and PR #8 merged. See [M2c Addendum](M2C_ADDENDUM.md) for the next slice's authorized version replacement; subject to its own CI gate.
