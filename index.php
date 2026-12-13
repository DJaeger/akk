<?php
$id="start";
ini_set('include_path', 'inc');
include("db.php");
include("define.php");

if (isset($_REQUEST['fnew']) && $info->akkrolle != 9) {
    denyPageAccess();
}

$db = new mydb();
// reset Variablen
$num_rows = 0;
$akkid = 0;
$action = "akk";
$inputErrors = array();

// Mitglieds-IDs prüfen, Aktionen mit ungültiger ID verwerfen
foreach (array('akkpt', 'akkav', 'deakkpt', 'deakkav', 'pay', 'unpay', 'edit') as $button) {
    if (isset($_REQUEST[$button]) && !(is_array($_REQUEST[$button]) && isUnsignedInt(key($_REQUEST[$button])) && key($_REQUEST[$button]) > 0)) {
        unset($_REQUEST[$button]);
        $inputErrors[] = "Ungültige Mitglieds-ID.";
    }
}
foreach (array('paycancel', 'paid', 'feditcancel', 'fedit') as $button) {
    if (isset($_REQUEST[$button]) && !(isUnsignedInt($_REQUEST['fakkid'] ?? '') && $_REQUEST['fakkid'] > 0)) {
        unset($_REQUEST[$button]);
        $inputErrors[] = "Ungültige Mitglieds-ID.";
    }
}

// Zahlungsdaten prüfen, bei ungültigen Werten das Bezahlformular mit den Eingaben erneut anzeigen
if (isset($_REQUEST['paid'])) {
    $payErrors = array();
    if (!isUnsignedInt($_REQUEST['zahlbetrag'] ?? '') || $_REQUEST['zahlbetrag'] == 0) {
        $payErrors[] = "Bitte den Zahlbetrag in ganzen Euro (größer 0) angeben.";
    }
    if (!isUnsignedInt($_REQUEST['offen'] ?? '') || !is_string($_REQUEST['mnr'] ?? '') || strlen($_REQUEST['mnr'] ?? '') > 20) {
        $payErrors[] = "Ungültige Formulardaten.";
    }
    if ($payErrors) {
        unset($_REQUEST['paid']);
        $inputErrors = array_merge($inputErrors, $payErrors);
        $akkid = $_REQUEST['fakkid'];
        $action = "topay";
        $h2 = "Barzahlung auf dem Parteitag";
        $formValues = $_REQUEST;
    }
}

// PT Mitglied wird akkreditiert
if (isset($_REQUEST['akkpt'])) {
    $akkid = key($_REQUEST['akkpt']);
    $sql = "UPDATE tblakk SET akkPT = 1, akkrediteurPT = :akkrediteur, geaendert = now() WHERE akkID = :akkID";
    $rs = $db->prepare($sql);
    $rs->bindParam(':akkID', $akkid, PDO::PARAM_INT);
    $rs->bindParam(':akkrediteur', $info->akkuser, PDO::PARAM_STR);
    $rs->execute();
}

// AV Mitglied wird akkreditiert
if (isset($_REQUEST['akkav'])) {
    $akkid = key($_REQUEST['akkav']);
    $sql = "UPDATE tblakk SET akkAV = 1, akkrediteurAV = :akkrediteur, geaendert = now() WHERE akkID = :akkID";
    $rs = $db->prepare($sql);
    $rs->bindParam(':akkID', $akkid, PDO::PARAM_INT);
    $rs->bindParam(':akkrediteur', $info->akkuser, PDO::PARAM_STR);
    $rs->execute();
}

// PT Mitglied wird deakkreditiert
if (isset($_REQUEST['deakkpt'])) {
    $akkid = key($_REQUEST['deakkpt']);
    $sql = "UPDATE tblakk SET akkPT = 0, akkrediteurPT = :akkrediteur, geaendert = now() WHERE akkID = :akkID";
    $rs = $db->prepare($sql);
    $rs->bindParam(':akkID', $akkid, PDO::PARAM_INT);
    $rs->bindParam(':akkrediteur', $info->akkuser, PDO::PARAM_STR);
    $rs->execute();
}

