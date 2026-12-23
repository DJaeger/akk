<?php

require_once __DIR__ . '/const.php';

function href($seite, $currentid, $tag="", $linkid="", $c="", $ort="", $linktext="") {
// Gibt links zurück, ggf. mit HTML-tags
    global $website;
    if ($c != "") $c = " class = '".$c."'";
    if ($tag != "") {
        $a = "<".$tag.$c.">";
        $e = "</".$tag.">\n";
    }
    else {
        $a = "";
        $e = "";
    }
    $hmenu = $website[$seite]['hmenu'];
    $menu  = $website[$seite]['menu'];
    $page  = $website[$seite]['page'];
    $titel = $website[$seite]['titel'];
    if ($linktext == "") {$text  = $website[$seite]['text'];} else {$text = $linktext;}
    if ($titel == "") $titel = $text;
    if ($page == "")  $page  = $menu;

    ($seite == "start" || $hmenu=="start" || $hmenu=="") ? $link="/" : $link="/".$hmenu."/";
    if ($page != "") $link.=$page.".php";

    echo "$a<a";
    if ($linkid != "")        echo " id='$linkid'";
    if ($seite != $currentid || $seite == "start") echo " href='$link'";
    if ($seite == $currentid) echo " class='current'";
    echo " title='" . escapeHtml($titel) . "'>" . escapeHtml($text) . "</a>$e";
}

function ordutf8($string, &$offset) {
    $code = ord(substr($string, $offset,1));
    if ($code >= 128) {        //otherwise 0xxxxxxx
        if ($code < 224) $bytesnumber = 2;             //110xxxxx
        else if ($code < 240) $bytesnumber = 3;        //1110xxxx
        else $bytesnumber = 4;                         //11110xxx
        $codetemp = $code - 192 - ($bytesnumber > 2 ? 32 : 0) - ($bytesnumber > 3 ? 16 : 0);
        for ($i = 2; $i <= $bytesnumber; $i++) {
            $offset ++;
            $code2 = ord(substr($string, $offset, 1)) - 128;        //10xxxxxx
            $codetemp = $codetemp*64 + $code2;
        }
        $code = $codetemp;
    }
    $offset += 1;
    if ($offset >= strlen($string)) $offset = -1;
    return $code;
}

function utoa($n) {
// ist dieselbe Funktion, wie auf dem SQL-Server, um dort die Suchstrings zu erstellen.
// von SQL direkt übersetzt in PHP
    if ($n >= 97 && $n <= 122) {$result = $n;}
    elseif ($n == 154) {$result = 115;}
    elseif ($n == 158) {$result = 122;}
    elseif ($n == 161) {$result = 105;}
    elseif ($n == 223) {$result = 115;}
    elseif ($n == 224) {$result = 97;}
    elseif ($n == 225) {$result = 97;}
    elseif ($n == 226) {$result = 97;}
    elseif ($n == 227) {$result = 97;}
    elseif ($n == 228) {$result = 97;}
    elseif ($n == 229) {$result = 97;}
    elseif ($n == 230) {$result = 97;}
    elseif ($n == 231) {$result = 99;}
    elseif ($n == 232) {$result = 101;}
    elseif ($n == 233) {$result = 101;}
    elseif ($n == 234) {$result = 101;}
    elseif ($n == 235) {$result = 101;}
    elseif ($n == 236) {$result = 105;}
    elseif ($n == 237) {$result = 105;}
    elseif ($n == 238) {$result = 105;}
    elseif ($n == 239) {$result = 105;}
    elseif ($n == 240) {$result = 111;}
    elseif ($n == 241) {$result = 110;}
    elseif ($n == 242) {$result = 111;}
    elseif ($n == 243) {$result = 111;}
    elseif ($n == 244) {$result = 111;}
    elseif ($n == 245) {$result = 111;}
    elseif ($n == 246) {$result = 111;}
    elseif ($n == 248) {$result = 111;}
    elseif ($n == 249) {$result = 117;}
    elseif ($n == 250) {$result = 117;}
    elseif ($n == 251) {$result = 117;}
    elseif ($n == 252) {$result = 117;}
    elseif ($n == 253) {$result = 121;}
    elseif ($n == 254) {$result = 121;}
    elseif ($n == 255) {$result = 121;}
    elseif ($n == 263) {$result = 99;}
    else $result = 0;
    return $result;
}

