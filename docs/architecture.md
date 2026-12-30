# YBC platform architecture

## Runtime

- apps/web is the Next.js public website, admin dashboard and member portal.
- apps/api is the Laravel REST API under /api.
- PostgreSQL stores church, member, finance, audit and operational records.
- Redis is used by production sessions, cache and queue workers.
- Nginx terminates TLS and routes /api and /sanctum to Laravel while routing website requests to Next.js.

## Security boundaries

Browser requests use the public API origin from NEXT_PUBLIC_API_URL. Container names such as backend and postgres are internal and must not be placed in browser environment variables. Laravel Sanctum cookies, CORS allowlists and permission middleware protect private operations. Private media is stored separately from public assets.

## Operations

The system operations API records health checks, backup metadata, security incidents, restore-test metadata and release readiness. Backup creation remains a deployment/operator task; a queued record is never treated as a completed or recoverable backup.
