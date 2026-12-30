#!/usr/bin/env bash
set -euo pipefail

: "\${APP_URL:?Set APP_URL to the public website URL}"
: "\${API_URL:=\${APP_URL%/}/api}"
timeout_seconds="\${HEALTH_TIMEOUT_SECONDS:-15}"
curl --fail --silent --show-error --location --max-time "$timeout_seconds" "$APP_URL/" >/dev/null
curl --fail --silent --show-error --location --max-time "$timeout_seconds" "$API_URL/v1/health" >/dev/null
printf 'Website and API health checks passed.\n'
