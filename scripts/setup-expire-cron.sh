#!/usr/bin/env bash
# ==============================================================================
# MIKHMON V3 - Setup Timezone (OS + MariaDB + FreeRADIUS + PHP) & 1-Minute Cron
# Usage:
#   sudo bash scripts/setup-expire-cron.sh                  # Default: Asia/Jakarta (WIB +07:00)
#   sudo bash scripts/setup-expire-cron.sh --tz=Asia/Makassar  # WITA (+08:00)
#   sudo bash scripts/setup-expire-cron.sh --tz=Asia/Jayapura  # WIT  (+09:00)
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

export DEBIAN_FRONTEND=noninteractive

# 1. Pastikan paket tzdata & file zona waktu tersedia
if [[ ! -f "/usr/share/zoneinfo/${TZ_NAME}" ]]; then
  echo "[INFO] Menginstall tzdata..."
  apt-get update -y >/dev/null 2>&1 || true
  apt-get install -y tzdata >/dev/null 2>&1 || true
fi

if [[ ! -f "/usr/share/zoneinfo/${TZ_NAME}" ]]; then
  echo "[ERROR] Timezone tidak valid: ${TZ_NAME}"
  exit 1
fi

# 2. Set timezone OS secara menyeluruh (berfungsi di VPS, bare-metal, LXC, maupun container)
echo "[1/4] Mengatur timezone Ubuntu ke ${TZ_NAME}..."
ln -snf "/usr/share/zoneinfo/${TZ_NAME}" /etc/localtime
echo "${TZ_NAME}" > /etc/timezone
if command -v timedatectl >/dev/null 2>&1; then
  timedatectl set-timezone "$TZ_NAME" 2>/dev/null || true
fi

TZ_OFFSET="$(TZ="$TZ_NAME" date +%:z)"
echo "   -> Offset terdeteksi: ${TZ_OFFSET} ($(date '+%Y-%m-%d %H:%M:%S %Z'))"

# 3. Set timezone MariaDB / MySQL secara eksplisit agar NOW() & FROM_UNIXTIME() pasti WIB/WITA/WIT
echo "[2/4] Mengatur default-time-zone MariaDB ke '${TZ_OFFSET}'..."
if [[ -d /etc/mysql/mariadb.conf.d ]]; then
  cat > /etc/mysql/mariadb.conf.d/99-mikhmon-tz.cnf <<EOF
[mysqld]
default-time-zone = '${TZ_OFFSET}'
EOF
fi
if [[ -d /etc/mysql/mysql.conf.d ]]; then
  cat > /etc/mysql/mysql.conf.d/99-mikhmon-tz.cnf <<EOF
[mysqld]
default-time-zone = '${TZ_OFFSET}'
EOF
fi

if systemctl is-active --quiet mariadb 2>/dev/null || systemctl list-unit-files 2>/dev/null | grep -q '^mariadb.service'; then
  systemctl restart mariadb || true
elif systemctl is-active --quiet mysql 2>/dev/null; then
  systemctl restart mysql || true
fi

# Restart FreeRADIUS agar langsung memakai /etc/localtime & koneksi MariaDB baru
if systemctl is-active --quiet freeradius 2>/dev/null || systemctl list-unit-files 2>/dev/null | grep -q '^freeradius.service'; then
  systemctl restart freeradius || true
fi

# 4. Set timezone PHP CLI & PHP-FPM
echo "[3/4] Mengatur date.timezone PHP ke ${TZ_NAME}..."
for php_ini_dir in /etc/php/*/cli/conf.d /etc/php/*/fpm/conf.d; do
  if [[ -d "$php_ini_dir" ]]; then
    echo "date.timezone = ${TZ_NAME}" > "${php_ini_dir}/99-mikhmon-tz.ini"
  fi
done
for fpm_svc in $(systemctl list-units --type=service --state=running --no-legend 'php*-fpm.service' 2>/dev/null | awk '{print $1}'); do
  systemctl reload "$fpm_svc" >/dev/null 2>&1 || systemctl restart "$fpm_svc" >/dev/null 2>&1 || true
done

# 5. Pasang cron 1 menit
echo "[4/4] Memasang cron Auto-Remove (setiap 1 menit)..."
chmod +x "$CRON_SCRIPT"

cat > "$CRON_FILE" <<EOF
# MIKHMON V3 - Auto-remove expired FreeRADIUS users every 1 minute
SHELL=/bin/bash
TZ=${TZ_NAME}
PATH=/usr/local/sbin:/usr/local/bin:/sbin:/bin:/usr/sbin:/usr/bin
* * * * * root ${PHP_BIN} ${CRON_SCRIPT} >/dev/null 2>&1
EOF

chmod 644 "$CRON_FILE"
systemctl enable cron >/dev/null 2>&1 || true
systemctl restart cron >/dev/null 2>&1 || systemctl start cron >/dev/null 2>&1 || true

DB_NOW="$(mysql -u root -N -B -e "SELECT CONCAT(NOW(), ' (TZ: ', @@global.time_zone, ')');" 2>/dev/null || echo 'N/A')"
PHP_NOW="$("$PHP_BIN" -r "echo date('Y-m-d H:i:s T (P)');" 2>/dev/null || echo 'N/A')"

echo "=================================================================="
echo "[SUKSES] Timezone & Cron Auto-Remove (1 menit) berhasil disinkronkan!"
echo "  Waktu OS Ubuntu : $(date '+%Y-%m-%d %H:%M:%S %Z (%:z)')"
echo "  Waktu MariaDB   : ${DB_NOW}"
echo "  Waktu PHP       : ${PHP_NOW}"
echo "=================================================================="
