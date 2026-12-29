# Phase 17 system-health implementation

The admin health endpoint is `GET /api/v1/admin/system-health` and requires `system_health.view`. It reports application, PostgreSQL, Redis, queue configuration, scheduler configuration, and storage writability without exposing credentials or exception details.

The UI is available at `/admin/system-health`. Docker now preserves the API image's Composer vendor directory when the source tree is bind-mounted.
