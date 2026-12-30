# Production Studio, Digital Signage and Smart Campus

The Phase 38–40 foundation is implemented with additive PostgreSQL tables and
Laravel APIs. It uses provider-neutral records so the church can connect OBS,
encoders, displays and campus hardware later without pretending that a device
has acknowledged a command.

## Admin URLs

- `http://127.0.0.1:3000/admin/production`
- `http://127.0.0.1:3000/admin/signage`
- `http://127.0.0.1:3000/admin/campus`
- `http://127.0.0.1:3000/display/player?code=...&token=...`

## API groups

- `GET|POST /api/v1/admin/production/services`
- `GET|POST /api/v1/admin/production/devices`
- `POST /api/v1/admin/production/devices/{device}/commands`
- `GET|POST /api/v1/admin/signage/screens`
- `GET|POST /api/v1/admin/signage/playlists`
- `GET /api/v1/admin/production/dashboard`
- `GET /api/v1/admin/signage/dashboard`
- `GET /api/v1/admin/campus/dashboard`
- `GET|POST /api/v1/admin/campus/visitors`
- `POST /api/v1/admin/campus/visitors/{id}/check-in`
- `GET /api/v1/public/signage/{code}/manifest`
- `POST /api/v1/public/signage/{code}/heartbeat`

Admin endpoints use Sanctum session authentication, audit middleware and the
existing permission model. Display and production tokens are returned only at
registration time and only their hashes are stored.

## Operational boundary

Production commands are recorded as `queued` until an external device adapter
acknowledges them. The display player only renders published playlists with
approved items. OBS, streaming providers, physical screens, room sensors and
IoT gateways still need an approved adapter and deployment credentials before
they can be verified in a real church environment.
