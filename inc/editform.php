<?php
if ($action == "edit") {
    $mnr = intval($rows[0]['mitgliedsnummer']);
    $sqlb = "SELECT * FROM tblbeitrag WHERE mnr = :mnr order by opjahr";
    $rsb = $db->prepare($sqlb);
    $rsb->bindParam(':mnr', $mnr, PDO::PARAM_INT);
    $rsb->execute();
    $rowb = $rsb->fetchAll();

    $sqlp = "SELECT * FROM tblpay WHERE akkID = :akkid";
    $rsp = $db->prepare($sqlp);
    $rsp->bindParam(':akkid', $akkid, PDO::PARAM_INT);
    $rsp->execute();
    $rowpay = $rsp->fetchAll();

    $i = 0;
    $vid = $rows[$i]['akkID'];
    $mnr = $rows[$i]['mitgliedsnummer'];
    $member = $rows[$i];
} else {
    $vid = 0;
    $mnr = "";
    $rowb = $rowpay = array();
    $member = array('akkrediteurPT' => $info->akkuser, 'akkrediteurAV' => $info->akkuser);
}
$vrefcode = escapeHtml($formValues['refcode'] ?? $member['refcode'] ?? '');
$vnachname = escapeHtml($formValues['nachname'] ?? $member['nachname'] ?? '');
$vvorname = escapeHtml($formValues['vorname'] ?? $member['vorname'] ?? '');
$vlv = escapeHtml($formValues['lv'] ?? $member['lv'] ?? '');
$vkv = escapeHtml($formValues['kv'] ?? $member['kv'] ?? '');
$vstrasse = escapeHtml($formValues['strasse'] ?? $member['strasse'] ?? '');
$vplz = escapeHtml($formValues['plz'] ?? $member['plz'] ?? '');
$vort = escapeHtml($formValues['ort'] ?? $member['ort'] ?? '');
$vnat = escapeHtml($formValues['nat'] ?? $member['nation'] ?? '');
$voffen = escapeHtml($action == "new" ? ($formValues['offenerbeitrag'] ?? '') : ($member['offenerbeitrag'] ?? ''));
$vgebdat = escapeHtml($formValues['gebdat'] ?? $member['geburtsdatum'] ?? '');
$vkommentar = escapeHtml($formValues['kommentar'] ?? $member['kommentar'] ?? '');
$vakkrediteurPT = escapeHtml($member['akkrediteurPT']);
$vakkrediteurAV = escapeHtml($member['akkrediteurAV']);
$warnung = ($info->akkrolle == 9 ? ($formValues['warnung'] ?? null) : null) ?? $member['warnung'] ?? '';

echo "<form action='index.php' method='POST' class='form-horizontal'>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Mitgliedsnummer</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<p class='form-control-static'>" . escapeHtml($mnr) . "</p>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Refcode</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<input type='text' class='form-control' name='refcode' id='refcode' value='".$vrefcode."'>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Nachname</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<input type='text' class='form-control' name='nachname' id='nachname' value='".$vnachname."'>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Vorname</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<input type='text' class='form-control' name='vorname' id='vorname' value='".$vvorname."'>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>LV</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<input type='text' class='form-control' name='lv' id='lv' value='".$vlv."'>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>KV</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<input type='text' class='form-control' name='kv' id='kv' value='".$vkv."'>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>KV</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<input type='text' class='form-control' name='kv' id='kv' value='".$vkv."'>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Straße</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<input type='text' class='form-control' name='strasse' id='strasse' value='".$vstrasse."'>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>PLZ</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<input type='text' class='form-control' name='plz' id='plz' value='".$vplz."'>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Ort</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<input type='text' class='form-control' name='ort' id='ort' value='".$vort."'>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Nationalit&auml;t</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<input type='text' class='form-control' name='nat' id='nat' value='".$vnat."'>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Offener Beitrag</label>\n";
    echo "<div class='col-sm-10'>\n";
    if ($action == "new") {
        echo "<input type='text' class='form-control' name='offenerbeitrag' id='offenerbeitrag' value='".$voffen."'>";
    } else {
        echo "<p class='form-control-static'>" . $voffen . "</p>\n";
    }
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Geburtsdatum</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<input type='text' class='form-control' name='gebdat' id='gebdat' value='".$vgebdat."'>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Kommentar</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<textarea class='form-control' name='kommentar' id='kommentar' cols='50' rows='3' maxlength='255'>" . $vkommentar . "</textarea>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Warnung</label>\n";
    echo "<div class='col-sm-10'>\n";
    if ($info->akkrolle == 9) {
        echo "<select class='form-control' name='warnung' id='warnung'>";
        if ($warnung == "") {
            echo "<option selected value=''>Nein</option><option value='1'>Ja</option><option value='S'>Gesperrt</option>";
        } else if ($warnung == "S") {
            echo "<option value=''>Nein</option><option value='1'>Ja</option><option selected value='S'>Gesperrt</option>";
        } else {
            echo "<option value=''>Nein</option><option selected value='1'>Ja</option><option value='S'>Gesperrt</option>";
        }
        echo "</select>";
    } else {
        echo "<p class='form-control-static'>" . escapeHtml($warnung) . "</p>\n";
    }
    echo "</div></div>\n";


    if ($info->PT == 1 && $info->AV == 1) {

        echo "<div class='form-group'>\n";
        echo "<label class='col-sm-2 control-label'>Akkrediteur PT</label>\n";
        echo "<div class='col-sm-10'>\n";
        echo "<p class='form-control-static'>" . $vakkrediteurPT . "</p>\n";
        echo "</div></div>\n";

        echo "<div class='form-group'>\n";
        echo "<label class='col-sm-2 control-label'>Akkrediteur AV</label>\n";
        echo "<div class='col-sm-10'>\n";
        echo "<p class='form-control-static'>" . $vakkrediteurAV . "</p>\n";
        echo "</div></div>\n";

    } elseif ($info->PT == 1 && $info->AV == 0) {

        echo "<div class='form-group'>\n";
        echo "<label class='col-sm-2 control-label'>Akkrediteur</label>\n";
        echo "<div class='col-sm-10'>\n";
        echo "<p class='form-control-static'>" . $vakkrediteurPT . "</p>\n";
        echo "</div></div>\n";

    } elseif ($info->PT == 0 && $info->AV == 1) {

        echo "<div class='form-group'>\n";
        echo "<label class='col-sm-2 control-label'>Akkrediteur</label>\n";
        echo "<div class='col-sm-10'>\n";
        echo "<p class='form-control-static'>" . $vakkrediteurAV . "</p>\n";
        echo "</div></div>\n";

    }

    echo "<div class='form-group'>\n";
    echo "<div class='col-sm-offset-2 col-sm-10'>\n";
    if ($action == "edit") {
        echo "<input type='hidden' name='fakkid' value='". $vid ."'>\n";
        echo "<input type='hidden' name='fmnr' value='". escapeHtml($mnr) . "'>\n";
        echo "<input type='submit' class='btn btn-primary' name='fedit' value='Senden'>\n";
    } elseif ($action == "new") {
        echo "<input type='hidden' name='fakkid' value='0'>\n";
        echo "<input type='hidden' name='fmnr' value='0'>\n";
        echo "<input type='submit' class='btn btn-primary' name='fnew' value='Anlegen' formaction='mneu.php'>\n";
    }
    echo "<input type='submit' class='btn btn-default' name='feditcancel' value='Abbruch'>\n";
    echo "</div></div>\n";

    echo "</form>\n";


