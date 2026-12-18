#!/usr/bin/env bash
#
# Publish a release of AGM Components from the committed HEAD of main.
#
#   bin/release.sh        asks before pushing
#   bin/release.sh -y     no question
#
# Before running: bump the version (plugin header and AGM_COMPONENTS_VERSION), add a
# "## <version>" section at the top of CHANGELOG.md, and commit on main.
#
# It then: builds the zip (bin/build.sh), tags v<version>, pushes main and the tag, creates the
# GitHub release with the CHANGELOG section as notes and the zip attached, and copies the zip
# to ~/Downloads.

set -euo pipefail

cd "$(dirname "$0")/.."

REPO="CondemnedNet/agm-components"
PLUGIN_FILE="agm-components.php"

fail() {
	echo "Error: $*" >&2
	exit 1
}

YES=0
[ "${1:-}" = "-y" ] && YES=1

command -v gh >/dev/null 2>&1 || fail "gh is not installed."

[ "$(git branch --show-current)" = "main" ] || fail "not on main."
[ -z "$(git status --porcelain)" ] || fail "uncommitted changes. Commit them first."

VERSION="$(sed -n 's/^[[:space:]]*\*[[:space:]]*Version:[[:space:]]*\([^[:space:]]*\).*/\1/p' "$PLUGIN_FILE" | head -n 1)"
[ -n "$VERSION" ] || fail "no Version: line in $PLUGIN_FILE."
TAG="v$VERSION"

# Release notes: the CHANGELOG section of this version, without its heading.
NOTES="$(awk -v v="## $VERSION" '$0 == v { on = 1; next } on && /^## / { exit } on { print }' CHANGELOG.md)"
[ -n "$(printf '%s' "$NOTES" | tr -d '[:space:]')" ] || fail "CHANGELOG.md has no '## $VERSION' section."

git rev-parse -q --verify "refs/tags/$TAG" >/dev/null && fail "tag $TAG already exists locally."
git ls-remote --exit-code --tags origin "$TAG" >/dev/null 2>&1 && fail "tag $TAG already exists on origin."

echo "Release $TAG from $(git log --oneline -1)"
echo
printf '%s\n' "$NOTES"
echo

if [ "$YES" -ne 1 ]; then
	read -r -p "Build, tag, push and publish $TAG? [y/N] " answer
	[ "$answer" = "y" ] || [ "$answer" = "Y" ] || fail "cancelled."
fi

bin/build.sh >/dev/null
ZIP="dist/agm-components-${VERSION}.zip"
[ -f "$ZIP" ] || fail "build did not produce $ZIP."

git tag -a "$TAG" -m "AGM Components $VERSION"
git push -q origin main "$TAG"

NOTES_FILE="$(mktemp)"
trap 'rm -f "$NOTES_FILE"' EXIT
{
	printf '%s\n' "$NOTES"
	printf '\n### Install\n\nDownload `agm-components-%s.zip` below, then in wp-admin go to Plugins > Add New > Upload Plugin and choose "Replace current with uploaded". Requires Pods.\n' "$VERSION"
} > "$NOTES_FILE"

gh release create "$TAG" "$ZIP" -R "$REPO" --title "AGM Components $VERSION" --notes-file "$NOTES_FILE"

cp "$ZIP" "$HOME/Downloads/"
echo "Copied $ZIP to ~/Downloads"
