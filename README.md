# Church Management Platform — Phase 01

A long-term church administration foundation with a responsive public website, protected admin area, and Laravel REST API.

## Stack

- `apps/web`: Next.js, React, TypeScript, Tailwind CSS, shadcn/ui-compatible primitives, next-themes, next-intl-ready translation layer
- `apps/api`: Laravel REST API, Sanctum-ready authentication, PostgreSQL, Redis, policies, validation, audit logging
- Docker Compose for PostgreSQL, Redis, API, and web development services

## Project structure

```text
apps/
  web/                 Next.js public website + admin shell
  api/                 Laravel application and API modules
packages/
  shared/              shared TypeScript domain types
docker-compose.yml
```

## Quick start

1. Copy environment files:

   ```bash
   cp apps/web/.env.example apps/web/.env.local
   cp apps/api/.env.example apps/api/.env
   ```

2. Start infrastructure:

   ```bash
   docker compose up -d postgres redis
   ```

3. Install and run the web app:

   ```bash
   cd apps/web
   npm install
   npm run dev
   ```

4. Install and run the API:

   ```bash
   cd apps/api
   composer install
   php artisan key:generate
   php artisan migrate --seed
   php artisan serve
   ```

5. Open `http://localhost:3000` for the public website and `http://localhost:3000/admin` for the admin shell. The API health endpoint is `http://localhost:8000/api/health`.

## VS Code

Open the repository root in VS Code. Recommended extensions are listed in `.vscode/extensions.json`. Workspace settings enable format-on-save and the recommended TypeScript import style. The project tasks cover the web dev server, API server, and test commands.

## Tests

```bash
cd apps/web && npm test
cd apps/api && php artisan test
```

This repository contains the foundation tests and migrations. Dependency installation was not run during generation; if your machine has no Node or PHP dependencies yet, install them first using the commands above. In this workspace, `npm test` / `npm run typecheck` could not start because `node_modules` is absent and registry access is unavailable; `php artisan test` is likewise unavailable until the Laravel Composer dependencies and the standard Laravel bootstrap are installed.

## Phase 01 modules

The API schema and navigation are prepared for members, families, fellowships, annual fellowship records, announcements, photo albums, attendance, events, and reports. Fellowship records are year-scoped and never overwritten by a later annual cycle. Roles are represented by `super_admin`, `admin`, `editor`, and `viewer`, with policies ready for module-specific authorization.

## Phase 02 public website

The public site now includes responsive routes for `/about`, `/leadership`, `/announcements`, `/events`, `/fellowships`, `/gallery`, `/sermons`, `/prayer-request`, `/contact`, `/giving`, and `/login`, plus detail routes for announcements, events, fellowships, albums, and sermons. Public demo content is intentionally marked in the UI and is safe to replace with API data.

Public Laravel endpoints are available under `/api/v1/public`: church settings, worship schedules, published announcements, public events, fellowships, albums/photos, sermons, approved leaders, contact messages, and private prayer requests. Public queries filter on publication/visibility flags and never return member, address, phone, attendance, or internal report data.

Phase 02 adds `2026_01_02_000001_create_public_content_tables.php` for public settings, schedules, leaders, photos, sermons, contact messages, and private prayer requests, and extends existing public content tables with slugs, visibility, categories, and publication states.

## Phase 03 authentication and authorization

Authentication routes are versioned under `/api/v1/auth` and use server-side sessions with Sanctum-compatible cookies. The web app never stores authentication tokens in `localStorage`. Available flows include registration with pending approval, login, logout, current-user restoration, email verification, password reset, password change, MFA challenge/enrollment, account profile, and session revocation.

Protected web routes include `/admin`, `/admin/users`, `/member/dashboard`, `/account/security`, and `/account/sessions`. New accounts always start as `church_member` and `pending`; public registration cannot assign an administrative role or link an existing member record automatically.

