#!/bin/bash
# Static checks and standalone tests that do not need a Moodle installation.
# Usage: scripts/check.sh [--lint-only]
set -euo pipefail
cd "$(dirname "$0")/.."

echo "== PHP lint ($(php -r 'echo PHP_VERSION;'))"
find local mod tests -name '*.php' -print0 | xargs -0 -n1 php -l > /dev/null
echo "OK"

if [ "${1:-}" = "--lint-only" ]; then
    exit 0
fi

echo "== XMLDB schemas"
xmllint --noout local/githubauth/db/install.xml mod/githubsubmission/db/install.xml
echo "OK"

echo "== Version synchronisation"
lv=$(sed -n 's/^\$plugin->version = \([0-9]*\);.*/\1/p' local/githubauth/version.php)
mv=$(sed -n 's/^\$plugin->version = \([0-9]*\);.*/\1/p' mod/githubsubmission/version.php)
dep=$(sed -n "s/.*'local_githubauth' => \([0-9]*\).*/\1/p" mod/githubsubmission/version.php)
if [ "$lv" != "$mv" ] || [ "$lv" != "$dep" ]; then
    echo "Version mismatch: local=$lv mod=$mv dependency=$dep" >&2
    exit 1
fi
for f in local/githubauth/db/upgrade.php mod/githubsubmission/db/upgrade.php; do
    for sp in $(grep -oE 'savepoint\(true, [0-9]+' "$f" | grep -oE '[0-9]+$'); do
        if [ "$sp" -gt "$lv" ]; then
            echo "$f: savepoint $sp is higher than the plugin version $lv" >&2
            exit 1
        fi
    done
done
echo "OK ($lv)"

echo "== Language strings"
python3 scripts/check_strings.py . > /dev/null
echo "OK"

echo "== JavaScript"
node --check mod/githubsubmission/amd/src/gitgraph.js
if ! cmp -s mod/githubsubmission/amd/src/gitgraph.js mod/githubsubmission/amd/build/gitgraph.min.js; then
    echo "amd/build/gitgraph.min.js is out of date: copy amd/src/gitgraph.js over it" >&2
    exit 1
fi
node tests/js/gitgraph_test.js

echo "== Standalone PHP tests"
php tests/standalone/run.php
