# Church Management Platform

A long-term church administration platform with a public website, member portal, protected administration area, and Laravel REST API.

## Technology

- `apps/web`: Next.js, React, TypeScript, Tailwind CSS, themed responsive UI
- `apps/api`: Laravel REST API, Sanctum sessions, PostgreSQL, Redis, validation and audit logging
- Docker Compose for PostgreSQL, Redis, API and web development services

## Project structure

```text
apps/
  web/                 Next.js public website, member portal and admin UI
  api/                 Laravel application, migrations, seeders and APIs
packages/
  shared/              Shared TypeScript types
components/            Reusable frontend UI components
scripts/               Development, cache, backup and deployment scripts
docs/                  Security, testing, backup and deployment documentation
docker/                Development and production container definitions
e2e/                   End-to-end test areas
```

The application code intentionally remains under `apps/web` and `apps/api`; these are the frontend and backend responsibilities requested by the platform architecture.

## Included modules

- Public church website and bilingual English/Myanmar content
- Member, family, fellowship and annual record management
- Attendance, announcements, gallery, events and worship schedules
- Sermons, Bible teaching, livestreams, podcasts and media library
- Confidential prayer ministry and media publishing workflows
- Finance, reports and analytics
- Member portal and ministry leadership
- Assets, equipment loans, facilities, maintenance and inventory
- Mission projects, missionaries, outreach, charity and relief operations
- Church governance, boards, committees, meetings, policies and resolutions
- Facility operations, room reservations, maintenance, cleaning and utilities
- Church library catalog, physical copies, loans, reservations and digital resources
- Attendance operations: recurring services, revocable digital IDs, QR token check-in, stations, offline sync queue and follow-up
- Prayer ministry: consent-based requests, approval/privacy audit, prayer chains, slots, meetings, confidential notes and public summaries
- Roles, permissions, audit logs and system health
- Light, dark and system themes

## Local setup

Copy the environment files:

```bash
cp apps/web/.env.example apps/web/.env.local
cp apps/api/.env.example apps/api/.env
```

Start PostgreSQL (Redis is optional for local development):

```bash
docker compose up -d postgres
```

Start both local services with the recovery script:

```bash
./scripts/start-local.sh
```

The script uses file sessions/cache and synchronous queues, so Redis is not required. It reads the API port from `apps/api/.env` (`APP_URL`) and falls back to `8000`; set `CHURCH_API_PORT` to override it. It defaults to PostgreSQL at `127.0.0.1:5432`; use `CHURCH_DB_PORT=5433 ./scripts/start-local.sh` when that is the port your local PostgreSQL actually uses.

To start the frontend separately:

```bash
cd apps/web
npm install
npm run dev
```

Start the API:

```bash
cd apps/api
composer install
# Generate an application key only when apps/api/.env has no APP_KEY.
if ! grep -qE '^APP_KEY=.+$' .env; then php artisan key:generate; fi
php artisan migrate --seed
# Redis is optional for local development; file sessions/cache and sync queues
# keep the API usable when Redis is not running.
CACHE_STORE=file SESSION_DRIVER=file QUEUE_CONNECTION=sync php artisan serve --host=127.0.0.1 --port=8000
```

Create the first administrator securely (no administrator credentials are seeded):

```bash
cd apps/api
php artisan church:create-admin
```

The command prompts for the administrator name, email, strong password and church assignment. Ordinary registration always creates a member account and cannot select an administrator role.

Open `http://localhost:3000`. Login is at `/login`, registration is at `/register`, and the admin dashboard is at `/admin` (also `/admin/dashboard`). The API health endpoint is `http://localhost:8000/api/health`.

Core API endpoints include `/api/v1/auth/register`, `/api/v1/auth/login`, `/api/v1/auth/logout`, `/api/v1/auth/me`, `/api/v1/admin/dashboard`, `/api/v1/members`, `/api/v1/members/dashboard`, and `/api/v1/admin/settings`. Super Admin settings also use `/api/v1/admin/security/policies` and `/api/v1/admin/security/audit-logs`; MFA uses `/api/v1/auth/mfa/enroll`, `/api/v1/auth/mfa/confirm`, `/api/v1/auth/mfa/challenge`, and `/api/v1/auth/mfa/recovery`. Member CRUD is permission-protected and member numbers are allocated by a database counter.

### YBC branding

YBC branding defaults are stored in PostgreSQL by the non-destructive branding migration. Authorized administrators can manage them at `/admin/settings/branding`; the API endpoints are `GET/PATCH /api/v1/admin/branding` and `POST /api/v1/admin/branding/upload`. Uploads accept JPG, PNG and WebP files up to 5 MB and are served from Laravel's public storage. Run `php artisan storage:link` once after setup. Until the official YBC logo binary is supplied, the platform uses a clean YBC text mark and does not invent an emblem.

Do not run `migrate:fresh` or `docker compose down -v` against a database containing church records.

## VS Code

Open the repository root in VS Code. Recommended extensions are in `.vscode/extensions.json`. Workspace settings enable format-on-save and the recommended TypeScript import style. The project tasks cover frontend development, API development and test commands.

## Verification commands

```bash
cd apps/web
npm run typecheck
npm run build
npm test -- --run

cd ../api
vendor/bin/phpunit tests
```

Frontend type checking and production builds can run with the installed Node dependencies. Laravel tests use PHPUnit directly in this minimal application. Redis is optional for local verification when file sessions/cache and synchronous queues are enabled.

## Troubleshooting

### Next.js hydration or React Client Manifest errors

Stop the dev server and clear only the generated Next cache:

```bash
cd /Users/kimpu/Desktop/church-platform
./scripts/clean-next-cache.sh
cd apps/web
npm run dev
```

If the browser still shows a hydration warning, hard refresh with `Cmd + Shift + R`. Browser extensions that modify HTML can also cause this warning.

### API `Internal Server Error` or `Failed to fetch`

Check the API first:

```bash
curl http://127.0.0.1:8000/api/health
```

If `vendor/autoload.php` is missing, run `composer install` inside `apps/api`. If the API health endpoint works but login reports a database error, verify `DB_HOST`, `DB_PORT`, `DB_DATABASE` and `DB_USERNAME` in `apps/api/.env`; do not run `migrate:fresh`. The frontend API URL is `NEXT_PUBLIC_API_URL=http://localhost:8000/api`, which intentionally includes the `/api` prefix because the client appends `/v1/...` paths.

### Production deployment

Review `docs/production-deployment.md`, `.env.production.example`, and `docker-compose.production.yml`. Use `./scripts/deploy-production.sh --plan` for a non-mutating deployment plan. Deployment is never performed automatically.

## Known limitations

Queued PDF/XLSX exports, FFmpeg media processing, OAuth provider connections, private document download handlers, full camera QR scanning, notification workers, and some advanced workflow editors remain extension points. They are represented by permissioned routes and database foundations where applicable; the application does not fabricate production records or metrics.

Mission management uses the existing finance ledger and member identities. Beneficiary identifiers are stored as restricted references, mission dashboard metrics are aggregate-only, and public project visibility requires an explicit `public_allowed` flag.

Attendance and prayer extensions preserve existing records and use non-destructive migrations. Camera hardware integration, background notification delivery, and scheduled recurrence generation remain deployment-specific extension points; the API validates all submitted records before persistence.
