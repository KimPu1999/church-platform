# YBC UAT report

This report records checks actually executed in the current development workspace. It does not certify an external production deployment.

## Executed checks

| Area | Result | Evidence |
|---|---|---|
| Laravel PHP syntax | Passed | php -l on new controller and migration |
| Laravel feature/unit suite | Passed | 10 tests, 33 assertions; 2 deprecations |
| System operations migration | Passed | Migration 2026_12_30_000005_create_system_operations |
| System API route registration | Passed | 21 /api/v1/admin/system routes |
| Frontend typecheck | Passed | npm run typecheck |
| Frontend production build | Passed | npm run build |
| Public/API smoke script | Passed | scripts/uat-local.sh: public homepage, events, gallery, admin shell, member shell and API health |
| Protected API rejection | Passed | scripts/uat-local.sh: unauthenticated system dashboard returned HTTP 401 |
| Step 51 launch API rejection | Passed | Launch overview and UAT scenario endpoints returned HTTP 401 without Sanctum authentication |
| Step 52 analytics API rejection | Passed | Analytics overview and data-quality endpoints returned HTTP 401 without Sanctum authentication |
| Launch/analytics frontend routes | Passed | `/admin/launch`, `/admin/analytics`, `/admin/analytics/data-quality`, `/admin/analytics/reports` and `/leadership/analytics` returned HTTP 200 |
| Local Laravel health/security headers | Passed | `/api/v1/health` returned HTTP 200 with `nosniff`, referrer, permissions and frame protections |
| Step 51–52 migration | Passed | `2026_12_30_000021_complete_step51_52_launch_analytics` applied successfully |
| Frontend automated tests | Passed | Vitest: 2 tests passed |

## Not executed or blocked

- Admin/member login, MFA, account linking and finance acceptance require isolated test accounts and credentials.
- PHPUnit: 22 tests passed, 2 database-dependent feature tests failed because the test process could not connect to PostgreSQL at `127.0.0.1:5432` in the current sandbox. No production database was reset or modified.
- Browser Playwright tests are not configured in this repository; the local Node smoke script was used instead.
- Docker and external DNS/TLS deployment require Docker and an authorized target.
- Backup creation and restore were not run against a live church database.

## Release recommendation

Development integration is suitable for continued staging verification. Production go-live remains blocked until isolated authentication/MFA UAT, backup restore evidence, Docker validation and real domain/TLS configuration are completed.
