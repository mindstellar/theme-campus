#!/usr/bin/env bash
# Runs every check. Usage: ./tests/run.sh
set -e
cd "$(dirname "$0")/.."
for t in tests/*.php; do
    php "$t"
done
for t in tests/*.test.mjs; do
    [ -e "$t" ] || continue
    node "$t"
done
