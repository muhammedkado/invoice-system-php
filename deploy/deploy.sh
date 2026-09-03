#!/usr/bin/env bash
# Deploy/update this app at /var/www/invoice on the VPS. Run as the `deploy` user.
set -euo pipefail
cd /var/www/invoice

git pull origin master
composer install --no-dev --optimize-autoloader --no-interaction

sudo systemctl reload php8.3-fpm
echo "Invoice app deployed."
