# M1d.2 — Import enhancement, student-status correction and retention

## Scope and design decision

FR-DAT-01/02/03/05/06; UC-05/06/07; BR-02/03/06/07/13/26; AC-02/05/16/22 subset. M1d.1 PR #5 extended in the same branch after the first run passed 88 tests/654 assertions but failed Pint. This slice preserves the 92 design files and locked dependency set. No production, real student data or independent security review.

- Read CSV UTF-8 and XLSX with OpenSpout **v4.33.0**, already in composer.lock through Filament. No new Composer dependencies or lockfile edits; use a runtime presence check. A direct dependency declaration and dependency-upgrade testing should be part of future dependency maintenance; do not silently change the lockfile.
- Three datasets: STUDENT_SEMESTER (nim,name,cohort_year,entry_path,curriculum_code,status), LECTURER_MASTER (personnel_code,nidn,name,education,academic_rank), CURRICULUM_MASTER (code,name,effective_year). Shared manual/import validators and identity rules. Lecturer import creates homebase master only, not assignments; curriculum import creates master only, not cohort mapping or courses. Use the corresponding forms to configure these. All examples synthetic.
- CSV exact header/comma/UTF-8; XLSX one worksheet with exact header and text identifiers (no numeric NIM/NIDN/code conversion). Only integer year cells can be numeric. Reject formula/error/unsupported cell types per row, unsupported archive, macros/embedded/active content and external references detected by archive guard; limits 512 KiB, 250 data rows, up to 128 ZIP entries, 2 MiB per entry, 8 MiB uncompressed total. Logical data row numbering may differ from Excel physical rows when blank rows are skipped. No evaluation of formulas; no XLS/XLSM. Narrow data-only workbook support, not comprehensive malware scanning.
- Preview and commit same transaction/scope protocol as M1d.1; dataset and SHA-256 provenance stored. Duplicate exact database records are skipped. Duplicate identity or NIDN in same file prevents commit. Revalidate all rows at commit; any conflict rolls back batch. Payload not shown in row validation UI. No raw file persisted by application. Invalid batch payload removed immediately. Commit clears payload. Batch accessible only to requesting user with current permissions. Legacy StudentCsvImport class and STUDENT_SEMESTER_CSV batch code remain compatible.
- Pilot retention 24 hours from batch creation. Expired previews cannot commit. Owner can discard; cleanup clears payload, changes status FAILED with retention_reason DISCARDED/EXPIRED, retains row numbers, validation results/hash/counts. Local operator command clears expired payloads; no scheduler configured. Database backups/log retention and physical purge require production policy. It does not delete committed master or semester facts.
- Additive migration student_status_corrections is an explicit extension to baseline 72-table reference. Original student_semester_records.status remains immutable through service. Correction appends previous/new status, controlled reason code, actor user/assignment and UTC recorded_at. It does not alter identity, curriculum, observed_at or prior semester. Query latest correction <= cutoff by recorded_at, id; both recap and detail use effective status. New import checks current effective status, not original status. Recheck expected status, mandate, ownership, open period, and LPJ schema guard; correction and audit atomic. No hard-delete/edit correction path.
- Permission academic.correct_status (catalog 46) SELF for HeadOfProgram only; academic.manage also required. Same-account direct correction is allowed in local pilot; no formal approval workflow. Root administrator does not automatically gain academic details. No user-entered free-text correction notes stored. The policy and approved reason dictionary require institution confirmation.
- Existing AcademicWriteGuard fails closed once business documents schema exists. Period closure still blocked for nonempty academic pilot. M2/M4 must integrate proper version/LPJ freeze guard before enabling academic writes alongside documents.
- No status changes to prior FR backlog. Snapshot of final LPJ, completeness/population coverage, official dictionary, correction of identity/master/course/lecturer attributes, import of mapping/course offerings, actual academic datasets, integration with SIAKAD, production MFA and E2E/concurrency/malware testing remain pending.

## Local use

On feature/m1d-academic after reviewing PR #5, run from a clean local development copy:

```bash
git fetch origin
git switch feature/m1d-academic
git pull
composer install
npm ci
php artisan migrate
php artisan db:seed --class=AccessCatalogSeeder
php artisan config:clear
npm run build
php artisan serve --host=127.0.0.1
```

Login as authorized Kaprodi or Admin Prodi; open Data akademik, choose a unit period, select dataset and CSV/XLSX file. Configure regular cohort mapping after importing curriculum, explicitly select curriculum for alih jenjang. All codes and dates must be verified by institution. Kaprodi may correct status on existing student record; the current status and correction history are displayed. Local cleanup (only the specified localhost development/test DB):

```bash
php artisan academic:purge-expired-imports
```

Do not run migrate/seed/purge against production. No real personal data should be committed to GitHub.

## Tests

Regression suite + 12 new scenarios in AcademicTest: XLSX text identity, numeric NIM/formula, multiple sheet, malformed archive, curriculum/dosen import, duplicate NIDN, expired commit and purge, owner discard and cross-owner access, correction/history/cutoff, stale status, unauthorized correction. MySQL migration rollback/reapply five foundation migrations; Composer audit and Pint. CI output must be verified at the exact reviewed commit. No production claim.
