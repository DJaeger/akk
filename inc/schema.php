<?php

require_once __DIR__ . '/const.php';

const AKK_SCHEMA_VERSION = 2;

class SchemaUpgradeRequired extends RuntimeException {
    public $version;

    function __construct($version = null) {
        $this->version = $version;
        parent::__construct('Das Datenbankschema ist nicht kompatibel.');
    }
}

class SchemaUserRecoveryRequired extends RuntimeException {
}

/** Returns the stored schema version, or null when no version marker exists. */
function schemaVersion($db) {
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    try {
        $version = $db->query('SELECT version FROM tblschema WHERE id = 1')->fetchColumn();
    } catch (PDOException $error) {
        if (($error->errorInfo[1] ?? null) == 1146) {
            return null;
        }
        throw $error;
    }
    if ($version === false) {
        return null;
    }
    if (!ctype_digit((string)$version)) {
        throw new RuntimeException('Ungültige Schema-Version.');
    }
    return (int)$version;
}

function schemaMigrations($directories = null) {
    if ($directories === null) {
        $directories = array(__DIR__ . '/schema-upgrades');
    }
    $migrations = array();
    foreach ($directories as $directory) {
        foreach (glob(rtrim($directory, '/\\') . '/v*.php') ?: array() as $file) {
            if (!preg_match('/^v([1-9][0-9]*)\.php$/', basename($file), $match)) {
                continue;
            }
            $version = (int)$match[1];
            $function = 'upgradeSchemaToV' . $version;
            if (isset($migrations[$version])) {
                throw new RuntimeException('Mehrere Schema-Migrationen für Version ' . $version . ' gefunden.');
            }
            require_once $file;
            if (!function_exists($function)) {
                throw new RuntimeException('Die Schema-Migration ' . basename($file) . ' definiert ' . $function . ' nicht.');
            }
            $migrations[$version] = $function;
        }
    }
    ksort($migrations, SORT_NUMERIC);
    return $migrations;
}

function requireCurrentSchema($db) {
    try {
        $version = schemaVersion($db);
    } catch (Throwable $error) {
        throw new SchemaUpgradeRequired();
    }
    if ($version !== AKK_SCHEMA_VERSION) {
        throw new SchemaUpgradeRequired($version);
    }
}

function schemaColumns($db) {
    $columns = array();
    $query = $db->query("SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()");
    foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $column) {
        $columns[strtolower($column['TABLE_NAME'])][strtolower($column['COLUMN_NAME'])] = $column;
    }
    return $columns;
}

function schemaLock($db) {
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $name = 'akk-schema-' . substr(hash('sha256', $db->query('SELECT DATABASE()')->fetchColumn()), 0, 40);
    $query = $db->prepare('SELECT GET_LOCK(:name, 0)');
    $query->execute(array('name' => $name));
    if ($query->fetchColumn() != 1) {
        throw new RuntimeException('Ein anderes Schema-Upgrade läuft bereits.');
    }
    return $name;
}

function schemaUnlock($db, $name) {
    $query = $db->prepare('SELECT RELEASE_LOCK(:name)');
    $query->execute(array('name' => $name));
}

function markSchemaVersion($db, $version) {
    $db->exec('CREATE TABLE IF NOT EXISTS tblschema (id tinyint unsigned NOT NULL PRIMARY KEY, version int unsigned NOT NULL)');
    $db->exec('INSERT INTO tblschema (id, version) VALUES (1, ' . (int)$version . ') ON DUPLICATE KEY UPDATE version = VALUES(version)');
}

