#!/usr/bin/env bash
set -euo pipefail

test -f .env.staging || { echo "Missing .env.staging; create it from .env.production.example with staging secrets." >&2; exit 1; }
export RELEASE_VERSION="\${RELEASE_VERSION:-staging-\$(date -u +%Y%m%d%H%M%S)}"
docker compose --env-file .env.staging -f docker-compose.production.yml config >/dev/null
docker compose --env-file .env.staging -f docker-compose.production.yml build backend frontend
if [[ "\${STAGING_AUTHORIZED:-false}" != "true" ]]; then
  echo "Staging plan validated. Set STAGING_AUTHORIZED=true to start services."
  exit 0
fi
docker compose --env-file .env.staging -f docker-compose.production.yml up -d postgres redis
docker compose --env-file .env.staging -f docker-compose.production.yml run --rm backend php artisan migrate --force
docker compose --env-file .env.staging -f docker-compose.production.yml up -d backend frontend queue-worker scheduler nginx