if ($action == "edit") {
echo <<<STUFF
<h2>Gezahlte Beiträge</h2>
<div class="table-responsive cb" tabindex="0" role="region" aria-label="Gezahlte Beiträge">
<table class="table table-bordered">
<tr><th>Mnr</th><th>Jahr</th><th>Beitrag Soll</th><th>Beitrag Ist</th><th>Datum Ist</th><th>Bemerkung</th></tr>
STUFF;
    for ($i = 0; $i < count($rowb); $i++) {
        echo "<tr>";
        tdr(escapeHtml($rowb[$i]['mnr']));
        tdr($rowb[$i]['opjahr']);
        tdr($rowb[$i]['beitragsoll']);
        tdr($rowb[$i]['beitragist']);
        td((intval($rowb[$i]['datumist'])) != 0 ? $rowb[$i]['datumist'] : "");
        td(escapeHtml($rowb[$i]['bemerkung']));
        echo "</tr>\n";
    }
    for ($i = 0; $i < count($rowpay); $i++) {
        echo "<tr>";
        tdr(escapeHtml($rowpay[$i]['mitgliedsnummer']));
        td("BAR");
        td("");
        tdr($rowpay[$i]['gezahlt']);
        td($rowpay[$i]['geaendert']);
        td(escapeHtml($rowpay[$i]['kommentar']));
        echo "</tr>\n";
    }
echo <<<STUFF2
</table>
</div>
<h2>Bisherige Änderungen</h2>
<div class="table-responsive cb" tabindex="0" role="region" aria-label="Bisherige Änderungen">
<table class="table table-bordered">
<tr><th>Mnr</th><th>Nachname</th><th>Vorname</th><th>LV</th><th>KV</th><th>Straße</th><th>PLZ</th><th>Ort</th><th>Nat.</th><th>Geburtsdatum</th><th>Kommentar</th><th>Akkrediteur</th><th>Geändert</th></tr>
STUFF2;

    $sqla = "SELECT * FROM tbladress WHERE akkID = :akkid";
    $rsa = $db->prepare($sqla);
    $rsa->bindParam(':akkid', $akkid, PDO::PARAM_INT);
    $rsa->execute();
    $rowa = $rsa->fetchAll();
    for ($i = 0; $i < count($rowa); $i++) {
        echo "<tr>";
        tdr($rowa[$i]['mitgliedsnummer']);
        td(escapeHtml($rowa[$i]['nachname']));
        td(escapeHtml($rowa[$i]['vorname']));
        td(escapeHtml($rowa[$i]['lv']));
        td(escapeHtml($rowa[$i]['kv']));
        td(escapeHtml($rowa[$i]['strasse']));
        td(escapeHtml($rowa[$i]['plz']));
        td(escapeHtml($rowa[$i]['ort']));
        td(escapeHtml($rowa[$i]['nation']));
        td($rowa[$i]['geburtsdatum']);
        td(escapeHtml($rowa[$i]['kommentar']));
        td(escapeHtml($rowa[$i]['akkrediteur']));
        td($rowa[$i]['geaendert']);
        echo "</tr>\n";
    }
    echo "</table>\n";
    echo "</div>\n";
}
