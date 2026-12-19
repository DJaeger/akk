<?php
$id="einnahmen";
ini_set('include_path', 'inc');
include("db.php");
include("define.php");

if ($info->akkrolle != 9) {
    denyPageAccess();
}

include("head.php");
$db = new mydb();

$sql = "SELECT p.mitgliedsnummer, a.nachname, a.vorname, p.gezahlt, p.akkrediteur, p.geaendert, p.kommentar FROM tblpay p JOIN tblakk a ON p.akkID = a.akkID ORDER BY p.geaendert";
$q=$db->query($sql);
echo "<div class='table-responsive cb' tabindex='0' role='region' aria-label='Eingenommene Beiträge'>\n";
echo "<table class='table table-bordered'>\n";
echo "<thead><tr>";
th("Mnr");
th("Nachname");
th("Vorname");
th("gezahlt");
th("Akkrediteur");
th("Zeitpunkt");
th("Bemerkung");
echo "</tr></thead>\n";
echo "<tbody>";
while ($row=$q->fetch()) {
    echo "<tr>\n";
    td(escapeHtml($row['mitgliedsnummer']),"r");
    td(escapeHtml($row['nachname']));
    td(escapeHtml($row['vorname']));
    tdz($row['gezahlt']);
    td(escapeHtml($row['akkrediteur']));
    td($row['geaendert']);
    td(escapeHtml($row['kommentar']));
    echo "</tr>\n";
}
$sql = "SELECT COALESCE(sum(gezahlt), 0) as gesamt FROM tblpay";
$q=$db->query($sql);
$row=$q->fetch();
echo "</tbody>";
echo "<tfoot>";
echo "<tr><td colspan='3'>Gesamt</td>";
tdz($row['gesamt']);
echo "<td colspan='4'>&nbsp;</td>";
echo "</tr></tfoot>\n";
echo "</table>\n";
echo "</div>\n";
include("footer.php");
