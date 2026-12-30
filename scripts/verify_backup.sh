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
BACKUP_DIR="${BACKUP_DIR:-${ROOT_DIR}/backups}"
ROOT_PASS="${MYSQL_ROOT_PASSWORD:-}"

if [ -z "${ROOT_PASS}" ]; then
    echo "ERROR: MYSQL_ROOT_PASSWORD is not set (check .env or environment)." >&2
    exit 1
fi

ARCHIVE="${1:-}"
if [ -z "${ARCHIVE}" ]; then
    ARCHIVE="$(ls -1t "${BACKUP_DIR}/${DB_NAME}_"*.sql.gz 2>/dev/null | head -n 1 || true)"
fi

if [ -z "${ARCHIVE}" ] || [ ! -f "${ARCHIVE}" ]; then
    echo "ERROR: Backup archive not found." >&2
    exit 1
fi

TMP_DB="${DB_NAME}_verify_$$"
TABLES=(User SubscriptionPlan Content Subscription WatchHistory)

cleanup() {
    docker compose -f "${COMPOSE_FILE}" exec -T \
        -e "MYSQL_PWD=${ROOT_PASS}" \
        "${SERVICE_NAME}" \
        mysql -uroot -e "DROP DATABASE IF EXISTS \`${TMP_DB}\`;" >/dev/null 2>&1 || true
}
trap cleanup EXIT

echo "Перевірка архіву: ${ARCHIVE}"
gzip -t "${ARCHIVE}"

docker compose -f "${COMPOSE_FILE}" exec -T \
    -e "MYSQL_PWD=${ROOT_PASS}" \
    "${SERVICE_NAME}" \
    mysql -uroot -e "CREATE DATABASE \`${TMP_DB}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

gunzip -c "${ARCHIVE}" \
    | sed -E "s/(CREATE DATABASE[^;]*\`?)${DB_NAME}(\`?)/\1${TMP_DB}\2/g; s/(USE \`?)${DB_NAME}(\`?;)/\1${TMP_DB}\2/g" \
    | docker compose -f "${COMPOSE_FILE}" exec -T \
        -e "MYSQL_PWD=${ROOT_PASS}" \
        "${SERVICE_NAME}" \
        mysql -uroot "${TMP_DB}"

printf "%-20s %10s %10s %s\n" "TABLE" "ORIGINAL" "RESTORED" "RESULT"
for tbl in "${TABLES[@]}"; do
    orig="$(docker compose -f "${COMPOSE_FILE}" exec -T \
        -e "MYSQL_PWD=${ROOT_PASS}" \
        "${SERVICE_NAME}" \
        mysql -uroot -N -B "${DB_NAME}" -e "SELECT COUNT(*) FROM \`${tbl}\`;")"

    rest="$(docker compose -f "${COMPOSE_FILE}" exec -T \
        -e "MYSQL_PWD=${ROOT_PASS}" \
        "${SERVICE_NAME}" \
        mysql -uroot -N -B "${TMP_DB}" -e "SELECT COUNT(*) FROM \`${tbl}\`;")"

    if [ "${orig}" = "${rest}" ]; then
        status="OK"
    else
        status="MISMATCH"
        printf "%-20s %10s %10s %s\n" "${tbl}" "${orig}" "${rest}" "${status}"
        exit 1
    fi
    printf "%-20s %10s %10s %s\n" "${tbl}" "${orig}" "${rest}" "${status}"
done

echo "Копія придатна до відновлення."