#!/usr/bin/env bash
# Builds the WordPress.org release zip of the free plugin.
# Usage (from the repository root): bash tools/build-wporg-zip.sh
# Output: dist/bigloop-call-button-contact-bar-<version>.zip (folder inside: bigloop-call-button-contact-bar/,
# the WordPress.org slug, which must also be the text domain). The source folder in this repo stays plugins/bigloop-call-button.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
SLUG="bigloop-call-button-contact-bar"
MAIN="bigloop-call-button.php"
SRC="$ROOT/plugins/bigloop-call-button"
VERSION="$(grep -m1 -E '^\s*\*\s*Version:' "$SRC/$MAIN" | awk '{print $NF}')"
STABLE="$(grep -m1 -E '^Stable tag:' "$SRC/readme.txt" | awk '{print $NF}')"
CONST="$(grep -m1 "define( 'BLCB_VERSION'" "$SRC/$MAIN" | sed -E "s/.*'([0-9.]+)'.*/\1/")"

DOMAIN="$(grep -m1 -E '^\s*\*\s*Text Domain:' "$SRC/$MAIN" | awk '{print $NF}')"
if [ "$DOMAIN" != "$SLUG" ]; then
	echo "Text Domain ($DOMAIN) must match the slug ($SLUG)" >&2
	exit 1
fi

if [ "$VERSION" != "$STABLE" ] || [ "$VERSION" != "$CONST" ]; then
	echo "Version mismatch: header $VERSION, Stable tag $STABLE, BLCB_VERSION $CONST" >&2
	exit 1
fi

echo "Building $SLUG $VERSION"
( cd "$ROOT" && npm run build >/dev/null )

STAGE="$(mktemp -d)"
mkdir -p "$STAGE/$SLUG"

# Everything a site needs, plus readable source (WordPress.org guideline 4).
for item in "$MAIN" uninstall.php readme.txt wpml-config.xml includes assets blocks docs languages; do
	cp -R "$SRC/$item" "$STAGE/$SLUG/"
done

# Translation sources are build input (tools/i18n); the compiled files ship.
rm -rf "$STAGE/$SLUG/languages/src"
rm -f "$STAGE/$SLUG/languages/"*.po  # WordPress reads .l10n.php, .mo and .json; .po stays in the repository for translators.

# Never ship OS/editor junk or source maps.
find "$STAGE/$SLUG" \( -name '.DS_Store' -o -name 'Thumbs.db' -o -name '*.map' -o -name '.gitkeep' \) -delete

mkdir -p "$ROOT/dist"
OUT="$ROOT/dist/$SLUG-$VERSION.zip"
rm -f "$OUT"
( cd "$STAGE" && zip -rqX "$OUT" "$SLUG" )
rm -rf "$STAGE"

echo "Created $OUT ($(du -h "$OUT" | cut -f1))"