The Phase 03 migration adds roles, permissions, role assignments, account approvals, fellowship leadership assignments, user/member links, security events, tracked auth sessions, MFA fields, and reset-token support. The seeder creates the eight role slugs required by the platform and a local Super Admin. Change the development password before using any shared environment.

Role slugs: `super_admin`, `church_admin`, `pastor`, `church_secretary`, `fellowship_leader`, `media_admin`, `finance_officer`, `church_member`.

For local cookie authentication, configure `SANCTUM_STATEFUL_DOMAINS`, `SESSION_DOMAIN`, `SESSION_SECURE_COOKIE`, and `SESSION_SAME_SITE` in `apps/api/.env`. Use `MAIL_MAILER=log` for local email verification and password-reset development. Production must use HTTPS, a real mail transport, secure cookies, a restricted CORS origin, and queue workers for notifications.

## Phase 04 dashboard

`/admin/dashboard` now loads live aggregate data from `/api/v1/admin/dashboard/overview` with validated year/date filters, role/permission protection, Redis caching, and explicit empty/error states. Additional endpoints cover member statistics, fellowship statistics, attendance, annual summaries, announcements, events, albums, recent activity, pending tasks, and report availability. Account notifications are scoped through `/api/v1/account/notifications`.

The dashboard intentionally uses the existing schema. Fellowship membership and attendance-session tables are not yet present, so fellowship cards use `fellowship_records` annual snapshots and attendance uses existing event attendance rows. The UI reports missing annual data instead of inventing values. Full member management, finance, and export workflows remain later-phase work.

## Phase 05 member management

Member management extends the existing `members` table and does not create a duplicate member system. The new migration adds stable member-profile fields, baptism records, membership status history, fellowship memberships, private documents, member history, account links, and a concurrency-safe `member_id_counters` allocator using the `YBC-000001` format.

Admin routes include `/admin/members`, `/admin/members/create`, `/admin/members/[id]`, edit, history, documents, ID card, import validation, duplicate review, and archived-record surfaces. API routes are under `/api/v1/admin/members` and enforce member permissions plus fellowship-leader scope. Public APIs do not expose member records.

Implemented member API capabilities include server-side search/pagination, aggregate statistics, transactional creation, stable ID generation, archive/restore, status history, fellowship assignment, baptism records, private document upload, duplicate candidates, CSV export, CSV validation, and a privacy-safe member card verification reference. PDF/XLSX generation, full import execution queues, merge workflows, and family relationships are reserved for subsequent phases.

## Phase 06 family management

Family management extends the existing `families` table and preserves `members.family_id` while introducing effective-dated `family_memberships`. The Phase 06 migration adds stable `YBC-FAM-000001` family IDs, head assignments, family relationships, guardians, status history, family history, and private family documents.

Admin routes include `/admin/families`, `/admin/families/create`, family profiles, member/relationship/guardian/history/document/report surfaces, transfers, duplicates, and archived families. Protected API routes are under `/api/v1/admin/families` and include statistics, registration, search, archive/restore, member assignment, head assignment, relationship validation, guardian assignment, history, duplicate candidates, and CSV export.

Family membership changes are recorded as dated records rather than overwriting the past. Household head changes require the selected person to be an active household member, self-relationships are rejected, duplicate active household memberships are rejected, and family archival does not archive church members. Full merge/split workflows, queued XLSX imports, PDF/Excel reports, and guardian portal access remain later integrations.

## Phase 07 fellowship management

Phase 07 adds `2026_01_07_000001_complete_fellowship_management.php`. It extends the existing `fellowships` identity with stable `YBC-FEL-000001` codes, configurable categories, status, public-safe profile fields, settings, and audit ownership. It adds fellowship years and annual records without overwriting prior years, role definitions/assignments, member-based leadership terms, schedules and exceptions, meetings, minutes/action-item foundations, activities/participants, budget plans/entries, reports/review states, transfers, status history, fellowship history, and document metadata.

