#!/usr/bin/env bash
# White-box coverage of the two selected functions (runs inside the web container).
#   initial = black-box tests only; final = after the white-box tests were added
set -euo pipefail
cd /vv
mkdir -p evidence/coverage
measure() { # label, phpunit arguments...
  local label=$1; shift
  php -d zend_extension=xdebug -d xdebug.mode=coverage /opt/vv/vendor/bin/phpunit \
    --testsuite component --path-coverage "$@" --coverage-php "/tmp/$label.cov" >/dev/null
  php tools/function-coverage.php "$label" "/tmp/$label.cov" | tee "evidence/coverage/$label.txt"
}
measure initial --group blackbox
measure final
