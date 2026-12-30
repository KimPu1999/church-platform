#!/usr/bin/env bash
set -euo pipefail

test -f .env.production || { echo "Missing .env.production" >&2; exit 1; }
grep -q '^APP_ENV=production$' .env.production
grep -q '^APP_DEBUG=false$' .env.production
grep -q '^APP_KEY=.\+' .env.production
grep -q '^DB_PASSWORD=.\+' .env.production
grep -q '^REDIS_PASSWORD=.\+' .env.production
! grep -Eq 'generate-and-inject|inject-from-secret-manager|change-me|replace-with-release-id' .env.production
docker compose --env-file .env.production -f docker-compose.production.yml config >/dev/null
printf 'Production configuration and compose validation passed.\n'
