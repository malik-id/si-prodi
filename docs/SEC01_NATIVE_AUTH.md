# SEC-01 — Patched spreadsheet dependency and native Laravel authentication

## Decision and verification (2026-12-23)

M3a.1/M3a.2 CI 51286997787 and 51288157507 passed 154/158 tests but failed Composer audit for GHSA-84qc-g7hh-cwgg (PKSA-fzw3-cjhk-3239). OpenSpout v4.33.0 affected, patched >=5.16.1 incompatible with Filament Actions v5.12.7 requiring ^4.23.

All business workspaces already use Laravel controllers and Blade; remove unused Filament entry shell and transitive packages, retain Laravel 13.49.0. XLSX import directly uses OpenSpout: keep it as explicit dependency ^5.16.1, locked v5.16.2. This is a security-driven limited architecture deviation from initial Filament design. Protected design files and maintainer README preserved; no migration/domain policy change.

Candidate solver CI 51289164319 originally removed 35 packages and passed audit, but full CI 51289420457 and 51289672356 detected 4 XLSX regression failures (missing reader/writer), plus 2 old admin/CSRF assertions. This candidate is superseded and must not merge. Reintroduce OpenSpout directly, adapt TabularImportReader to OpenSpout 5 readonly sparse cells; bound column projection to schema width, preserve existing CSV/XLSX size/archive/header/formula/type/row/one-sheet checks. No audit suppression or forced constraint override. Update tests for native /admin redirect and production POST CSRF then gate rejection. Preserve separate test fix d5df302.

Second actual Composer resolution CI 51290298203 succeeded with no advisories. Final lock Git blob fde942e875ef0068f050d39d5ee3c5aebc012c56, SHA256 8a661e7dd2fcf6e798871f8937e6af2980c7b75eabf081311871459cc958ceff. Original 142 packages -> 108; 34 removals, one OpenSpout version update, 107 retained package versions and source references unchanged. npm lock unchanged. Verify all regression tests and audit on exact final branch head.

## Authentication

Native Laravel session guard login/logout and existing scoped workspace. Preserve /admin, /admin/login, /admin/logout; /admin/workspace redirects to workspace. Local/testing opt-in plus current active mandate on every workspace request. CSRF protected POST, generic credential errors, per-IP/per-account throttling, password length guard, session regeneration and context clearing on login, invalidate session/renew CSRF token on logout. Existing auth events audit without credentials. No production access, remember-me, password-reset mail or MFA implemented; further security/UAT needed. No existing deployment modified. If an older installation exists, keep it off untrusted uploads; use clean composer install and remove obsolete published Filament assets through reviewed deployment procedure after validation.

## Gate

PR #12 must pass full CI including real XLSX regression, MySQL, renderer, Pint and audit before merge. PR #13 carries M3a.1/M3a.2 on this remediation; original PRs #10/#11 remain until successor validated and merged. No real institutional data. Audit is point-in-time, not a complete security assessment.
