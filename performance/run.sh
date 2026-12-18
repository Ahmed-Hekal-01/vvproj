#!/usr/bin/env bash
# Three load levels, three runs each. Fresh test data and a warm-up before every run,
# so the runs can be compared. Takes about 12 minutes.
set -euo pipefail
cd "$(dirname "$0")/.."
command -v jmeter >/dev/null || { echo "Install Apache JMeter 5.6 first" >&2; exit 1; }
results=performance/results
rm -rf "$results" && mkdir -p "$results"
load() { jmeter -n -t performance/shop.jmx -j /tmp/jmeter.log -Jjmeter.save.saveservice.output_format=csv "$@"; }
for run in 1 2 3; do
  for users in 1 10 30; do
    ./vv reset
    load -Jusers=5 -Jramp=1 -Jduration=10 -l "$(mktemp -u)" >/dev/null   # warm-up, not measured
    echo "run $run, $users users"
    load -Jusers=$users -Jramp=5 -Jduration=60 -l "$results/users-$users-run-$run.csv" | grep 'summary =' | tail -1
  done
done
./vv reset
python3 performance/summarize.py
