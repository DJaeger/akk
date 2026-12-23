<?php
$id="install";
ini_set('include_path', 'inc');
include("db.php");
include_once("functions.php");
include_once("passwdfkt.php");
include_once("setup.php");

$recoverMode = false;
$recoveryReplaceUsers = false;
$recoveryUser = '';
$recoveryCompleted = false;
$databaseConnectionError = false;
$configured = false;
$initialSettings = @parse_ini_file('akk.ini', true);
if (isset($initialSettings['database']['driver'], $initialSettings['database']['host'], $initialSettings['database']['db'], $initialSettings['database']['username'])) {
    try {
        $db = new mydb();
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (Throwable $error) {
        $databaseConnectionError = true;
    }
    if (!$databaseConnectionError) {
        try {
            if (!schemaDatabaseEmpty($db)) {
                $recoverMode = schemaRecoveryRequired($db);
                $configured = !$recoverMode;
            }
        } catch (Throwable $error) {
            http_response_code(503);
            exit('Der Datenbankzustand kann nicht geprüft werden.');
        }
    }
}
if (!$recoverMode && isset($_POST['token'])) {
    http_response_code($databaseConnectionError ? 503 : 409);
    exit($databaseConnectionError ? 'Der Datenbankzustand kann nicht geprüft werden.' : 'Die Wiederherstellung ist nicht mehr verfügbar.');
}
if ($recoverMode) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $recoveryUser = $_SERVER['REMOTE_USER'] ?? '';
    if ($recoveryUser === '') {
        http_response_code(403);
        exit('Eine Anmeldung über Apache ist erforderlich.');
    }
    try {
        $version = schemaVersion($db);
        if ($version !== null && $version > AKK_SCHEMA_VERSION) {
            throw new RuntimeException('Die Datenbank verwendet eine neuere Schema-Version.');
        }
        $configInfo = new allginfo(1, false);
        $passwordUsers = schemaPasswordFileUsers($configInfo->htpasswd);
        $columns = schemaColumns($db);
        $recoveryReplaceUsers = !schemaUserTableValid($columns);
        if (empty($_SESSION['recovery_token'])) {
            $_SESSION['recovery_token'] = bin2hex(random_bytes(32));
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['recovery_token'], $_POST['token'] ?? '')) {
                http_response_code(403);
                exit('Ungültige Anfrage.');
            }
            if (!$recoveryReplaceUsers || ($_POST['confirm_users'] ?? '') === '1') {
                $lock = schemaLock($db);
                try {
                    $version = schemaVersion($db);
                    if (schemaDatabaseEmpty($db) || ($version !== null && $version > AKK_SCHEMA_VERSION)) {
                        throw new RuntimeException('Die Datenbank hat sich geändert.');
                    }
                    restoreSchemaAdministrator($db, $recoveryUser, $recoveryReplaceUsers, $passwordUsers);
                } finally {
                    schemaUnlock($db, $lock);
                }
                unset($_SESSION['recovery_token']);
                $recoveryCompleted = true;
            }
        }
    } catch (Throwable $error) {
        http_response_code(503);
        exit('Die Administrator-Wiederherstellung ist nicht verfügbar.');
    }
}

// Vor der Einrichtung gibt es noch keine Anmeldung, danach dürfen nur Administratoren die Konfiguration sehen und ändern.
if ($configured && isset($db) && !schemaUserIsAdministrator($db, $_SERVER['REMOTE_USER'] ?? '')) {
    http_response_code(403);
    exit('Nur ein Administrator darf die Installation ändern.');
}
if ($databaseConnectionError && ($_SERVER['REMOTE_USER'] ?? '') !== '') {
    http_response_code(503);
    exit('Die Datenbank ist nicht erreichbar, deshalb kann die Berechtigung nicht geprüft werden. Bitte prüfe auf dem Server die Zugangsdaten in inc/akk.ini.');
}

$formSettings = @parse_ini_file('akk.ini', TRUE, INI_SCANNER_RAW);
if (is_array($formSettings)) {
    array_walk_recursive($formSettings, function (&$value) {
        $value = unescapeIniValue($value);
    });
}

