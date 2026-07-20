#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

docker compose -f "$ROOT/docker-compose.yml" config >/dev/null
bash "$ROOT/scripts/package.sh" --check >/dev/null
zipinfo -1 "$ROOT/dist/vedismm-opencart-1.0.0.ocmod.zip" | grep -q '^upload/extension/vedismm/system/library/vedismm/VediSMMGateway.php$'

printf 'OpenCart smoke checks passed.\n'
