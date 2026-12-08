<?php
/**
 * Pemasangan panel melalui CLI (menggantikan install.php di web yang tidak selamat).
 *   php setup.php --db-name=streamers --db-user=streamers --db-pass=... --admin-user=admin --admin-pass=... \
 *                 --title="GeMiniFm" --host=151.244.239.228 [--db-host=localhost]
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$o = getopt('', array('db-host::', 'db-name:', 'db-user:', 'db-pass:', 'admin-user:', 'admin-pass:', 'title::', 'host::'));
foreach (array('db-name', 'db-user', 'db-pass', 'admin-user', 'admin-pass') as $k) { if (empty($o[$k])) { fwrite(STDERR, "Tiada --$k\n"); exit(1); } }
if (strlen($o['admin-pass']) < 8) { fwrite(STDERR, "Kata laluan admin minimum 8 aksara\n"); exit(1); }
$dbHost = isset($o['db-host']) ? $o['db-host'] : 'localhost';
$title = isset($o['title']) ? $o['title'] : 'Streamers Panel';
$dns = isset($o['host']) ? $o['host'] : '127.0.0.1';

$pdo = new PDO("mysql:host=$dbHost;dbname={$o['db-name']};charset=utf8mb4", $o['db-user'], $o['db-pass'], array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
$pdo->exec("SET SESSION sql_mode=''");
foreach (array_filter(array_map('trim', explode(";\n", file_get_contents(__DIR__ . '/schema.sql')))) as $stmt) {
    if (strncmp($stmt, '--', 2) === 0) { $stmt = trim(preg_replace('/^--[^\n]*\n/', '', $stmt)); }
    if ($stmt !== '') { $pdo->exec($stmt); }
}
$pdo->exec('DELETE FROM settings WHERE id = 0');
$pdo->prepare("INSERT INTO settings (id, title, slogan, display_limit, host_add, os, dir_to_cpanel, scs_config, adj_config, php_mp3, php_exe, update_check, login_captcha, ssh_user, ssh_pass, ssh_port, language, shellset, server_news)
  VALUES (0, ?, 'Public', 10, ?, 'linux', ?, '1', '1', '20', '250', '0', '0', '', '', '22', 'english', 'shellexec', '1')")
    ->execute(array($title, $dns, __DIR__ . '/'));
$pdo->prepare("DELETE FROM users WHERE username = ?")->execute(array($o['admin-user']));
$pdo->prepare("INSERT INTO users (username, user_password, md5_hash, user_level, user_email, contact_number, mobile_number, account_notes, name, surname, age, dj_of_user)
  VALUES (?, ?, ?, 'Super Administrator', 'admin@localhost', 'none', '0', 'Admin', 'Admin', '', '', '')")
    ->execute(array($o['admin-user'], password_hash($o['admin-pass'], PASSWORD_DEFAULT), bin2hex(random_bytes(16))));

$cfg = "<?php\n\$db_host = " . var_export($dbHost, true) . ";\n\$db_username = " . var_export($o['db-user'], true) . ";\n\$db_password = " . var_export($o['db-pass'], true) . ";\n\$database = " . var_export($o['db-name'], true) . ";\n";
file_put_contents(__DIR__ . '/database.php', $cfg);
chmod(__DIR__ . '/database.php', 0640);
echo "Siap. Log masuk sebagai {$o['admin-user']}.\n";
