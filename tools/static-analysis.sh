#!/usr/bin/env bash
# Static analysis (runs inside the web container). Two stages:
#   1. our own fix, strictest level: any finding fails
#   2. the OpenCart modules in scope: any finding that was not reviewed in
#      docs/03-static-testing.md (listed in phpstan-reviewed.neon) fails
# "static-analysis.sh raw" prints every finding, reviewed or not.
set -euo pipefail
cd /vv
run() { /opt/vv/vendor/bin/phpstan analyse --no-progress --memory-limit=1G "$@"; }

if [ "${1:-}" = raw ]; then
  run -c phpstan-sut.neon -a tools/phpstan-bootstrap.php --error-format=raw || true
  exit 0
fi
echo "== Our fix, level max";            run -c phpstan-fix.neon -a tools/phpstan-bootstrap.php
echo "== OpenCart modules in scope, level 6"; run -c phpstan-reviewed.neon -a tools/phpstan-bootstrap.php
