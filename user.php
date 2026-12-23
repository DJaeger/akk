<?php

$id="user";
ini_set('include_path', 'inc');
include("db.php");
include("define.php");

if (!isAdmin()) {
    denyPageAccess();
}

include("head.php");
warnUnsafeDatabaseRoot(new mydb());
include_once("passwdfkt.php");

function pUserList($db) {
    global $info;

    echo "<div class='table-responsive cb' tabindex='0' role='region' aria-label='Benutzer'>\n";
    echo "<table class='table table-bordered'><tr>\n";
    th("User","l");
    th("Name","l");
    th("Rolle","l");
    th("Aktionen","l");
    echo "</tr>\n";
    $q1=$db->query("SELECT login,name,rolle FROM tbluser ORDER BY login");
    while($res1=$q1->fetch()) {
        echo "<tr>\n";
        td(escapeHtml($res1['login']));
        td(escapeHtml($res1['name']));
        td(escapeHtml($res1['rolle']) . " - " . pRolleText($res1['rolle']));
        $login = rawurlencode($res1['login'] ?? '');
        if ($res1['login'] == $info->akkuser)
            $s="";
        else
            $s="<a href='user.php?m=30&amp;u=" . $login . "'>L&ouml;schen</a>\n";
        td("<a href='user.php?m=20&amp;u=" . $login . "'>Bearbeiten</a> " . $s);
        echo "</tr>\n";
    }
    echo "<tfoot>\n";
    echo "<tr>\n";
    td("");
    td("");
    td("");
    td("<a href='user.php?m=10'>Neu Hinzuf&uuml;gen</a>");
    echo "</tr>\n";
    echo "</tfoot>\n";

    echo "</table>\n";
    echo "</div>\n";
}

function pUserAdd($db,$User,$Name,$Rolle) {
    echo "<h4>User hinzuf&uuml;gen</h4>\n";
    echo "<form method='post' action='user.php' class='form-horizontal'><br>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Benutzername</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<input type='text' class='form-control' name='u' size=15 value='" . escapeHtml($User) . "' autofocus>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Name</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<input type='text' class='form-control' name='n' size=40 value='" . escapeHtml($Name) . "'>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Rolle</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<select class='form-control' size='1' name='r'>\n";
    foreach (AKK_ROLES as $role => $label) {
        echo "<option value='" . $role . "'";
        if ($role==$Rolle || ($Rolle=="" && $role==AKK_ROLE_ACCREDITOR)) echo " selected";
        echo ">" . $role . " - " . $label . "</option>\n";
    }
    echo "</select>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Passwort</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<input type='password' class='form-control' name='p2' size=20 value=''>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Wiederholung</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<input type='password' class='form-control' name='p3' size=20 value=''>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<div class='col-sm-offset-2 col-sm-10'>\n";
    echo "<input type='submit' class='btn btn-primary' name='s10' value='OK'>\n";
    echo "<input type='submit' class='btn btn-default' name='x' value='Abbrechen'>\n";
    echo "</div></div>\n";

    echo "</form>\n";
}

function pUserAddDo($db,$User,$Name,$Rolle,$Pass2,$Pass3) {
    if ($User=="") {
        errmsg("Benutzername muss angegeben sein");
        return(-1);
    }
    if ($Name=="") {
        errmsg("Name muss angegeben sein");
        return(-1);
    }
    if (!pIsValidRole($Rolle)) {
        errmsg("Ung&uuml;ltige Rolle");
        return(-1);
    }
    if ($Pass2=="") {
        errmsg("Passwort muss angegeben sein");
        return(-1);
    }
    if ($Pass2!==$Pass3) {
        errmsg("Passwort stimmt nicht mit der Wiederholung &uuml;berein");
        return(-1);
    }

    $rs=$db->prepare("SELECT name FROM tbluser WHERE login = :login");
    $rs->execute(array('login' => $User));
    $res=$rs->fetch();
    if ($res!=NULL) {
        errmsg("Der User " . escapeHtml($User) . " existiert bereits");
        return(-1);
    }

    pSetPasswd($User,$Pass2);
    $rs=$db->prepare("INSERT INTO tbluser (login,name,rolle) VALUES (:login,:name,:role)");
    $rs->execute(array('login' => $User, 'name' => $Name, 'role' => $Rolle));
    echo "<h4>User " . escapeHtml($User) . " wurde hinzugef&uuml;gt</h4><br>\n";
    return(0);
}

