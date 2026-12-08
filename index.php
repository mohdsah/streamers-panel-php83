<?PHP
/**
 * Streamers Admin Panel
 *
 * Originally written by Sebastian Graebner <djcrackhome>
 * Fixed and edited by David Schomburg <dave>
 *
 * The Streamers Admin Panel is a web-based administration interface for
 * Nullsoft, Inc.'s SHOUTcast Distributed Network Audio Server (DNAS),
 * and is intended for use on the Linux-distribution Debian.
 *
 * LICENSE: This work is licensed under the Creative Commons Attribution-
 * ShareAlike 3.0 Unported License. To view a copy of this license, visit
 * http://creativecommons.org/licenses/by-sa/3.0/ or send a letter to
 * Creative Commons, 444 Castro Street, Suite 900, Mountain View, California,
 * 94041, USA.
 *
 * @author     Sebastian Graebner <djcrackhome@streamerspanel.com>
 * @author     David Schomburg <dave@streamerspanel.com>
 * @copyright  2009-2012  S. Graebner <djcrackhome> D. Schomburg <dave>
 * @license    http://creativecommons.org/licenses/by-sa/3.0/ Creative Commons Attribution-ShareAlike 3.0 Unported License
 * @link       http://www.streamerspanel.com

 */

require_once __DIR__ . '/compat.php';
session_start();
// save random captcha value in browsersession
$_SESSION['captcha_streamerspanel'] = rand(10000, 99999);
//	include database
if (!include("database.php"))
    die("database.php could not be loaded!");
if ($db_host == "" || !isset($db_host))
    die("please reinstall this panel");
//MySQL Verbindung wird getestet
$connection = mysql_connect($db_host, $db_username, $db_password) or die("database could not be connected");
$db = mysql_select_db($database) or die("database could not be selected");
// Language File check on DB
$captcha_sql = mysql_query("SELECT language FROM settings WHERE id='0'");
$language_setting = mysql_result($captcha_sql, 0);
// Check if Language-file exists and include, else load English
if (file_exists("./pages/messages/" . $language_setting . ".php")) {
    $language_setting = $language_setting;
} else {
    $errors[] = "<h2>The language file could not be found, German is the default language!</h2>";
    $language_setting = "german";
}
include "./pages/messages/" . $language_setting . ".php";
//	if an error occured by logging in, check which login and then echo error
if (isset($_GET['login']) && $_GET['login'] == "data") {
    $error[] = "<h2>" . $messages["1"] . "</h2>";
}
if (isset ($_GET['login']) && $_GET['login'] == "captcha") {
    $error[] = "<h2>" . $messages["2"] . "</h2>";
}
if (isset ($_GET['login']) && $_GET['login'] == "logout") {
    $correct[] = "<h2>" . $messages["3"] . "</h2>";
}
// if user is already logged in, than redirect to content
$loggedin = FALSE;
$loginun = '';
$hash = isset($_SESSION['sap_token']) ? $_SESSION['sap_token'] : '';
// get all settings of db
$settingsq = mysql_query("SELECT * FROM settings WHERE id='0'") or die($messages["g5"]);
foreach (mysql_fetch_array($settingsq) as $key => $pref) {
    if (!is_numeric($key)) {
        $setting[$key] = stripslashes($pref);
    }
}
$selectuser = mysql_query("SELECT * FROM users WHERE md5_hash='" . mysql_real_escape_string($hash) . "'");
if ($hash !== '' && mysql_num_rows($selectuser) == 1) {
    $userdata = mysql_fetch_array($selectuser);
    $loginun = $userdata['username'];
    $user_level = $userdata['user_level'];
    $user_id = $userdata['id'];
    $loggedin = TRUE;
}
if (isset($loggedin) && $loggedin == TRUE) {
    header('Location: content.php');
    die();
}
?>
<!DOCTYPE HTML>
<html class="no-js">
<head>
    <title><?php
        echo htmlspecialchars($setting['title']) . ' - ' . htmlspecialchars($setting['slogan']);
        ?></title>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
    <link rel="icon" href="./images/favicon.ico" type="image/x-icon"/>
    <link rel="shortcut icon" href="./images/favicon.ico" type="image/x-icon"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <meta name="theme-color" content="#070e0b"/>
    <link rel="stylesheet" type="text/css" href="./css/framework.css"/>
    <link rel="stylesheet" type="text/css" href="./css/mobile.css"/>
    <link rel="stylesheet" type="text/css" href="./css/theme.css"/>
    <!--[if IE]>
    <style type="text/css">
        input.loginfield {
            padding: 9px 6px 0px 6px !important;
            height: 24px !important;
            width: 161px !important;
        }
    </style>
    <![endif]-->
