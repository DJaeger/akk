<?php
ini_set('include_path', 'inc');
include('db.php');

session_start();
header('Content-Type: text/html; charset=utf-8');

$installNotice = '';
$message = '';
$success = '';
$version = null;
try {
    $db = new mydb();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $schemaId = hash('sha256', serialize($db->query('SELECT @@hostname, @@port, DATABASE()')->fetch(PDO::FETCH_NUM)));
    if (schemaDatabaseEmpty($db)) {
        $installNotice = 'Die Datenbank ist leer und muss zuerst eingerichtet werden.';
    } else {
        $user = $_SERVER['REMOTE_USER'] ?? '';
        if ($user === '') {
            http_response_code(403);
            exit('Eine Anmeldung über Apache ist erforderlich.');
        }
        if (schemaRecoveryRequired($db)) {
            $installNotice = 'Der Administrator muss zuerst wiederhergestellt werden.';
        }
    }
    if ($installNotice === '') {
        $query = $db->prepare('SELECT rolle FROM tbluser WHERE login = :login');
        $query->execute(array('login' => $user));
        $roles = $query->fetchAll(PDO::FETCH_COLUMN);
        if (count($roles) !== 1 || (int)$roles[0] !== 9) {
            http_response_code(403);
            exit('Nur ein Administrator darf das Upgrade durchführen.');
        }
        if (empty($_SESSION['schema_token'])) {
            $_SESSION['schema_token'] = bin2hex(random_bytes(32));
        }
        try {
            $version = schemaVersion($db);
        } catch (Throwable $error) {
            $message = 'Die Schema-Version konnte nicht gelesen werden.';
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['schema_token'], $_POST['token'] ?? '')) {
                http_response_code(403);
                exit('Ungültige Anfrage.');
            }
            if ($version !== null && $version > AKK_SCHEMA_VERSION) {
                throw new RuntimeException('Die Datenbank verwendet eine neuere Schema-Version.');
            }
            try {
                if (($_POST['action'] ?? '') === 'upgrade') {
                    runSchemaUpgrades($db);
                    $success = 'Das Datenbank-Upgrade wurde erfolgreich abgeschlossen.';
                } elseif (($_POST['action'] ?? '') === 'recreate' && ($_SESSION['schema_upgrade_failed'] ?? '') === $schemaId && ($_POST['confirm'] ?? '') === '1') {
                    $lock = schemaLock($db);
                    try {
                        $current = schemaVersion($db);
                        if (($current ?? 0) !== 0) {
                            throw new RuntimeException('Die Schema-Version hat sich geändert.');
                        }
                        ob_start();
                        try {
                            recreateTables($db, true);
                        } finally {
                            ob_end_clean();
                        }
                    } finally {
                        schemaUnlock($db, $lock);
                    }
                    $success = 'Die Fachtabellen wurden erfolgreich neu erstellt.';
                } else {
                    throw new RuntimeException('Die Neuerstellung wurde nicht bestätigt.');
                }
                unset($_SESSION['schema_upgrade_failed'], $_SESSION['schema_token']);
                $version = AKK_SCHEMA_VERSION;
            } catch (Throwable $error) {
                $_SESSION['schema_upgrade_failed'] = $schemaId;
                $message = $error->getMessage();
                $version = null;
            }
        }
    }
} catch (Throwable $error) {
    http_response_code(503);
    exit('Das Datenbank-Upgrade ist nicht verfügbar.');
}
?>
<!DOCTYPE html>
<html lang="de">
    <head>
        <meta http-equiv="content-type" content="text/html; charset=utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Akk Datenbank-Upgrade</title>
        <link rel="shortcut icon" href="/favicon.ico">
        <link rel="stylesheet" type="text/css" href="/css/akk.css" media="screen">
        <link rel="stylesheet" type="text/css" href="/css/print.css" media="print">
        <link rel="stylesheet" type="text/css" href="/css/bootstrap.min.css" media="screen">
        <link rel="stylesheet" type="text/css" href="/css/bootstrap-orange-diff.css" media="screen">
        <link rel="stylesheet" type="text/css" href="/css/bootstrap-akk.css" media="screen">
        <link rel="stylesheet" type="text/css" href="/css/font-awesome.min.css" media="screen">
    </head>
    <body>
        <div class="navbar navbar-fixed-top">
            <div class="container">
                <div class="navbar-header">
                    <a class="navbar-brand logo" href="https://piraten.tools/">
                        <img src="/img/piratentools-logo.png">
                    </a>
                    <a class="navbar-brand" href="/">Akk</a>
                </div>
            </div>
        </div>
        <div class="content">
            <div class="container">
                <h2>Datenbank-Upgrade</h2>
                <?php if ($message !== '') { ?><div class="alert alert-danger"><?=escapeHtml($message);?></div><?php } ?>
                <?php if ($installNotice !== '') { ?>
                    <div class="alert alert-warning"><?=escapeHtml($installNotice);?></div>
                    <a href="/install.php" class="btn btn-primary">Zur Einrichtung</a>
                <?php } elseif ($version === AKK_SCHEMA_VERSION) { ?>
                    <div class="alert alert-success"><?=escapeHtml($success !== '' ? $success : 'Die Datenbank ist bereits aktuell. Ein Upgrade ist nicht erforderlich.');?></div>
                    <a href="/" class="btn btn-primary">Zur Anwendung</a>
                <?php } elseif ($version !== null && $version > AKK_SCHEMA_VERSION) { ?>
                    <p>Die Datenbank verwendet eine neuere Schema-Version. Bitte aktualisiere das Akk-Tool.</p>
                <?php } else { ?>
                    <p>Bitte sichere die Datenbank vor dem Upgrade.</p>
                    <form method="post">
                        <input type="hidden" name="token" value="<?=escapeHtml($_SESSION['schema_token']);?>">
                        <button type="submit" name="action" value="upgrade" class="btn btn-primary">Upgrade starten</button>
                    </form>
                    <?php if (($_SESSION['schema_upgrade_failed'] ?? '') === $schemaId) { ?>
                        <h2>Fachtabellen neu erstellen</h2>
                        <p>Dies löscht alle Mitglieder, Akkreditierungen, Zahlungen und Adressänderungen. Benutzer und Passwortdatei bleiben erhalten.</p>
                        <form method="post">
                            <input type="hidden" name="token" value="<?=escapeHtml($_SESSION['schema_token']);?>">
                            <div class="checkbox">
                                <label><input type="checkbox" name="confirm" value="1" required> Ich bestätige, dass die Fachtabellen gelöscht und neu erstellt werden.</label>
                            </div>
                            <button type="submit" name="action" value="recreate" class="btn btn-danger">Fachtabellen neu erstellen</button>
                        </form>
                    <?php } ?>
                <?php } ?>
            </div>
        </div>
        <script src="/js/jquery.min.js"></script>
        <script src="/js/bootstrap.min.js"></script>
    </body>
</html>