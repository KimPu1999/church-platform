# Phase 19 feature matrix

Evidence-based status from repository inspection. `Verified` means static/build evidence only unless a runtime test is explicitly named.

| Phase | Area | Status | Evidence / limitation |
| --- | --- | --- | --- |
| 01 | Foundation | Partially Implemented | Next/Laravel structure, migrations, Docker files exist; Composer runtime is not installed locally. |
| 02 | Public website | Verified statically | Public route tree and production build exist; live API/content smoke test not run. |
| 03 | Authentication/RBAC | Partially Implemented | Sanctum controllers, roles, permissions and guards exist; runtime authorization tests blocked by Laravel bootstrap. |
| 04 | Admin dashboard | Partially Implemented | Dashboard API/UI exists; several later module cards are foundation-level. |
| 05–08 | Members, families, fellowships, annual data | Partially Implemented | Migrations/controllers/routes exist; many advanced editors/export jobs remain placeholders. |
| 09–13 | Attendance, announcements, gallery, events, sermons/prayer | Partially Implemented | API foundations and route surfaces exist; media processing, rich editors, and some exports remain incomplete. |
| 14 | Finance | Partially Implemented | Decimal finance tables and protected workflows exist; complete double-entry posting, receipt generation, and export workers remain. |
| 15 | Reports | Partially Implemented | Definitions, runs, catalog, custom definitions and export records exist; generation workers/downloads remain. |
| 16 | Member portal | Partially Implemented | Authenticated dashboard and scoped APIs exist; PWA offline/push and complete member editors remain. |
| 17 | Audit/security/backup | Partially Implemented | Audit docs, health endpoint, backup scripts and CI lint exist; runtime security/restore verification blocked. |
| 18 | Production deployment | Partially Implemented | Production Docker/Nginx/Compose/scripts exist; no domain, TLS, registry, secret manager, or live deployment was supplied. |
| 19 | Audit repairs | In Progress | Missing route surfaces were added; runtime verification remains blocked by environment dependencies. |

## Prioritized repairs

1. Install Composer dependencies and generate/commit `composer.lock`.
2. Run migrations and Laravel feature/security tests against isolated PostgreSQL/Redis services.
3. Add Vitest tests and Playwright/Cypress E2E tests for authentication, RBAC, member isolation, finance, reports, and portal workflows.
4. Replace documented placeholder pages with complete forms/actions and API-backed loading/error/empty states.
5. Implement queued report/finance export workers and authorized expiring downloads.
6. Complete private media processing/download authorization and backup restore drills.
7. Re-run production Docker, Nginx/TLS, queue, scheduler, and smoke checks in staging.
