# Step 64 — Prayer Ministry Operations

Step 64 completes the prayer ministry operations layer on top of the existing prayer and pastoral records.

## Delivered

- Privacy-preserving dashboard at `GET /api/v1/prayer/dashboard`.
- Public, rate-limited private request submission at `POST /api/v1/public/prayer/requests` with an opaque tracking token.
- Request review, scoped assignment, consent history, access grants, status history, and restricted audit records.
- Prayer group and leader metadata with approval/training state.
- Prayer chains with generated shifts and transaction/row-lock protected shift claims that reject overlaps.
- Prayer meetings, capacity-checked registration, and duplicate-safe attendance check-in.
- Consent-checked follow-up coordination; follow-up is rejected when contact consent is absent.
- Moderated Prayer Wall publishing only from an explicit `public_wall` consent record.
- Aggregate reports that omit prayer text, contact details, restricted notes, and person-level rankings.

## Routes

Protected routes use the existing Sanctum session and audit middleware under `/api/v1/prayer`. Public wall/resources reads are available under `/api/v1/public/prayer`; public submission is throttled to 10 requests per minute.

Important protected actions include:

- `GET /dashboard`, `GET /requests`, `GET /requests/{id}`
- `POST /requests/{id}/review`, `/assign`, `/consents`, `/followups`
- `GET|POST /groups`, `/leaders`, `/chains`, `/meetings`
- `POST /chains/{id}/generate-shifts`, `/shifts/{id}/claim`
- `POST /meetings/{id}/register`, `/meetings/{id}/attendance`
- `GET|POST /wall`, `GET /testimonies`, `GET /resources`, `GET /reports`

## Privacy and safeguarding boundaries

Requests remain private by default. Assignment outside the requester/pastor scope requires a current explicit ministry-sharing consent. Wall publication requires a separate explicit `public_wall` consent, and withdrawn wall consent marks the related post withdrawn. Dashboard and report responses intentionally exclude raw request text, requester contact information, confidential notes, and spiritual or individual activity rankings.

The migration adds the database controls but does not configure external email/SMS/push providers, QR image rendering, calendar provider synchronization, document storage, or queue workers. Those integrations must use the existing communication, document, calendar, and queue configuration before being enabled in production.

## Migration and verification

Migration: `2026_12_31_000029_complete_step64_prayer_ministry.php` (batch 34 in a clean database).

Run the normal project checks after applying the migration:

```bash
php artisan migrate
php artisan test
npm run typecheck
npm run lint
npm run build
```