// Das gespeicherte Passwort steht nicht im Formular. Es wird nur für denselben Datenbank-Zugang übernommen.
$databaseError = '';
$databaseInput = is_array($_POST['database'] ?? null) ? $_POST['database'] : array();
$storedPassword = $formSettings['database']['password'] ?? '';
if (!$recoverMode && !empty($_POST) && ($databaseInput['password'] ?? '') === '' && $storedPassword !== '') {
    if (($databaseInput['host'] ?? '') === ($formSettings['database']['host'] ?? '') && ($databaseInput['username'] ?? '') === ($formSettings['database']['username'] ?? '')) {
        $databaseInput['password'] = $storedPassword;
    } else {
        $databaseError = 'Bitte gib das Datenbank-Passwort ein, wenn du Host oder Username änderst.';
    }
}
$databaseInput['driver'] = 'mysql';
// Das Formular kennt keinen Port. Ein manuell eingetragener gilt für denselben Host weiter.
if (!empty($formSettings['database']['port']) && ($databaseInput['host'] ?? '') === ($formSettings['database']['host'] ?? '')) {
    $databaseInput['port'] = $formSettings['database']['port'];
}

$eventDateError = '';
if (!$recoverMode && !empty($_POST)) {
    foreach (array('startdate' => 'Startdatum', 'enddate' => 'Enddatum') as $key => $label) {
        $value = is_array($_POST['akk'] ?? null) ? ($_POST['akk'][$key] ?? '') : ($_POST['akk'] ?? '');
        if (parseDate($value) === false) {
            $eventDateError = $label . ' muss ein gültiges Datum im Format TT.MM.JJJJ oder JJJJ-MM-TT sein.';
            break;
        }
    }
}

$adminError = '';
if (!$recoverMode && !empty($_POST)) {
    $adminInput = is_array($_POST['admin'] ?? null) ? $_POST['admin'] : array();
    $adminUser = $adminInput['username'] ?? '';
    $adminPassword = $adminInput['password'] ?? '';
    if ($adminUser !== '' && !pIsValidUsername($adminUser)) {
        $adminError = $username_err;
    } elseif ($adminPassword !== '' && !pIsValidPassword($adminPassword)) {
        $adminError = $pass_err;
    }
}

// Mit falschen Zugangsdaten wäre das Tool nicht mehr nutzbar, deshalb vor dem Speichern die Verbindung prüfen.
// Ohne Schreibrechte entfällt das, dann meldet der Speichervorgang den Fehler.
if (!$recoverMode && !empty($_POST) && $databaseError === '' && $eventDateError === '' && $adminError === ''
    && is_writable(file_exists('inc/akk.ini') ? 'inc/akk.ini' : 'inc')) {
    try {
        $checkSettings = @parse_ini_string(arr2ini(array('database' => $databaseInput)), true);
        if (is_array($checkSettings)) {
            new mydb($checkSettings);
        }
    } catch (InvalidArgumentException $error) {
        // Ungültige Werte meldet der Speichervorgang.
    } catch (Throwable $error) {
        $databaseError = 'Die Datenbankverbindung ist mit diesen Angaben fehlgeschlagen. Es wurde nichts gespeichert. Bitte prüfe Host, Datenbank, Username und Password.';
    }
}

header("Content-Type: text/html; charset=utf-8");

?><!DOCTYPE html>
<html lang="de">
    <head>
        <meta http-equiv="content-type" content="text/html; charset=utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Akk Installation</title>
        <link rel="shortcut icon" href="/favicon.ico" >
        <link rel="stylesheet" type="text/css" href="/css/akk.css" media="screen">
        <link rel="stylesheet" type="text/css" href="/css/print.css" media="print">
        <link rel="stylesheet" type="text/css" href="/css/bootstrap.min.css" media="screen" />
        <link rel="stylesheet" type="text/css" href="/css/bootstrap-orange-diff.css" media="screen" />
        <link rel="stylesheet" type="text/css" href="/css/bootstrap-akk.css" media="screen" />
        <link rel="stylesheet" type="text/css" href="/css/font-awesome.min.css" media="screen" />
    </head>
    <body>
        <div class="navbar">
            <div class="container">
                <div class="navbar-header">
                    <a class="navbar-brand logo" href="https://piraten.tools/">
                        <img src="/img/piratentools-logo.svg" alt="">
                        <div>PIRATEN</div>
                        <div>TOOLS</div>
                    </a>
                    <a class="navbar-brand" href="/">Akk</a>
                </div>
            </div>
        </div>

        <div class="content">
            <div class="container">
