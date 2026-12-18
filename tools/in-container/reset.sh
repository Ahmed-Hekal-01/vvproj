#!/usr/bin/env bash
# Restores the controlled test data (runs inside the web container).
set -euo pipefail
mariadb -h "$DB_HOST" -u"$DB_USER" -p"$DB_PASS" --skip-ssl "$DB_NAME" < /vv/docker/seed/seed.sql
find /var/www/storage/cache -type f ! -name index.html ! -path '*/template/*' -delete
echo "test data reset"
