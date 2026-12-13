<?php
$mnr = intval($rows[0]['mitgliedsnummer']);
$sqlb = "SELECT * FROM tblbeitrag WHERE mnr = :mnr order by opjahr";
$rsb = $db->prepare($sqlb);
$rsb->bindParam(':mnr', $mnr, PDO::PARAM_INT);
$rsb->execute();
$rowb = $rsb->fetchAll();

?>
<form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="POST">
<div class="table-responsive cb" tabindex="0" role="region" aria-label="Barzahlung">
<table class="table">
<colgroup>
<col width="9%">
<col width="10%">
<col width="10%">
<col width="4%">
<col width="6%">
<col width="10%">
<col width="30%">
<col width="20%">
</colgroup>
<tr>
<th>Mnr</th>
<th>Nachname</th>
<th>Vorname</th>
<th>LV</th>
<th>Offen</th>
<th>Bezahlt</th>
<th>Anmerkung</th>
<th></th>
</tr>
<tr>
<?php
$i = 0;
$vid = $rows[$i]['akkID'] ;
if (is_null($rows[$i]['mitgliedsnummer']) || $rows[$i]['mitgliedsnummer'] == '') {
    $mnrref = $rows[$i]['refcode'];
    $c = "refc";
}
else {
    $mnrref = $rows[$i]['mitgliedsnummer'];
    $c = "";
}

tdr(escapeHtml($mnrref),$c);
td(escapeHtml($rows[$i]['nachname']));
td(escapeHtml($rows[$i]['vorname']));
td(escapeHtml($rows[$i]['lv']));
tdz($rows[$i]['offenerbeitrag']);
echo "<td><input type='Text' class='form-control' name='zahlbetrag' id='zahlbetrag' size='1' value='" . escapeHtml($formValues['zahlbetrag'] ?? '') . "'></td>";
echo "<td><input type='Text' class='form-control' name='kommentar' id='kommentar' size='1' value='" . escapeHtml($formValues['kommentar'] ?? '') . "'></td>";
echo "<td class='text-right'>";
echo "<input class='btn btn-primary' type='submit' name='paid' value='Bezahlen!'>";
echo "<input class='btn btn-default cancel' type='submit' name='paycancel' value='Abbruch'>";
echo "</td>";

?>
</tr>
</table>
</div>
<input type="hidden" name="fakkid" value="<?php echo $vid; ?>" >
<input type="hidden" name="mnr" value="<?php echo escapeHtml($mnrref); ?>" >
<input type="hidden" name="offen" value="<?php echo $rows[$i]['offenerbeitrag'] ?? 0; ?>" >
</form>

<h2>Überweisung bereits erfolgt</h2>
<p class="alert alert-warning" role="alert">Nur verwenden, wenn ein Überweisungsbeleg vorgelegt wurde. Es wird kein Geld eingenommen.</p>
<form action="index.php" method="POST">
<div class="form-group">
    <label for="transferEvidence">Beleg / Anmerkung</label>
    <input type="text" class="form-control" name="transferEvidence" id="transferEvidence" maxlength="220" required value="<?php echo escapeHtml($formValues['transferEvidence'] ?? ''); ?>">
</div>
<input type="hidden" name="fakkid" value="<?php echo $vid; ?>">
<button class="btn btn-warning" type="submit" name="banktransfer" value="1">Als bezahlt markieren</button>
</form>

<h2>Gezahlte Beiträge</h2>
<div class="table-responsive cb" tabindex="0" role="region" aria-label="Gezahlte Beiträge">
<table class="table table-bordered">
<tr><th>Mnr</th><th>Jahr</th><th>Beitrag Soll</th><th>Beitrag Ist</th><th>Datum Ist</th><th>Bemerkung</th></tr>
<?php
for ($i=0; $i<count($rowb); $i++) {
    echo "<tr>";
    tdr(escapeHtml($rowb[$i]['mnr']));
    tdr($rowb[$i]['opjahr']);
    tdr($rowb[$i]['beitragsoll']);
    tdr($rowb[$i]['beitragist']);
    td((intval($rowb[$i]['datumist'])) != 0 ? $rowb[$i]['datumist'] : "");
    td(escapeHtml($rowb[$i]['bemerkung']));
    echo "</tr>\n";
}
?>
</table>
</div>
