#!/usr/bin/env bash
# Builds tbe-accessibility-statement.zip with only the files WordPress needs.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="${1:-$ROOT/dist}"
TMP="$(mktemp -d)"
DEST="$TMP/tbe-accessibility-statement"

mkdir -p "$DEST" "$OUT"
cp -r "$ROOT/tbe-accessibility-statement.php" "$ROOT/uninstall.php" "$ROOT/readme.txt" "$ROOT/LICENSE" \
	"$ROOT/includes" "$ROOT/admin" "$ROOT/languages" "$DEST/"
rm -f "$OUT/tbe-accessibility-statement.zip"
(cd "$TMP" && zip -qr -X "$OUT/tbe-accessibility-statement.zip" tbe-accessibility-statement)
rm -rf "$TMP"
echo "$OUT/tbe-accessibility-statement.zip"
