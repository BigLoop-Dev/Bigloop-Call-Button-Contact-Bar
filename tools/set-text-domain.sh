#!/usr/bin/env bash
# Switches the free plugin's text domain and WordPress.org links from the old
# "bigloop-call-button" to the WordPress.org slug "bigloop-call-button-contact-bar".
# Safe to run more than once. Usage (from the repository root): bash tools/set-text-domain.sh
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OLD="bigloop-call-button"
NEW="bigloop-call-button-contact-bar"
P="$ROOT/plugins/bigloop-call-button"

# 1. Every translation call in PHP and JS (admin app, block, front end, shared UI package).
grep -rlE "'$OLD'" "$P/includes" "$P/assets/src" "$P/$OLD.php" "$P/uninstall.php" "$ROOT/packages/ui/src" 2>/dev/null \
	| xargs -r sed -i "s/'$OLD'/'$NEW'/g"

# 2. The front-end style/script handles are names, not text domains: keep them.
sed -i "s/STYLE_HANDLE  = '$NEW'/STYLE_HANDLE  = '$OLD'/; s/SCRIPT_HANDLE = '$NEW'/SCRIPT_HANDLE = '$OLD'/" \
	"$P/includes/Frontend/FrontendController.php"

# 3. Plugin header, block.json and the coding-standards ruleset.
sed -i "s/^\( \* Text Domain:\s*\)$OLD\$/\1$NEW/" "$P/$OLD.php"
sed -i "s/\"textdomain\": \"$OLD\"/\"textdomain\": \"$NEW\"/" "$P/blocks/contact-widget/block.json"
sed -i "s#<element value=\"$OLD\"/>#<element value=\"$NEW\"/>#" "$P/phpcs.xml.dist"

# 4. WordPress.org support, review and plugin-page links.
grep -rlE "wordpress.org/(support/plugin|plugins)/$OLD/" "$P/includes" "$P/assets/src" "$ROOT/README.md" 2>/dev/null \
	| xargs -r sed -i -E "s#wordpress.org/(support/plugin|plugins)/$OLD/#wordpress.org/\1/$NEW/#g"

echo "Remaining '$OLD' literals (should be only the two front-end handles):"
grep -rnE "'$OLD'" "$P/includes" "$P/assets/src" "$ROOT/packages/ui/src" || true