function runSchemaUpgrades($db, $directories = null, $targetVersion = AKK_SCHEMA_VERSION) {
    if (!is_int($targetVersion) || $targetVersion < 1) {
        throw new InvalidArgumentException('Ungültige Code-Schema-Version.');
    }
    $version = schemaVersion($db) ?? 0;
    if ($version > $targetVersion) {
        throw new RuntimeException('Die Datenbank verwendet eine neuere Schema-Version.');
    }
    if ($version === $targetVersion) {
        return;
    }

    $migrations = schemaMigrations($directories);
    foreach ($migrations as $version => $migration) {
        if ($version > $targetVersion) {
            throw new RuntimeException('Die Migrationsdateien enthalten eine höhere Version als der Code-Stand.');
        }
    }

    $lock = schemaLock($db);
    try {
        $version = schemaVersion($db) ?? 0;
        if ($version > $targetVersion) {
            throw new RuntimeException('Die Datenbank verwendet eine neuere Schema-Version.');
        }
        for ($nextVersion = $version + 1; $nextVersion <= $targetVersion; $nextVersion++) {
            if (!isset($migrations[$nextVersion])) {
                throw new RuntimeException('Für Schema-Version ' . $nextVersion . ' ist kein Upgrade verfügbar.');
            }
            $migrations[$nextVersion]($db);
            markSchemaVersion($db, $nextVersion);
            if (schemaVersion($db) !== $nextVersion) {
                throw new RuntimeException('Die Schema-Migration hat ihre Zielversion nicht erreicht.');
            }
        }
    } finally {
        schemaUnlock($db, $lock);
    }
}

function schemaDatabaseEmpty($db) {
    return $db->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchColumn() == 0;
}

function schemaUserUsable($db) {
    try {
        $query = $db->prepare("SELECT login, name, rolle FROM tbluser WHERE rolle = :role AND login IS NOT NULL AND login <> '' LIMIT 1");
        $query->execute(array('role' => AKK_ROLE_ADMIN));
        return $query->fetch(PDO::FETCH_ASSOC) !== false;
    } catch (PDOException $error) {
        if (in_array($error->errorInfo[1] ?? null, array(1054, 1146))) {
            return false;
        }
        throw $error;
    }
}

function schemaUserIsAdministrator($db, $login) {
    if (!is_string($login) || $login === '') {
        return false;
    }
    $query = $db->prepare('SELECT rolle FROM tbluser WHERE login = :login');
    $query->execute(array('login' => $login));
    $roles = $query->fetchAll(PDO::FETCH_COLUMN);
    return count($roles) === 1 && (int)$roles[0] === AKK_ROLE_ADMIN;
}

function schemaUserTableValid($columns) {
    foreach (array('login' => 'varchar(20)', 'name' => 'varchar(60)', 'rolle' => 'int') as $name => $type) {
        if (!isset($columns['tbluser'][$name])) {
            return false;
        }
        $actualType = preg_replace('/\bint\(\d+\)/', 'int', strtolower($columns['tbluser'][$name]['COLUMN_TYPE']));
        if ($actualType !== $type) {
            return false;
        }
    }
    return true;
}

function schemaRecoveryRequired($db) {
    return !schemaUserTableValid(schemaColumns($db)) || !schemaUserUsable($db);
}

function createUserTable($db) {
    $db->exec('CREATE TABLE tbluser (login varchar(20), name varchar(60), rolle int)');
    $db->exec('CREATE UNIQUE INDEX iuser01 ON tbluser (name)');
}

function schemaPasswordFileUsers($path) {
    $file = @fopen($path, 'r');
    if ($file === false) {
        throw new RuntimeException('Die Passwortdatei kann nicht gelesen werden.');
    }
    $users = array();
    try {
        while (($line = fgets($file)) !== false) {
            $line = rtrim($line, "\r\n");
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            $separator = strpos($line, ':');
            $login = $separator === false ? '' : substr($line, 0, $separator);
            if (!preg_match('/^[0-9a-zA-ZäöüÄÖÜß]{1,20}$/u', $login)) {
                throw new RuntimeException('Die Passwortdatei enthält einen ungültigen Benutzernamen.');
            }
            $users[$login] = true;
        }
    } finally {
        fclose($file);
    }
    return array_keys($users);
}

