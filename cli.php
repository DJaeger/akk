<?php
// Die Datei liegt im Webroot, darf dort aber nicht ausführbar sein.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

ini_set('include_path', __DIR__ . '/inc');

include("db.php");

include_once("passwdfkt.php");

include_once("setup.php");

const CLI_OK = 0;
const CLI_ERROR = 1;
const CLI_USAGE = 2;
const CLI_ACTION_REQUIRED = 3;

const CLI_HELP = <<<'TEXT'
Aufruf: php cli.php <Befehl> [Optionen]

Befehle:
  install [--admin=NAME] [--if-empty]
                          Richtet eine leere Datenbank mit den Werten aus
                          inc/akk.ini ein. Das Passwort des Administrators
                          (Standardname: admin) wird von stdin gelesen.
                          Mit --if-empty ist eine bereits gefüllte Datenbank
                          kein Fehler, sie bleibt unverändert.
  upgrade                 Bringt das Datenbankschema auf den aktuellen Stand.
  recreate [--yes]        Löscht alle Mitglieder, Akkreditierungen, Zahlungen und
                          Adressänderungen und legt die Tabellen neu an. Benutzer
                          bleiben erhalten. --yes überspringt die Rückfrage.
  status                  Zeigt den Zustand der Datenbank.
  help                    Zeigt diese Hilfe.

Exit-Codes: 0 = erfolgreich bzw. aktuell, 1 = Fehler, 2 = falscher Aufruf,
3 = Einrichtung oder Upgrade erforderlich (nur status)

TEXT;

function cliPrint($message) {
    fwrite(STDOUT, $message . "\n");
}

function cliCheckConfig($complete) {
    $settings = @parse_ini_file(__DIR__ . '/inc/akk.ini', true);
    if ($settings === false) {
        throw new RuntimeException('inc/akk.ini fehlt, ist nicht lesbar oder enthält eine ungültige INI-Syntax.');
    }
    $required = array('database' => array('driver', 'host', 'db', 'username', 'password'));
    if ($complete) {
        $required['akk'] = array('Veranstaltung', 'startdate', 'enddate', 'Ort', 'Ebene', 'PT', 'AV');
        $required['system'] = array('rootdir');
    }
    $notEmpty = array('driver', 'host', 'db', 'username', 'rootdir');
    foreach ($required as $section => $keys) {
        foreach ($keys as $key) {
            $value = $settings[$section][$key] ?? null;
            if (!is_string($value) || ($value === '' && in_array($key, $notEmpty, true))) {
                throw new RuntimeException('In inc/akk.ini fehlt der Eintrag ' . $key . ' im Abschnitt [' . $section . '].');
            }
        }
    }
    if ($complete) {
        foreach (array('startdate', 'enddate') as $key) {
            if (parseDate($settings['akk'][$key]) === false) {
                throw new RuntimeException('In inc/akk.ini muss ' . $key . ' ein gültiges Datum im Format TT.MM.JJJJ oder JJJJ-MM-TT sein.');
            }
        }
    }
}

function cliConnect() {
    try {
        $db = new mydb();
    } catch (PDOException $error) {
        throw new RuntimeException('Keine Datenbankverbindung: ' . $error->getMessage());
    }
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    return $db;
}

function cliSchemaVersion($db) {
    if (schemaDatabaseEmpty($db)) {
        throw new RuntimeException('Die Datenbank ist leer. Richte sie zuerst mit "php cli.php install" ein.');
    }
    $version = schemaVersion($db);
    if ($version !== null && $version > AKK_SCHEMA_VERSION) {
        throw new RuntimeException('Die Datenbank verwendet die neuere Schema-Version ' . $version . '. Bitte aktualisiere das Akk-Tool.');
    }
    return $version;
}

function cliReadPassword() {
    $terminal = stream_isatty(STDIN);
    if ($terminal) {
        fwrite(STDERR, 'Passwort des Administrators: ');
        shell_exec('stty -echo');
    }
    $line = fgets(STDIN);
    if ($terminal) {
        shell_exec('stty echo');
        fwrite(STDERR, "\n");
    }
    return $line === false ? '' : rtrim($line, "\r\n");
}

function cliInstall($login, $ifEmpty) {
    global $info, $pass_err, $username_err;

    cliCheckConfig(false);
    $db = cliConnect();
    if (!schemaDatabaseEmpty($db)) {
        if ($ifEmpty) {
            cliPrint('Die Datenbank ist nicht leer und bleibt unverändert.');
            return CLI_OK;
        }
        throw new RuntimeException('Die Datenbank ist nicht leer. Für bestehende Datenbanken gibt es "upgrade" und "recreate".');
    }
    cliCheckConfig(true);
    if (!pIsValidUsername($login)) {
        throw new RuntimeException($username_err . '.');
    }
    $password = cliReadPassword();
    if ($password === '') {
        throw new RuntimeException('Es wurde kein Passwort über stdin übergeben.');
    }
    if (!pIsValidPassword($password)) {
        throw new RuntimeException($pass_err . '.');
    }
    // createAdministrator() liest die Pfade aus der globalen Variable $info.
    $info = new allginfo(1, false);
    prepareAuthFiles($info);

    cliPrint('Erstelle Datenbank-Tabellen neu.');
    cliRecreateTables($db, false);
    createAdministrator($db, $login, $password, 'cliPrint');
    finishInstallation($db);
    cliPrint('Die Einrichtung ist abgeschlossen (Schema-Version ' . AKK_SCHEMA_VERSION . ').');
    return CLI_OK;
}

