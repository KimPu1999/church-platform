#!/usr/bin/env bash
set -euo pipefail

: "${TEST_DATABASE:=church_restore_test}"
: "${PGHOST:=localhost}"
: "${PGPORT:=5432}"
: "${PGUSER:=church}"
backup="${1:?Usage: $0 path/to/backup.dump}"
case "$TEST_DATABASE" in church|postgres|template*) echo "Refusing to restore into a protected database name: $TEST_DATABASE" >&2; exit 1;; esac
createdb "$TEST_DATABASE" 2>/dev/null || true
pg_restore --clean --if-exists --no-owner --dbname="$TEST_DATABASE" "$backup"
echo "Restore verification completed in isolated database: $TEST_DATABASE"
