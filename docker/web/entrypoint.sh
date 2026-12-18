#!/usr/bin/env bash
# Installs a fresh OpenCart into an empty database on every container start,
# loads the controlled test data, then starts Apache.
set -euo pipefail
html=/var/www/html

until mariadb -h "$DB_HOST" -u"$DB_USER" -p"$DB_PASS" --skip-ssl -e 'SELECT 1' "$DB_NAME" >/dev/null 2>&1; do
  echo "waiting for database"; sleep 1
done

cp -rn /opt/opencart/upload/install "$html/" 2>/dev/null || true
cp "$html/config-dist.php" "$html/config.php"
cp "$html/config-dist.php" "$html/admin/config.php"
# The installer expects the storage folder in its default place.
ln -sfn /var/www/storage "$html/system/storage"
php "$html/install/cli_install.php" install \
  --username admin --password admin123 --email admin@example.com \
  --http_server http://localhost:8411/ \
  --db_driver mysqli --db_hostname "$DB_HOST" --db_username "$DB_USER" \
  --db_password "$DB_PASS" --db_database "$DB_NAME" --db_port 3306 --db_prefix oc_ | tee /tmp/install.log
grep -q 'SUCCESS' /tmp/install.log

# Post-install hardening that OpenCart itself asks for.
rm -rf "$html/install" "$html/system/storage"
sed -i "s#DIR_SYSTEM . 'storage/'#'/var/www/storage/'#" "$html/config.php" "$html/admin/config.php"

ln -sfn /vv/extension/ejust "$html/extension/ejust"
chown -R www-data:www-data /var/www/storage "$html/image"
bash /vv/tools/in-container/reset.sh
mariadb -h "$DB_HOST" -u"$DB_USER" -p"$DB_PASS" --skip-ssl "$DB_NAME" < /vv/docker/seed/order-guard.sql
bash /vv/tools/in-container/guard.sh "${ORDER_GUARD:-on}"
touch /tmp/ready
exec docker-php-entrypoint "$@"