Protected API routes are under `/api/v1/admin`: `/fellowships`, `/fellowship-categories`, `/fellowship-years`, `/fellowship-transfers`, and `/fellowship-reports/{id}/submit|approve|request-revision`. The leader portal uses `/api/v1/fellowship/my-fellowships` and `/api/v1/fellowship/dashboard`. Controllers use permission checks, active leader scope resolution, transactions for stable-code allocation and transfers, duplicate membership protection, date/status validation, audit middleware, and year-scoped aggregates that distinguish total memberships from unique members.

The web app includes `/admin/fellowships`, dashboard, registration wizard, profile, responsive card/table directory, protected portal routes under `/fellowship/*`, and all requested profile-tab route surfaces. The admin dashboard now includes live fellowship membership, unique-member, and upcoming-meeting KPIs. Public fellowship responses select only approved public fields and require active/public status; member lists, budgets, internal minutes and reports are not exposed publicly.

Phase 07 intentionally leaves full recurrence materialization, complete member/leader/role editors, private document download handlers, gallery publication workflow, PDF/XLSX background exports, notification jobs, and Phase 09 attendance integration as explicit follow-up work. The UI presents protected extension surfaces for these workflows rather than inventing records or claiming unsupported behavior.

## Phase 09 attendance management

Phase 09 adds `2026_01_09_000001_complete_attendance_management.php` around the legacy event-attendance table. It introduces configurable attendance types, stable session codes, attendance sessions, historical expected rosters, one-record-per-member-per-session attendance records, record revision history, visitors/anonymous counts, correction requests, session status history, attendance reports, and settings. Existing records are preserved and are not migrated destructively.

Protected APIs are under `/api/v1/admin/attendance`: overview/statistics/analytics, types, sessions and lifecycle actions, historical rosters, manual and bulk recording, signed QR/manual check-in, visitors, corrections, member history, reports, and settings. Fellowship leaders receive `/api/v1/fellowship/attendance/*` routes constrained by active fellowship assignments. Attendance permissions are seeded separately from member/fellowship permissions.

The web app includes the attendance dashboard, session directory and creation flow, recording/check-in screens, visitor/correction/history/report/settings/archive route surfaces, Sunday and fellowship attendance surfaces, and protected fellowship attendance routes. Present and late are counted as attended; absent, excused, and unrecorded remain distinct. Unrecorded members are never silently converted to absences, and QR references are signed card references rather than personal data.

The current phase intentionally leaves camera-library integration, queued CSV/XLSX/PDF import/export jobs, full chart/report previews, and complete annual attendance snapshot integration as follow-up work. Laravel feature tests remain unavailable until Composer dependencies and the Laravel runtime can be installed; PHP lint, TypeScript checks, and the Next production build were run.

## Phase 10 announcement management

Phase 10 adds `2026_01_10_000001_complete_announcement_management.php` around the existing Phase 02 `announcements` table. Existing public records remain compatible while the migration adds configurable announcement categories and types, bilingual fields, audience and fellowship/year scope, version history, approval reviews, private attachment metadata, read receipts, view events, notification delivery records, settings, scheduling, expiration, featured placement, and audit ownership.

Protected APIs are under `/api/v1/admin/announcements` and `/api/v1/admin/announcement-categories`. They cover server-side listing/statistics/analytics, bilingual draft creation and sanitization, submit/approve/request-revision, publish/schedule/unpublish/archive/restore, duplication, history, attachment upload metadata, and category management. Member and fellowship routes are available under `/api/v1/member/announcements` and `/api/v1/fellowship/announcements`. Public announcement/news APIs select only public, currently published, non-expired content.

The web app includes announcement dashboard/list/create screens, administrative workflow route surfaces, `/news` aliases, member announcement pages, fellowship announcement pages, and the existing public announcement routes. Server-side content sanitization removes executable tags and event-handler attributes before version storage. Public audience, publication-window, and expiration checks are applied in the API rather than relying on frontend filtering.

