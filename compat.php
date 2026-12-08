<?php
/**
 * Streamers Panel 3.4.2: lapisan keserasian PHP 8.3 (CC BY-SA 3.0, sama seperti panel asal).
 *  - fungsi mysql_* (dibuang dalam PHP 7) dilaksanakan di atas PDO
 *  - ssh2_* digantikan dengan arahan setempat (tiada kata laluan SSH disimpan)
 *  - magic_quotes_gpc (dibuang dalam PHP 5.4) ditiru supaya kod lama kekal selamat
 */
if (defined('SAP_COMPAT')) { return; }
define('SAP_COMPAT', 1);

error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
}

// ---- magic_quotes_gpc ----
if (!function_exists('sap_addslashes_deep')) {
    function sap_addslashes_deep($v) {
        if (is_array($v)) { $o = array(); foreach ($v as $k => $x) { $o[$k] = sap_addslashes_deep($x); } return $o; }
        return is_string($v) ? addslashes($v) : $v;
    }
}
$_GET = sap_addslashes_deep($_GET);
$_POST = sap_addslashes_deep($_POST);
$_COOKIE = sap_addslashes_deep($_COOKIE);
// Parameter GET yang dipaparkan semula / dijadikan nama fail: hanya aksara selamat (halang XSS dan path traversal)
foreach (array('id', 'manage', 'portbase', 'indiv', 'function', 'action', 'include', 'redir', 'p', 'login', 'playlist', 'delete', 'download') as $sap_k) {
    if (isset($_GET[$sap_k]) && is_string($_GET[$sap_k])) { $_GET[$sap_k] = preg_replace('/[^A-Za-z0-9+\/=_.\- ]/', '', $_GET[$sap_k]); }
}
if (isset($_GET['listname']) && is_string($_GET['listname'])) {        // nama playlist dalam base64: nama fail sahaja
    $sap_n = basename(str_replace('\\', '/', stripslashes((string)base64_decode($_GET['listname']))));
    $_GET['listname'] = base64_encode($sap_n);
}
unset($sap_k, $sap_n);
$_REQUEST = array_merge($_GET, $_POST);

// ---- mysql_* di atas PDO ----
define('MYSQL_ASSOC', 1);
define('MYSQL_NUM', 2);
define('MYSQL_BOTH', 3);

class SapResult { public $assoc = array(); public $pos = 0; }

function sap_pdo($set = null) {
    static $pdo = null;
    if ($set !== null) { $pdo = $set; }
    return $pdo;
}
function sap_state($k, $v = null) {
    static $s = array('error' => '', 'affected' => 0, 'insert_id' => 0);
    if ($v !== null) { $s[$k] = $v; }
    return $s[$k];
}

