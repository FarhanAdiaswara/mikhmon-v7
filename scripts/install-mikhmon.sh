#!/usr/bin/env bash
# ==============================================================================
# MIKHMON V3 (RouterOS v6 & v7) - Auto Installer for Ubuntu Server + Caddy
# Tested for: Ubuntu 20.04 LTS, 22.04 LTS, 24.04 LTS
#
# Quick Install (1-liner via SSH Ubuntu):
#   curl -fsSL https://raw.githubusercontent.com/FarhanAdiaswara/mikhmon-v7/main/scripts/install-mikhmon.sh | sudo bash
#
# Or after git clone / git pull:
#   sudo bash scripts/install-mikhmon.sh
#
# Optional flags:
#   --domain=mikhmon.example.com   Gunakan domain (otomatis HTTPS Let's Encrypt via Caddy)
#   --port=80                      Port HTTP jika tanpa domain (default: 80)
#   --dir=/var/www/mikhmon-v7      Direktori instalasi (default: /var/www/mikhmon-v7)
#   --repo=<git_url>               URL repository GitHub
#   --branch=main                  Branch Git (default: main)
#   --with-radius                  Sekaligus install FreeRADIUS + MariaDB
#   --radius-db-pass=<pass>        Password DB FreeRADIUS (jika --with-radius)
#   --radius-secret=<secret>       Secret RADIUS default (jika --with-radius)
#   --allow-remote-db=0|1          Izinkan akses remote DB MariaDB (jika --with-radius)
#   --no-sudoers                   Lewati setup sudoers untuk 1-klik FreeRADIUS Web UI
# ==============================================================================
set -euo pipefail

REPO_URL="https://github.com/FarhanAdiaswara/mikhmon-v7.git"
BRANCH="main"
DOMAIN=""
PORT="80"
CUSTOM_DIR=""
WITH_RADIUS="0"
RADIUS_DB_PASS="MikhmonRad2026!"
RADIUS_SECRET="mikhmon123"
ALLOW_REMOTE_DB="0"
SETUP_SUDOERS="1"

for arg in "$@"; do
  case "$arg" in
    --domain=*) DOMAIN="${arg#*=}" ;;
    --port=*) PORT="${arg#*=}" ;;
    --dir=*) CUSTOM_DIR="${arg#*=}" ;;
    --repo=*) REPO_URL="${arg#*=}" ;;
    --branch=*) BRANCH="${arg#*=}" ;;
    --with-radius) WITH_RADIUS="1" ;;
    --radius-db-pass=*) RADIUS_DB_PASS="${arg#*=}" ;;
    --radius-secret=*) RADIUS_SECRET="${arg#*=}" ;;
    --allow-remote-db=*) ALLOW_REMOTE_DB="${arg#*=}" ;;
    --no-sudoers) SETUP_SUDOERS="0" ;;
    -h|--help)
      sed -n '2,23p' "${BASH_SOURCE[0]:-/dev/null}" 2>/dev/null || true
      exit 0
      ;;
    *)
      echo "[WARN] Argumen tidak dikenal diabaikan: $arg"
      ;;
  esac
done

if [[ "$EUID" -ne 0 ]]; then
  echo "[ERROR] Jalankan script ini sebagai root / sudo."
  echo "Contoh: sudo bash scripts/install-mikhmon.sh"
  exit 1
fi

if [[ ! "$PORT" =~ ^[0-9]+$ ]] || (( PORT < 1 || PORT > 65535 )); then
  echo "[ERROR] Port tidak valid: $PORT"
  exit 1
fi

if [[ -n "$DOMAIN" ]] && [[ ! "$DOMAIN" =~ ^[a-zA-Z0-9.-]+$ ]]; then
  echo "[ERROR] Format domain tidak valid: $DOMAIN"
  exit 1
fi

export DEBIAN_FRONTEND=noninteractive

echo "=================================================================="
echo "  MIKHMON V3 (ROS 6 & 7) - Auto Installer (Ubuntu + Caddy + PHP)"
echo "=================================================================="

# ------------------------------------------------------------------------------
# 1. Update apt & install base packages + PHP-FPM
# ------------------------------------------------------------------------------
echo "[1/7] Memperbarui paket Ubuntu & menginstall PHP-FPM + dependensi..."
apt-get update -y
apt-get install -y \
  git curl unzip ca-certificates gnupg lsb-release \
  debian-keyring debian-archive-keyring apt-transport-https \
  php-fpm php-cli php-mysql php-curl php-mbstring php-xml php-gd php-zip

PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
PHP_FPM_SVC="php${PHP_VER}-fpm"
PHP_FPM_SOCK="/run/php/php${PHP_VER}-fpm.sock"

echo "   -> Terdeteksi PHP ${PHP_VER} (service: ${PHP_FPM_SVC})"

# ------------------------------------------------------------------------------
# 2. Install Caddy Web Server (official Cloudsmith repo)
# ------------------------------------------------------------------------------
echo "[2/7] Menginstall Caddy Web Server..."
if ! command -v caddy >/dev/null 2>&1; then
  curl -1sLf 'https://dl.cloudsmith.io/public/caddy/stable/gpg.key' \
    | gpg --dearmor --yes -o /usr/share/keyrings/caddy-stable-archive-keyring.gpg
  curl -1sLf 'https://dl.cloudsmith.io/public/caddy/stable/debian.deb.txt' \
    | tee /etc/apt/sources.list.d/caddy-stable.list >/dev/null
  chmod o+r /usr/share/keyrings/caddy-stable-archive-keyring.gpg
  chmod o+r /etc/apt/sources.list.d/caddy-stable.list
  apt-get update -y
  apt-get install -y caddy
else
  echo "   -> Caddy sudah terinstall ($(caddy version))."
fi

# Hentikan Apache2 / Nginx jika aktif dan bentrok dengan port 80/443
if [[ -n "$DOMAIN" || "$PORT" == "80" ]]; then
  for old_srv in apache2 nginx; do
    if systemctl is-active --quiet "$old_srv" 2>/dev/null; then
      echo "   -> Menghentikan ${old_srv} agar port 80/443 bisa dipakai Caddy..."
      systemctl stop "$old_srv" || true
      systemctl disable "$old_srv" || true
    fi
  done
fi

# ------------------------------------------------------------------------------
# 3. Siapkan direktori MIKHMON (deteksi lokal repo atau git clone / git pull)
# ------------------------------------------------------------------------------
echo "[3/7] Menyiapkan source code MIKHMON dari GitHub..."
SCRIPT_PATH="${BASH_SOURCE[0]:-}"
LOCAL_REPO_DIR=""
if [[ -n "$SCRIPT_PATH" && -f "$SCRIPT_PATH" ]]; then
  CANDIDATE_DIR="$(cd "$(dirname "$SCRIPT_PATH")/.." && pwd)"
  if [[ -f "${CANDIDATE_DIR}/include/config.example.php" ]]; then
    LOCAL_REPO_DIR="$CANDIDATE_DIR"
  fi
fi

if [[ -n "$CUSTOM_DIR" ]]; then
  APP_DIR="$CUSTOM_DIR"