// AV Mitglied wird deakkreditiert
if (isset($_REQUEST['deakkav'])) {
    $akkid = key($_REQUEST['deakkav']);
    $sql = "UPDATE tblakk SET akkAV = 0, akkrediteurAV = :akkrediteur, geaendert = now() WHERE akkID = :akkID";
    $rs = $db->prepare($sql);
    $rs->bindParam(':akkID', $akkid, PDO::PARAM_INT);
    $rs->bindParam(':akkrediteur', $info->akkuser, PDO::PARAM_STR);
    $rs->execute();
}

// Mitglied will bezahlen
if (isset($_REQUEST['pay'])) {
    $akkid = key($_REQUEST['pay']);
    $action = "topay";
    $h2 = "Barzahlung auf dem Parteitag";
}

// Bezahlung abgebrochen
if (isset($_REQUEST['paycancel'])) {
    $akkid = $_REQUEST['fakkid'];
}

// Mitglied hat gezahlt
if (isset($_REQUEST['paid'])) {
    if (badinput($_REQUEST['kommentar']) || badinput($_REQUEST['zahlbetrag']) ) {
        die("nice try");
        exit();
    }

    $akkid = $_REQUEST['fakkid'];
    $voffen = $_REQUEST['offen'];
    $vmnr = trim($_REQUEST['mnr']);
    $vzahlbetrag = intval($_REQUEST['zahlbetrag']);
    $vkommentar = trim($_REQUEST['kommentar']);
    $vkommentar = $vkommentar ." | Gezahlt: " . $vzahlbetrag . " EUR";
// neuer Eintrag in tblbeitrag
    $sql = "INSERT INTO tblpay (akkID, mitgliedsnummer, beitragoffen, gezahlt, akkrediteur, geaendert, kommentar) values (:akkid, :mnr, :offen, :gezahlt, :akkrediteur, now(), :kommentar)";
    $rs = $db->prepare($sql);
    $rs->bindParam(':akkid', $akkid, PDO::PARAM_INT);
    $rs->bindParam(':mnr', $vmnr, PDO::PARAM_STR);
    $rs->bindParam(':offen', $voffen, PDO::PARAM_INT);
    $rs->bindParam(':gezahlt', $vzahlbetrag, PDO::PARAM_INT);
    $rs->bindParam(':akkrediteur', $info->akkuser, PDO::PARAM_STR);
    $rs->bindParam(':kommentar', $vkommentar, PDO::PARAM_STR);
    $rs->execute();
// tblakk aktualisieren
    $sql = "UPDATE tblakk SET offenerbeitragold = offenerbeitrag, offenerbeitrag = 0, schwebend=0, akkrediteurPT = :akkrediteur, akkrediteurAV = :akkrediteur, geaendert = now(), kommentar = concat(kommentar,' | ', :kommentar) WHERE akkID = :akkID";
    $rs = $db->prepare($sql);
    $rs->bindParam(':akkID', $akkid, PDO::PARAM_INT);
    $rs->bindParam(':akkrediteur', $info->akkuser, PDO::PARAM_STR);
    $rs->bindParam(':kommentar', $vkommentar, PDO::PARAM_STR);
    $rs->execute();
}

