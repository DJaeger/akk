<?php

require_once __DIR__ . '/../functions.php';

function upgradeSchemaToV2($db) {
    $db->beginTransaction();
    try {
        $members = $db->query('SELECT akkID, nachname, vorname FROM tblakk')->fetchAll(PDO::FETCH_ASSOC);
        $update = $db->prepare('UPDATE tblakk SET suchname = :suchname, suchvname = :suchvname WHERE akkID = :akkID');
        foreach ($members as $member) {
            $update->execute(array(
                'suchname' => fuzzystring($member['nachname'] ?? ''),
                'suchvname' => fuzzystring($member['vorname'] ?? ''),
                'akkID' => $member['akkID']
            ));
        }
        $db->commit();
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
}
