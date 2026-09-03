#!/usr/bin/env bash
# Nightly reset of the public demo — run from /etc/cron.d/demo-reseed.
set -euo pipefail
cd /var/www/invoice

# DB_* here must match deploy/php-fpm-pool.conf.
mysql --host="${DB_HOST:-127.0.0.1}" --user="${DB_USER:?}" --password="${DB_PASS:?}" "${DB_NAME:?}" \
    < database/schema.sql
mysql --host="${DB_HOST:-127.0.0.1}" --user="${DB_USER:?}" --password="${DB_PASS:?}" "${DB_NAME:?}" \
    < database/seed.sql