// Mitglied hat doch nicht bezahlt
if (isset($_REQUEST['unpay'])) {
    $akkid = key($_REQUEST['unpay']);
    $sql = "UPDATE tblakk SET akkPT = 0, offenerbeitrag = offenerbeitragold, schwebend = IF(mitgliedsnummer IS NULL,1,0), kommentar = concat(kommentar,' | doch nicht gezahlt'),  akkrediteurPT = :akkrediteur, akkrediteurAV = :akkrediteur, geaendert = now() WHERE akkID = :akkID";
    $rs = $db->prepare($sql);
    $rs->bindParam(':akkID', $akkid, PDO::PARAM_INT);
    $rs->bindParam(':akkrediteur', $info->akkuser, PDO::PARAM_STR);
    $rs->execute();
// neuer Eintrag in tblbeitrag
    $sql = "SELECT MIN(mitgliedsnummer) AS mnr, SUM(gezahlt) AS sum, MIN(beitragoffen) AS offen FROM tblpay WHERE akkID = :akkID";
    $rs = $db->prepare($sql);
    $rs->bindParam(':akkID', $akkid, PDO::PARAM_STR);
    $rs->execute();
    $row=$rs->fetch();
    $sum = -$row['sum'];
    $vmnr = $row['mnr'];
    $voffen = $row['offen'];
    $kommentar = 'Unpay: ' . $sum . ' EUR';

    $sql = "INSERT INTO tblpay (akkID, mitgliedsnummer, beitragoffen, gezahlt, akkrediteur, geaendert, kommentar) values (:akkid, :mnr, :offen, :gezahlt, :akkrediteur, now(), :kommentar)";
    $rs = $db->prepare($sql);
    $rs->bindParam(':akkid', $akkid, PDO::PARAM_INT);
    $rs->bindParam(':mnr', $vmnr, PDO::PARAM_STR);
    $rs->bindParam(':offen', $voffen, PDO::PARAM_INT);
    $rs->bindParam(':gezahlt', $sum, PDO::PARAM_INT);
    $rs->bindParam(':kommentar', $kommentar, PDO::PARAM_STR);
    $rs->bindParam(':akkrediteur', $info->akkuser, PDO::PARAM_STR);
    $rs->execute();
 }

// Mitgliedsdaten editieren
if (isset($_REQUEST['edit'])) {
    $akkid = key($_REQUEST['edit']);
    $action = "edit";
    $h2 = "Mitgliedsdaten ändern";
}

// Editieren abgebrochen
if (isset($_REQUEST['feditcancel'])) {
    $akkid = $_REQUEST['fakkid'];
}

// checken, ob bei der Neuanlage alle Pflichtfelder eingegeben wurden
$missingFields = array();
if (isset($_REQUEST['fnew'])) {
    foreach (array('vorname' => 'Vorname', 'nachname' => 'Nachname', 'plz' => 'PLZ', 'ort' => 'Ort', 'strasse' => 'Straße', 'lv' => 'LV') as $field => $label) {
        if (trim($_REQUEST[$field] ?? '') === '') {
            $missingFields[] = $label;
        }
    }
}

// Zahlen- und Datumsformate bei Neuanlage und Bearbeitung prüfen
$invalidFields = array();
if (isset($_REQUEST['fnew']) || isset($_REQUEST['fedit'])) {
    if (!isUnsignedInt($_REQUEST['fmnr'] ?? '', true)) {
        $invalidFields[] = 'Mitgliedsnummer';
    }
    if (isset($_REQUEST['fnew']) && !isUnsignedInt($_REQUEST['offenerbeitrag'] ?? '')) {
        $invalidFields[] = 'Offener Beitrag (ganze Euro)';
    }
    if (parseDate($_REQUEST['gebdat'] ?? '') === false) {
        $invalidFields[] = 'Geburtsdatum (TT.MM.JJJJ)';
    }
}