Phase 10 intentionally leaves the full rich-text editor package, camera/media optimization, secure attachment download controller, queued email/notification delivery, scheduled Laravel job, PDF/XLSX exports, and complete analytics charts as follow-up integrations. Current attachment handling stores validated files privately and records metadata; it does not expose private storage URLs.

## Phase 11 photo gallery and media management

Phase 11 adds `2026_01_11_000001_complete_gallery_management.php` by extending the existing `photo_albums` and `photos` foundation rather than creating a duplicate gallery. It adds configurable gallery categories, bilingual album metadata, publication/visibility states, featured placement, private media metadata, album-photo links, processing/derivative records, review history, consent records, view analytics, audit history, and storage settings. Existing public albums are backfilled as published `public_approved` albums.

Protected APIs are under `/api/v1/admin/gallery`: album CRUD and lifecycle actions, category management, multi-file upload, photo metadata and review, cover selection, history, analytics, consent records, media inventory, and storage summary. Fellowship and member gallery routes are under `/api/v1/fellowship/gallery` and `/api/v1/member/gallery`. Public gallery endpoints are under `/api/v1/public/gallery` and only return active, published, non-expired, public-approved albums and approved photo metadata. Uploaded originals are stored on a private disk and storage keys are never returned in API responses.

The web app includes the gallery dashboard, album directory, album creation, multi-photo upload flow, and route surfaces for review, media library, consent, annual archive, archived albums, storage, settings, album history/analytics, member gallery, and fellowship gallery. Gallery permissions are seeded separately and fellowship leaders are scoped to their assigned fellowships.

Image processing queues and derivative generation, secure streaming/download handlers, complete lightbox/slideshow interactions, consent evidence UI, and PDF/XLSX exports are explicit follow-up integrations. The foundation records processing states and derivative metadata so those services can be added without changing the album model. Laravel tests remain unavailable in this workspace because Composer dependencies/vendor are not installed; PHP lint, TypeScript, and the Next production build are the available checks.

## Phase 12 events and worship scheduling

Phase 12 extends the existing legacy `events` table as the canonical event record; it does not create a duplicate `church_events` table. Migration `2026_01_12_000001_complete_event_management.php` adds configurable event categories, permanent event codes, event venues and bookings, program items/templates, registrations and history, organizers, speakers, volunteer roles/shifts/assignments, approval reviews, reminders/delivery metadata, private documents, budget foundations, export-job metadata, event history, settings, and recurring worship schedule fields/exceptions.

Protected APIs are under `/api/v1/admin/events`, `/api/v1/admin/event-categories`, `/api/v1/admin/venues`, `/api/v1/admin/venue-bookings`, and `/api/v1/admin/worship-schedules`. They cover event listing/search/statistics/calendar, transactional draft creation with `YBC-EVT-000001`-style codes, approval/publication/cancellation/completion/archive transitions, bounded calendar queries, category and venue management, overlap-checked booking, capacity-aware member registration with waitlist support, event programs, worship schedules, and audit history. Member and fellowship routes are available under `/api/v1/member/*` and `/api/v1/fellowship/events`; public events and worship schedules are available under `/api/v1/public/events`, `/api/v1/public/events/{slug}`, and `/api/v1/public/worship-services`.

The web app includes the event dashboard with ten live KPI cards, event search/list, draft creation, profile route surfaces, calendar/category/venue/worship/approval/archive routes, member event and registration routes, fellowship event routes, and the public worship-services route. Existing public event aliases now use the approved public event query rather than exposing draft/private records. Event permissions are seeded separately and fellowship leaders are constrained to assigned fellowships.

