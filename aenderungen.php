<?php
$id="aenderungen";
ini_set('include_path', 'inc');
include("db.php");
include("define.php");

if ($info->akkrolle != 9) {
    denyPageAccess();
}

include("head.php");
$db = new mydb();

$sql = "SELECT p.new, p.edit, p.mitgliedsnummer, p.nachname, p.vorname, p.strasse, p.plz, p.ort, p.nation, p.geburtsdatum, p.lv, p.kv, p.geaendert, p.kommentar FROM tbladress p ORDER BY p.adressID";
$q=$db->query($sql);
echo "<div class='table-responsive cb' tabindex='0' role='region' aria-label='Geänderte Mitglieder'>\n";
echo "<table class='table table-bordered'>\n";
echo "<thead><tr>";
th("Neu?");
th("Mnr");
th("Nachname");
th("Vorname");
th("Strasse");
th("PLZ");
th("Ort");
th("Nat.");
th("Geburtsdatum");
th("LV");
th("KV");
th("geaendert");
th("Bemerkung");
echo "</tr></thead>\n";
echo "<tbody>";
while ($row=$q->fetch()) {
    echo "<tr>\n";
    if ($row['new'] == '1') {
        td('Neu');
    } else {
        td('Änderung');
    }
    td($row['mitgliedsnummer'],"r");
    td(escapeHtml($row['nachname']));
    td(escapeHtml($row['vorname']));
    td(escapeHtml($row['strasse']));
    td(escapeHtml($row['plz']));
    td(escapeHtml($row['ort']));
    td(escapeHtml($row['nation']));
    td(escapeHtml($row['geburtsdatum']));
    td(escapeHtml($row['lv']));
    td(escapeHtml($row['kv']));
    td($row['geaendert']);
    td(escapeHtml($row['kommentar']));
    echo "</tr>\n";
}
echo "</tbody>";
echo "<tfoot>";
echo "</table>\n";
echo "</div>\n";
include("footer.php");
