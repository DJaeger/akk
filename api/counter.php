<?php
ini_set('include_path', '../inc');
include("db.php");
try {
    $info = new allginfo("akk.ini",1);
} catch (SchemaUpgradeRequired $error) {
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(array('error' => 'Datenbank-Upgrade erforderlich')));
}

header("Content-Type: text/html; charset=utf-8");

$db = new mydb();
$sql = "select sum(akkPT) as akkreditiertPT, sum(akkAV) as akkreditiertAV from tblakk";
$row = $db->query($sql)->fetch();

die(json_encode($row));
