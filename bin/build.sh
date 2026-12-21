#!/usr/bin/env bash
#
# Build a release zip of AGM Components from the committed HEAD.
#
#   bin/build.sh
#
# Output: dist/agm-components-<version>.zip, with a single agm-components/ folder inside.
# Files marked export-ignore in .gitattributes (README, CHANGELOG, bin/, dot files) are left out.

set -euo pipefail

cd "$(dirname "$0")/.."

PLUGIN_FILE="agm-components.php"

fail() {
	echo "Error: $*" >&2
	exit 1
}

# a. Only build what is committed.
if [ -n "$(git status --porcelain)" ]; then
	git status --short >&2
	fail "uncommitted changes. Commit or stash them first."
fi

# b. Syntax checks.
command -v php >/dev/null 2>&1 || fail "php is not installed; it is needed for 'php -l'."

echo "Checking PHP syntax..."
while IFS= read -r file; do
	php -l "$file" >/dev/null || fail "PHP syntax error in $file"
	echo "  ok  $file"
done < <(git ls-files '*.php')

echo "Checking generated token files..."
php bin/build-tokens.php --check || fail "generated token files are stale: run php bin/build-tokens.php and commit."

if command -v node >/dev/null 2>&1; then
	echo "Checking JS syntax..."
	while IFS= read -r file; do
		node --check "$file" || fail "JS syntax error in $file"
		echo "  ok  $file"
	done < <(git ls-files '*.js')
else
	echo "Notice: node is not installed, skipping JS syntax checks."
fi

# c. Version: plugin header and AGM_COMPONENTS_VERSION must match.
header_version="$(sed -n 's/^[[:space:]]*\*[[:space:]]*Version:[[:space:]]*\([^[:space:]]*\).*/\1/p' "$PLUGIN_FILE" | head -n 1)"
define_version="$(sed -n "s/.*define([[:space:]]*'AGM_COMPONENTS_VERSION',[[:space:]]*'\([^']*\)'.*/\1/p" "$PLUGIN_FILE" | head -n 1)"

[ -n "$header_version" ] || fail "no 'Version:' line found in the $PLUGIN_FILE header."
[ -n "$define_version" ] || fail "no AGM_COMPONENTS_VERSION define found in $PLUGIN_FILE."
[ "$header_version" = "$define_version" ] ||
	fail "version mismatch: header says $header_version, AGM_COMPONENTS_VERSION says $define_version."

VERSION="$header_version"
echo "Version: $VERSION"

# d. Archive the committed tree.
ZIP="dist/agm-components-${VERSION}.zip"
mkdir -p dist
rm -f "$ZIP"
git archive --format=zip --prefix=agm-components/ -o "$ZIP" HEAD

# e. Report.
echo
echo "Built $ZIP"
echo
unzip -l "$ZIP"
