#!/usr/bin/env bash
# ==============================================================================
# MIKHMON V3 - Setup 1-Minute Cron Job for FreeRADIUS Auto-Remove Expired Users
# Usage: sudo bash scripts/setup-expire-cron.sh
# ==============================================================================
set -euo pipefail

if [[ "$EUID" -ne 0 ]]; then
  echo "[ERROR] Jalankan sebagai root: sudo bash scripts/setup-expire-cron.sh"
  exit 1
fi

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PHP_BIN="$(command -v php || echo '/usr/bin/php')"
CRON_SCRIPT="${APP_DIR}/scripts/radius-expire-cron.php"
CRON_FILE="/etc/cron.d/mikhmon-radius-expire"

if [[ ! -f "$CRON_SCRIPT" ]]; then
  echo "[ERROR] File tidak ditemukan: ${CRON_SCRIPT}"
  exit 1
fi

chmod +x "$CRON_SCRIPT"

cat > "$CRON_FILE" <<EOF
# MIKHMON V3 - Auto-remove expired FreeRADIUS users every 1 minute
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/sbin:/bin:/usr/sbin:/usr/bin
* * * * * root ${PHP_BIN} ${CRON_SCRIPT} >/dev/null 2>&1
EOF

chmod 644 "$CRON_FILE"
systemctl enable cron >/dev/null 2>&1 || true
systemctl restart cron >/dev/null 2>&1 || systemctl start cron >/dev/null 2>&1 || true

echo "[SUKSES] Cron Auto-Remove user RADIUS expired (tiap 1 menit) aktif di ${CRON_FILE}."