function cliRecreateTables($db, $preserveUsers) {
    ob_start();
    try {
        recreateTables($db, $preserveUsers);
    } finally {
        ob_end_clean();
    }
}

function cliUpgrade() {
    cliCheckConfig(false);
    $db = cliConnect();
    $version = cliSchemaVersion($db);
    if ($version === AKK_SCHEMA_VERSION) {
        cliPrint('Die Datenbank ist bereits aktuell (Schema-Version ' . $version . ').');
        return CLI_OK;
    }
    try {
        runSchemaUpgrades($db);
    } catch (Throwable $error) {
        throw new RuntimeException('Das Upgrade ist fehlgeschlagen: ' . $error->getMessage() . "\n"
            . 'Lässt sich die Ursache nicht beheben, legt "php cli.php recreate" die Tabellen neu an. Dabei gehen alle Mitgliedsdaten verloren.');
    }
    cliPrint('Das Upgrade von Schema-Version ' . ($version ?? 0) . ' auf ' . AKK_SCHEMA_VERSION . ' ist abgeschlossen.');
    return CLI_OK;
}

function cliRecreate($confirmed) {
    cliCheckConfig(false);
    $db = cliConnect();
    cliSchemaVersion($db);
    if (schemaRecoveryRequired($db)) {
        throw new RuntimeException('Es gibt keinen Administrator. Stelle ihn zuerst über /install.php wieder her.');
    }
    if (!$confirmed) {
        if (!stream_isatty(STDIN)) {
            throw new RuntimeException('Ohne Terminal muss das Löschen mit --yes bestätigt werden.');
        }
        $name = $db->query('SELECT DATABASE()')->fetchColumn();
        fwrite(STDERR, 'Alle Mitglieder, Akkreditierungen, Zahlungen und Adressänderungen in "' . $name . "\" werden gelöscht.\n"
            . 'Gib zur Bestätigung den Namen der Datenbank ein: ');
        if (rtrim((string)fgets(STDIN), "\r\n") !== $name) {
            throw new RuntimeException('Abgebrochen, es wurde nichts geändert.');
        }
    }
    $lock = schemaLock($db);
    try {
        // Während der Rückfrage kann sich die Datenbank geändert haben.
        cliSchemaVersion($db);
        cliRecreateTables($db, true);
    } finally {
        schemaUnlock($db, $lock);
    }
    cliPrint('Die Fachtabellen wurden neu erstellt (Schema-Version ' . AKK_SCHEMA_VERSION . ').');
    return CLI_OK;
}

function cliStatus() {
    cliCheckConfig(false);
    $db = cliConnect();
    if (schemaDatabaseEmpty($db)) {
        cliPrint('Die Datenbank ist leer und muss eingerichtet werden.');
        return CLI_ACTION_REQUIRED;
    }
    $version = cliSchemaVersion($db);
    cliPrint('Schema-Version: ' . ($version ?? 'nicht gesetzt') . ', erwartet: ' . AKK_SCHEMA_VERSION);
    $result = CLI_OK;
    if ($version !== AKK_SCHEMA_VERSION) {
        cliPrint('Ein Upgrade ist erforderlich.');
        $result = CLI_ACTION_REQUIRED;
    }
    if (schemaRecoveryRequired($db)) {
        cliPrint('Es gibt keinen Administrator. Er lässt sich über /install.php wiederherstellen.');
        $result = CLI_ACTION_REQUIRED;
    }
    return $result;
}

function cliRun($arguments) {
    $command = array_shift($arguments);
    if (in_array($command, array('help', '--help', '-h'), true)) {
        fwrite(STDOUT, CLI_HELP);
        return CLI_OK;
    }
    $login = 'admin';
    $ifEmpty = false;
    $confirmed = false;
    $valid = in_array($command, array('install', 'upgrade', 'recreate', 'status'), true);
    foreach ($arguments as $argument) {
        if ($command === 'install' && strpos($argument, '--admin=') === 0) {
            $login = substr($argument, strlen('--admin='));
        } elseif ($command === 'install' && $argument === '--if-empty') {
            $ifEmpty = true;
        } elseif ($command === 'recreate' && $argument === '--yes') {
            $confirmed = true;
        } else {
            $valid = false;
        }
    }
    if (!$valid) {
        fwrite(STDERR, CLI_HELP);
        return CLI_USAGE;
    }
    try {
        switch ($command) {
            case 'install':
                return cliInstall($login, $ifEmpty);
            case 'upgrade':
                return cliUpgrade();
            case 'recreate':
                return cliRecreate($confirmed);
            default:
                return cliStatus();
        }
    } catch (Throwable $error) {
        fwrite(STDERR, 'Fehler: ' . $error->getMessage() . "\n");
        return CLI_ERROR;
    }
}

exit(cliRun(array_slice($_SERVER['argv'], 1)));
