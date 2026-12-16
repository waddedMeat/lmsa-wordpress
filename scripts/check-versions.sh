#!/usr/bin/env bash
# Check that the theme and both plugins carry the same version (and match the given one, if any),
# and that the copies of the GitHub updater are identical: scripts/check-versions.sh [version]
set -euo pipefail
cd "$(dirname "$0")/.."

theme_css=lmsa/style.css
theme_php=lmsa/functions.php
plugin=lmsa-notices/lmsa-notices.php
events=lmsa-events/lmsa-events.php

v_css=$(sed -nE 's/^Version:[[:space:]]*([^[:space:]]+).*/\1/p' "$theme_css")
v_const=$(sed -nE "s/^define\( 'LMSA_VERSION', '([^']+)' \);/\1/p" "$theme_php")
v_plugin=$(sed -nE 's/^ \* Version:[[:space:]]*([^[:space:]]+).*/\1/p' "$plugin")
v_events=$(sed -nE 's/^ \* Version:[[:space:]]*([^[:space:]]+).*/\1/p' "$events")
want=${1:-$v_css}

echo "theme style.css: $v_css | LMSA_VERSION: $v_const | notices plugin: $v_plugin | events plugin: $v_events | expected: $want"
status=0
for v in "$v_css" "$v_const" "$v_plugin" "$v_events"; do
  [ "$v" = "$want" ] || status=1
done
[ $status = 0 ] || echo "Versions don't match." >&2

for copy in lmsa-notices/class-lmsa-github-updater.php lmsa-events/class-lmsa-github-updater.php; do
  if ! cmp -s lmsa/inc/class-lmsa-github-updater.php "$copy"; then
    echo "$copy differs from lmsa/inc/class-lmsa-github-updater.php. The copies must be identical." >&2
    status=1
  fi
done
exit $status
