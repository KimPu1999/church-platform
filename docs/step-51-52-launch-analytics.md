# YBC Steps 51–52: launch readiness and analytics

This phase adds operator-controlled go-live evidence and a privacy-preserving,
read-only analytics layer. It does not deploy production, change live church
records, send notifications, or execute payments.

## Routes

- Launch workspace: `/admin/launch`
- Executive analytics: `/admin/analytics` and `/admin/analytics/executive`
- Leadership analytics: `/leadership/analytics`
- Data quality: `/admin/analytics/data-quality`
- Approved report builder: `/admin/analytics/reports`

## API

Launch APIs are under `/api/v1/admin/launch` for overview, checklist, UAT
scenarios/runs, defects, configuration, training, approvals, release history,
monitoring and support incidents.

Analytics APIs are under `/api/v1/admin/analytics` for executive and domain
metrics, KPI definitions, data quality, saved reports, dashboards, queued
private exports, schedules and analytics audit logs.

All routes use Sanctum, the existing audit middleware and backend permission
checks. Analytics date ranges are validated and limited to 366 days. Report
datasets are allowlisted; arbitrary SQL is not accepted.

## KPI definitions and sources

The migration seeds definitions for active/new members, recorded worship
attendance, active ministries, approved education enrollment, posted income and
expenses, registered assets, open incidents and open security alerts. Sources
are the existing `members`, `attendance_sessions`/`attendance_records`,
`ministries`, education, finance, `church_assets`, operations and security
tables. Missing sources return an unavailable state instead of zero or a
fabricated estimate. Finance values are not currency-converted.

## Privacy controls

Analytics is aggregate by default, permission-scoped, and does not return
pastoral notes, prayer text, child identities, donor identities, payroll values,
bank details, credentials or raw security payloads. Finance, HR and security
datasets have separate permissions. Exports are private queued records with an
expiry and reauthorization at request time.

## Release evidence

The migration creates launch checklist, UAT scenario/run, defect, church
configuration, training, approval, support incident and analytics audit tables.
The seeded UAT scenarios are intentionally not marked passed; an authorized
operator must execute them with isolated accounts and record evidence.

## Remaining operator gates

Docker/Compose, HTTPS/DNS, production secrets, external monitoring, isolated
backup restore, real authentication/MFA UAT, mail/SMS providers and live-domain
smoke tests require the deployment environment. The application remains
approval-gated and is not automatically deployed.
