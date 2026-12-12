#!/usr/bin/env bash
# Keeps backend/database and backend/tests identical to the real ../database and ../tests (edit the ROOT folders only).
#   scripts/sync-mirrors.sh          copy root -> backend
#   scripts/sync-mirrors.sh --check  fail if they differ (used by CI)
set -euo pipefail
cd "$(dirname "$0")/.."
rc=0
for d in database tests; do
  if [ "${1:-}" = "--check" ]; then
    diff -r "$d" "backend/$d" >/dev/null || { echo "backend/$d differs from $d: run scripts/sync-mirrors.sh" >&2; rc=1; }
  else
    rm -rf "backend/$d" && cp -r "$d" "backend/$d" && echo "synced $d -> backend/$d"
  fi
done
exit $rc