function mysql_connect($host, $user, $pass) {
    try {
        if (defined('SAP_TEST_DSN')) {
            $pdo = new PDO(SAP_TEST_DSN);
        } else {
            $port = 3306;
            if (strpos($host, ':') !== false) { list($host, $port) = explode(':', $host, 2); }
            $pdo = new PDO('mysql:host=' . $host . ';port=' . (int)$port . ';charset=utf8mb4', $user, $pass, array(
                PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
            ));
            $pdo->exec("SET SESSION sql_mode=''");   // perangai MySQL lama yang dijangka panel
        }
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        sap_pdo($pdo);
        return true;
    } catch (Exception $e) {
        sap_state('error', $e->getMessage());
        return false;
    }
}
function mysql_select_db($db) {
    if (defined('SAP_TEST_DSN')) { return true; }
    try { sap_pdo()->exec('USE `' . str_replace('`', '``', $db) . '`'); return true; }
    catch (Exception $e) { sap_state('error', $e->getMessage()); return false; }
}
function mysql_query($sql) {
    $pdo = sap_pdo();
    if (!$pdo) { return false; }
    try {
        $st = $pdo->query($sql);
        if ($st->columnCount() > 0) {
            $r = new SapResult();
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {      // mysql_* sentiasa memulangkan rentetan
                foreach ($row as $k => $v) { if ($v !== null && !is_string($v)) { $row[$k] = (string)$v; } }
                $r->assoc[] = $row;
            }
            return $r;
        }
        sap_state('affected', $st->rowCount());
        sap_state('insert_id', (int)$pdo->lastInsertId());
        return true;
    } catch (Exception $e) {
        sap_state('error', $e->getMessage());
        error_log('[panel sql] ' . $e->getMessage());
        return false;
    }
}
function mysql_num_rows($r) { return $r instanceof SapResult ? count($r->assoc) : 0; }
function mysql_fetch_assoc($r) {
    if (!($r instanceof SapResult) || $r->pos >= count($r->assoc)) { return false; }
    return $r->assoc[$r->pos++];
}
function mysql_fetch_row($r) { $a = mysql_fetch_assoc($r); return $a === false ? false : array_values($a); }
function mysql_fetch_array($r, $type = MYSQL_BOTH) {
    $a = mysql_fetch_assoc($r);
    if ($a === false) { return false; }
    if ($type === MYSQL_ASSOC) { return $a; }
    $n = array_values($a);
    if ($type === MYSQL_NUM) { return $n; }
    $out = array(); $i = 0;
    foreach ($a as $k => $v) { $out[$k] = $v; $out[$i++] = $v; }
    return $out;
}
function mysql_fetch_object($r) { $a = mysql_fetch_assoc($r); return $a === false ? false : (object)$a; }
function mysql_result($r, $row = 0, $field = 0) {
    if (!($r instanceof SapResult) || !isset($r->assoc[$row])) { return false; }
    $a = $r->assoc[$row];
    if (is_int($field)) { $v = array_values($a); return array_key_exists($field, $v) ? $v[$field] : false; }
    return array_key_exists($field, $a) ? $a[$field] : false;
}
function mysql_data_seek($r, $n) { if ($r instanceof SapResult) { $r->pos = (int)$n; return true; } return false; }
function mysql_num_fields($r) { return ($r instanceof SapResult && count($r->assoc)) ? count($r->assoc[0]) : 0; }
function mysql_free_result($r) { return true; }
function mysql_affected_rows() { return sap_state('affected'); }
function mysql_insert_id() { return sap_state('insert_id'); }
function mysql_error() { return sap_state('error'); }
function mysql_close() { sap_pdo(false); return true; }
function mysql_real_escape_string($s) {
    return strtr((string)$s, array("\0" => '\\0', "\n" => '\\n', "\r" => '\\r', '\\' => '\\\\', "'" => "\\'", '"' => '\\"', "\x1a" => '\\Z'));
}
function mysql_escape_string($s) { return mysql_real_escape_string($s); }

// ---- ssh2_*: arahan dijalankan terus oleh pengguna web (tiada SSH, tiada kata laluan) ----
function ssh2_connect($host, $port = 22) { return new stdClass(); }
function ssh2_auth_password($c, $u, $p) { return true; }
function ssh2_exec($c, $cmd) {
    $cmd = preg_replace('/^\s*sudo -u \S+ /', '', $cmd);              // tidak perlu sudo
    if (preg_match('/^\s*kill\s+(.*)$/', $cmd, $m)) {                  // kill: nombor PID sahaja
        $pids = preg_split('/\s+/', trim($m[1]));
        foreach ($pids as $p) { if (!ctype_digit($p)) { $cmd = 'true'; break; } }
    }
    $out = (string)shell_exec($cmd);
    $s = fopen('php://memory', 'r+');
    fwrite($s, $out);
    rewind($s);
    return $s;
}
if (!function_exists('ssh2_disconnect')) { function ssh2_disconnect($c) { return true; } }

// ---- Pengesahan selamat: kata laluan di-hash (bcrypt); sesi hanya simpan token rawak ----
function sap_random_token() { return bin2hex(random_bytes(16)); }
function sap_hash_password($plain) { return password_hash($plain, PASSWORD_DEFAULT); }

