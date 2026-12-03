#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_DIR="$(mktemp -d "${TMPDIR:-/tmp}/vedismm-opencart-package.XXXXXX")"
DIST_DIR="$ROOT/dist"
ZIPBALL="$DIST_DIR/vedismm-opencart-1.2.0.ocmod.zip"
trap 'rm -rf "$BUILD_DIR"' EXIT

required_files=(
  "install.json"
  "upload/extension/vedismm/admin/controller/module/vedismm.php"
  "upload/extension/vedismm/admin/model/module/vedismm.php"
  "upload/extension/vedismm/admin/view/template/module/vedismm.twig"
  "upload/extension/vedismm/admin/language/en-gb/module/vedismm.php"
  "upload/extension/vedismm/admin/language/ru-ru/module/vedismm.php"
  "upload/extension/vedismm/system/library/vedismm/SubmissionService.php"
  "upload/extension/vedismm/system/library/vedismm/SubmissionServiceFactory.php"
  "upload/extension/vedismm/system/library/vedismm/bootstrap.php"
  "docs/en/guide.md"
  "docs/ru/guide.md"
  "marketplace/en/listing.md"
  "marketplace/ru/listing.md"
  "docker-compose.yml"
  "tests/fake-api/router.php"
  "tests/smoke.sh"
  ".github/workflows/ci.yml"
)

fail() {
  printf 'package check failed: %s\n' "$1" >&2
  exit 1
}

command -v zip >/dev/null 2>&1 || fail "zip command is required"

for file in "${required_files[@]}"; do
  [[ -f "$ROOT/$file" ]] || fail "missing $file"
done

grep -q '"4.1.x"' "$ROOT/install.json" || fail "OpenCart 4.1 compatibility missing"
grep -q 'VediSMM account' "$ROOT/marketplace/en/listing.md" || fail "listing misses external account disclosure"
grep -q 'OpenCart Extension Store' "$ROOT/docs/en/guide.md" || fail "English guide misses store link"

mkdir -p "$BUILD_DIR" "$DIST_DIR"
rm -f "$ZIPBALL"
cp "$ROOT/install.json" "$BUILD_DIR/install.json"
cp -R "$ROOT/upload" "$BUILD_DIR/upload"

(
  cd "$BUILD_DIR"
  zip -qr "$ZIPBALL" install.json upload
)

entries="$(zipinfo -1 "$ZIPBALL")"
printf '%s\n' "$entries" | grep -q '^install.json$' || fail "archive misses install.json"
printf '%s\n' "$entries" | grep -q '^upload/extension/vedismm/admin/controller/module/vedismm.php$' || fail "archive misses controller"
printf '%s\n' "$entries" | grep -q '^upload/extension/vedismm/admin/view/template/module/vedismm.twig$' || fail "archive misses settings form"
printf '%s\n' "$entries" | grep -q '^upload/extension/vedismm/admin/language/ru-ru/module/vedismm.php$' || fail "archive misses Russian language file"
printf '%s\n' "$entries" | grep -q '^upload/extension/vedismm/system/library/vedismm/SubmissionServiceFactory.php$' || fail "archive misses configured submission factory"
printf '%s\n' "$entries" | grep -q '^upload/extension/vedismm/system/library/vedismm/bootstrap.php$' || fail "archive misses production autoloader"
printf '%s\n' "$entries" | grep -q '^tests/' && fail "archive contains tests"

printf 'Built %s\n' "$ZIPBALL"
