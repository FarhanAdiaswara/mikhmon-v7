#!/usr/bin/env bash
# ==============================================================================
# MIKHMON V3 - Setup Timezone (WIB) & 1-Minute Cron Job for FreeRADIUS Auto-Remove
# Usage: sudo bash scripts/setup-expire-cron.sh [--tz=Asia/Jakarta]
# ==============================================================================
set -euo pipefail

if [[ "$EUID" -ne 0 ]]; then
  echo "[ERROR] Jalankan sebagai root: sudo bash scripts/setup-expire-cron.sh"
  exit 1
fi

TZ_NAME="Asia/Jakarta"
for arg in "$@"; do
  case "$arg" in
    --tz=*) TZ_NAME="${arg#*=}" ;;
  esac
done

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PHP_BIN="$(command -v php || echo '/usr/bin/php')"
CRON_SCRIPT="${APP_DIR}/scripts/radius-expire-cron.php"
CRON_FILE="/etc/cron.d/mikhmon-radius-expire"

if [[ ! -f "$CRON_SCRIPT" ]]; then
  echo "[ERROR] File tidak ditemukan: ${CRON_SCRIPT}"
  exit 1
fi

# Sinkronkan timezone OS, MariaDB, FreeRADIUS, dan PHP agar waktu login & expired akurat
if command -v timedatectl >/dev/null 2>&1; then
  CURRENT_TZ="$(timedatectl show -p Timezone --value 2>/dev/null || echo '')"
  if [[ "$CURRENT_TZ" != "$TZ_NAME" ]]; then
    echo "[INFO] Mengatur timezone Ubuntu dari '${CURRENT_TZ:-UTC}' ke '${TZ_NAME}'..."
    timedatectl set-timezone "$TZ_NAME" || true
    # Restart MariaDB & FreeRADIUS agar langsung memakai timezone sistem terbaru
    if systemctl is-active --quiet mariadb 2>/dev/null; then
      systemctl restart mariadb || true
    fi
    if systemctl is-active --quiet freeradius 2>/dev/null; then
      systemctl restart freeradius || true
    fi
  fi
fi

# Pastikan PHP CLI & FPM juga memakai timezone yang sama
for php_ini_dir in /etc/php/*/cli/conf.d /etc/php/*/fpm/conf.d; do
  if [[ -d "$php_ini_dir" ]]; then
    echo "date.timezone = ${TZ_NAME}" > "${php_ini_dir}/99-mikhmon-tz.ini"
  fi
done
for fpm_svc in $(systemctl list-units --type=service --state=running --no-legend 'php*-fpm.service' 2>/dev/null | awk '{print $1}'); do
  systemctl reload "$fpm_svc" >/dev/null 2>&1 || true
done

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

echo "[SUKSES] Timezone (${TZ_NAME}) & Cron Auto-Remove user RADIUS expired (tiap 1 menit) aktif!"
echo "  Waktu server saat ini: $(date '+%Y-%m-%d %H:%M:%S %Z')"
