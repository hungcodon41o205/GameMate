#!/usr/bin/env bash
set -euo pipefail
umask 022
cd "$(dirname "$0")/.."
if [[ -e site/elgg-config/settings.php ]]; then
  echo "Elgg is already configured. Initial setup stopped." >&2
  exit 1
fi
php -r 'if (PHP_VERSION_ID < 80400) exit(1); foreach (["gd","pdo_mysql","mbstring","intl","xml","fileinfo"] as $ext) if (!extension_loaded($ext)) throw new RuntimeException($ext);'
mkdir -p -m 700 elgg-data site/elgg-config
(cd site && composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader)
umask 077
read -rp "HTTPS hostname: " GM_HOST
read -rp "MariaDB host: " GM_DB_HOST
read -rp "Database name: " GM_DB_NAME
read -rp "Database user: " GM_DB_USER
read -rsp "Database password: " GM_DB_PASSWORD
echo
read -rp "Administrator email: " GM_ADMIN_EMAIL
read -rsp "New GameMate admin password (16+ characters): " GM_ADMIN_PASSWORD
echo
[[ "${#GM_ADMIN_PASSWORD}" -ge 16 ]] || exit 1
export GM_HOST GM_DB_HOST GM_DB_NAME GM_DB_USER GM_DB_PASSWORD GM_ADMIN_EMAIL GM_ADMIN_PASSWORD
php site/vendor/bin/elgg-cli install --config=deploy/install-host.php
unset GM_DB_PASSWORD GM_ADMIN_PASSWORD
php migrate-teams.php
php deploy/configure.php
php site/vendor/bin/elgg-cli cache:clear
php site/vendor/bin/elgg-cli cache:invalidate
