#!/usr/bin/env bash
#
# Build the production ZIP: dist/advercio-news-blocks.zip
#
# The archive contains one root folder, advercio-news-blocks/, holding only
# the files WordPress needs at runtime (an allowlist, not a denylist):
#   advercio-news-blocks.php, uninstall.php, readme.txt, LICENSE,
#   includes/, assets/, languages/, build/ (compiled blocks),
#   vendor/ (production Composer dependencies only: Plugin Update Checker).
#
# Requirements: node/npm (run `npm ci` first), composer, zip.
# Usage:   bin/build-zip.sh            # builds assets, then the ZIP
#          SKIP_BUILD=1 bin/build-zip.sh   # reuse an existing build/
# Extra Composer flags may be passed in COMPOSER_FLAGS (e.g. --prefer-source).
set -euo pipefail

SLUG="advercio-news-blocks"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DIST="$ROOT/dist"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT
TARGET="$STAGE/$SLUG"

cd "$ROOT"

"$ROOT/bin/check-version.sh"

if [ "${SKIP_BUILD:-0}" != "1" ]; then
	npm run build
fi

for block in "$ROOT"/src/blocks/*/; do
	name="$(basename "$block")"
	if [ ! -f "$ROOT/build/blocks/$name/block.json" ]; then
		echo "Missing build for block '$name'. Run npm run build." >&2
		exit 1
	fi
done

mkdir -p "$TARGET"
cp advercio-news-blocks.php uninstall.php readme.txt LICENSE "$TARGET/"
cp -R includes assets languages "$TARGET/"

# Compiled assets without source maps.
mkdir -p "$TARGET/build"
(cd build && find . -type f ! -name '*.map' -print0 | while IFS= read -r -d '' f; do
	mkdir -p "$TARGET/build/$(dirname "$f")"
	cp "$f" "$TARGET/build/$f"
done)
# Style-only entries compile to an empty JavaScript stub that is never loaded:
# the shared styles (common.js) and blocks whose block.json has no viewScript.
rm -f "$TARGET/build/common.js"
for json in "$TARGET"/build/blocks/*/block.json; do
	if ! grep -q '"viewScript"' "$json"; then
		rm -f "$(dirname "$json")/frontend.js" "$(dirname "$json")/frontend.asset.php"
	fi
done

# Production dependencies only, installed from the lock file.
cp composer.json composer.lock "$TARGET/"
# shellcheck disable=SC2086
composer install --working-dir="$TARGET" --no-dev --no-interaction --no-progress --optimize-autoloader --no-scripts ${COMPOSER_FLAGS:-}
rm -f "$TARGET/composer.json" "$TARGET/composer.lock"
# Drop VCS metadata and dev-only files that Composer may leave inside packages.
find "$TARGET/vendor" \( -name '.git' -o -name '.github' -o -name 'examples' -o -name 'tests' -o -name 'phpcs.xml' -o -name '.gitignore' -o -name '.gitattributes' -o -name '.editorconfig' \) -prune -exec rm -rf {} +

# Safety net: nothing from the development tree may slip in.
for forbidden in src node_modules tests bin docs package.json package-lock.json webpack.config.js phpunit.xml.dist phpcs.xml.dist phpstan.neon.dist .env; do
	if [ -e "$TARGET/$forbidden" ]; then
		echo "Refusing to package development file: $forbidden" >&2
		exit 1
	fi
done
if find "$TARGET" -name '*.map' -o -name '.env*' -o -name '*.pem' -o -name '*.key' | grep -q .; then
	echo "Refusing to package source maps, environment or key files." >&2
	exit 1
fi
for php in $(find "$TARGET" -path "$TARGET/vendor" -prune -o -name '*.php' -print); do
	php -l "$php" > /dev/null
done

mkdir -p "$DIST"
rm -f "$DIST/$SLUG.zip" "$DIST/$SLUG.zip.sha256"
(cd "$STAGE" && zip -q -r -X "$DIST/$SLUG.zip" "$SLUG")
(cd "$DIST" && sha256sum "$SLUG.zip" > "$SLUG.zip.sha256")

echo "Built $DIST/$SLUG.zip"
cat "$DIST/$SLUG.zip.sha256"
