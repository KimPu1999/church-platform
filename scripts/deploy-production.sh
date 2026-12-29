#!/usr/bin/env bash
set -euo pipefail

mode="${1:---plan}"
release="${RELEASE_VERSION:-$(date -u +%Y%m%d%H%M%S)}"
compose=(docker compose --env-file .env.production -f docker-compose.production.yml)

test -f .env.production || { echo "Missing .env.production; copy .env.production.example and inject secrets securely." >&2; exit 1; }
grep -q '^APP_DEBUG=false' .env.production || { echo "APP_DEBUG must be false for production." >&2; exit 1; }
grep -q '^APP_KEY=' .env.production || { echo "APP_KEY is required." >&2; exit 1; }
grep -q '^DB_PASSWORD=' .env.production || { echo "DB_PASSWORD is required." >&2; exit 1; }
grep -q '^REDIS_PASSWORD=' .env.production || { echo "REDIS_PASSWORD is required." >&2; exit 1; }
! grep -Eq 'generate-and-inject|inject-from-secret-manager|change-me|replace-with-release-id' .env.production || { echo "Replace all production placeholder values before deployment." >&2; exit 1; }

echo "Release plan: $release"
"${compose[@]}" config >/dev/null
"${compose[@]}" pull || true
"${compose[@]}" build backend frontend

if [[ "$mode" == "--plan" ]]; then
  echo "Plan only. No migration or rollout performed. Use PRODUCTION_AUTHORIZED=true $0 --apply after review."
  exit 0
fi

[[ "${PRODUCTION_AUTHORIZED:-false}" == "true" ]] || { echo "Set PRODUCTION_AUTHORIZED=true for an actual production rollout." >&2; exit 1; }
"${compose[@]}" up -d postgres redis
"${compose[@]}" run --rm backend php artisan migrate --force
"${compose[@]}" up -d backend frontend queue-worker scheduler nginx
"${compose[@]}" ps
echo "Deployment started for release $release. Run smoke tests before cutover."
