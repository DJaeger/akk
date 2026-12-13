<?php
$id="printakk";
ini_set('include_path', 'inc');
include("db.php");
include("define.php");
include("head.php");
$db = new mydb();


if ($info->PT == 1) {
?>
    <h1>Druckliste Akkreditierte PT</h1>

    <div class="table-responsive cb" tabindex="0" role="region" aria-label="Druckliste Akkreditierte PT">
    <table class="table table-bordered">
        <colgroup>
            <col width="10%">
            <col width="10%">
            <col width="10%">
            <col width="10%">
            <col width="10%">
            <col width="10%">
        </colgroup>
<?php

    // reset variable
    $num_rows = 0;

    $mnr = intval($_REQUEST['mnr']);
    $sql = "SELECT DISTINCTROW * FROM tblakk WHERE akkPT = 1 ORDER BY mitgliedsnummer";
    $rs = $db->prepare($sql);
    $rs->execute();
    $rows = $rs->fetchAll();
    $num_rows = count($rows);

    if ($num_rows > 0) {
        for ($i=0; $i<count($rows); $i++) {
            echo "<tr>";
            if (is_null($rows[$i]['mitgliedsnummer'])) {
                $mnrref = $rows[$i]['refcode'];
                $c = "refc";
            } else {
                $mnrref = $rows[$i]['mitgliedsnummer'];
                $c = "";
            }
            td(escapeHtml($mnrref));
            td(escapeHtml($rows[$i]['nachname']));
            td(escapeHtml($rows[$i]['vorname']));
            if (is_null($rows[$i]['mitgliedsnummer'])) {
                td(escapeHtml($rows[$i]['kommentar']));
            } else {
                td("");
            }

            echo "</tr>\n";
        }
    }

?>
    </table>
    </div>
<?php
}

if ($info->AV == 1) {
?>
    <h1>Druckliste Akkreditierte AV</h1>

    <div class="table-responsive cb" tabindex="0" role="region" aria-label="Druckliste Akkreditierte AV">
    <table class="table table-bordered">
        <colgroup>
            <col width="10%">
            <col width="10%">
            <col width="10%">
            <col width="10%">
            <col width="10%">
            <col width="10%">
        </colgroup>
<?php

    // reset variable
    $num_rows = 0;

    $mnr = intval($_REQUEST['mnr']);
    $sql = "SELECT DISTINCTROW * FROM tblakk WHERE akkAV = 1 ORDER BY mitgliedsnummer";
    $rs = $db->prepare($sql);
    $rs->execute();
    $rows = $rs->fetchAll();
    $num_rows = count($rows);

    if ($num_rows > 0) {
        for ($i=0; $i<count($rows); $i++) {
            echo "<tr>";
            if (is_null($rows[$i]['mitgliedsnummer'])) {
                $mnrref = $rows[$i]['refcode'];
                $c = "refc";
            } else {
                $mnrref = $rows[$i]['mitgliedsnummer'];
                $c = "";
            }
            td(escapeHtml($mnrref));
            td(escapeHtml($rows[$i]['nachname']));
            td(escapeHtml($rows[$i]['vorname']));
            if (is_null($rows[$i]['mitgliedsnummer'])) {
                td(escapeHtml($rows[$i]['kommentar']));
            } else {
                td("");
            }

            echo "</tr>\n";
        }
    }

?>
    </table>
    </div>
<?php
}

include("footer.php");
