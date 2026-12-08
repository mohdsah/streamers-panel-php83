#!/usr/bin/env bash
# Pasang Shoutcast DNAS v1.9.8 (32-bit) ke folder panel. Jalankan sebagai root.
#   sudo bash install-shoutcast-v1.sh [/var/www/streamers]
set -euo pipefail
DEST="${1:-/var/www/streamers}"
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT
[ -d "$DEST/files/linux" ] || { echo "Folder $DEST/files/linux tiada."; exit 1; }
URLS=(
  "http://mirror.lchost.net/download.nullsoft.com/shoutcast/tools/sc_serv_1.9.8_Linux.tar.gz"
  "http://download.nullsoft.com/shoutcast/tools/sc_serv_1.9.8_Linux.tar.gz"
)
ok=0
for u in "${URLS[@]}"; do
  echo "Cuba: $u"
  if curl -fsSL --max-time 90 -o "$TMP/sc.tgz" "$u" && tar -tzf "$TMP/sc.tgz" >/dev/null 2>&1; then ok=1; break; fi
done
[ "$ok" = 1 ] || { echo "GAGAL memuat turun Shoutcast v1.9.8. Muat turun manual dan letak sebagai $DEST/files/linux/sc_serv.bin"; exit 1; }
tar -xzf "$TMP/sc.tgz" -C "$TMP"
BIN="$(find "$TMP" -type f -name sc_serv | head -1)"
[ -n "$BIN" ] || { echo "sc_serv tiada dalam arkib."; exit 1; }
file "$BIN" | grep -q ELF || { echo "Bukan binari Linux."; exit 1; }
chmod +x "$BIN"
VER="$(timeout 5 "$BIN" /nonexistent.conf 2>&1 | head -5 || true)"
echo "$VER" | grep -q "1998-2004 Nullsoft" || { echo "Versi tidak dikenali:"; echo "$VER"; exit 1; }
install -m 755 "$BIN" "$DEST/files/linux/sc_serv.bin"
chown www-data:www-data "$DEST/files/linux/sc_serv.bin" 2>/dev/null || true
echo "Shoutcast v1.9.8 dipasang di $DEST/files/linux/sc_serv.bin"
