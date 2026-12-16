#!/usr/bin/env bash
# Publish a new version of the LMSA theme and the LMSA Notices and LMSA Events plugins: scripts/release.sh 1.2.0 [notes.md]
# Release notes are required: write them in release-notes/v1.2.0.md, or pass a Markdown file that is
# copied there. Sets the version in all three, commits (with the notes), tags v1.2.0 and pushes. GitHub
# Actions then checks the code on PHP 8.1–8.4 and publishes a release with the notes and with
# lmsa-theme.zip, lmsa-notices-plugin.zip and lmsa-events-plugin.zip attached, which sites pick up in Dashboard › Updates
# (the notes show under "View details").
set -euo pipefail
cd "$(dirname "$0")/.."

version=${1:-}
if ! [[ $version =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
  echo "Usage: scripts/release.sh X.Y.Z [notes.md]   (current: $(sed -nE 's/^Version:[[:space:]]*//p' lmsa/style.css))" >&2
  exit 1
fi
notes=release-notes/v$version.md
source_notes=${2:-$notes}
if ! [ -f "$source_notes" ] || ! grep -q '[^[:space:]]' "$source_notes"; then
  echo "Release notes are missing or empty: $source_notes" >&2
  echo "Write them in $notes (Markdown; shown on GitHub and in WordPress under \"View details\"), or pass a file." >&2
  exit 1
fi
if [ "$(git branch --show-current)" != main ]; then
  echo "Release from the main branch." >&2
  exit 1
fi
# Anything uncommitted except the new notes file.
if [ -n "$(git status --porcelain -- . ":(exclude)$notes")" ]; then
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
sed -i -E "s/^ \* Version:.*/ * Version: $version/" lmsa-events/lmsa-events.php
scripts/check-versions.sh "$version"
if [ "$source_notes" != "$notes" ]; then
  mkdir -p release-notes
  cp "$source_notes" "$notes"
fi

git add lmsa/style.css lmsa/functions.php lmsa-notices/lmsa-notices.php lmsa-events/lmsa-events.php "$notes"
# Nothing to commit when the code and notes are already committed at this version.
if ! git diff --cached --quiet; then
  git commit -qm "Release v$version"
fi
git tag -a "v$version" -m "v$version"
git push origin main "v$version"
echo "Pushed v$version. The release appears at $(gh repo view --json url -q .url 2>/dev/null || echo 'GitHub')/releases once the checks pass."
