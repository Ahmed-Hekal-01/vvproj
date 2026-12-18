#!/usr/bin/env bash
# guard.sh on|off: enables or disables the order-transition fix (DEF-01).
#   off = OpenCart exactly as shipped; on = OpenCart plus the fix.
set -euo pipefail
case "${1:-}" in
  on)  status=1 ;;
  off) status=0 ;;
  *)   echo "usage: guard.sh on|off" >&2; exit 2 ;;
esac
mariadb -h "$DB_HOST" -u"$DB_USER" -p"$DB_PASS" --skip-ssl "$DB_NAME" \
  -e "UPDATE oc_event SET status = $status WHERE code LIKE 'ejust_order_guard%'"
echo "order guard: $1"