</head>
<body>

<div id="mainContainer">
    <div id="header_top">
        <div class="header logo_login">
            <a class="brandbar" href="index.php" title=""><img src="images/gemini-logo.jpg" alt=""/><span>GeMiniFm<small>Panel Radio</small></span></a>
        </div>
    </div>
    <div id="primary_login">
		<?PHP
$error_list = $correct_list = "";
if (!empty($error) && count($error) > 0) {
    foreach ($error as $error_cont)
        $error_list .= "<div class=\"error_log\">" . $error_cont . "</div>";
    echo ($error_list);
}
if (!empty($correct) && count($correct) > 0) {
    foreach ($correct as $correct_cont)
        $correct_list .= "<div class=\"correct_log\">" . $correct_cont . "</div>";
    echo ($correct_list);
}

        // Server News Modul
        $server_news = mysql_query("SELECT server_news FROM settings WHERE id='0'");
        if (mysql_result($server_news, 0) == "1") {
            ?>
             <div id="content">
        <div class="box">
            <h2>Server News</h2>
            <?php
            $news_reporter = mysql_query("SELECT * FROM news ORDER BY id DESC LIMIT 2");
            while($row = mysql_fetch_object($news_reporter))
            {
                echo "<h3><b>".$row->titel."</b></h3>";
                echo "<p>".$row->text."</p>";
                echo "<br>";

            }
            echo '</div> </div>';
        }



        ?>



        <div id="content">
            <div class="box">
                <h2><?php
                    echo $messages[4];
                    ?></h2>

                <p><?php
                    echo $messages[5];
                    ?></p>

                <form method="post" action="content.php<?php
                if (isset($_GET['redir'])) {
                    echo "?include=" . htmlspecialchars(preg_replace('/[^A-Za-z0-9_]/', '', stripslashes($_GET['redir'])));
                }
                ?>">
                    <fieldset>
                        <legend><?php
                            echo $messages["6"];
                            ?></legend>
                        <div class="input_field">
                            <label for="a"><?php
                                echo $messages["7"];
                                ?></label>
                            <input class="loginfield" name="username" type="text" autocomplete="off"/>
							<span class="field_desc"><?php
                                echo $messages["8"];
                                ?></span>
                        </div>
                        <div class="input_field">
                            <label for="b"><?php
                                echo $messages["9"];
                                ?></label>
                            <input class="loginfield" name="user_password" type="password" autocomplete="off"/>
							<span class="field_desc"><?php
                                echo $messages["10"];
                                ?></span>
                        </div>
                        <?php
                        $captcha_sql = mysql_query("SELECT login_captcha FROM settings WHERE id='0'");
                        if (mysql_result($captcha_sql, 0) == "1") {
                            ?>
                            <div class="input_field">
                                <label for="a"><?php
                                    echo $messages["11"];
                                    ?></label>
                                <input class="loginfield" name="captcha_field" type="text" pattern="[0-9]{5}"
                                       autocomplete="off"/>
                                <span class="field_desc"><span class="captchaspan"><img class="field_desc"
                                                                                        src="captcha/picture.php"></span></span>
                            </div>
                            <?php
                        }
                        ?>
                        <center>
                            <input type="hidden" name="login_submit"/>
                            <input class="loginsubmit" type="submit" value="<?php
                            echo $messages["12"];
                            ?>"/>
                            <input class="loginsubmit" type="reset" value="<?php
                            echo $messages["13"];
                            ?>"/>
                        </center>
                    </fieldset>
                </form>
            </div>
        </div>
    </div>
        <div class="clear"></div>
        <footer>
<p>
                 GeMiniFm Server Radio &copy; 2026 <!-- Berdasarkan Streamers Panel (CC BY-SA 3.0), lihat NOTICE.md -->



            </p>
        </footer>
    </div>
</body>
</html>