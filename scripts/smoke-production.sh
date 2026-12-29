#!/usr/bin/env bash
set -euo pipefail

: "${APP_URL:?Set APP_URL to the public application URL}"
: "${API_URL:=${APP_URL}/api}"
curl --fail --silent --show-error --location --max-time 15 "$APP_URL/" >/dev/null
curl --fail --silent --show-error --location --max-time 15 "$API_URL/v1/health" >/dev/null
echo "Public and API health smoke checks passed."
