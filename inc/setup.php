<?php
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
