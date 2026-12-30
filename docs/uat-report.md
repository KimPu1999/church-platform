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

## Not executed or blocked

- Admin/member login, MFA, account linking and finance acceptance require isolated test accounts and credentials.
- Browser Playwright tests are not configured in this repository; the local Node smoke script was used instead.
- Docker and external DNS/TLS deployment require Docker and an authorized target.
- Backup creation and restore were not run against a live church database.

## Release recommendation

Development integration is suitable for continued staging verification. Production go-live remains blocked until isolated authentication/MFA UAT, backup restore evidence, Docker validation and real domain/TLS configuration are completed.
