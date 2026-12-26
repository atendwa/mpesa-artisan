#!/usr/bin/env bash
set -euo pipefail

if [ "${GITHUB_ACTIONS:-}" != true ]; then
    echo "This publishes a release. It runs only in GitHub Actions." >&2
    exit 1
fi

version=$(grep -m1 -oP '^## \[?\K[0-9]+\.[0-9]+\.[0-9]+' CHANGELOG.md || true)

if [ -z "$version" ] || [ -n "$(git tag --list "v$version" "$version")" ]; then
    echo "::notice::Nothing released: the changelog has no version that is not released yet."
    exit 0
fi

notes=$(mktemp)
awk -v version="$version" '
    /^## / { inside = index($0, "## [" version "]") == 1 || index($0, "## " version " ") == 1; next }
    /^\[[^]]+\]: / { inside = 0 }
    inside
' CHANGELOG.md > "$notes"

gh release create "v$version" --target "$(git rev-parse HEAD)" --title "v$version" --notes-file "$notes"
