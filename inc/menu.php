<?php 
echo "<ul>\n";
href("start", $id, "li", "");
href("statistik", $id, "li", "");
href("anonstat", $id, "li", "");
href("printakk",$id,"li","");
href("postallist",$id,"li","");
if (isAdmin()) href("mneu",$id,"li","");
if (isAdmin()) href("einnahmen",$id,"li","");
if (isAdmin()) href("aenderungen",$id,"li","");
if (isAdmin()) href("user",$id,"li","");
if (isAdmin()) href("upload",$id,"li","");
href("passwd",$id,"li","");
href("logout",$id,"li","");
echo "</ul>\n";
