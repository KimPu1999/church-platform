# YBC release checklist

## Before staging

- [ ] npm run typecheck
- [ ] npm run build
- [ ] npm test -- --run
- [ ] composer test
- [ ] PHP syntax and shell syntax checks
- [ ] Safe migrations reviewed and applied to an isolated staging database
- [ ] NEXT_PUBLIC_API_URL points to a browser-reachable API origin
- [ ] APP_DEBUG is false and production placeholders are removed
- [ ] CORS, Sanctum stateful domains and secure cookies match the configured domains

## Acceptance

- [ ] Admin login and logout
- [ ] Member login, linking and unlinked-profile state
- [ ] MFA enrollment, challenge and recovery
- [ ] Role and fellowship isolation
- [ ] Announcement/public visibility
- [ ] Gallery upload and private media denial
- [ ] Annual fellowship history
- [ ] Attendance and finance permissions
- [ ] Backup checksum verification
- [ ] Isolated restore test
- [ ] Error logs and health checks
- [ ] Mobile and keyboard accessibility review

## Go-live blockers

Do not mark the release ready while external domain/DNS/TLS, production secrets, isolated restore evidence or protected authentication UAT are missing. Do not run destructive migration resets or deploy without explicit operational approval.
