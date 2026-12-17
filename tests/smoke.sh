#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

docker compose -f "$ROOT/docker-compose.yml" config >/dev/null
bash "$ROOT/scripts/package.sh" --check >/dev/null
zipinfo -1 "$ROOT/dist/vedismm.ocmod.zip" | grep -q '^system/library/vedismm/VediSMMGateway.php$'

printf 'OpenCart smoke checks passed.\n'
