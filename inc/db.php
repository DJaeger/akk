<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/schema.php';

class mydb extends PDO {
    public function __construct($config = 'akk.ini') {
        $settings = is_array($config) ? $config : parse_ini_file($config, TRUE);
        if (!$settings) throw new exception('Unable to open ' . (is_array($config) ? 'configuration' : $config) . '.');

        $dns = $settings['database']['driver'] .
        ':host=' . $settings['database']['host'] .
        ((!empty($settings['database']['port'])) ? (';port=' . $settings['database']['port']) : '') .
        ';dbname=' . $settings['database']['db'] . ';charset=utf8';
        parent::__construct($dns, $settings['database']['username'], $settings['database']['password']);
    }
}

function databaseRootPasswordIsUnsafe($db, $file = 'akk.ini') {
    $settings = parse_ini_file($file, TRUE);
    $host = $settings['database']['host'] ?? '';
    if (($settings['database']['driver'] ?? '') !== 'mysql' || !in_array($host, array('localhost', '127.0.0.1', '::1'), true)) {
        return false;
    }
    // Erst ab MariaDB 10.4.3 passten die Antworten des Installationsskripts nicht mehr. Ältere Server lösen so keine Fehlanmeldung aus.
    $version = (string)$db->query('SELECT VERSION()')->fetchColumn();
    if (stripos($version, 'mariadb') === false || version_compare(strtok($version, '-'), '10.4.3', '<')) {
        return false;
    }
    $port = $settings['database']['port'] ?? '';
    try {
        new PDO('mysql:host=' . $host . ($port !== '' ? ';port=' . $port : ''), 'root', 'y');
        return true;
    } catch (PDOException $error) {
        return false;
    }
}

class allginfo {
    public $veranstaltung;
    public $startdate;
    public $enddate;
    public $ort;
    public $ebene;
    public $PT;
    public $AV;
    public $nations;
    public $akkuser;
    public $akkrolle;
    public $rootdir;
    public $htpasswd;

    /*
     * $modus: 0 = normal mit login/user check gegen DB.tbluser
     *         1 = Aufruf von/für Statistikseite, ohne login
     */
    function __construct($modus = 0, $checkSchema = true) {
        $db = new mydb();
        if ($checkSchema) {
            requireCurrentSchema($db);
        }

        $file = 'akk.ini';
        if (!$settings = parse_ini_file($file, TRUE)) throw new exception('Unable to open ' . $file . '.');
        $this->veranstaltung = $settings['akk']['Veranstaltung'];
        $this->startdate = $settings['akk']['startdate'];
        $this->enddate = $settings['akk']['enddate'];
        $this->ort = $settings['akk']['Ort'];
        $this->ebene = $settings['akk']['Ebene'];
        $this->PT = intval($settings['akk']['PT']);
        $this->AV = intval($settings['akk']['AV']);
        if ( $this->ebene == 'EP' ) {
            $this->nations = array ('BE','GR','MT','SK','BG','IE','NL','SI','DK','IT','AT','ES','DE','HR','PL','CZ','EE','LV','PT','HU','FI','LT','RO','GB','FR','LU','SE','CY','EU','D','A','');
        } else {
            $this->nations = array ('DE','D','');
        }
        $this->rootdir = (!empty($settings['system']['rootdir']))?$settings['system']['rootdir']:"/web/akk";
        $this->htpasswd = (!empty($settings['system']['htpasswd']))?$settings['system']['htpasswd']:$settings['system']['rootdir']."/data/passwd.users";

        if ($modus == 0) {
            try {
                $usercountquery=$db->prepare("SELECT SUM(rolle = :role AND login IS NOT NULL AND login <> '') AS admins FROM tbluser");
                $usercountquery->execute(array('role' => AKK_ROLE_ADMIN));
            } catch (PDOException $error) {
                if (in_array($error->errorInfo[1] ?? null, array(1054, 1146))) {
                    throw new SchemaUserRecoveryRequired();
                }
                throw $error;
            }
            if ($usercountquery==false) throw new Exception("User-Tabelle fehlt");
            $usercount=$usercountquery->fetch();
            if ($usercount==NULL) throw new Exception("Usercount ist kaputt");
            if ((int)$usercount['admins'] === 0) {
                throw new SchemaUserRecoveryRequired();
            } else {
                $this->akkuser = $_SERVER["REMOTE_USER"];

                $userquery=$db->prepare("SELECT rolle FROM tbluser WHERE login = :login");
                $userquery->execute(array('login' => $this->akkuser));
                $userres=$userquery->fetch();
                if ($userres==NULL) {
                    if ($this->akkuser == "admin") {
                        $this->akkrolle = AKK_ROLE_ADMIN;
                        syslog(LOG_WARNING,"AkkTool: No admin user maintained in DB:tbluser, granting admin access. Client: " . "{$_SERVER['REMOTE_ADDR']} ({$_SERVER['HTTP_USER_AGENT']})");
                    } else {
                        http_response_code(403);
                        die("User existiert nicht in der Datenbank");
                    }
                } else {
                    $this->akkrolle=$userres['rolle'];
                    if ($this->akkrolle==AKK_ROLE_BLOCKED) {
                        http_response_code(403);
                        die("User ist gesperrt");
                    }
                    syslog(LOG_WARNING,"AkkTool: Access to user " . $this->akkuser . " granted. Client: "
                    . "{$_SERVER['REMOTE_ADDR']} ({$_SERVER['HTTP_USER_AGENT']})");
                }
            }
        }
    }
}
