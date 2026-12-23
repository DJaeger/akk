<?php
function prepareAuthFiles($info) {
    foreach (array($info->htpasswd, $info->rootdir . '/web/.htaccess') as $file) {
        // Im Docker-Image ist .htaccess ein Link, dessen Ziel anfangs noch fehlt.
        $target = is_link($file) && !file_exists($file) ? (string)readlink($file) : $file;
        if (!is_writable(file_exists($target) ? $target : dirname($target))) {
            throw new AuthFileException('Keine Schreibrechte für ' . $file . '.');
        }
    }
    if (!file_exists($info->htpasswd) && !@touch($info->htpasswd)) {
        throw new AuthFileException('Die Passwortdatei ' . $info->htpasswd . ' kann nicht angelegt werden.');
    }
}

function createAdministrator($db, $login, $password, $log) {
    $log("Füge " . $login . " zu 'tbluser' hinzu.");
    $query = $db->prepare("INSERT INTO tbluser (login,name,rolle) VALUES (:adminname,'Administrator',:role);");
    $query->bindValue(':adminname', $login, PDO::PARAM_STR);
    $query->bindValue(':role', AKK_ROLE_ADMIN, PDO::PARAM_INT);
    $query->execute();

    $log("Füge " . $login . " zu htpasswd hinzu.");
    pSetPasswd($login, $password);

    $log("Erstelle htaccess neu.");
    recreateHtaccess();
}

function finishInstallation($db) {
    if (!schemaUserUsable($db)) {
        throw new RuntimeException('Die Benutzertabelle wurde nicht vollständig eingerichtet.');
    }
    markSchemaVersion($db, AKK_SCHEMA_VERSION);
}
