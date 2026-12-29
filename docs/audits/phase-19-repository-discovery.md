# Phase 19 repository discovery

Audit date: 2026-12-29

## Actual entry points

- Next.js application: `apps/web`, `apps/web/app`, `apps/web/components`, `apps/web/lib`
- Laravel application: `apps/api`, `apps/api/routes/api.php`, `apps/api/app/Http/Controllers`
- Local orchestration: `docker-compose.yml`
- Production preparation: `docker-compose.production.yml`, `docker/frontend/Dockerfile`, `docker/backend/Dockerfile`, `nginx/default.conf`
- Operational scripts: `scripts/`
- CI: `.github/workflows/quality.yml`

The repository contains one shared Next.js application serving public, admin, member, fellowship, finance, reports, and system-health route groups. It does not contain separate frontend/backend directories or separate Next.js applications; `apps/web` and `apps/api` are the working equivalents and were preserved to avoid breaking imports.

## Runtime blockers

- `apps/api/vendor/autoload.php` is absent, so Laravel cannot bootstrap locally and `php artisan`/Laravel tests cannot run.
- `composer.lock` is absent; production builds cannot claim locked Composer dependency reproducibility until it is generated and committed.
- Docker is not installed in this audit environment, so Compose parsing, image builds, migrations, queue workers, TLS, and live smoke tests were not executed.
- Vitest finds no frontend test files.
- The reported Next.js Client Manifest error involves generated `.next` state. The module exists in installed Next 15.5.31; cleanup/reinstall guidance is documented in README.

## Confirmed checks

- PHP syntax lint: passed for all application, migration, seed, and route files.
- TypeScript check: passed.
- Next production build: passed with 240 routes before the Phase 19 route additions; rerun after route changes before release.
- Shell backup/deployment script syntax: passed.

## Data safety

No production database reset, `migrate:fresh`, volume deletion, or live deployment was performed. Environment files and secret values were not included in this report.
