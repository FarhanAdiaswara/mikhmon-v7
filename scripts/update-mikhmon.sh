#!/usr/bin/env bash
# ==============================================================================
# MIKHMON V3 - Safe Self-Updater (CLI & 1-Click Web UI)
# Pulls latest main branch from GitHub without touching config.php / radius_config.php
# Usage: sudo bash scripts/update-mikhmon.sh
# ==============================================================================
set -euo pipefail

if [[ "$EUID" -ne 0 ]]; then
  echo "[ERROR] Jalankan sebagai root / sudo."
  exit 1
fi

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BRANCH="main"

if [[ ! -d "${APP_DIR}/.git" ]]; then
  echo "[ERROR] Direktori ${APP_DIR} bukan repository Git."
  exit 1
fi

echo "[1/4] Menarik pembaruan terbaru dari GitHub (${BRANCH})..."
git config --system --add safe.directory "$APP_DIR" 2>/dev/null || true
git -C "$APP_DIR" config core.fileMode false 2>/dev/null || true
git -C "$APP_DIR" fetch origin "$BRANCH"
git -C "$APP_DIR" pull --ff-only origin "$BRANCH"

echo "[2/4] Merapikan kepemilikan & permission file..."
chown -R www-data:www-data "$APP_DIR"
for writable_path in "${APP_DIR}/include" "${APP_DIR}/img" "${APP_DIR}/voucher"; do
  if [[ -d "$writable_path" ]]; then
    chmod -R 775 "$writable_path"
  fi
done
chmod +x "${APP_DIR}/scripts/"*.sh "${APP_DIR}/scripts/"*.php 2>/dev/null || true

echo "[3/4] Memastikan sudoers & cron auto-expire aktif..."
if [[ -f "${APP_DIR}/scripts/setup-sudoers.sh" ]]; then
  bash "${APP_DIR}/scripts/setup-sudoers.sh" >/dev/null 2>&1 || true
fi
if [[ ! -f /etc/cron.d/mikhmon-radius-expire && -f "${APP_DIR}/scripts/setup-expire-cron.sh" ]]; then
  bash "${APP_DIR}/scripts/setup-expire-cron.sh" >/dev/null 2>&1 || true
fi

echo "[4/4] Memuat ulang PHP-FPM & Caddy..."
for fpm_svc in $(systemctl list-units --type=service --state=running --no-legend 'php*-fpm.service' 2>/dev/null | awk '{print $1}'); do
  systemctl reload "$fpm_svc" >/dev/null 2>&1 || true
done
if systemctl is-active --quiet caddy 2>/dev/null; then
  systemctl reload caddy >/dev/null 2>&1 || true
fi

NEW_REV="$(git -C "$APP_DIR" rev-parse --short HEAD 2>/dev/null || echo 'latest')"
echo "[SUKSES] MIKHMON berhasil diperbarui ke versi ${NEW_REV}!"
