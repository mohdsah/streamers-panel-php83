#!/usr/bin/env bash
# Streamers Panel 3.4.2 (versi PHP 8.3) pada Ubuntu 24.04. Jalankan sebagai root dari dalam folder panel:
#   sudo bash install-panel.sh --title "GeMiniFm" --admin-user admin [--domain nama.domain.com]
set -euo pipefail
[ "$(id -u)" = 0 ] || { echo "Jalankan sebagai root"; exit 1; }
SRC="$(cd "$(dirname "$0")" && pwd)"
DEST=/var/www/streamers
[ -f "$DEST/database.php" ] && { echo "Panel sudah dipasang; dihentikan."; exit 1; }
TITLE="Streamers Panel"; ADMIN_USER="admin"; DOMAIN=""
while [ $# -gt 0 ]; do case "$1" in
  --title) TITLE="$2"; shift 2;; --admin-user) ADMIN_USER="$2"; shift 2;; --domain) DOMAIN="$2"; shift 2;;
  *) echo "Pilihan tidak dikenali: $1"; exit 1;; esac; done
IP="$(curl -4 -fsS https://ifconfig.me || hostname -I | awk '{print $1}')"
HOST="${DOMAIN:-${IP//./-}.sslip.io}"
rand() { head -c 24 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c "${1:-20}"; }
DBPASS="$(rand 24)"; ADMINPASS="$(rand 16)"

dpkg --add-architecture i386
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y apache2 libapache2-mod-php8.3 php8.3-cli php8.3-mysql php8.3-gd php8.3-mbstring php8.3-curl mariadb-server curl ufw certbot python3-certbot-apache \
  libc6:i386 libstdc++6:i386 libgcc-s1:i386 zlib1g:i386

# --- ringan untuk RAM 1 GB ---
cat > /etc/mysql/mariadb.conf.d/99-small.cnf <<'EOT'
[mysqld]
performance_schema=off
innodb_buffer_pool_size=48M
max_connections=40
key_buffer_size=8M
EOT
cat > /etc/apache2/conf-available/small.conf <<'EOT'
<IfModule mpm_prefork_module>
    StartServers 2
    MinSpareServers 2
    MaxSpareServers 4
    MaxRequestWorkers 10
    MaxConnectionsPerChild 500
</IfModule>
ServerTokens Prod
ServerSignature Off
EOT
a2enconf small >/dev/null
a2enmod headers >/dev/null
cat > /etc/php/8.3/apache2/conf.d/99-panel.ini <<'EOT'
upload_max_filesize = 64M
post_max_size = 70M
max_execution_time = 250
memory_limit = 128M
expose_php = Off
session.cookie_httponly = 1
EOT
systemctl restart mariadb

# --- fail panel ---
mkdir -p "$DEST"
cp -a "$SRC"/. "$DEST"/
rm -f "$DEST/install-panel.sh" "$DEST/install-shoutcast-v1.sh"
chmod +x "$DEST"/files/linux/*.bin "$DEST"/files/linux/*.sh 2>/dev/null || true
mkdir -p "$DEST/temp" "$DEST/uploads"
bash "$SRC/install-shoutcast-v1.sh" "$DEST" || echo "AMARAN: Shoutcast v1 tidak dipasang; jalankan: sudo bash $SRC/install-shoutcast-v1.sh"

# --- pangkalan data ---
mysql -e "CREATE DATABASE IF NOT EXISTS streamers CHARACTER SET utf8 COLLATE utf8_general_ci;
CREATE USER IF NOT EXISTS 'streamers'@'localhost' IDENTIFIED BY '${DBPASS}';
ALTER USER 'streamers'@'localhost' IDENTIFIED BY '${DBPASS}';
GRANT ALL PRIVILEGES ON streamers.* TO 'streamers'@'localhost'; FLUSH PRIVILEGES;"
( cd "$DEST" && php setup.php --db-name=streamers --db-user=streamers --db-pass="$DBPASS" --admin-user="$ADMIN_USER" --admin-pass="$ADMINPASS" --title="$TITLE" --host="$IP" )
mv "$DEST/setup.php" /root/panel-setup.php.bak
chown -R www-data:www-data "$DEST"
chmod 640 "$DEST/database.php"

# --- Apache ---
cat > /etc/apache2/sites-available/streamers.conf <<EOT
<VirtualHost *:80>
    ServerName ${HOST}
    DocumentRoot ${DEST}
    <Directory ${DEST}>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
EOT
a2dissite 000-default >/dev/null 2>&1 || true
a2ensite streamers >/dev/null
systemctl restart apache2

ufw allow OpenSSH >/dev/null; ufw allow 80/tcp >/dev/null; ufw allow 443/tcp >/dev/null
# port siaran Shoutcast (ubah ikut julat yang anda tetapkan dalam panel)
ufw allow 8000:8100/tcp >/dev/null
ufw --force enable >/dev/null

echo "=============================================================="
echo " Panel siap: http://${HOST}/"
echo " Pengguna : ${ADMIN_USER}"
echo " Kata laluan (tukar selepas log masuk): ${ADMINPASS}"
echo " Pangkalan data: streamers / kata laluan dalam ${DEST}/database.php"
echo " HTTPS (disyorkan):  certbot --apache -d ${HOST}"
echo "=============================================================="
