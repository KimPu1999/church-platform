#!/usr/bin/env bash
set -euo pipefail

: "${MEDIA_PATH:=./apps/api/storage/app/private}"
: "${BACKUP_DIR:=./backups/media}"
test -d "$MEDIA_PATH" || { echo "Private media path not found: $MEDIA_PATH" >&2; exit 1; }
mkdir -p "$BACKUP_DIR"
stamp="$(date -u +%Y%m%dT%H%M%SZ)"
archive="$BACKUP_DIR/media_${stamp}.tar.gz"
tar --create --gzip --file="$archive" --directory="$MEDIA_PATH" .
if command -v sha256sum >/dev/null 2>&1; then sha256sum "$archive" > "$archive.sha256"; else shasum -a 256 "$archive" > "$archive.sha256"; fi
echo "Created $archive"
