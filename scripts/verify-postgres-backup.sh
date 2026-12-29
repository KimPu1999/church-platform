#!/usr/bin/env bash
set -euo pipefail

backup="${1:?Usage: $0 path/to/backup.dump}"
test -f "$backup" || { echo "Backup not found: $backup" >&2; exit 1; }
test -f "$backup.sha256" || { echo "Checksum not found: $backup.sha256" >&2; exit 1; }
sha256sum --check "$backup.sha256"
pg_restore --list "$backup" >/dev/null
echo "Backup archive and checksum verified: $backup"
