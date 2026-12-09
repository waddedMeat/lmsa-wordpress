#!/usr/bin/env bash
# Publish a new version of the LMSA theme and LMSA Notices plugin: scripts/release.sh 1.2.0
# Sets the version in both, commits, tags v1.2.0 and pushes. GitHub Actions then checks the code
# on PHP 8.1–8.3 and publishes a release with lmsa-theme.zip and lmsa-notices-plugin.zip attached, which sites
# pick up in Dashboard › Updates.
set -euo pipefail
cd "$(dirname "$0")/.."

version=${1:-}
if ! [[ $version =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
  echo "Usage: scripts/release.sh X.Y.Z   (current: $(sed -nE 's/^Version:[[:space:]]*//p' lmsa/style.css))" >&2
  exit 1
fi
if [ "$(git branch --show-current)" != main ]; then
  echo "Release from the main branch." >&2
  exit 1
fi
if [ -n "$(git status --porcelain)" ]; then
  echo "Commit or stash your changes first." >&2
  exit 1
fi
if git rev-parse -q --verify "refs/tags/v$version" >/dev/null; then
  echo "Tag v$version already exists." >&2
  exit 1
fi

sed -i -E "s/^Version:.*/Version: $version/" lmsa/style.css
sed -i -E "s/^define\( 'LMSA_VERSION', '[^']+' \);/define( 'LMSA_VERSION', '$version' );/" lmsa/functions.php
sed -i -E "s/^ \* Version:.*/ * Version: $version/" lmsa-notices/lmsa-notices.php
scripts/check-versions.sh "$version"

# Nothing to commit when the code already carries this version (e.g. the first release).
if [ -n "$(git status --porcelain)" ]; then
  git commit -qam "Release v$version"
fi
git tag -a "v$version" -m "v$version"
git push origin main "v$version"
echo "Pushed v$version. The release appears at $(gh repo view --json url -q .url 2>/dev/null || echo 'GitHub')/releases once the checks pass."
