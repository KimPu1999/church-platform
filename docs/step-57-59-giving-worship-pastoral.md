# YBC Steps 57–59: Giving, Worship Planning and Pastoral Care

This increment extends the existing finance ledger, worship-service records and prayer ministry. It does not create a second accounting system, duplicate donations, or expose confidential care notes.

## Database

Run from `apps/api`:

```bash
php artisan migrate --force
```

Migrations: `2026_12_30_000012_create_giving_worship_pastoral_core.php` and `2026_12_30_000013_tighten_step57_59_permissions.php` (batches 17–18).

Added tables cover giving categories/campaigns/pledges/recurring preferences/payment review/refunds; worship plans/assignments/rehearsals/readiness/templates; and restricted pastoral requests/cases/access/appointments/follow-ups/notes/referrals/visits. Existing `finance_donations`, `finance_transactions`, `finance_offering_batches`, `worship_services`, and prayer tables remain the sources of truth.

## Giving APIs and pages

- Public: `GET /api/v1/public/giving/options`, `POST /api/v1/public/giving/intents`
- Admin: `GET /api/v1/admin/giving/dashboard`, `/categories`, `/campaigns`, `/pledges`, `/recurring`
- Admin campaign actions: `POST /api/v1/admin/giving/campaigns/{id}/{submit|approve|publish|pause|complete|archive}`
- Member: `/api/v1/member/giving/dashboard`, `/history`, `/pledges`, `/recurring`
- Admin page: `/admin/giving`
- Public page: `/give`
- Member page: `/member/giving`

Confirmed totals include only `confirmed`, `verified` and `posted` donation records. Public giving creates a manual `submitted` intent only; no payment provider or charge is called. Recurring giving is stored as `pending_setup` until a separately configured provider workflow exists.

## Worship APIs and pages

- `GET /api/v1/admin/worship-planning/dashboard`
- `GET /api/v1/admin/worship-planning/plans`
- Service plans, assignments, rehearsals and readiness routes under `/api/v1/admin/worship-planning`
- Templates: `GET|POST /api/v1/admin/worship-planning/templates`
- Pages: `/admin/worship`, `/admin/worship-planning`

The module never marks a service completed merely because its date has passed. Assignments and readiness items are explicit, permission-protected records.

## Pastoral-care APIs and pages

- Admin: `/api/v1/admin/pastoral-care/dashboard`, `/requests`, `/cases`, `/appointments`, `/referrals`
- Member: `GET|POST /api/v1/member/pastoral-care/requests`, `POST /api/v1/member/pastoral-care/appointments`
- Pages: `/admin/pastoral-care`, `/member/pastoral-care`

Member APIs return only requests created by the authenticated user. Case access is checked against the owner or active case-access record. Counseling note bodies are encrypted with Laravel `Crypt`, excluded from dashboards/search/notifications, and are never returned by general case listings.

## Verification

- Migrations: **Ran**, batches 17–18.
- PHPUnit: **24 tests, 76 assertions passed**; 2 existing deprecations remain.
- PHP lint and `git diff --check`: **passed**.
- Frontend typecheck: **passed**.
- Next production build: **passed**. Existing non-blocking `<img>` and hook dependency warnings remain.
- Smoke tests: new admin/member pages returned `200`; protected APIs returned `401` without authentication; public giving options returned `200`.

## Not enabled without provider/configuration

No live card/mobile-wallet charge, recurring debit, automatic refund, email/SMS notification, counseling diagnosis, medical/legal referral, or external deployment is performed by this increment. Provider credentials and qualified pastoral/legal review remain deployment requirements.
