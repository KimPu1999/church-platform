#!/usr/bin/env bash
set -euo pipefail

: "${BACKUP_DIR:=./backups/postgres}"
: "${PGHOST:=localhost}"
: "${PGPORT:=5432}"
: "${PGDATABASE:=church}"
: "${PGUSER:=church}"
mkdir -p "$BACKUP_DIR"
stamp="$(date -u +%Y%m%dT%H%M%SZ)"
output="$BACKUP_DIR/${PGDATABASE}_${stamp}.dump"
pg_dump --format=custom --no-owner --file="$output" "$PGDATABASE"
if command -v sha256sum >/dev/null 2>&1; then sha256sum "$output" > "$output.sha256"; else shasum -a 256 "$output" > "$output.sha256"; fi
echo "Created $output"
