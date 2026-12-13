<?php

if (isset($_POST['fnew'])) {
    require __DIR__ . '/index.php';
    return;
}

$id="mneu";
ini_set('include_path', 'inc');
include("db.php");
include("define.php");

if ($info->akkrolle != 9) {
    denyPageAccess();
}

$db = new mydb();
$akkid = 0;
$action = "new";

include("head.php");
include("editform.php");
include("footer.php");
