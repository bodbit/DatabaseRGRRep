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
BACKUP_USER="${BACKUP_USER:-backup_user}"
BACKUP_PASS="${BACKUP_PASS:-}"
BACKUP_DIR="${BACKUP_DIR:-${ROOT_DIR}/backups}"
RETENTION_DAYS="${BACKUP_RETENTION_DAYS:-7}"

mkdir -p "${BACKUP_DIR}"
TS="$(date +%Y-%m-%d_%H%M%S)"
OUT_FILE="${BACKUP_DIR}/${DB_NAME}_${TS}.sql.gz"

if [ -z "${BACKUP_PASS}" ]; then
    echo "ERROR: BACKUP_PASS is not set (check .env or environment)." >&2
    exit 1
fi

docker compose -f "${COMPOSE_FILE}" exec -T \
    -e "MYSQL_PWD=${BACKUP_PASS}" \
    "${SERVICE_NAME}" \
    mysqldump -u"${BACKUP_USER}" \
        --single-transaction \
        --routines \
        --triggers \
        --events \
        --databases "${DB_NAME}" \
    | gzip -9 > "${OUT_FILE}"

gzip -t "${OUT_FILE}"

find "${BACKUP_DIR}" -maxdepth 1 -type f -name "${DB_NAME}_*.sql.gz" -mtime "+${RETENTION_DAYS}" -delete

SIZE="$(du -h "${OUT_FILE}" | cut -f1)"
echo "OK ${OUT_FILE} ${SIZE}"