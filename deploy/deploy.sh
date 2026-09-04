#!/usr/bin/env bash
# Invoice system — server-side deploy step (plain PHP, no framework).
#
# Runs ON the server as `ubuntu`, after `git push server HEAD:demo-deploy`
# from the workstation has checked the branch out in /var/www/invoice
# (the repo has receive.denyCurrentBranch=updateInstead). Driven by deploy.sh
# in the mkado-dev workspace:
#     ./deploy.sh invoice
# Configuration lives in the PHP-FPM pool (deploy/php-fpm-pool.conf), not in a
# .env. Installing that pool file or the nginx vhost is a one-off
# infrastructure step, deliberately not part of a routine deploy.
set -euo pipefail
cd /var/www/invoice
composer install --optimize-autoloader --no-interaction --no-progress --quiet
sudo systemctl reload php8.3-fpm
echo "invoice: live at $(git rev-parse --short HEAD) — $(git log -1 --format=%s | cut -c1-70)"
