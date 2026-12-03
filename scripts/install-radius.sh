#!/usr/bin/env bash
# ==============================================================================
# MIKHMON V3 â€” Automated FreeRADIUS + MariaDB Installer for Ubuntu Server
# Tested for: Ubuntu 20.04 LTS, 22.04 LTS, 24.04 LTS
# Usage:
#   sudo bash scripts/install-radius.sh \
#     --db-name=radius --db-user=radius --db-pass=YourStrongPass \
#     --secret=mikhmon123 --allow-remote-db=0
# ==============================================================================
set -euo pipefail

DB_NAME="radius"
DB_USER="radius"
DB_PASS="mikhmon_radius_2026"
RADIUS_SECRET="mikhmon123"
ALLOW_REMOTE_DB="0"
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

for arg in "$@"; do
  case "$arg" in
    --db-name=*) DB_NAME="${arg#*=}" ;;
    --db-user=*) DB_USER="${arg#*=}" ;;
    --db-pass=*) DB_PASS="${arg#*=}" ;;
    --secret=*) RADIUS_SECRET="${arg#*=}" ;;
    --allow-remote-db=*) ALLOW_REMOTE_DB="${arg#*=}" ;;
  esac
done

# Sanitize identifiers (alphanumeric + underscore only)
if [[ ! "$DB_NAME" =~ ^[a-zA-Z0-9_]+$ ]] || [[ ! "$DB_USER" =~ ^[a-zA-Z0-9_]+$ ]]; then
  echo "[ERROR] DB_NAME dan DB_USER hanya boleh huruf, angka, dan underscore."
  exit 1
fi

if [[ "$EUID" -ne 0 ]]; then
  echo "[ERROR] Jalankan script ini sebagai root / sudo."
  exit 1
fi

export DEBIAN_FRONTEND=noninteractive

echo "[1/7] Memperbarui indeks paket Ubuntu..."
apt-get update -y

echo "[2/7] Menginstall FreeRADIUS, FreeRADIUS-MySQL, FreeRADIUS-Utils, MariaDB, dan PHP MySQL..."
apt-get install -y freeradius freeradius-mysql freeradius-utils mariadb-server php-mysql

echo "[3/7] Mengaktifkan dan menyalakan MariaDB..."
systemctl enable mariadb
systemctl start mariadb

echo "[4/7] Membuat database '$DB_NAME' dan user '$DB_USER'..."
DB_HOST_GRANT="localhost"
if [[ "$ALLOW_REMOTE_DB" == "1" ]]; then
  DB_HOST_GRANT="%"
fi

mysql -u root <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
SQL

if [[ "$ALLOW_REMOTE_DB" == "1" ]]; then
  mysql -u root <<SQL
CREATE USER IF NOT EXISTS '${DB_USER}'@'%' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'%' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'%';
SQL
  MARIADB_CNF="/etc/mysql/mariadb.conf.d/50-server.cnf"
  if [[ -f "$MARIADB_CNF" ]]; then
    sed -i 's/^\s*bind-address\s*=.*/bind-address = 0.0.0.0/' "$MARIADB_CNF"
    systemctl restart mariadb
  fi
fi

mysql -u root -e "FLUSH PRIVILEGES;"

