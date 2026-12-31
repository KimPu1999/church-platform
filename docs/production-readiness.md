# Production readiness

Status: Ready with conditions. The frontend typecheck, lint, production build,
frontend tests, PHP syntax checks and shell syntax checks pass locally. This is
not a production approval: the isolated PostgreSQL test database, Docker image
build, backup restore drill, external mail/SMS providers, HTTPS/DNS and real
authentication UAT still require an operator environment.

## Verified locally

- Laravel health endpoints respond at `/api/health` and `/api/v1/health`.
- The central security layer is wired: workspace resolution, single-use
  invitations, service-account secrets, session tracking/revocation, MFA login
  tracking, security headers, and permission-scoped security administration
  routes are available under `/api/v1`.
- Step 51 launch readiness and Step 52 analytics workspaces are available under
  `/admin/launch`, `/admin/analytics` and `/leadership/analytics`. Launch/UAT
  evidence is operator-recorded; analytics uses allowlisted, aggregate,
  permission-scoped queries and reports unavailable source data as unavailable.
- Public homepage, admin shell and member login shell return HTTP 200 while the
  local services are running.
- Protected admin APIs reject unauthenticated requests with HTTP 401.
- `npm run typecheck`, `npm run lint`, `npm run build`, `npm test -- --run`,
  `php -l` and `bash -n scripts/*.sh` have passed.
- The Step 48 identity/security migration has been applied to the local Laravel
  database.
- The Step 51–52 launch and analytics migration has been applied to the local
  Laravel database.
- PHP feature tests were attempted, but the sandbox could not connect to the
  configured PostgreSQL test endpoint. No database reset or destructive
  migration was run.

## Operator verification still required

- [ ] Composer dependencies installed and locked
- [ ] Laravel feature/security tests pass
- [ ] PostgreSQL migrations tested on a disposable database
- [ ] Redis and queue workers monitored
- [ ] Scheduler process monitored
- [ ] PostgreSQL and private media backups verified
- [ ] Restore drill completed
- [ ] HTTPS, secure cookies, restricted CORS, and `APP_DEBUG=false` configured
- [ ] WebAuthn/passkey enrollment and recovery policy approved and tested on the
      HTTPS deployment (TOTP MFA is implemented locally)
- [ ] Secrets stored outside source control
- [ ] Error monitoring and alerting configured
- [ ] PDF/XLSX/CSV workers and private download authorization verified
- [ ] TypeScript and Next production build pass

Use the locked dependency installs (`composer install` and `npm ci`) and run
the release checklist against an isolated staging database before changing
any production data.