/** @return array|false baris pengguna jika nama dan kata laluan betul */
function sap_login($username, $password) {
    $username = stripslashes((string)$username);      // input sudah "magic-quoted"
    $password = stripslashes((string)$password);
    if ($username === '' || $password === '') { return false; }
    $r = mysql_query("SELECT * FROM users WHERE username='" . mysql_real_escape_string($username) . "' LIMIT 1");
    $row = mysql_fetch_assoc($r);
    if (!$row) { return false; }
    $stored = (string)$row['user_password'];
    $isHash = strncmp($stored, '$2y$', 4) === 0 || strncmp($stored, '$argon2', 7) === 0;
    $ok = $isHash ? password_verify($password, $stored) : hash_equals($stored, $password);
    if (!$ok) { return false; }
    $token = (string)$row['md5_hash'];
    if (!$isHash || $token === '' || hash_equals($token, md5($row['username'] . $password)) || hash_equals($token, md5(strtolower($row['username'] . $password)))) {
        // naik taraf akaun lama: hash bcrypt + token sesi rawak
        $token = sap_random_token();
        $newHash = sap_hash_password($password);
        mysql_query("UPDATE users SET user_password='" . mysql_real_escape_string($newHash) . "', md5_hash='" . $token . "' WHERE id='" . (int)$row['id'] . "'");
        $row['user_password'] = $newHash;
        $row['md5_hash'] = $token;
    }
    return $row;
}

/**
 * Shoutcast DNAS v1 (1.9.8): hanya kunci yang difahami v1 ditulis ke sc_serv.conf.
 * v1 tiada adminpassword berasingan (kata laluan admin = password), tiada djport/streamid/yp2.
 */
function sap_v1_conf($row) {
    $allow = array('portbase','maxuser','password','logfile','realtime','screenlog','showlastsongs','tchlog','weblog',
        'w3cenable','w3clog','banfile','ripfile','srcip','destip','yport','namelookups','autodumpusers',
        'autodumpsourcetime','contentdir','introfile','titleformat','urlformat','publicserver','allowrelay',
        'allowpublicrelay','metainterval');
    $out = "";
    foreach ($allow as $k) {
        if (!isset($row[$k])) continue;
        $v = trim((string)$row[$k]);
        if ($v === '') continue;
        $v = str_replace(array("\r", "\n"), '', $v);
        $out .= $k . '=' . $v . "\n";
    }
    if (isset($row['relayport']) && (int)$row['relayport'] > 0 && !empty($row['relayserver']) && $row['relayserver'] !== 'empty') {
        $out .= 'relayport=' . (int)$row['relayport'] . "\n" . 'relayserver=' . str_replace(array("\r","\n"), '', $row['relayserver']) . "\n";
    }
    return $out;
}

/**
 * Hentikan server radio dengan pasti: TERM pada PID, tunggu port tertutup, jika masih hidup cari proses
 * mengikut laluan fail konfigurasi (pkill -f) dan akhirnya KILL. Mengembalikan true jika port sudah tertutup.
 */
function sap_kill_radio($server_id) {
    $q = mysql_query("SELECT portbase, pid FROM servers WHERE id='" . mysql_real_escape_string((string)(int)$server_id) . "'");
    if (!$q || mysql_num_rows($q) == 0) return false;
    $port = (int)mysql_result($q, 0, 'portbase');
    $pid = trim((string)mysql_result($q, 0, 'pid'));
    if ($port < 1 || $port > 65535) return false;
    $isOpen = function () use ($port) {
        $c = @fsockopen('127.0.0.1', $port, $en, $es, 0.5);
        if ($c) { fclose($c); return true; }
        return false;
    };
    if ($pid !== '' && ctype_digit($pid)) { shell_exec('kill ' . $pid . ' 2>&1'); }
    for ($i = 0; $i < 8 && $isOpen(); $i++) usleep(500000);
    $pat = escapeshellarg('temp/' . $port . '/conf/sc_serv.conf');
    if ($isOpen()) { shell_exec('pkill -TERM -f ' . $pat . ' 2>&1'); for ($i = 0; $i < 8 && $isOpen(); $i++) usleep(500000); }
    if ($isOpen()) { shell_exec('pkill -KILL -f ' . $pat . ' 2>&1'); for ($i = 0; $i < 6 && $isOpen(); $i++) usleep(500000); }
    $closed = !$isOpen();
    if ($closed) { mysql_query("UPDATE servers SET pid='' WHERE id='" . mysql_real_escape_string((string)(int)$server_id) . "'"); }
    return $closed;
}