// Pflichtfelder fehlen oder Formate ungültig: Neuanlage-Formular mit den eingegebenen Daten und Fehlermeldung erneut anzeigen
if ($missingFields || ($invalidFields && isset($_REQUEST['fnew']))) {
    $id = 'mneu';
    $action = 'new';
    $formValues = $_REQUEST;
} elseif ($invalidFields) {
// Formate ungültig: Bearbeitungsformular mit Fehlermeldung erneut anzeigen
    $akkid = $_REQUEST['fakkid'];
    $action = "edit";
    $h2 = "Mitgliedsdaten ändern";
} elseif (isset($_REQUEST['fedit']) || isset($_REQUEST['fnew'])) {
// Mitgliedsdaten wurden editiert, oder neues Mitglied angelegt, jetzt eintragen
    if (badinput($_REQUEST['kommentar']) || badinput($_REQUEST['vorname']) || badinput($_REQUEST['nachname']) || badinput($_REQUEST['strasse']) || badinput($_REQUEST['plz']) || badinput($_REQUEST['ort']) || badinput($_REQUEST['nat']) || badinput($_REQUEST['lv']) || badinput($_REQUEST['kv']) ) {
        die("nice try");
        exit();
    }
    $kommentar = $_REQUEST['kommentar'];
    $gebdat = parseDate($_REQUEST['gebdat'] ?? '');
	if ($_REQUEST['warnung'] == '1') {
		$kommentar = $kommentar . " - Warnung!";
	} elseif ($_REQUEST['warnung'] == 'S') {
		$kommentar = $kommentar . " - Gesperrt!";
	}
    $refcode = ($_REQUEST['refcode'])?$_REQUEST['refcode']:"NEU";
    if (isset($_REQUEST['fnew'])) {
// neues Mitglied in tblakk eintragen
        $sql = "INSERT INTO tblakk (refcode, vorname, nachname, strasse, plz, ort, nation, lv, kv, offenerbeitrag, suchname, suchvname, akkPT, akkAV, kommentar, offenerbeitragold, warnung, geburtsdatum) ";
        $sql .= "values(:refcode, :vorname, :nachname, :strasse, :plz, :ort, :nation, :lv, :kv, :offenerbeitrag, :suchname, :suchvname, 0, 0, :kommentar, :offenerbeitragold, :warnung, :gebdat)";
        $rs = $db->prepare($sql);
        $rs->bindParam(':refcode', $_REQUEST['refcode'], PDO::PARAM_STR);
        $rs->bindParam(':vorname', $_REQUEST['vorname'], PDO::PARAM_STR);
        $rs->bindParam(':nachname', $_REQUEST['nachname'], PDO::PARAM_STR);
        $rs->bindParam(':strasse', $_REQUEST['strasse'], PDO::PARAM_STR);
        $rs->bindParam(':plz', $_REQUEST['plz'], PDO::PARAM_STR);
        $rs->bindParam(':ort', $_REQUEST['ort'], PDO::PARAM_STR);
        $rs->bindParam(':nation', $_REQUEST['nat'], PDO::PARAM_STR);
        $rs->bindParam(':lv', $_REQUEST['lv'], PDO::PARAM_STR);
        $rs->bindParam(':kv', $_REQUEST['kv'], PDO::PARAM_STR);
        $rs->bindParam(':offenerbeitrag', $_REQUEST['offenerbeitrag'], PDO::PARAM_INT);
        $rs->bindValue(':suchname', fuzzystring($db->quote($_REQUEST['nachname'])), PDO::PARAM_STR);
        $rs->bindValue(':suchvname', fuzzystring($db->quote($_REQUEST['vorname'])), PDO::PARAM_STR);
        $rs->bindParam(':kommentar', $kommentar, PDO::PARAM_STR);
        $rs->bindParam(':gebdat', $gebdat, PDO::PARAM_STR);
        $rs->bindParam(':offenerbeitragold', $_REQUEST['offenerbeitrag'], PDO::PARAM_INT);
        if ($_REQUEST['warnung'] == "1")
          $warnung = "1";
        else if ($_REQUEST['warnung'] == "S")
          $warnung = "S";
        else
          $warnung = "";
        $rs->bindParam(':warnung', $warnung, PDO::PARAM_STR);
        $rs->execute();
// akkid ermitteln
        $akkid = $db->lastInsertId();
// sql für INSERT in tbladress
        $sql = "INSERT INTO tbladress (akkID, mitgliedsnummer, vorname, nachname, strasse, plz, ort, nation, lv, kv, akkrediteur, geaendert, kommentar, geburtsdatum, new)  values(:akkid, :mitgliedsnummer, :vorname, :nachname, :strasse, :plz, :ort, :nation, :lv, :kv, :akkrediteur, now(), :kommentar, :gebdat, 1)";
    } else {
        $akkid = $_REQUEST['fakkid'];
// sql für INSERT in tbladress
        $sql = "INSERT INTO tbladress (akkID, mitgliedsnummer, vorname, nachname, strasse, plz, ort, lv, kv, akkrediteur, geaendert, kommentar, edit)  values(:akkid, :mitgliedsnummer, :vorname, :nachname, :strasse, :plz, :ort, :lv, :kv, :akkrediteur, now(), :kommentar, 1)";
    }
// neuen Datensatz in tbladress eintragen
    $rs = $db->prepare($sql);
    $rs->bindParam(':akkid', $akkid, PDO::PARAM_INT);
    $mnr = ($_REQUEST['fmnr'])?$_REQUEST['fmnr']:null;
    $rs->bindParam(':mitgliedsnummer', $mnr, PDO::PARAM_INT);
    $rs->bindParam(':vorname', $_REQUEST['vorname'], PDO::PARAM_STR);
    $rs->bindParam(':nachname', $_REQUEST['nachname'], PDO::PARAM_STR);
    $rs->bindParam(':strasse', $_REQUEST['strasse'], PDO::PARAM_STR);
    $rs->bindParam(':plz', $_REQUEST['plz'], PDO::PARAM_STR);
    $rs->bindParam(':ort', $_REQUEST['ort'], PDO::PARAM_STR);
    $rs->bindParam(':nation', $_REQUEST['nat'], PDO::PARAM_STR);
    $rs->bindParam(':lv', $_REQUEST['lv'], PDO::PARAM_STR);
    $rs->bindParam(':kv', $_REQUEST['kv'], PDO::PARAM_STR);
    $rs->bindParam(':akkrediteur', $info->akkuser, PDO::PARAM_STR);
    $rs->bindParam(':kommentar', $kommentar, PDO::PARAM_STR);
    $rs->bindParam(':gebdat', $gebdat, PDO::PARAM_STR);
    $rs->execute();

    // Ändere noch tblakk
    if (isset($_REQUEST['fedit'])) {
        $sql = "UPDATE tblakk SET 
					mitgliedsnummer = :mitgliedsnummer,
					refcode = :refcode,
					vorname = :vorname,
					nachname = :nachname,
					strasse = :strasse,
					plz = :plz,
					ort = :ort,
					nation = :nation,
					lv = :lv,
					kv = :kv,
					suchname = :suchname,
					suchvname = :suchvname,
					kommentar = :kommentar,
					warnung = :warnung
				WHERE akkID = :akkID";
        $rs = $db->prepare($sql);
        $rs->bindParam(':akkID', $akkid, PDO::PARAM_INT);
	    $rs->bindParam(':mitgliedsnummer', $mnr, PDO::PARAM_INT);
        $rs->bindParam(':refcode', $_REQUEST['refcode'], PDO::PARAM_STR);
		$rs->bindParam(':vorname', $_REQUEST['vorname'], PDO::PARAM_STR);
		$rs->bindParam(':nachname', $_REQUEST['nachname'], PDO::PARAM_STR);
		$rs->bindParam(':strasse', $_REQUEST['strasse'], PDO::PARAM_STR);
		$rs->bindParam(':plz', $_REQUEST['plz'], PDO::PARAM_STR);
		$rs->bindParam(':ort', $_REQUEST['ort'], PDO::PARAM_STR);
        $rs->bindParam(':nation', $_REQUEST['nat'], PDO::PARAM_STR);
		$rs->bindParam(':lv', $_REQUEST['lv'], PDO::PARAM_STR);
		$rs->bindParam(':kv', $_REQUEST['kv'], PDO::PARAM_STR);
        $rs->bindValue(':suchname', fuzzystring($db->quote($_REQUEST['nachname'])), PDO::PARAM_STR);
        $rs->bindValue(':suchvname', fuzzystring($db->quote($_REQUEST['vorname'])), PDO::PARAM_STR);
		$rs->bindParam(':kommentar', $_REQUEST['kommentar'], PDO::PARAM_STR);
        if ($_REQUEST['warnung'] == "1")
          $warnung = "1";
        else if ($_REQUEST['warnung'] == "S")
          $warnung = "S";
        else
          $warnung = "";
        $rs->bindParam(':warnung', $warnung, PDO::PARAM_STR);
        $rs->bindParam(':gebdat', $gebdat, PDO::PARAM_STR);
        $rs->execute();
    }
}

