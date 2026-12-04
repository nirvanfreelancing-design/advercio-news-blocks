#!/usr/bin/env bash
#
# Check that every version number in the project agrees.
# Usage: bin/check-version.sh [expected-version]
#   With an argument (e.g. from a v1.2.3 tag), every location must equal it.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

header="$(sed -n 's/^ \* Version:[[:space:]]*\([0-9][0-9.]*\).*/\1/p' advercio-news-blocks.php | head -1)"
constant="$(sed -n "s/^define( 'ADVERCIO_NEWS_BLOCKS_VERSION', '\([^']*\)' );/\1/p" advercio-news-blocks.php | head -1)"
stable="$(sed -n 's/^Stable tag:[[:space:]]*\([0-9][0-9.]*\).*/\1/p' readme.txt | head -1)"
package="$(node -p "require('./package.json').version")"
changelog="$(sed -n 's/^## \[\([0-9][0-9.]*\)\].*/\1/p' CHANGELOG.md | head -1)"

expected="${1:-$header}"
expected="${expected#v}"
status=0
for pair in "plugin header:$header" "ADVERCIO_NEWS_BLOCKS_VERSION:$constant" "readme.txt Stable tag:$stable" "package.json:$package" "CHANGELOG.md latest entry:$changelog"; do
	name="${pair%%:*}"
	value="${pair#*:}"
	if [ "$value" != "$expected" ]; then
		echo "Version mismatch: $name is '$value', expected '$expected'." >&2
		status=1
	fi
done
if ! [[ "$expected" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
	echo "Version '$expected' is not MAJOR.MINOR.PATCH." >&2
	status=1
fi
[ "$status" -eq 0 ] && echo "Version $expected is consistent."
exit "$status"