elif [[ -n "$LOCAL_REPO_DIR" ]]; then
  # Pastikan direktori dapat diakses oleh www-data (hindari /root yang permission 700)
  if [[ "$LOCAL_REPO_DIR" == /root/* ]] || ! sudo -u www-data test -x "$(dirname "$LOCAL_REPO_DIR")" 2>/dev/null; then
    echo "   -> Direktori '${LOCAL_REPO_DIR}' tidak dapat diakses user web server (www-data)."
    echo "   -> Memindahkan/menyinkronkan instalasi ke /var/www/mikhmon-v7..."
    APP_DIR="/var/www/mikhmon-v7"
  else
    APP_DIR="$LOCAL_REPO_DIR"
  fi
else
  APP_DIR="/var/www/mikhmon-v7"
fi

mkdir -p "$(dirname "$APP_DIR")"

if [[ -d "${APP_DIR}/.git" ]]; then
  echo "   -> Repo sudah ada di ${APP_DIR}, menarik update terbaru (git pull)..."
  git config --system --add safe.directory "$APP_DIR" 2>/dev/null || true
  git -C "$APP_DIR" config core.fileMode false 2>/dev/null || true
  git -C "$APP_DIR" fetch origin "$BRANCH"
  git -C "$APP_DIR" pull --ff-only origin "$BRANCH" || echo "   -> [INFO] Lewati fast-forward pull (ada perubahan lokal)."
elif [[ -n "$LOCAL_REPO_DIR" && "$APP_DIR" != "$LOCAL_REPO_DIR" ]]; then
  echo "   -> Menyalin repo lokal ke ${APP_DIR}..."
  mkdir -p "$APP_DIR"
  cp -a "${LOCAL_REPO_DIR}/." "$APP_DIR/"
  git config --system --add safe.directory "$APP_DIR" 2>/dev/null || true
  git -C "$APP_DIR" config core.fileMode false 2>/dev/null || true
elif [[ -f "${APP_DIR}/include/config.example.php" ]]; then
  echo "   -> Source MIKHMON sudah tersedia di ${APP_DIR}."
else
  echo "   -> Melakukan git clone ke ${APP_DIR}..."
  git clone --branch "$BRANCH" "$REPO_URL" "$APP_DIR"
  git config --system --add safe.directory "$APP_DIR" 2>/dev/null || true
  git -C "$APP_DIR" config core.fileMode false 2>/dev/null || true
fi

# Pastikan file config.php ada (tanpa menimpa yang sudah ada)
if [[ ! -f "${APP_DIR}/include/config.php" && -f "${APP_DIR}/include/config.example.php" ]]; then
  cp "${APP_DIR}/include/config.example.php" "${APP_DIR}/include/config.php"
  echo "   -> Membuat include/config.php dari template default."
fi

# ------------------------------------------------------------------------------
# 4. Atur permission user caddy & www-data
# ------------------------------------------------------------------------------
echo "[4/7] Mengatur permission direktori & grup caddy -> www-data..."
if id -u caddy >/dev/null 2>&1; then
  usermod -aG www-data caddy
fi

chown -R www-data:www-data "$APP_DIR"
find "$APP_DIR" -path "${APP_DIR}/.git" -prune -o -type d -exec chmod 755 {} +
find "$APP_DIR" -path "${APP_DIR}/.git" -prune -o -type f -exec chmod 644 {} +

# Direktori & file yang perlu writable oleh PHP (config, logo, template voucher)
for writable_path in "${APP_DIR}/include" "${APP_DIR}/img" "${APP_DIR}/voucher"; do
  if [[ -d "$writable_path" ]]; then
    chmod -R 775 "$writable_path"
  fi
done
if [[ -f "${APP_DIR}/include/config.php" ]]; then
  chmod 664 "${APP_DIR}/include/config.php"
fi
if [[ -d "${APP_DIR}/scripts" ]]; then
  chmod +x "${APP_DIR}/scripts/"*.sh 2>/dev/null || true
fi

# ------------------------------------------------------------------------------
# 5. Konfigurasi Caddyfile & aktifkan PHP-FPM + Caddy
# ------------------------------------------------------------------------------
echo "[5/7] Mengonfigurasi /etc/caddy/Caddyfile..."
if [[ -n "$DOMAIN" ]]; then
  SITE_ADDR="$DOMAIN"
  ACCESS_URL="https://${DOMAIN}"
else
  SITE_ADDR=":${PORT}"
  SERVER_IP="$(hostname -I 2>/dev/null | awk '{print $1}')"
  SERVER_IP="${SERVER_IP:-localhost}"
  if [[ "$PORT" == "80" ]]; then
    ACCESS_URL="http://${SERVER_IP}"
  else
    ACCESS_URL="http://${SERVER_IP}:${PORT}"
  fi
fi

if [[ -f /etc/caddy/Caddyfile ]]; then
  BACKUP_FILE="/etc/caddy/Caddyfile.bak.$(date +%Y%m%d%H%M%S)"
  cp /etc/caddy/Caddyfile "$BACKUP_FILE"
  echo "   -> Backup Caddyfile lama disimpan ke ${BACKUP_FILE}"
fi

cat > /etc/caddy/Caddyfile <<EOF
# MIKHMON V3 (RouterOS v6 & v7) - Managed by scripts/install-mikhmon.sh
${SITE_ADDR} {
    root * ${APP_DIR}
    encode zstd gzip

    # Lindungi file internal & konfigurasi sensitif dari akses publik
    @blocked {
        path /.git* /scripts* /src* /lib* /include/config* /include/radius_config* /package*.json /tailwind.config.js /README.md
    }
    respond @blocked 403

    php_fastcgi unix/${PHP_FPM_SOCK}
    file_server
}
EOF

caddy fmt --overwrite /etc/caddy/Caddyfile >/dev/null 2>&1 || true
caddy validate --config /etc/caddy/Caddyfile

systemctl enable "$PHP_FPM_SVC"
systemctl restart "$PHP_FPM_SVC"

systemctl enable caddy
systemctl restart caddy

# ------------------------------------------------------------------------------
# 6. Setup helper update command, sudoers 1-klik FreeRADIUS, & firewall UFW
# ------------------------------------------------------------------------------
echo "[6/7] Menyiapkan shortcut 'mikhmon-update', sudoers FreeRADIUS, & firewall..."

cat > /usr/local/bin/mikhmon-update <<EOF
#!/usr/bin/env bash
set -euo pipefail
if [[ "\$EUID" -ne 0 ]]; then
  echo "Jalankan dengan sudo: sudo mikhmon-update"
  exit 1
fi
APP_DIR="${APP_DIR}"
echo "[MIKHMON] Menarik pembaruan dari GitHub di \${APP_DIR}..."
git config --system --add safe.directory "\$APP_DIR" 2>/dev/null || true
git -C "\$APP_DIR" config core.fileMode false 2>/dev/null || true
git -C "\$APP_DIR" pull --ff-only origin "${BRANCH}"
chown -R www-data:www-data "\$APP_DIR"
chmod -R 775 "\${APP_DIR}/include" "\${APP_DIR}/img" "\${APP_DIR}/voucher"
chmod +x "\${APP_DIR}/scripts/"*.sh 2>/dev/null || true
if [[ -f "\${APP_DIR}/scripts/setup-sudoers.sh" ]]; then
  bash "\${APP_DIR}/scripts/setup-sudoers.sh" >/dev/null 2>&1 || true
fi
if [[ -f "\${APP_DIR}/scripts/setup-expire-cron.sh" ]]; then
  bash "\${APP_DIR}/scripts/setup-expire-cron.sh" >/dev/null 2>&1 || true
fi
systemctl reload "${PHP_FPM_SVC}" || systemctl restart "${PHP_FPM_SVC}"
systemctl reload caddy || systemctl restart caddy
echo "[SUKSES] MIKHMON berhasil diperbarui!"
EOF
chmod +x /usr/local/bin/mikhmon-update

if [[ "$SETUP_SUDOERS" == "1" && -f "${APP_DIR}/scripts/setup-sudoers.sh" ]]; then
  bash "${APP_DIR}/scripts/setup-sudoers.sh"
fi
if [[ -f "${APP_DIR}/scripts/setup-expire-cron.sh" ]]; then
  bash "${APP_DIR}/scripts/setup-expire-cron.sh" || true
fi

if command -v ufw >/dev/null 2>&1 && ufw status | grep -q "Status: active"; then
  if [[ -n "$DOMAIN" ]]; then
    ufw allow 80/tcp >/dev/null 2>&1 || true
    ufw allow 443/tcp >/dev/null 2>&1 || true
    ufw allow 443/udp >/dev/null 2>&1 || true
  else
    ufw allow "${PORT}/tcp" >/dev/null 2>&1 || true
  fi
  echo "   -> Aturan UFW untuk Caddy telah ditambahkan."
fi

# ------------------------------------------------------------------------------
# 7. (Opsional) Install FreeRADIUS sekaligus jika --with-radius diberikan
# ------------------------------------------------------------------------------
if [[ "$WITH_RADIUS" == "1" && -f "${APP_DIR}/scripts/install-radius.sh" ]]; then
  echo "[7/7] Menjalankan instalasi FreeRADIUS + MariaDB..."
  bash "${APP_DIR}/scripts/install-radius.sh" \
    --db-pass="$RADIUS_DB_PASS" \
    --secret="$RADIUS_SECRET" \
    --allow-remote-db="$ALLOW_REMOTE_DB"
else
  echo "[7/7] Selesai! (FreeRADIUS bisa diinstall kapan saja lewat menu RADIUS -> Setup & Installer)"
fi

echo ""
echo "=================================================================="
echo "  INSTALASI MIKHMON + CADDY BERHASIL!"
echo "=================================================================="
echo "  URL Akses        : ${ACCESS_URL}"
echo "  Login Default    : mikhmon / 1234  (segera ubah di Admin Settings)"
echo "  Folder Aplikasi  : ${APP_DIR}"
echo "  Konfigurasi Web  : /etc/caddy/Caddyfile"
echo "  PHP-FPM Service  : ${PHP_FPM_SVC} (${PHP_FPM_SOCK})"
echo "  Update Cepat     : sudo mikhmon-update"
echo "  1-Klik RADIUS    : Menu RADIUS -> Setup & Installer di Web UI"
echo "=================================================================="