The event foundation intentionally defers full drag-and-drop calendar UI, complete multi-step editing screens, recurring occurrence materialization jobs, queued reminders/notifications, speaker/organizer/volunteer editors, event-to-announcement/gallery/attendance screens, generated PDF/XLSX reports, and complete public API-driven event cards. Those surfaces have protected routes, schema/API foundations, and documented integration boundaries for subsequent work. Laravel tests remain unavailable until Composer dependencies are installed; PHP lint, TypeScript, and the Next production build are the available checks.

## Phase 13 sermons, teaching, and confidential prayer ministry

Phase 13 adds `2026_01_13_000001_complete_sermon_prayer_management.php` while extending the existing legacy `sermons` and `prayer_requests` tables. It adds sermon categories, permanent `YBC-SRM-000001` codes, speakers, series, scripture references, private media/resource metadata, revisions, reviews, bookmarks, analytics, Bible lessons/resources, prayer categories, status histories, teams, scoped assignments, confidential follow-ups, testimonies, and publication consents. Existing public sermons are backfilled as published public records; no duplicate sermon or prayer system is introduced.

Sermon APIs are under `/api/v1/admin/sermons`, `/api/v1/admin/sermon-series`, and public/member endpoints under `/api/v1/public/sermons` and `/api/v1/member/sermons`. They cover listing, draft creation, review/publication/scheduling/archive, speaker and series foundations, private upload metadata, validated YouTube links, analytics, and bookmarks. Prayer APIs cover public submission, member-owned requests, restricted admin review, team creation, scoped assignment, status changes, confidential follow-ups, testimonies, and prayer-team assignments. Request text is stored in the dedicated encrypted ciphertext field for new submissions and is never returned in ordinary dashboard payloads.

The web app includes sermon dashboard/list/create screens, sermon route surfaces, Bible teaching routes, prayer ministry/member/team route surfaces, and Phase 13 permission seeding. Full audio/video processing queues, range-stream delivery, rich sermon editor, full public API-driven sermon cards, reminder notifications, generated reports, and complete prayer team editors remain documented follow-up integrations.

### Internal Server Error troubleshooting

The local Laravel runtime currently cannot start until Composer dependencies are installed: `apps/api/vendor/autoload.php` is absent. From the repository root run `cd apps/api && composer install`, copy `apps/api/.env.example` to `apps/api/.env`, configure `APP_KEY` and database/Redis values, then run `php artisan migrate --seed`. Docker Compose supplies the development environment variables automatically. The frontend TypeScript check and Next production build pass; Laravel tests cannot run before `vendor/autoload.php` exists.

## Phase 14 finance management

Phase 14 adds `2026_01_14_000001_complete_finance_management.php` as an additive financial foundation. It introduces financial years, a chart of accounts, church funds, NUMERIC-based source transactions, offering batches, donations with privacy flags, expense requests, approval requests, permanent receipt sequences, budgets and budget lines, bank statement items, and reconciliation records. Existing fellowship and event budgets remain intact; no payment processor or real-money movement is implemented.

Protected finance APIs are under `/api/v1/admin/finance` for overview/statistics, server-side listings, income/donation/expense creation, offering batches, workflow transitions, and reports. Member contribution access is under `/api/v1/member/contributions` and is backend-scoped to the authenticated account's linked member. Finance permissions are seeded separately for dashboard access, record entry, approval, posting, sensitive donor access, funds, budgets, receipts, reports, reconciliation, year closing, audit, and settings.

The web app includes `/admin/finance` and `/admin/finance/dashboard` with live permissioned KPIs and fund balances, plus responsive route surfaces for income, offerings, tithes, donations, expenses, funds, budgets, approvals, receipts, cashbook, bank records, reconciliation, fellowship/event finance, financial years, accounts, journals, reports, audit, and settings. Member contribution and scoped fellowship finance routes are also present. Financial values use PostgreSQL decimals and pending records are excluded from posted totals.

