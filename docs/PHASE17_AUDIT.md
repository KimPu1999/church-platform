# Phase 17 System Audit

Audit date: 2026-12-29

## Executive result

The frontend is buildable. PHP source files pass syntax lint. Laravel runtime tests and migrations are blocked in this workspace because Composer dependencies are not installed locally. A Docker mount defect that masked the image-installed Composer dependencies was confirmed and fixed in `docker-compose.yml`.

## Evidence

| Area | Status | Evidence |
| --- | --- | --- |
| Frontend TypeScript | Verified | `npx --no-install tsc --noEmit --pretty false` passed after the Phase 15/16 changes. |
| Next production build | Verified | `npm run build` passed and generated 239 routes. |
| Frontend automated tests | Blocked | Vitest reports no test files in the repository. |
| PHP syntax | Verified | All `apps/api/app`, `database`, and `routes` PHP files pass `php -l`. |
| Laravel bootstrap | Blocked | `apps/api/vendor/autoload.php` is absent locally; `php artisan --version` fails before application boot. |
| Laravel feature tests | Blocked | Cannot run until Composer dependencies are installed. |
| Database migrations | Not tested | PostgreSQL/Docker runtime was unavailable and Laravel cannot boot locally. |
| Authentication/RBAC runtime | Not tested | Requires Laravel bootstrap, session middleware, and database. |
| Cross-scope isolation | Not tested | Requires an isolated PostgreSQL test database and authenticated requests. |
| Finance ledger | Partially implemented | Finance tables and permissioned source workflows exist; full double-entry posting, exports, and reconciliation screens remain follow-up work. |
| Reports | Partially implemented | Catalog, runs, approvals foundation, schedules schema, and export job records exist; worker generation/download is not implemented. |
| Member portal | Partially implemented | Authenticated dashboard and scoped profile/family/fellowship/attendance/settings APIs exist; PWA push/offline and complete editors remain follow-up work. |
| Docker API dependency visibility | Fixed | Added a separate `/var/www/html/vendor` volume to prevent the source bind mount from hiding Composer dependencies. |

## Prioritized remediation

1. Run `docker compose build api && docker compose up`, or run `composer install` in `apps/api`.
2. Run migrations and seed data only against the intended development database.
3. Add PHPUnit feature tests for authentication, permissions, member isolation, finance posting, and report export authorization.
4. Add Vitest tests for dashboard error states, permission-gated actions, member ownership, and report generation states.
5. Add queued PDF/XLSX/CSV workers and authorized, expiring download endpoints.
6. Add isolated backup/restore verification for PostgreSQL and private media storage.
7. Add CI jobs for Composer install, PHP lint/tests, TypeScript, Next build, and frontend tests.

## Security observations

- Public routes should continue exposing only approved/public content.
- Member personal data must always resolve from the authenticated account link, never a client-supplied member ID.
- Donor, prayer, finance, bank, and private media records require backend permission checks and must not be placed in public caches.
- `APP_DEBUG=true` and development credentials are present in the local Docker configuration; production must override them with secrets, HTTPS, secure cookies, restricted CORS, and a real mail/queue configuration.
- No backup, restore, queue worker, or production monitoring behavior was claimed without runtime evidence.

## Commands

```bash
# Frontend
cd apps/web
npm run build
npx --no-install tsc --noEmit --pretty false
npm test -- --run

# API / Docker
cd ../api
composer install
php artisan migrate --seed
php artisan test

# Root Docker workflow
cd ../..
docker compose build api
docker compose up
```
