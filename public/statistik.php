<?php
$id="statistik";
ini_set('include_path', '../inc');
include("db.php");
include_once("functions.php");
try {
   $info = new allginfo("akk.ini",1);
} catch (SchemaUpgradeRequired $error) {
   http_response_code(503);
   header('Content-Type: text/plain; charset=utf-8');
   exit('Die Statistik ist während eines Datenbank-Upgrades nicht verfügbar.');
}

?>
<html lang="de">
<head>
<meta http-equiv="content-type" content="text/html; charset=utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="refresh" content="30">
<title>Akk Akkreditierungsstatistik</title>
<link rel="shortcut icon" href="/favicon.ico" >
<link rel="stylesheet" type="text/css" href="/css/bootstrap.min.css" media="screen">
<link rel="stylesheet" type="text/css" href="/css/akk.css" media="screen">
<link rel="stylesheet" type="text/css" href="/css/print.css" media="print">
<style media="screen">
body { font-size: 16px; border-top: 6px solid orange; }
.table { font-size: inherit; }
.table th, .table td { padding: 6px 10px; }
.table-striped tbody tr:nth-child(odd) td { background-color: #ffffff; }
.table-striped tbody tr:nth-child(even) td { background-color: #f5f5f5; }
tfoot tr td { background-color: #e8e8e8 !important; font-weight: bold; }
.akkCount { font-weight: bold; }
#titel { display: flow-root; height: auto; position: relative; min-width: 0; border-top: 0; padding-top: 20px; }
#titel h1, #titel h2 { float: none; padding: 0; }
#titel h2 { font-size: 1.5em; margin-top: 8px; }
#result { margin-top: 1em; }
@media (max-width: 767px) { body { padding: 0 15px; } }
@media (min-width: 1600px) { body { font-size: 20px; } }
</style>
<!-- DO NOT REMOVE THIS
Hier steht ein Dank an Wilm, der das erste Akk-Tool überhaupt für die Piratenpartei programmiert hat,
und an Hendrik und Sebastian, die die Akkreditierung immer reibungslos zum Laufen gebracht haben.
Das Akk-tool wurde zum ersten Mal auf dem BPT 12.2 in Offenbach eingesetzt.
Es steht unter beerware-lizenz - denkt daran, wenn ihr sie seht.
Es wurde neu geschrieben, weil inzwischen neue Dinge dazugekommen sind.
END -->
</head>
<body>
<?php
echo "<div id='titel'>\n";
echo "<h1>Statistik " . escapeHtml($info->veranstaltung) . " " . escapeHtml($info->ort) . "</h1>\n";

$db = new mydb();
$sql = "select count(akkId) AS mitglieder,sum(akkPT) as akkreditiertPT,sum(akkAV) as akkreditiertAV,
               sum(offenerbeitrag<1) AS stimmbPT, sum(IF (nation IN ('" . implode("','", $info->nations) . "'),1,0)) AS stimmbAV
        from tblakk";
$row = $db->query($sql)->fetch();
if ($info->PT == 1 && $info->AV == 1) {
   echo "<h2>Akkreditiert PT: <span class='akkCount'>&nbsp;",$row['akkreditiertPT'],"&nbsp;</span>&nbsp;-&nbsp;Akkreditiert AV: <span class='akkCount'>&nbsp;",$row['akkreditiertAV'],"&nbsp;</span></h2>";
} else {
   echo "<h2>Akkreditiert: <span class='akkCount'>&nbsp;".(($info->PT==1)?$row['akkreditiertPT']:$row['akkreditiertAV'])."&nbsp;</span></h2>";
}

echo "</div>\n";
echo "<div id = 'result'>\n";
include("stat.php");
echo "</div>\n";

?>
</body>
</html>
