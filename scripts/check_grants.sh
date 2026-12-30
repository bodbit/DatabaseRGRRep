#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
if [ -f "${ROOT_DIR}/.env" ]; then
    set -a
    # shellcheck disable=SC1091
    source "${ROOT_DIR}/.env"
    set +a
fi

COMPOSE_FILE="${COMPOSE_FILE:-${ROOT_DIR}/docker-compose.yml}"
SERVICE_NAME="${DB_PRIMARY_SERVICE:-RGRdb}"
DB_NAME="${DB_NAME:-streamingdb}"
APP_USER="${DB_USER:-app_sec}"
APP_PASS="${DB_PASS:-}"
ROOT_PASS="${MYSQL_ROOT_PASSWORD:-}"

docker compose -f "${COMPOSE_FILE}" exec -T \
    -e "MYSQL_PWD=${ROOT_PASS}" \
    "${SERVICE_NAME}" \
    mysql -uroot -e "SHOW GRANTS FOR '${APP_USER}'@'%';"

set +e
ERR_OUT="$(docker compose -f "${COMPOSE_FILE}" exec -T \
    -e "MYSQL_PWD=${APP_PASS}" \
    "${SERVICE_NAME}" \
    mysql -u"${APP_USER}" "${DB_NAME}" -e "DROP TABLE WatchHistory;" 2>&1)"
RC=$?
set -e

echo "${ERR_OUT}"
if [ "${RC}" -ne 0 ] && echo "${ERR_OUT}" | grep -q "1142"; then
    echo "OK: DROP TABLE відхилено з помилкою 1142"
    exit 0
fi

echo "FAIL: очікувалася помилка 1142" >&2
exit 1