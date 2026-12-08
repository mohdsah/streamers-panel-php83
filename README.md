# Streamers Panel 3.4.2 - versi PHP 8.3 (Ubuntu 24.04)

Port komuniti bagi Streamers Panel asal (CC BY-SA 3.0, hak cipta pengarang asal dikekalkan).

## Pasang (VPS Ubuntu 24.04, sebagai root)
    unzip GeMiniFm-StreamersPanel-PHP83.zip && cd panel
    sudo bash install-panel.sh --title "GeMiniFm" --admin-user admin
Skrip memasang Apache + PHP 8.3 + MariaDB (ditala untuk RAM 1 GB), mencipta pangkalan data,
akaun admin (kata laluan rawak dipaparkan SEKALI di terminal), dan membuka port 80/443/8000-8100.
Selepas itu jalankan `certbot --apache -d <hos>` untuk HTTPS.

## Apa yang diubah
- Lapisan `compat.php`: fungsi `mysql_*` lama dilaksanakan atas PDO; `ssh2_*` diganti shell setempat.
- Kata laluan disimpan bcrypt (kata laluan lama teks biasa dinaik taraf semasa log masuk pertama).
- `upload.php` dahulu boleh dipakai tanpa log masuk untuk memuat naik fail PHP - kini wajib log masuk,
  laluan dan sambungan dikunci kepada fail audio sahaja.
- Pembetulan XSS / path traversal asas, `.htaccess` menyekat `temp/`, `uploads/`, `files/`.
- `install.php`, `phpinfo` dan telemetri dibuang. Pemasangan melalui `setup.php` (CLI).

## Amaran jujur
- BELUM diuji pada Apache + MariaDB sebenar; hanya lint PHP 8.3 dan ujian lapisan keserasian (SQLite).
- Banyak pertanyaan SQL asal masih menyambung teks (dilindungi emulasi magic_quotes, bukan parameter penuh).
  Jangan dedahkan panel ke internet tanpa sekatan: gunakan HTTPS dan, jika boleh, hadkan IP / kata laluan Apache.
- Halaman Playlist / DJ / AutoDJ tidak disemak mendalam.
- Panel kini menjana konfigurasi Shoutcast DNAS v1.9.8 dan memasang binari v1 (32-bit) melalui `install-shoutcast-v1.sh`. v1: tiada kata laluan admin berasingan (guna `password`), tiada akaun DJ berbilang. AutoDJ (`sc_trans`) belum disesuaikan.
- Pada RAM 1 GB, panel + Shoutcast + AutoDJ akan sempit; elakkan AutoDJ jika boleh.

## Pasang satu baris (repo awam)
    curl -fsSL https://raw.githubusercontent.com/mohdsah/streamers-panel-php83/main/install.sh | sudo bash -s -- --title "GeMiniFm" --admin-user admin
Repo Private: `git clone` dengan token, kemudian `cd streamers-panel-php83 && sudo bash install.sh --title "GeMiniFm"`.