function pUserBearbTest($db,$User,$FlagDel) {
    global $info;

    if ($User == "") {
        errmsg("User muss angegeben sein");
        return(-1);
    }
    if ($FlagDel && $User == $info->akkuser) {
        errmsg("Man kann sich nicht selbst l&ouml;schen");
        return(-1);
    }
    $rs=$db->prepare("SELECT rolle FROM tbluser WHERE login = :login");
    $rs->execute(array('login' => $User));
    $res=$rs->fetch();
    if ($res==NULL) {
        errmsg("User " . escapeHtml($User) . " existiert nicht");
        return(-1);
    }
    return(0);
}

function pUserDel($db,$User) {
    if (pUserBearbTest($db,$User,true)) {
        pUserList($db);
        return;
    }
    echo "Soll der User " . escapeHtml($User) . " gel&ouml;scht werden?<br>\n";
    echo "<form method='post' action='user.php'><br>\n";
    echo "<input type='hidden' name='u' value='" . escapeHtml($User) . "'>\n";
    echo "<input type='submit' class='btn btn-danger' name='s30' value='OK'>\n";
    echo "<input type='submit' class='btn btn-default' name='x' value='Abbrechen'>\n";
    echo "</form>\n";
}

function pUserDelDo($db,$User) {
    if (pUserBearbTest($db,$User,true)) {
        pUserList($db);
        return;
    }
    pSetPasswd($User,"");
    $rs=$db->prepare("DELETE FROM tbluser WHERE login = :login");
    $rs->execute(array('login' => $User));
    echo "<h4>User " . escapeHtml($User) . " wurde gel&ouml;scht</h4><br>\n";
}

function pUserBearb($db,$User,$Name,$Rolle) {
    global $info;

    if (pUserBearbTest($db,$User,false)) {
        pUserList($db);
        return;
    }

    $rs=$db->prepare("SELECT name,rolle FROM tbluser WHERE login = :login");
    $rs->execute(array('login' => $User));
    $res=$rs->fetch();
    if ($res!=NULL) {
        if ($Name=="") $Name=$res['name'];
        if ($Rolle=="") $Rolle=$res['rolle'];
    }

    echo "<h4>User " . escapeHtml($User) . " bearbeiten</h4>\n";
    echo "<form method='post' action='user.php' class='form-horizontal'><br>\n";
    echo "<input type='hidden' name='u' value='" . escapeHtml($User) . "' />\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Benutzername</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<p class='form-control-static'>" . escapeHtml($User) . "</p>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Name</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<input type='text' class='form-control' name='n' size=40 value='" . escapeHtml($Name) . "'>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Rolle</label>\n";
    echo "<div class='col-sm-10'>\n";
    if ($info->akkuser == $User) {
        echo "<input type='hidden' name='r' value='" . escapeHtml($Rolle) . "' />\n";
        echo "<p class='form-control-static'>" . AKK_ROLE_ADMIN . " - " . pRolleText(AKK_ROLE_ADMIN) . "</p>\n";
    } else {
        echo "<select class='form-control' size='1' name='r'>\n";
        foreach (AKK_ROLES as $role => $label) {
            echo "<option value='" . $role . "'";
            if ($role==$Rolle || ($Rolle=="" && $role==AKK_ROLE_ACCREDITOR)) echo " selected";
            echo ">" . $role . " - " . $label . "</option>\n";
        }
        echo "</select>\n";
    }
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Passwort</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<input type='password' class='form-control' name='p2' size=20 autofocus>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<label class='col-sm-2 control-label'>Wiederholung</label>\n";
    echo "<div class='col-sm-10'>\n";
    echo "<input type='password' class='form-control' name='p3' size=20>\n";
    echo "</div></div>\n";

    echo "<div class='form-group'>\n";
    echo "<div class='col-sm-offset-2 col-sm-10'>\n";
    echo "<input type='submit' class='btn btn-primary' name='s20' value='OK'>\n";
    echo "<input type='submit' class='btn btn-default' name='x' value='Abbrechen'>\n";
    echo "</div></div>\n";

    echo "</form>\n";
}

