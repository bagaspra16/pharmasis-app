#!/usr/bin/env bash
# cPanel hook is a verification gate only, not a production deployment workflow.
# The operator must execute the reviewed runbook before switching traffic.
set -euo pipefail
cd -- "$(dirname -- "$0")"
printf '%s\n' 'Checking release after code update; no secrets or data will be rewritten.'
php artisan pharmasis:release-check --phase=post
printf '%s\n' 'Use docs/DOMAINESIA_PRODUCTION_RUNBOOK.md before opening traffic.'
