#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${1:-http://localhost:8080}"
PASS_COUNT=0
FAIL_COUNT=0

check() {
    local name="$1"
    shift
    if "$@"; then
        echo "[OK]   ${name}"
        PASS_COUNT=$((PASS_COUNT + 1))
    else
        echo "[FAIL] ${name}"
        FAIL_COUNT=$((FAIL_COUNT + 1))
    fi
}

HEADERS="$(curl -sI "${BASE_URL}/index.php")"
check "X-Content-Type-Options" grep -qi "X-Content-Type-Options: nosniff" <<< "${HEADERS}"
check "X-Frame-Options"        grep -qi "X-Frame-Options: DENY" <<< "${HEADERS}"
check "Content-Security-Policy"  grep -qi "Content-Security-Policy:" <<< "${HEADERS}"

CODE_CSRF="$(curl -s -o /dev/null -w "%{http_code}" -X POST "${BASE_URL}/logout.php")"
check "CSRF blocked with 403 (got ${CODE_CSRF})" test "${CODE_CSRF}" -eq 403

CODE_USER="$(curl -s -o /dev/null -w "%{http_code}" "${BASE_URL}/User/index.php")"
check "Guest blocked on /User/index.php (got ${CODE_USER})" test "${CODE_USER}" -eq 401 -o "${CODE_USER}" -eq 403 -o "${CODE_USER}" -eq 302

BODY_XSS="$(curl -sG --data-urlencode "q=<script>alert(1)</script>" "${BASE_URL}/Content/index.php")"
check "Reflected XSS escaped in /Content/index.php" bash -c '! grep -q "<script>alert(1)</script>" <<<"$1"' _ "${BODY_XSS}"

echo "Summary: OK=${PASS_COUNT}, FAIL=${FAIL_COUNT}"
test "${FAIL_COUNT}" -eq 0