#!/usr/bin/env bash
# Safe manual release gate. Never pull code, rewrite secrets or migrate automatically.
set -euo pipefail
cd -- "$(dirname -- "$0")"
printf '%s\n' 'Pharmasis production release gate (read-only).' \
  'Follow docs/DOMAINESIA_PRODUCTION_RUNBOOK.md for the reviewed deployment steps.'
php artisan pharmasis:release-check --phase="${1:-pre}"
printf '%s\n' 'Preflight passed. This command has NOT deployed or activated payments.'
