#!/usr/bin/env bash
set -euo pipefail

project_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
api_dir="$project_root/apps/api"
web_dir="$project_root/apps/web"
api_host="${CHURCH_API_HOST:-127.0.0.1}"
api_port="${CHURCH_API_PORT:-}"
web_host="${CHURCH_WEB_HOST:-localhost}"
web_port="${CHURCH_WEB_PORT:-3000}"
db_host="${CHURCH_DB_HOST:-127.0.0.1}"
db_port="${CHURCH_DB_PORT:-5432}"

if [[ -z "$api_port" && -f "$api_dir/.env" ]]; then
  api_port="$(sed -nE 's#^APP_URL=https?://[^:/]+:([0-9]+).*#\1#p' "$api_dir/.env" | head -n 1)"
fi
api_port="${api_port:-8000}"

port_is_listening() {
  command -v lsof >/dev/null 2>&1 && lsof -nP -iTCP:"$1" -sTCP:LISTEN -t >/dev/null 2>&1
}

api_pid=""
cleanup() {
  if [[ -n "$api_pid" ]] && kill -0 "$api_pid" 2>/dev/null; then
    kill "$api_pid" 2>/dev/null || true
    wait "$api_pid" 2>/dev/null || true
  fi
}
trap cleanup EXIT INT TERM

[[ -f "$api_dir/vendor/autoload.php" ]] || {
  echo "Missing Composer dependencies. Run: cd apps/api && composer install" >&2
  exit 1
}
[[ -f "$web_dir/node_modules/next/package.json" ]] || {
  echo "Missing frontend dependencies. Run: cd apps/web && npm ci" >&2
  exit 1
}

if port_is_listening "$api_port"; then
  echo "Port $api_port is already in use. Stop the existing Laravel process before starting another one." >&2
  exit 1
fi

if port_is_listening "$web_port"; then
  echo "Port $web_port is already in use. Stop the existing Next.js process before starting another one." >&2
  exit 1
fi

if command -v pg_isready >/dev/null 2>&1 && ! pg_isready -h "$db_host" -p "$db_port" >/dev/null 2>&1; then
  echo "PostgreSQL is not accepting connections at $db_host:$db_port." >&2
  echo "Set CHURCH_DB_PORT if your local PostgreSQL uses another port." >&2
  exit 1
fi

echo "Starting Laravel API at http://$api_host:$api_port"
(
  cd "$api_dir"
  DB_HOST="$db_host" DB_PORT="$db_port" \
    CACHE_STORE=file SESSION_DRIVER=file QUEUE_CONNECTION=sync \
    php artisan serve --host="$api_host" --port="$api_port"
) &
api_pid=$!

for _ in {1..30}; do
  if curl -fsS "http://$api_host:$api_port/api/health" >/dev/null 2>&1; then
    break
  fi
  sleep 1
done

curl -fsS "http://$api_host:$api_port/api/health" >/dev/null || {
  echo "Laravel did not become healthy at http://$api_host:$api_port." >&2
  exit 1
}

echo "Starting Next.js at http://$web_host:$web_port"
cd "$web_dir"
# Next dev and next build share .next. Remove generated build artifacts so a
# previous production build cannot leave stale vendor chunks or manifests.
rm -rf "$web_dir/.next"
npm run dev -- --hostname "$web_host" --port "$web_port"