// es wurde ein bestimmtes Mitglied ausgewählt
if ($akkid > 0) {
    $sql = "SELECT DISTINCTROW a.*, p.akkID AS pid FROM tblakk a LEFT JOIN tblpay p ON a.akkID = p.akkID WHERE a.akkID = :akkid";
    $rs = $db->prepare($sql);
    $rs->bindParam(':akkid', $akkid, PDO::PARAM_INT);
    $rs->execute();
    $rows = $rs->fetchAll();
    $num_rows = count($rows);
}

// Suchanfrage gesendet
if ( isset($_REQUEST['send']) && !empty($_REQUEST['searchInput']) ) {
    if ( intval($_REQUEST['searchInput']) > 0 && intval($_REQUEST['searchInput']) < 99999 ) {
        $searchInput = intval($_REQUEST['searchInput']);
        $sql = "SELECT DISTINCTROW a.*, p.akkID AS pid FROM tblakk a LEFT JOIN tblpay p ON a.akkID = p.akkID WHERE a.mitgliedsnummer = :mnr";
        $rs = $db->prepare($sql);
        $rs->bindParam(':mnr', $searchInput, PDO::PARAM_INT);
        $rs->execute();
        $rows = $rs->fetchAll();
        $num_rows = count($rows);
    } elseif ( isset($_REQUEST['searchInput']) && strlen(trim($_REQUEST['searchInput'])) > 1 ) {
        $searchInput = $db->quote($_REQUEST['searchInput']);
        $fuzzySearch = fuzzystring($searchInput);
        if ( $fuzzySearch != "" && strlen($fuzzySearch) > 1 ) {
            $fuzzySearch = $fuzzySearch."%";
            $sql = "SELECT DISTINCTROW a.*, p.akkID AS pid FROM tblakk a LEFT JOIN tblpay p ON a.akkID = p.akkID WHERE suchname LIKE :fuzzySearch OR suchvname LIKE :fuzzySearch ORDER BY nachname, vorname";
            $rs = $db->prepare($sql);
            $rs->bindParam(':fuzzySearch', $fuzzySearch, PDO::PARAM_STR);
            $rs->execute();
            $rows = $rs->fetchAll();
            $num_rows = count($rows);
        }
    }
}

include("head.php");

foreach ($inputErrors as $inputError) {
    errmsg($inputError);
}

if ($action == "akk") {
// Akkreditierungsformular
    include("akkform.php");
}
elseif ($action == "topay") {
// Bezahlformular
    include("payform.php");
}
else {
    if ($missingFields) {
        errmsg("Bitte folgende Pflichtfelder ausfüllen: " . implode(", ", $missingFields) . ".");
    }
    if ($invalidFields) {
        errmsg("Bitte folgende Angaben korrigieren: " . implode(", ", $invalidFields) . ".");
    }
// Editierformular
    include("editform.php");
}

include("footer.php");
