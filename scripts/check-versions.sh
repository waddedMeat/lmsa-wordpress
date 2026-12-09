#!/usr/bin/env bash
# Check that the theme and plugin carry the same version (and match the given one, if any),
# and that both copies of the GitHub updater are identical: scripts/check-versions.sh [version]
set -euo pipefail
cd "$(dirname "$0")/.."

theme_css=lmsa/style.css
theme_php=lmsa/functions.php
plugin=lmsa-notices/lmsa-notices.php

v_css=$(sed -nE 's/^Version:[[:space:]]*([^[:space:]]+).*/\1/p' "$theme_css")
v_const=$(sed -nE "s/^define\( 'LMSA_VERSION', '([^']+)' \);/\1/p" "$theme_php")
v_plugin=$(sed -nE 's/^ \* Version:[[:space:]]*([^[:space:]]+).*/\1/p' "$plugin")
want=${1:-$v_css}

echo "theme style.css: $v_css | LMSA_VERSION: $v_const | plugin: $v_plugin | expected: $want"
status=0
for v in "$v_css" "$v_const" "$v_plugin"; do
  [ "$v" = "$want" ] || status=1
done
[ $status = 0 ] || echo "Versions don't match." >&2

if ! cmp -s lmsa/inc/class-lmsa-github-updater.php lmsa-notices/class-lmsa-github-updater.php; then
  echo "The two copies of class-lmsa-github-updater.php differ. Copy one over the other." >&2
  status=1
fi
exit $status