function synchronizeSchemaPasswordUsers($db, $users, $administrator) {
    $users[] = $administrator;
    $users = array_values(array_unique($users));
    foreach ($users as $login) {
        if (!preg_match('/^[0-9a-zA-ZäöüÄÖÜß]{1,20}$/u', $login)) {
            throw new RuntimeException('Die Apache-Anmeldung enthält einen ungültigen Benutzernamen.');
        }
    }

    $expectedUsers = array_fill_keys($users, true);
    $existingUsers = $db->query('SELECT login FROM tbluser')->fetchAll(PDO::FETCH_COLUMN);
    $delete = $db->prepare('DELETE FROM tbluser WHERE login = :login');
    foreach ($existingUsers as $login) {
        if (!isset($expectedUsers[$login])) {
            $delete->execute(array('login' => $login));
        }
    }

    $loginQuery = $db->prepare('SELECT COUNT(*) FROM tbluser WHERE login = :login');
    $nameQuery = $db->prepare('SELECT COUNT(*) FROM tbluser WHERE name = :name');
    $insert = $db->prepare('INSERT INTO tbluser (login, name, rolle) VALUES (:login, :name, :role)');
    $setLocked = $db->prepare('UPDATE tbluser SET rolle = :role WHERE login = :login');
    foreach ($users as $login) {
        $loginQuery->execute(array('login' => $login));
        $count = (int)$loginQuery->fetchColumn();
        if ($count > 1) {
            throw new RuntimeException('Ein Benutzer ist mehrfach in der Datenbank vorhanden: ' . $login);
        }
        if ($count === 1) {
            $setLocked->execute(array('login' => $login, 'role' => AKK_ROLE_BLOCKED));
            continue;
        }
        $name = $login;
        $suffix = 1;
        do {
            $nameQuery->execute(array('name' => $name));
            if ((int)$nameQuery->fetchColumn() === 0) {
                break;
            }
            $name = $login . ' (gesperrt ' . $suffix++ . ')';
        } while (true);
        $insert->execute(array('login' => $login, 'name' => $name, 'role' => AKK_ROLE_BLOCKED));
    }

    $setAdministrator = $db->prepare('UPDATE tbluser SET rolle = :role WHERE login = :login');
    $setAdministrator->execute(array('login' => $administrator, 'role' => AKK_ROLE_ADMIN));
}

function restoreSchemaAdministrator($db, $user, $replaceUsers = false, $passwordUsers = array()) {
    $columns = schemaColumns($db);
    if (schemaUserTableValid($columns) && schemaUserUsable($db)) {
        throw new RuntimeException('Ein Administrator ist bereits vorhanden.');
    }
    if (!schemaUserTableValid($columns)) {
        if (isset($columns['tbluser']) && !$replaceUsers) {
            throw new RuntimeException('Die Neuerstellung der Benutzertabelle muss bestätigt werden.');
        }
        if (isset($columns['tbluser'])) {
            $db->exec('DROP TABLE tbluser');
        }
        createUserTable($db);
    }
    synchronizeSchemaPasswordUsers($db, $passwordUsers, $user);
}

