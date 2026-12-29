# Security audit baseline

- Laravel Sanctum protects authenticated APIs.
- Permissions are checked server-side before admin system-health, finance, reports, and member operations.
- Member personal data is resolved from the authenticated user/member link.
- Public APIs must return approved public content only.
- Donor, prayer, bank, finance documents, and private media remain private by policy.
- Production must use HTTPS, secure cookies, restricted CORS, `APP_DEBUG=false`, secret-managed credentials, and non-default database passwords.

Runtime authorization and isolation tests require Composer dependencies and an isolated PostgreSQL database.