echo "[5/7] Mengimport schema FreeRADIUS & tabel metadata MIKHMON..."
SCHEMA_SQL="/etc/freeradius/3.0/mods-config/sql/main/mysql/schema.sql"
TABLE_EXISTS=$(mysql -u root -N -B -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${DB_NAME}' AND table_name='radcheck';")
if [[ "$TABLE_EXISTS" == "0" ]]; then
  if [[ -f "$SCHEMA_SQL" ]]; then
    mysql -u root "$DB_NAME" < "$SCHEMA_SQL"
    echo "   -> Schema FreeRADIUS berhasil diimport."
  else
    echo "[ERROR] File schema tidak ditemukan: $SCHEMA_SQL"
    exit 1
  fi
else
  echo "   -> Schema FreeRADIUS sudah ada, dilewati."
fi

mysql -u root "$DB_NAME" <<'SQL'
CREATE TABLE IF NOT EXISTS mikhmon_profiles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  groupname VARCHAR(64) NOT NULL UNIQUE,
  mikrotik_group VARCHAR(64) DEFAULT '',
  rate_limit VARCHAR(128) DEFAULT '',
  validity VARCHAR(32) DEFAULT '',
  expire_mode VARCHAR(16) DEFAULT 'rem',
  shared_users INT DEFAULT 1,
  price DECIMAL(12,2) DEFAULT 0,
  selling_price DECIMAL(12,2) DEFAULT 0,
  description VARCHAR(255) DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mikhmon_rad_vouchers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(64) NOT NULL UNIQUE,
  comment VARCHAR(128) DEFAULT '',
  mode VARCHAR(8) DEFAULT 'vc',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_comment (comment)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL

echo "[6/7] Mengkonfigurasi modul SQL FreeRADIUS..."
FR_DIR="/etc/freeradius/3.0"
SQL_MOD="${FR_DIR}/mods-available/sql"

if [[ -f "$SQL_MOD" ]]; then
  cp -n "$SQL_MOD" "${SQL_MOD}.bak" || true
  cat > "$SQL_MOD" <<EOF
sql {
    driver = "rlm_sql_mysql"
    dialect = "mysql"

    server = "127.0.0.1"
    port = 3306
    login = "${DB_USER}"
    password = "${DB_PASS}"
    radius_db = "${DB_NAME}"

    acct_table1 = "radacct"
    acct_table2 = "radacct"
    postauth_table = "radpostauth"
    authcheck_table = "radcheck"
    groupcheck_table = "radgroupcheck"
    authreply_table = "radreply"
    groupreply_table = "radgroupreply"
    usergroup_table = "radusergroup"

    delete_stale_sessions = yes

    pool {
        start = 5
        min = 4
        max = 32
        spare = 3
        uses = 0
        retry_delay = 30
        lifetime = 0
        idle_timeout = 60
    }

    read_clients = yes
    client_table = "nas"
    group_attribute = "SQL-Group"

    \$INCLUDE \${modconfdir}/\${.:name}/main/\${dialect}/queries.conf
}
EOF
  ln -sf "$SQL_MOD" "${FR_DIR}/mods-enabled/sql"
  chown -h freerad:freerad "${FR_DIR}/mods-enabled/sql" || true
  chown freerad:freerad "$SQL_MOD" || true
  chmod 640 "$SQL_MOD"
fi

# Enable sql inside sites-enabled/default (uncomment -sql)
DEFAULT_SITE="${FR_DIR}/sites-enabled/default"
if [[ -f "$DEFAULT_SITE" ]]; then
  sed -i 's/^\([[:space:]]*\)#\([[:space:]]*\)-sql/\1\2sql/g' "$DEFAULT_SITE"
fi

# Open firewall ports if UFW is active
if command -v ufw >/dev/null 2>&1; then
  if ufw status | grep -qi "Status: active"; then
    ufw allow 1812/udp comment 'FreeRADIUS Auth' || true
    ufw allow 1813/udp comment 'FreeRADIUS Acct' || true
    ufw allow 3799/udp comment 'FreeRADIUS CoA' || true
    if [[ "$ALLOW_REMOTE_DB" == "1" ]]; then
      ufw allow 3306/tcp comment 'MariaDB Remote RADIUS' || true
    fi
  fi
fi

echo "[7/7] Menyimpan konfigurasi ke MIKHMON & menyalakan FreeRADIUS..."
SERVER_IP=$(hostname -I 2>/dev/null | awk '{print $1}')
[[ -z "$SERVER_IP" ]] && SERVER_IP="127.0.0.1"

cat > "${APP_DIR}/include/radius_config.php" <<PHP
<?php
if (substr(\$_SERVER["REQUEST_URI"], -17) == "radius_config.php") {
  header("Location:./");
  exit;
}
\$radius_cfg = array(
  'enabled'        => true,
  'db_host'        => '127.0.0.1',
  'db_port'        => 3306,
  'db_name'        => '${DB_NAME}',
  'db_user'        => '${DB_USER}',
  'db_pass'        => '${DB_PASS}',
  'radius_ip'      => '${SERVER_IP}',
  'default_secret' => '${RADIUS_SECRET}',
  'coa_port'       => 3799,
);
PHP

chown www-data:www-data "${APP_DIR}/include/radius_config.php" 2>/dev/null || true
chmod 640 "${APP_DIR}/include/radius_config.php" 2>/dev/null || true

if [[ -f "${APP_DIR}/scripts/setup-expire-cron.sh" ]]; then
  bash "${APP_DIR}/scripts/setup-expire-cron.sh" || true
fi

systemctl enable freeradius
systemctl restart freeradius

if systemctl is-active --quiet freeradius; then
  echo "============================================================"
  echo "[SUKSES] FreeRADIUS & MariaDB aktif dan terhubung ke MIKHMON!"
  echo "  Server IP   : ${SERVER_IP}"
  echo "  Auth / Acct : UDP 1812 / 1813 (CoA: 3799)"
  echo "  Database    : ${DB_NAME} (user: ${DB_USER})"
  echo "============================================================"
else
  echo "[WARNING] FreeRADIUS terinstall tetapi gagal start. Cek: journalctl -u freeradius -n 30"
  exit 1
fi
