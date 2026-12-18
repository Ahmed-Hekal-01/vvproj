#!/usr/bin/env bash
# Reproduces every reported defect on OpenCart exactly as shipped (order guard off),
# then runs DEF-01 again with the fix: that is the confirmation test.
set -euo pipefail
mkdir -p evidence/defects
run() { docker compose --progress quiet --profile runner run --rm -T -u "$(id -u):$(id -g)" runner python tools/reproduce_defects.py "$@"; }
trap './vv guard on >/dev/null' EXIT
./vv guard off
run all | tee evidence/defects/reproduction-as-shipped.txt
./vv guard on
run DEF-01 | tee evidence/defects/confirmation-DEF-01.txt