function pUserBearbDo($db,$User,$Name,$Rolle,$Pass2,$Pass3) {
    global $info;

    if (pUserBearbTest($db,$User,false)) {
        return(-1);
    }
    if ($Name=="") {
        errmsg("Name muss angegeben sein");
        return(-1);
    }
    if (!pIsValidRole($Rolle)) {
        errmsg("Ung&uuml;ltige Rolle");
        return(-1);
    }
    if (($Pass2!="" || $Pass3!="") && $Pass2!==$Pass3) {
        errmsg("Passwort stimmt nicht mit der Wiederholung &uuml;berein");
        return(-1);
    }
    if ($User==$info->akkuser && $Rolle!=AKK_ROLE_ADMIN) {
        errmsg("Man kann sich nicht selbst den Admin-Status nehmen");
        return(-1);
    }

    $rs=$db->prepare("SELECT name,rolle FROM tbluser WHERE login = :login");
    $rs->execute(array('login' => $User));
    $res=$rs->fetch();
    if ($res==NULL) {
        $NameAlt="";
        $RolleAlt="";
    } else {
        $NameAlt=$res['name'];
        $RolleAlt=$res['rolle'];
    }

    if ($Pass2=="" && $NameAlt==$Name && $RolleAlt==$Rolle) {
        $StatusText="Keine &Auml;nderung";
    } else {
        $StatusText="";
        if ($Pass2!="") {
            pSetPasswd($User,$Pass2);
            $StatusText="Passwort gesetzt";
        }
        if ($NameAlt!=$Name || $RolleAlt!=$Rolle) {
            $rs=$db->prepare("UPDATE tbluser SET name = :name, rolle = :role WHERE login = :login");
            $rs->execute(array('name' => $Name, 'role' => $Rolle, 'login' => $User));
            if ($StatusText!="") $StatusText = $StatusText . ", ";
            $StatusText=$StatusText . " Daten aktualisiert";
        }
    }
    echo "<h4>" . $StatusText . " bei User " . escapeHtml($User) . "</h4><br>\n";
    return(0);
}

$Maske="";
$User="";
$Name="";
$Rolle="";
$Pass2="";
$Pass3="";

$db=new mydb();

if (!isset($_REQUEST['x'])) {
    if (isset($_REQUEST['m'])) {
        $Maske=preg_replace("/[^0-9]/","",$_REQUEST['m']);
    } elseif (isset($_REQUEST['s10'])) {
        $Maske=11;
    } elseif (isset($_REQUEST['s20'])) {
        $Maske=21;
    } elseif (isset($_REQUEST['s30'])) {
        $Maske=31;
    }
    if (isset($_REQUEST['u'])) {
        $User=$_REQUEST['u'];
        if ($User!=="" && !pIsValidUsername($User)) {
            errmsg($username_err);
            $User="";
        }
    }
    // Name: druckbare ASCII-Zeichen außer Doppelpunkt sowie Umlaute und ß
    if (isset($_REQUEST['n'])) {
        $Name=$_REQUEST['n'];
        if ($Name!=="" && (!is_string($Name) || !preg_match('/^[ !-9;-~äöüÄÖÜß]{1,60}$/u',$Name))) {
            errmsg("Der Name darf höchstens 60 Zeichen lang sein und nur aus Buchstaben (inkl. Umlaute und ß), Ziffern, Leerzeichen und Sonderzeichen außer Doppelpunkt bestehen");
            $Name="";
        }
    }
    if (isset($_REQUEST['r'])) {
        $Rolle=$_REQUEST['r'];
    }
    if (isset($_POST['p2'])) {
        $Pass2=$_POST['p2'];
        if ($Pass2 !== "" && !pIsValidPassword($Pass2)) {
            errmsg($pass_err);
            $Pass2="";
        }
    }
    if (isset($_POST['p3'])) {
        $Pass3=$_POST['p3'];
    }
}

try {
    switch($Maske) {
        case 10: pUserAdd($db,"","","");
                 break;
        case 11: $res=pUserAddDo($db,$User,$Name,$Rolle,$Pass2,$Pass3);
                 if ($res==0)
                     pUserList($db);
                 else
                     pUserAdd($db,$User,$Name,$Rolle);
                 break;
        case 20: pUserBearb($db,$User,"","");
                 break;
        case 21: $res=pUserBearbDo($db,$User,$Name,$Rolle,$Pass2,$Pass3);
                 if ($res==0)
                     pUserList($db);
                 else
                     pUserBearb($db,$User,$Name,$Rolle);
                 break;
        case 30: pUserDel($db,$User);
                 break;
        case 31: pUserDelDo($db,$User);
                 pUserList($db);
                 break;
        default: pUserList($db);
    }
} catch (AuthFileException $error) {
    errmsg(escapeHtml($error->getMessage()));
}
include("footer.php");
