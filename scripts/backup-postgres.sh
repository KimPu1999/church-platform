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
sha256sum "$output" > "$output.sha256"
echo "Created $output"
