#!/usr/bin/env bash
set -euo pipefail

backup="${1:?Usage: $0 path/to/backup.dump}"
test -f "$backup" || { echo "Backup not found: $backup" >&2; exit 1; }
test -f "$backup.sha256" || { echo "Checksum not found: $backup.sha256" >&2; exit 1; }
if command -v sha256sum >/dev/null 2>&1; then sha256sum --check "$backup.sha256"; else shasum -a 256 -c "$backup.sha256"; fi
pg_restore --list "$backup" >/dev/null
echo "Backup archive and checksum verified: $backup"
