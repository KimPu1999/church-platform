#!/usr/bin/env bash
set -euo pipefail

previous="${1:?Usage: PRODUCTION_AUTHORIZED=true $0 <previous-release-id>}"
[[ "${PRODUCTION_AUTHORIZED:-false}" == "true" ]] || { echo "Rollback requires PRODUCTION_AUTHORIZED=true." >&2; exit 1; }
test -f .env.production || { echo "Missing .env.production." >&2; exit 1; }
export RELEASE_VERSION="$previous"
docker compose --env-file .env.production -f docker-compose.production.yml up -d backend frontend queue-worker scheduler nginx
echo "Application services rolled back to $previous. Database migrations were not reversed automatically. Run smoke tests and apply a forward-compatible fix if required."
