#!/usr/bin/env bash
# ==============================================================================
# MIKHMON V3 â€” Scoped Sudoers Setup for 1-Click FreeRADIUS Web Installer (Ubuntu)
# Grants www-data ONLY permission to run install-radius.sh, systemctl freeradius,
# and radclient (no full root access).
# Usage: sudo bash scripts/setup-sudoers.sh
# ==============================================================================
set -euo pipefail

if [[ "$EUID" -ne 0 ]]; then
  echo "[ERROR] Jalankan sebagai root: sudo bash scripts/setup-sudoers.sh"
  exit 1
fi

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
INSTALL_SCRIPT="${APP_DIR}/scripts/install-radius.sh"
UPDATE_SCRIPT="${APP_DIR}/scripts/update-mikhmon.sh"
SUDOERS_FILE="/etc/sudoers.d/mikhmon-radius"

chmod +x "$INSTALL_SCRIPT"
[[ -f "$UPDATE_SCRIPT" ]] && chmod +x "$UPDATE_SCRIPT"

cat > "$SUDOERS_FILE" <<EOF
# MIKHMON V3 scoped FreeRADIUS & web updater controls
www-data ALL=(root) NOPASSWD: /bin/bash ${INSTALL_SCRIPT} *
www-data ALL=(root) NOPASSWD: /bin/bash ${UPDATE_SCRIPT}
www-data ALL=(root) NOPASSWD: /usr/local/bin/mikhmon-update
www-data ALL=(root) NOPASSWD: /usr/bin/systemctl start freeradius, /usr/bin/systemctl stop freeradius, /usr/bin/systemctl restart freeradius, /usr/bin/systemctl status freeradius, /usr/bin/systemctl is-active freeradius
www-data ALL=(root) NOPASSWD: /bin/systemctl start freeradius, /bin/systemctl stop freeradius, /bin/systemctl restart freeradius, /bin/systemctl status freeradius, /bin/systemctl is-active freeradius
www-data ALL=(root) NOPASSWD: /usr/bin/radclient *
EOF

chmod 440 "$SUDOERS_FILE"
visudo -cf "$SUDOERS_FILE"

echo "[SUKSES] Sudoers terbatas berhasil dipasang di ${SUDOERS_FILE}."
echo "Sekarang tombol 'Install FreeRADIUS (1-Klik)' & kontrol service di web UI MIKHMON sudah aktif!"