function recreateTables($db, $preserveUsers = false) {
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    if ($preserveUsers) {
        if (!schemaUserUsable($db)) {
            throw new RuntimeException('Die Benutzertabelle muss zuerst wiederhergestellt werden.');
        }
        foreach (array('tblschema', 'tblpay', 'tbladress', 'tblbeitrag', 'tblakk') as $table) {
            $db->exec('DROP TABLE IF EXISTS ' . $table);
        }
    } elseif (!schemaDatabaseEmpty($db)) {
        throw new RuntimeException('Die Datenbank ist nicht leer.');
    }

    $sql ="CREATE TABLE tblakk (
          akkID int(10) unsigned NOT NULL auto_increment,
          mitgliedsnummer int(10) unsigned default NULL,
          refcode varchar(15) default NULL,
          vorname varchar(60) default NULL,
          nachname varchar(60) default NULL,
          strasse varchar(64) default NULL,
          plz varchar(10) default NULL,
          ort varchar(40) default NULL,
          nation varchar(2) default NULL,
          lv varchar(10) default NULL,
          kv varchar(50) default NULL,
          geburtsdatum date default NULL,
          offenerbeitrag int(10) unsigned default NULL,
          eintrittsdatum date default NULL,
          schwebend tinyint(3) default NULL,
          suchname varchar(120) default NULL,
          suchvname varchar(120) default NULL,
          akkPT tinyint(3) unsigned NOT NULL default '0',
          akkAV tinyint(3) unsigned NOT NULL default '0',
          akkrediteurPT varchar(50) default NULL,
          akkrediteurAV varchar(50) default NULL,
          geaendert datetime default NULL,
          kommentar varchar(255) NOT NULL,
          warnung varchar(1) default NULL,
          offenerbeitragold int(10) unsigned default NULL,
          PRIMARY KEY  (akkID),
          KEY ix_mnr (mitgliedsnummer)
        );";
    $db->exec($sql);
    print("Created table 'tblakk'.\n<br />");

    $sql ="CREATE TABLE tbladress (
          adressID int(10) unsigned NOT NULL auto_increment,
          akkID int(10) unsigned NOT NULL,
          mitgliedsnummer int(10) unsigned default NULL,
          vorname varchar(250) default NULL,
          nachname varchar(60) default NULL,
          strasse varchar(64) default NULL,
          plz varchar(10) default NULL,
          ort varchar(40) default NULL,
          nation varchar(2) default NULL,
          lv varchar(10) default NULL,
          kv varchar(50) default NULL,
          geburtsdatum date default NULL,
          akkrediteur varchar(50) default NULL,
          geaendert datetime default NULL,
          kommentar varchar(255) default NULL,
          edit tinyint(3) unsigned default NULL,
          new tinyint(3) unsigned default NULL,
          PRIMARY KEY  (adressID),
          KEY tbladress_ibfk_1 (akkID),
          CONSTRAINT tbladress_ibfk_1 FOREIGN KEY (akkID) REFERENCES tblakk (akkID)
        );";
    $db->exec($sql);
    print("Created table 'tbladress'.\n<br />");

    $sql ="CREATE TABLE tblbeitrag (
          mnr varchar(20) NOT NULL,
          opjahr int(11) NOT NULL,
          beitragsoll int(11) NOT NULL,
          beitragist int(11) default NULL,
          datumsoll date default NULL,
          datumist date default NULL,
          bemerkung varchar(255) default NULL
        );";
    $db->exec($sql);
    print("Created table 'tblbeitrag'.\n<br />");

    $sql ="CREATE TABLE tblpay (
          beitragID int(10) unsigned NOT NULL auto_increment,
          akkID int(10) unsigned default NULL,
          mitgliedsnummer varchar(20) default NULL,
          beitragoffen int(11) default NULL,
          gezahlt int(11) default NULL,
          akkrediteur varchar(50) default NULL,
          geaendert datetime default NULL,
          kommentar varchar(255) default NULL,
          PRIMARY KEY  (beitragID),
          KEY akkID (akkID),
          CONSTRAINT tblpay_ibfk_1 FOREIGN KEY (akkID) REFERENCES tblakk (akkID)
        );";
    $db->exec($sql);
    print("Created table 'tblpay'.\n<br />");

    if (!$preserveUsers) {
        createUserTable($db);
        print("Created table 'tbluser'.\n<br />");
        print("Created index on 'tbluser'.\n<br />");
    }

    $db->exec('CREATE TABLE tblschema (id tinyint unsigned NOT NULL PRIMARY KEY, version int unsigned NOT NULL)');
    if ($preserveUsers) {
        markSchemaVersion($db, AKK_SCHEMA_VERSION);
    }
}
