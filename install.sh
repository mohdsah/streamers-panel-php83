#!/usr/bin/env bash
# Pemasang satu-baris untuk Streamers Panel (PHP 8.3) pada Ubuntu 24.04.
#   curl -fsSL https://raw.githubusercontent.com/mohdsah/streamers-panel-php83/main/install.sh | sudo bash -s -- --title "GeMiniFm" --admin-user admin
# Untuk repo Private: git clone dahulu (guna token), kemudian: sudo bash install.sh --title ... 
set -euo pipefail
[ "$(id -u)" = 0 ] || { echo "Jalankan sebagai root (guna sudo)."; exit 1; }
. /etc/os-release
[ "${VERSION_ID:-}" = "24.04" ] || echo "AMARAN: skrip ini diuji untuk Ubuntu 24.04, anda guna ${PRETTY_NAME:-lain}."
if [ -f /var/www/streamers/database.php ]; then
  echo "Panel sudah dipasang (/var/www/streamers/database.php wujud). Dihentikan supaya kata laluan pangkalan data tidak ditimpa."
  exit 1
fi
if [ -f "$(dirname "$0")/install-panel.sh" ] && [ -d "$(dirname "$0")/pages" ]; then
  SRC="$(cd "$(dirname "$0")" && pwd)"
else
  apt-get update -y && apt-get install -y git
  SRC=/root/panel
  rm -rf "$SRC"
  git clone --depth 1 https://github.com/mohdsah/streamers-panel-php83 "$SRC"
fi
cd "$SRC"
exec bash install-panel.sh "$@"