<?php
if ($recoveryCompleted) {
?>
                <h2>Administrator wiederhergestellt</h2>
                <div class="alert alert-success">Der Benutzer <?=escapeHtml($recoveryUser);?> wurde als Administrator eingerichtet.</div>
                <?php if ($version !== AKK_SCHEMA_VERSION) { ?>
                    <a href="/upgrade.php" class="btn btn-primary">Zum Datenbank-Upgrade</a>
                <?php } else { ?>
                    <a href="/" class="btn btn-primary">Zur Anwendung</a>
                <?php } ?>
<?php
} elseif ( !empty($_POST) && !$recoverMode && $databaseError === '' && $eventDateError === '' && $adminError === '' ) {
?>
                <div class="text-center">
<?php
    print("Speichere Einstellungen in Konfigurations-Datei.\n<br />");
    $config['database'] = $databaseInput;
    $config['akk'] = $_POST['akk'];
    $config['system']['rootdir'] = realpath(dirname(__FILE__).'/../');
    try {
        $config_ini = arr2ini($config);
        if (@parse_ini_string($config_ini, TRUE) === false) {
            throw new InvalidArgumentException('Die Konfiguration enthält eine ungültige INI-Syntax.');
        }
        if (@file_put_contents('inc/akk.ini', $config_ini) === false) {
            throw new AuthFileException('Keine Schreibrechte für inc/akk.ini.');
        }
        $info = new allginfo(1, false);
        $db = new mydb();
        $createTables = $db->query("SHOW TABLES LIKE 'tbluser'")->rowCount() == 0;
        $createAdmin = $createTables || !empty($_POST['admin']['password']) || $db->query("SELECT login FROM tbluser")->rowCount() == 0;

        if ($createAdmin) {
            prepareAuthFiles($info);
        }
        if ($createTables) {
            print("Erstelle Datenbank-Tabellen neu.\n<br />");
            recreateTables($db);
        }
        if ($createAdmin) {
            $User=$_POST['admin']['username'];
            $Passwort=$_POST['admin']['password'];
            if ( empty($User) ) {
                print("Benutze standard-Admin-Name: admin.\n<br />");
                $User = 'admin';
            }
            if ( empty($Passwort) ) {
                print("Benutze standard Admin-Passwort: admin.\n<br />");
                $Passwort = 'admin';
            }
            createAdministrator($db, $User, $Passwort, function ($message) {
                print(escapeHtml($message) . "\n<br />");
            });
        }
        if ($createTables) {
            finishInstallation($db);
        }
?>
                    <h1>Wohoo</h1>
                    <h2>System ist konfiguriert</h2>
                    <h4>Jetzt nur noch Mitgliedsdaten hochladen...<br />... und schon kann die Akkreditierung beginnen!</h4>
                    <h4 id="timer"></h4>

                    <script>
                        var count=5;
                        var counter=setInterval(timer, 1000); // 1000 will run it every 1 second
                        function timer() {
                            count=count-1;
                            if (count < 0) {
                                clearInterval(counter);
                                // counter ended, redirect to upload
                                window.location = "/upload.php";
                                return;
                            }
                            // Showing the number of seconds
                            document.getElementById("timer").innerHTML=count;
                        }
                    </script>
<?php
    } catch (InvalidArgumentException | AuthFileException $error) {
        errmsg(escapeHtml($error->getMessage()));
    } catch (\Throwable $t) {
        echo "Konnte keine Datenbank-Verbindung herstellen";
    }
?>
                </div>
<?php
} else {
    $db_configured = false;
    $db_connected = false;
    $adminuser = NULL;
    $adminuserlogin = "";
    if (is_array($initialSettings)) {
        try {
            $db = new mydb();
            $db_configured = true;
            if ( $db->query("SHOW TABLES LIKE 'tbluser'")->rowCount() !== 0 ) {
                $db_connected = true;
                $adminquery=$db->prepare("SELECT login FROM tbluser WHERE rolle = :role LIMIT 1");
                $adminquery->execute(array('role' => AKK_ROLE_ADMIN));
                $adminuser=$adminquery->fetch();
                if ($adminuser !== false) {
                    $adminuserlogin = $adminuser['login'];
                }
            }
        } catch (\Throwable $t) {
            // Konnte keine Datenbank-Verbindung herstellen;
        }
    }

    $settings = @parse_ini_file('akk.ini', TRUE);
    $settings = is_array($settings) ? $settings : array();
    $settings['akk'] = $settings['akk'] ?? array();
    $settings['database'] = $settings['database'] ?? array();
    $akk = (object)$settings['akk'];
    $event_configured = (!empty($akk->Veranstaltung)&&!empty($akk->startdate)&&!empty($akk->enddate)&&!empty($akk->Ort)&&!empty($akk->Ebene)&&($akk->PT==1||$akk->AV==1));
    if ($databaseError !== '') {
        // Die Eingaben bleiben stehen, nur das Passwort nicht.
        $formSettings = is_array($formSettings) ? $formSettings : array();
        $formSettings['database'] = array_diff_key($databaseInput, array('password' => ''));
        $settings['akk'] = is_array($_POST['akk'] ?? null) ? $_POST['akk'] : array();
        $formSettings['akk'] = $settings['akk'];
        $adminuserlogin = $adminUser ?? $adminuserlogin;
    }
    if ($eventDateError !== '') {
        $formSettings = is_array($formSettings) ? $formSettings : array();
        $formSettings['akk'] = is_array($formSettings['akk'] ?? null) ? $formSettings['akk'] : array();
        foreach (array('startdate', 'enddate') as $key) {
            $value = is_array($_POST['akk'] ?? null) ? ($_POST['akk'][$key] ?? null) : null;
            if (is_string($value)) {
                $formSettings['akk'][$key] = $value;
            }
        }
    }
    $startDate = parseDate($formSettings['akk']['startdate'] ?? '');
    $startDate = is_string($startDate) ? $startDate : '';
    $endDate = parseDate($formSettings['akk']['enddate'] ?? '');
    $endDate = is_string($endDate) ? $endDate : '';

?>
                <h2>Installation</h2>
                <?php if ($configured && isset($db)) { warnUnsafeDatabaseRoot($db); } ?>
                <?php if ($databaseConnectionError && $databaseError === '') { ?><div class="alert alert-danger">Die Datenbankverbindung konnte nicht hergestellt werden. Bitte prüfe die Einstellungen.</div><?php } ?>
                <?php if ($databaseError !== '') { ?><div class="alert alert-danger"><?=escapeHtml($databaseError);?></div><?php } ?>
                <?php if ($eventDateError !== '') { ?><div class="alert alert-danger"><?=escapeHtml($eventDateError);?></div><?php } ?>
                <?php if ($adminError !== '') { ?><div class="alert alert-danger"><?=escapeHtml($adminError);?></div><?php } ?>
                <form action="" method="post" class="form-horizontal">

                    <div class="panel-group" id="accordion" role="tablist" aria-multiselectable="true">
                        <div class="panel panel-default">
                            <div class="panel-heading" role="tab" id="headingOne">
                                <h4 class="panel-title">
                                    <a role="button" data-toggle="collapse" data-parent="#accordion" href="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                                        Datenbank
                                    </a>
                                    <span class="label label-<?=($db_connected)?'success':'default';?> pull-right"><?=(!$db_configured)?'Nicht ':'';?>Konfiguriert und <?=((!$db_connected)?'noch nicht Eingerichtet':'Verbunden');?></span>
                                </h4>
                            </div>
                            <div id="collapseOne" class="panel-collapse collapse<?=($db_configured && $databaseError === '')?'':' in';?>" role="tabpanel" aria-labelledby="headingOne">
                                <div class="panel-body">
                                    <div class="form-group">
                                        <label class="col-sm-2 control-label" for="database[driver]">Treiber:</label>
                                        <div class="col-sm-10">
                                            <select name='database[driver]' id='database_driver' class="form-control" disabled>
<?php
    $availableDrivers = PDO::getAvailableDrivers();
    foreach ($availableDrivers AS $driver) {
?>                                                <option <?=selected($settings['database'],"driver",$driver);?>><?=$driver;?></option>
<?php
    }
?>
                                            </select>
                                            <span id="helpBlock" class="help-block">
                                                Momentan wird nur mysql unterstützt.
                                            </span>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="col-sm-2 control-label" for="database[host]">Host:</label>
                                        <div class="col-sm-10">
                                            <input class="form-control" type="text" name="database[host]" value="<?=escapeConfigValue($formSettings, 'database', 'host');?>" placeholder="localhost">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="col-sm-2 control-label" for="database[db]">Datenbank:</label>
                                        <div class="col-sm-10">
                                            <input class="form-control" type="text" name="database[db]" value="<?=escapeConfigValue($formSettings, 'database', 'db');?>" placeholder="akk">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="col-sm-2 control-label" for="database[username]">Username:</label>
                                        <div class="col-sm-10">
                                            <input class="form-control" type="text" name="database[username]" value="<?=escapeConfigValue($formSettings, 'database', 'username');?>" placeholder="akk">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="col-sm-2 control-label" for="database[password]">Password:</label>
                                        <div class="col-sm-10">
                                            <input class="form-control" type="password" name="database[password]" autocomplete="new-password" placeholder="<?=($storedPassword !== '')?'unverändert':'';?>">
                                            <span class="help-block">
                                                Passwort des bestehenden Datenbank-Benutzers. Es wird hier nur eingetragen, nicht in der Datenbank geändert.
                                                <?=($storedPassword !== '')?'Leer lassen, um das gespeicherte Passwort zu behalten.':'';?>
                                            </span>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>
                        <div class="panel panel-default">
                            <div class="panel-heading" role="tab" id="headingTwo">
                                <h4 class="panel-title">
                                    <a role="button" data-toggle="collapse" data-parent="#accordion" href="#collapseTwo" aria-expanded="true" aria-controls="collapseTwo">
                                        Veranstaltung
                                    </a>
                                    <span class="label label-<?=($event_configured)?'success':'default';?> pull-right"><?=($event_configured)?'':'Nicht ';?>Konfiguriert</span>
                                </h4>
                            </div>
                            <div id="collapseTwo" class="panel-collapse collapse<?=($eventDateError !== '' || (!$recoverMode && !$event_configured))?' in':'';?>" role="tabpanel" aria-labelledby="headingTwo">
                                <div class="panel-body">

                                    <div class="form-group">
                                        <label class="col-sm-2 control-label" for="akk[Veranstaltung]">Veranstaltung:</label>
                                        <div class="col-sm-10">
                                            <input class="form-control" type="text" name="akk[Veranstaltung]" value="<?=escapeConfigValue($formSettings, 'akk', 'Veranstaltung');?>" placeholder="">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="col-sm-2 control-label" for="akk[startdate]">Startdatum:</label>
                                        <div class="col-sm-10">
                                            <input class="form-control" type="date" name="akk[startdate]" value="<?=escapeHtml($startDate);?>">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="col-sm-2 control-label" for="akk[enddate">Enddatum:</label>
                                        <div class="col-sm-10">
                                            <input class="form-control" type="date" name="akk[enddate]" value="<?=escapeHtml($endDate);?>">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="col-sm-2 control-label" for="akk[Ort]">Ort:</label>
                                        <div class="col-sm-10">
                                            <input class="form-control" type="text" name="akk[Ort]" value="<?=escapeConfigValue($formSettings, 'akk', 'Ort');?>" placeholder="Berlin">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="col-sm-2 control-label" for="akk[Ebene]">Ebene:</label>
                                        <div class="col-sm-10">
                                            <select name='akk[Ebene]' id='akk_Ebene' class='form-control'>
                                                <option <?=selected($settings['akk'],"Ebene","BV");?> value='BV'>Bund</option>
                                                <option <?=selected($settings['akk'],"Ebene","LV");?> value='LV'>Land</option>
                                                <option <?=selected($settings['akk'],"Ebene","KV");?> value='KV'>Kreis</option>
                                                <option <?=selected($settings['akk'],"Ebene","EP");?> value='EP'>Europa Parlament</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="form-group" id="akk_av_wrapper">
                                        <label class="col-sm-2 control-label">Typ:</label>
                                        <div class="col-sm-10">
                                            <div class="checkbox">
                                                <label>
                                                    <input type="checkbox" name="akk[PT]" value="1" <?=checked($settings['akk'],"PT","1");?> />
                                                    Parteitag
                                                </label>
                                            </div>
                                            <div class="checkbox">
                                                <label>
                                                    <input type="checkbox" name="akk[AV]" value="1" <?=checked($settings['akk'],"AV","1");?> />
                                                    Aufstellungsversammlung
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>
                        <div class="panel panel-default">
                            <div class="panel-heading" role="tab" id="headingThree">
                                <h4 class="panel-title">
                                    <a role="button" data-toggle="collapse" data-parent="#accordion" href="#collapseThree" aria-expanded="true" aria-controls="collapseThree">
                                        Administrator
                                    </a>
                                    <span class="label label-<?=($adminuser)?'success':'danger';?> pull-right"><?=($recoverMode)?'Wiederherstellung erforderlich':(($adminuser)?'Vorhanden':'Nicht vorhanden');?></span>
                                </h4>
                            </div>
                            <div id="collapseThree" class="panel-collapse collapse<?=($recoverMode || !$db_connected || $adminError !== '')?' in':'';?>" role="tabpanel" aria-labelledby="headingThree">
                                <div class="panel-body">
                                    <?php if ($recoverMode) { ?>
                                    <input type="hidden" name="token" value="<?=escapeHtml($_SESSION['recovery_token']);?>">
                                    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && $recoveryReplaceUsers && ($_POST['confirm_users'] ?? '') !== '1') { ?><div class="alert alert-danger">Die Neuerstellung der Benutzertabelle wurde nicht bestätigt.</div><?php } ?>
                                    <p>Die Benutzer in der Datenbank werden anhand der Apache-Passwortdatei wiederhergestellt; Konten ohne Passwort werden entfernt.</p>
                                    <p>Rollen werden neu gesetzt: Der aktuelle Benutzer erhält Rolle "<?=AKK_ROLE_ADMIN . ' - ' . pRolleText(AKK_ROLE_ADMIN);?>", alle übrigen Apache-Konten erhalten Rolle "<?=AKK_ROLE_BLOCKED . ' - ' . pRolleText(AKK_ROLE_BLOCKED);?>".</p>
                                    <?php if ($recoveryReplaceUsers) { ?>
                                        <div class="checkbox">
                                            <label><input type="checkbox" name="confirm_users" value="1" required> Ich bestätige, dass die bestehende Benutzertabelle gelöscht und neu angelegt wird.</label>
                                        </div>
                                    <?php } ?>
                                    <?php } ?>
                                    <div class="form-group">
                                        <label class="col-sm-2 control-label" for="admin[username]">Benutzername:</label>
                                        <div class="col-sm-10">
                                            <input class="form-control" type="text" name="admin[username]" value="<?=escapeHtml($recoverMode ? $recoveryUser : $adminuserlogin);?>" placeholder="" <?=($recoverMode)?'readonly':'';?> >
                                        </div>
                                    </div>

                                    <?php if (!$recoverMode) { ?>
                                    <div class="form-group">
                                        <label class="col-sm-2 control-label" for="admin[password]">Passwort:</label>
                                        <div class="col-sm-10">
                                            <input class="form-control" type="password" name="admin[password]" value="" placeholder="">
                                        </div>
                                    </div>
                                    <?php } ?>

                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="col-sm-offset-2 col-sm-10">
                            <button type="submit" class="btn btn-primary"><?=($recoverMode)?'Benutzer übernehmen und Administrator setzen':'Einrichten';?></button>
                        </div>
                    </div>

                </form>
<?php
}
?>
                <script src="/js/jquery.min.js"></script>
                <script src="/js/bootstrap.min.js" ></script>
            </div><!-- /.container -->
        </div><!-- /.content -->
    </body>
</html>