function fuzzystring($nstring) {
    $fuzzystring = '';
    $s0 = '';
    $nstring = mb_strtolower($nstring, 'UTF-8');
    $nstring = str_replace('ae','a',$nstring);
    $nstring = str_replace('oe','o',$nstring);
    $nstring = str_replace('ue','u',$nstring);
    $nstring = str_replace('ck','k',$nstring);
    $nstring = str_replace('ie','i',$nstring);
    if ($nstring === '') return '';
    // h nur am Anfang behalten
    $nstring = mb_substr($nstring,0,1,'UTF-8') . str_replace('h','',mb_substr($nstring,1,null,'UTF-8'));
    $offset = 0;
    while ($offset >= 0) {
        $n =  ordutf8($nstring, $offset);
        $s = (utoa($n) === 0) ? "" : chr(utoa($n)) ;
        if ($s != $s0) {$fuzzystring = $fuzzystring . $s;}
        $s0 = $s;
    }
    return $fuzzystring;
}

function zformat($zahl) {
   return number_format($zahl,2,',','.');
}

function td($x, $c = "", $a = "") {
   if ($a == "" || $x == "") {
      $a1=""; $a2="";
   }
   else {
      $a1="<a href='".$a."'>";
      $a2="</a>";
   }
   if ($c != "") {$c = " class='".$c."'";}
   echo "<td$c>$a1$x$a2</td>";
}

function tdz($x, $c = "") {
   $s = "<td class='r $c'>".number_format($x ?? 0,2,',','.')."</td>";
   print $s;
}

function tdz0($x, $c = "") {
   $s = "<td class='r $c'>".number_format($x,0,',','.')."</td>";
   print $s;
}

function tdr($x, $c = "") {
   echo "<td class='r $c'>$x</td>";
}

function th($x, $c = "", $a = "") {
   if ($a == "") {
      $a1=""; $a2="";
   }
   else {
      $a1="<a href='".$a."'>";
      $a2="</a>";
   }
   if ($c != "") {$c = " class='".$c."'";}
   echo "<th$c>$a1$x$a2</th>";
}

function successmsg($msg) {
    echo "<div class='alert alert-success' role='alert'>" . $msg . "</div>";
}

function warnmsg($msg) {
    echo "<div class='alert alert-warning' role='alert'>" . $msg . "</div>";
}

function warnUnsafeDatabaseRoot($db) {
    if (databaseRootPasswordIsUnsafe($db)) {
        warnmsg("Der Datenbank-Benutzer <b>root</b> hat das unsichere Passwort <b>y</b>. Ursache ist ein Fehler in einer früheren Version des"
            . " Installationsskripts. Das Akk-Tool funktioniert trotzdem. Bitte führe auf dem Server einmal diesen Befehl aus:"
            . "<br><code>sudo mysql -e \"ALTER USER root@localhost IDENTIFIED VIA unix_socket\"</code>");
    }
}

function errmsg($msg) {
    echo "<div class='alert alert-danger' role='alert'>" . $msg . "</div>";
}

function denyPageAccess(): void {
    global $id, $info, $h2, $website;
    http_response_code(403);
    include("head.php");
    errmsg("Du bist nicht berechtigt diese Seite zu öffnen!");
    include("footer.php");
    exit;
}

function isAdmin() {
    global $info;

    return $info->akkrolle == AKK_ROLE_ADMIN;
}