Generated PDF/XLSX/CSV jobs, full journal-line posting screens, secure document downloads, configurable approval thresholds, controlled year-closing UI, and complete bank matching screens remain follow-up integrations. Payment collection and banking credentials are outside this phase.

## Phase 15 reports and analytics

Phase 15 adds `2026_01_15_000001_complete_reports_management.php` with report categories and definitions, report runs, snapshot/filter configuration, private export jobs, schedules, approvals, custom report definitions, and report settings. Standard catalog entries cover membership, family, fellowship, attendance, events, announcements, gallery, sermons, prayer ministry, finance, budgets, and annual church reports.

Protected APIs are under `/api/v1/admin/reports` for the reports overview, executive aggregates, catalog, report runs, generation, exports, and custom report definitions. The web app adds `/admin/reports` plus dashboard, executive, catalog, custom, generated, scheduled, approvals, exports, history, comparison, annual, settings, category, and fellowship report route surfaces. Report files are queued as private export records; PDF/XLSX/CSV workers and secure download streaming remain follow-up integrations.

## Phase 16 member portal

Phase 16 adds `2026_01_16_000001_complete_member_portal.php` for member update requests, fellowship requests, privacy preferences, notification preferences, portal preferences, data requests, and web push subscriptions. It reuses the existing authenticated user/member link, member, family, fellowship, attendance, announcements, event, sermon, prayer, contribution, and notification tables rather than creating duplicate member or finance records.

The member API adds `/api/v1/member/dashboard`, profile, digital ID, family, fellowships, attendance history, and portal settings endpoints. Member data is resolved from the authenticated account's linked member record; no user-supplied member ID is trusted for personal data. The responsive member portal adds the dashboard, digital ID, family, fellowship, attendance, notification, report, contribution, and account-settings route surfaces under `/member/*`.

PWA service-worker caching, web push delivery, full profile-review UI, QR scanning/printing, and complete member-side editors remain follow-up integrations. Existing public authentication and Sanctum session flows are preserved.

## Phase 17 system audit and Internal Server Error remediation

The audit confirmed the immediate Laravel startup failure: `apps/api/vendor/autoload.php` is unavailable in the local checkout. Docker had an additional confirmed issue: its `./apps/api:/var/www/html` bind mount hid the Composer `vendor` directory installed while building the API image. `docker-compose.yml` now mounts `/var/www/html/vendor` as a separate anonymous volume so the installed autoloader remains visible.

For Docker, rebuild and start the API with:

```bash
docker compose build api
docker compose up
```

For a non-Docker local API, install dependencies first:

```bash
cd apps/api
composer install
php artisan migrate --seed
php artisan serve
```

The full audit evidence and status matrix are recorded in `docs/PHASE17_AUDIT.md`. No production data reset, destructive migration, or secret value is included in the audit.

## System health and operational structure

The admin system-health page is available at `/admin/system-health` and reads the protected `GET /api/v1/admin/system-health` endpoint. It checks application configuration, PostgreSQL, Redis, queue configuration, scheduler configuration, and storage writability without exposing credentials or raw exception details.

Operational folders are organized under `docs/`, `scripts/`, `e2e/`, and `.github/workflows/`. The existing production code remains under `apps/web` and `apps/api` to preserve all Phase 01–16 imports and routes; these map to the requested `frontend/` and `backend/` responsibilities without duplicating the applications. Backup scripts use environment-provided PostgreSQL credentials and refuse protected restore database names.

## Phase 18 production deployment preparation

Production deployment assets are in `docker/frontend/Dockerfile`, `docker/backend/Dockerfile`, `docker-compose.production.yml`, `nginx/default.conf`, `.env.production.example`, and `docs/production-deployment.md`. The frontend uses a standalone Next.js runtime; the API image installs production Composer dependencies; queue-worker and scheduler services reuse the API image; PostgreSQL, Redis, and private media use persistent volumes; and Nginx is the only published application entry point.

### Next.js React Client Manifest error

