#!/usr/bin/env bash
set -euo pipefail

web_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")/../apps/web" && pwd)"
rm -rf "$web_dir/.next"
echo "Removed generated Next.js cache: $web_dir/.next"