function isUnsignedInt($value, $allowEmpty = false) {
    if (is_int($value)) {
        return $value >= 0;
    }
    return is_string($value) && (($allowEmpty && $value === '') || preg_match('/^\d+$/', $value) === 1);
}

function parseDate($value) {
    if (!is_string($value)) {
        return false;
    }
    if ($value === '') {
        return null;
    }
    if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $value, $m)) {
        list(, $day, $month, $year) = $m;
    } elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
        list(, $year, $month, $day) = $m;
    } else {
        return false;
    }
    return checkdate((int)$month, (int)$day, (int)$year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : false;
}

function isFormText($value, int $maxLength): bool {
    return is_string($value) && mb_check_encoding($value, 'UTF-8') && mb_strlen($value, 'UTF-8') <= $maxLength;
}

function escapeHtml($value, $fallback = '') {
    return htmlspecialchars($value ?? $fallback, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function escapeConfigValue($config, $section, $key, $fallback = '') {
    return escapeHtml($config[$section][$key] ?? null, $fallback);
}

function checked($base,$name,$value) {
    if(!empty($base[$name]) && $base[$name] == $value) {
        return 'checked="checked"';
    } else {
        return '';
    }
}
function selected($base,$name,$option) {
    if(!empty($base[$name]) && $base[$name] == $option) {
        return 'selected="selected"';
    } else {
        return '';
    }
}

function csv_to_array($filename='', $delimiter=',', $rowcount=false) {
    if(!file_exists($filename) || !is_readable($filename))
        return FALSE;

    $header = NULL;
    $data = array();
    if (($handle = fopen($filename, 'r')) !== FALSE)
    {
        while (($row = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== FALSE)
        {
            $num = count($row);
            if(!$header) {
                if ($rowcount && $num != $rowcount) {
                    return false;
                }
                foreach($row AS $value) {
                    $header[] = trim($value,'﻿"');
                }
            } else {
                if ($rowcount) {
                    $row = array_slice($row, 0, $rowcount);
                }
                $data[] = array_combine($header, $row);
            }
        }
        fclose($handle);
    }
    return $data;
}

function unescapeIniValue($value) {
    return preg_replace_callback('/(\\\\+)(?=\$\{)|\\\\([\\\\"$])/', function ($match) {
        return isset($match[2]) ? $match[2] : $match[1];
    }, $value);
}

function escapeIniValue($value) {
    if (strpbrk($value, "\r\n") !== false) {
        throw new InvalidArgumentException('INI-Werte dürfen keine Zeilenumbrüche enthalten.');
    }
    return preg_replace_callback('/(\\\\+)(?=\$\{)|([\\\\"])/', function ($match) {
        return isset($match[2]) ? '\\' . $match[2] : $match[1];
    }, $value);
}

function arr2ini(array $a, array $parent = array()) {
    $out = '';
    foreach ($a as $k => $v) {
        if (is_array($v)) {
            //subsection case
            //merge all the sections into one array...
            $sec = array_merge((array) $parent, (array) $k);
            //add section information to the output
            $out .= '[' . join('.', $sec) . ']' . PHP_EOL;
            //recursively traverse deeper
            $out .= arr2ini($v, $sec);
        } else {
            //plain key->value case
            $escaped = escapeIniValue($v);
            $out .= "$k=\"$escaped\"" . PHP_EOL;
        }
    }
    return $out;
}

function placeholders($text, $count=0, $separator=",") {
    $result = array();
    if($count > 0){
        for($x=0; $x<$count; $x++){
            $result[] = $text;
        }
    }

    return implode($separator, $result);
}

function parms($string,$data) {
    $indexed=$data==array_values($data);
    foreach($data as $k=>$v) {
        if(is_string($v)) $v="'$v'";
        if($indexed) $string=preg_replace('/\?/',$v,$string,1);
        else $string=str_replace(":$k",$v,$string);
    }
    return $string;
}