If development reports `Could not find ... segment-explorer-node.js ... in the React Client Manifest`, it is a stale generated `.next` manifest, not a Laravel database error. Stop the dev server, clear only the generated cache, and restart:

```bash
./scripts/clean-next-cache.sh
cd apps/web
npm run dev
```

If the error remains, run `npm ci` inside `apps/web`, then run the cleanup script again. The installed Next.js CLI does not support `next dev --webpack` in this repository.

## Phase 19 full system audit

Phase 19 adds evidence-based repository discovery and feature matrix reports under `docs/audits/phase-19-repository-discovery.md` and `docs/audits/phase-19-feature-matrix.md`. The audit also added missing route surfaces for admin roles, audit logs, settings, fellowship dashboard, member fellowship details, and member settings.

The audit does not mark runtime functionality as verified without runtime evidence. Laravel execution remains blocked until `composer install` provides `apps/api/vendor/autoload.php`; Docker, PostgreSQL, Redis, E2E, backup restore, and Laravel authorization tests require an actual isolated runtime environment.

## Phase 20 ministry and leadership management

Phase 20 adds `2026_01_20_000001_complete_ministry_management.php` without duplicating church members, fellowships, users, or finance ledgers. It introduces configurable ministry categories, ministries, ministry memberships, ministry leadership terms, church leadership terms, leadership appointments, committees, committee members/meetings/resolutions, and year-scoped ministry annual records.

Protected APIs are under `/api/v1/admin/ministries`, `/api/v1/admin/committees`, and `/api/v1/admin/church-leadership`; the ministry leader portal uses `/api/v1/ministry/dashboard` and `/api/v1/ministry/my-ministries`. Permissions include ministry viewing/creation, member and leader assignment, committee access, leadership access, and ministry portal access. All new operations use existing member identities and audit middleware.

The web app adds ministry and leadership dashboards plus route surfaces for ministry profiles, members, leaders, activities, meetings, budgets, documents, reports, history, categories, years, committees, elections, church leadership, and ministry leader portal pages. Full meeting-minute editors, election workflows, file processing, queued exports, notifications, and complete budget/report forms remain follow-up integrations.

Use `./scripts/deploy-production.sh --plan` for a non-mutating deployment plan. Applying a deployment requires `PRODUCTION_AUTHORIZED=true`. The script never resets volumes or automatically reverses migrations. Docker image builds, TLS validation, database migrations, queue processing, backups, and production smoke tests require real deployment infrastructure and remain operator responsibilities.

## Phase 21 — Assets, Facilities and Inventory

Phase 21 adds the extensible asset foundation in `apps/api` and the responsive admin route surfaces in `apps/web`.

- Database migration: `apps/api/database/migrations/2026_01_21_000001_complete_asset_management.php`
- API controller: `apps/api/app/Http/Controllers/AssetManagementController.php`
- Admin dashboard: `/admin/assets`
- Asset routes include registration, profiles, categories, locations, assignments, loans, returns, QR scan/labels, maintenance, warranties, audits, disposals, vehicles and reports.
- Facility routes include facilities, buildings, rooms, inspections and calendar.
- Inventory routes include items, stock-in, stock-out and adjustments.
- Ministry member route surfaces are available at `/ministry/assets`, `/ministry/assets/requests` and `/ministry/asset-loans`.

Asset IDs use a transaction-locked sequence derived from the permanent asset table ID and are never reused. Assignment, loan, maintenance, stock and disposal records are retained for history. Consumable stock uses a movement ledger and rejects negative stock. Costs remain permissioned API fields and asset registration does not create finance entries automatically.

The migration is additive and intentionally does not duplicate Phase 12 venue bookings or Phase 14 finance journals. Facility booking and finance journal references remain integration points for the next hardening pass. QR PDF generation, private document storage, queued exports/reminders, import jobs, and full Laravel feature tests require the missing Composer/Docker runtime dependencies described below.
