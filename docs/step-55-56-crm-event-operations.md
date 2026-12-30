# YBC Steps 55–56: CRM and Event Operations

This increment adds consent-aware visitor journeys and operational event workflows to the existing YBC platform. It reuses the existing `crm_visitors`, `crm_follow_ups`, `events`, and `event_registrations` records; it does not replace or reset them.

## Added database migration

Run the additive migration from `apps/api`:

```bash
php artisan migrate --force
```

Migration: `2026_12_30_000011_create_crm_event_operations_core.php`.

It creates CRM contacts/journeys, consent history, connection and placement requests, ticket issuance/check-in, waitlist, feedback, event tasks/checklists, safety records and certificate links. Permissions are inserted idempotently and granted to the existing administrative roles.

## API surface

CRM admin:

- `GET /api/v1/admin/crm/dashboard`
- `GET /api/v1/admin/crm/visitors`
- `GET /api/v1/admin/crm/journeys`
- `POST /api/v1/admin/crm/journeys/{id}/{registered|welcomed|connected|placed|completed}`
- `GET|POST /api/v1/admin/crm/follow-ups`
- `POST /api/v1/admin/crm/follow-ups/{id}/{start|complete|cancel}`
- `GET /api/v1/admin/crm/connections`
- `POST /api/v1/admin/crm/connections/{id}/{start|resolve|close}`
- `GET /api/v1/admin/crm/placements`
- `POST /api/v1/admin/crm/placements/{id}/{review|approve|reject}`

Public/member CRM:

- `POST /api/v1/public/crm/visitors` requires `contact_consent=1`; it does not create an account or subscribe the visitor.
- `GET /api/v1/member/crm/timeline`
- `GET|PATCH /api/v1/member/crm/preferences`
- `GET|POST /api/v1/member/crm/consents`
- `POST /api/v1/member/crm/connections`
- `POST /api/v1/member/crm/placements`

Event operations:

- `GET /api/v1/admin/events-operations/dashboard`
- Ticket categories: `GET|POST /api/v1/admin/events-operations/events/{event}/ticket-categories`
- Issue a ticket once: `POST /api/v1/admin/events-operations/registrations/{registration}/ticket`
- Check-in desks: `GET|POST /api/v1/admin/events-operations/checkin/desks/{event}`
- Single-use check-in: `POST /api/v1/admin/events-operations/checkin`
- Waitlist: `GET /api/v1/admin/events-operations/events/{event}/waitlist`
- Tasks/checklists: routes under `/events-operations/events/{event}`
- Certificate issue: `POST /api/v1/admin/events-operations/registrations/{registration}/certificate`
- Member registrations: `GET /api/v1/member/events/registered`
- Member feedback: `POST /api/v1/member/events/{event}/feedback`

Ticket QR material is represented by a random token. Only the SHA-256 hash is stored; the raw token is returned once when a ticket is issued. Check-in locks the ticket row, verifies the event and hash, and rejects replay after the first check-in.

## Frontend workspaces

- Admin CRM: `/admin/crm`
- Admin Event Operations: `/admin/events/operations`
- Member registrations: `/member/events/registered`

These pages use the API and show loading/error/empty states. They do not manufacture visitor, event, registration or attendance data.

## Verification

- Migration `2026_12_30_000011_create_crm_event_operations_core`: **Ran**, batch 16.
- PHPUnit: **21 tests, 66 assertions passed**; 2 existing PHPUnit deprecations remain.
- Frontend typecheck: **passed**.
- Next production build: **passed**. Existing image optimization and hook dependency warnings remain non-blocking.
- HTTP smoke: the three new pages returned `200`; protected CRM/event endpoints returned `401` without a session.

## Deliberate limitations

This increment does not claim a payment provider, SMS/email delivery provider, native QR camera scanner, certificate PDF renderer, or external conference platform integration. Those require configured providers and deployment-specific security review. The event registration/capacity engine already present in the platform remains the source of truth; this increment adds ticket/check-in and operational layers around it.
