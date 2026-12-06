<?php
require_once __DIR__ . '/../schema.php';

function upgradeSchemaToV1($db) {
        $required = array(
            'tblakk' => array(
                'int unsigned' => 'akkid mitgliedsnummer offenerbeitrag offenerbeitragold',
                'varchar(15)' => 'refcode', 'varchar(60)' => 'vorname nachname',
                'varchar(64)' => 'strasse', 'varchar(10)' => 'plz lv', 'varchar(40)' => 'ort',
                'varchar(2)' => 'nation', 'varchar(50)' => 'kv akkrediteurpt akkrediteurav',
                'date' => 'geburtsdatum eintrittsdatum', 'tinyint' => 'schwebend',
                'varchar(120)' => 'suchname suchvname', 'tinyint unsigned' => 'akkpt akkav',
                'datetime' => 'geaendert', 'varchar(255)' => 'kommentar', 'varchar(1)' => 'warnung'
            ),
            'tbladress' => array(
                'int unsigned' => 'adressid akkid mitgliedsnummer', 'varchar(250)' => 'vorname',
                'varchar(60)' => 'nachname', 'varchar(64)' => 'strasse',
                'varchar(10)' => 'plz lv', 'varchar(40)' => 'ort',
                'varchar(50)' => 'kv akkrediteur', 'datetime' => 'geaendert',
                'varchar(255)' => 'kommentar', 'tinyint unsigned' => 'edit new'
            ),
            'tblbeitrag' => array(
                'varchar(20)' => 'mnr', 'int' => 'opjahr beitragsoll beitragist',
                'date' => 'datumsoll datumist', 'varchar(255)' => 'bemerkung'
            ),
            'tblpay' => array(
                'int unsigned' => 'beitragid akkid', 'varchar(20)' => 'mitgliedsnummer',
                'int' => 'beitragoffen gezahlt', 'varchar(50)' => 'akkrediteur',
                'datetime' => 'geaendert', 'varchar(255)' => 'kommentar'
            ),
            'tbluser' => array('varchar(20)' => 'login', 'varchar(60)' => 'name', 'int' => 'rolle')
        );
        $notNull = array(
            'tblakk' => 'akkid akkpt akkav kommentar', 'tbladress' => 'adressid akkid',
            'tblbeitrag' => 'mnr opjahr beitragsoll', 'tblpay' => 'beitragid', 'tbluser' => ''
        );
        $columns = schemaColumns($db);
        foreach (array_keys($columns) as $table) {
            if ($table !== 'tblschema' && !isset($required[$table])) {
                throw new RuntimeException('Das bestehende Schema enthält eine unbekannte Tabelle: ' . $table);
            }
        }
        foreach ($required as $table => $types) {
            $known = array();
            foreach ($types as $type => $names) {
                foreach (explode(' ', $names) as $name) {
                    $known[$name] = true;
                    if (!isset($columns[$table][$name])) {
                        throw new RuntimeException('Das bestehende Schema ist unvollständig: ' . $table . '.' . $name);
                    }
                    $column = $columns[$table][$name];
                    $actualType = preg_replace('/\b(int|tinyint)\(\d+\)/', '$1', strtolower($column['COLUMN_TYPE']));
                    $nullable = in_array($name, explode(' ', $notNull[$table]), true) ? 'NO' : 'YES';
                    if ($actualType !== $type || $column['IS_NULLABLE'] !== $nullable) {
                        throw new RuntimeException('Das bestehende Schema hat einen unerwarteten Spaltentyp: ' . $table . '.' . $name);
                    }
                }
            }
            if ($table === 'tblakk') {
                $known['stimmberechtigung'] = true;
            } elseif ($table === 'tbladress') {
                $known['nation'] = true;
                $known['geburtsdatum'] = true;
            }
            foreach ($columns[$table] as $name => $column) {
                if (!isset($known[$name])) {
                    throw new RuntimeException('Das bestehende Schema hat eine unbekannte Spalte: ' . $table . '.' . $name);
                }
            }
        }
        foreach (array('nation' => 'varchar(2)', 'geburtsdatum' => 'date') as $name => $type) {
            if (isset($columns['tbladress'][$name]) && (strtolower($columns['tbladress'][$name]['COLUMN_TYPE']) !== $type || $columns['tbladress'][$name]['IS_NULLABLE'] !== 'YES')) {
                throw new RuntimeException('Das bestehende Schema hat einen unerwarteten Spaltentyp: tbladress.' . $name);
            }
        }
        $changes = array();
        if (!isset($columns['tbladress']['nation'])) {
            $changes[] = 'ADD COLUMN nation varchar(2) DEFAULT NULL';
        }
        if (!isset($columns['tbladress']['geburtsdatum'])) {
            $changes[] = 'ADD COLUMN geburtsdatum date DEFAULT NULL';
        }
        if ($changes) {
            $db->exec('ALTER TABLE tbladress ' . implode(', ', $changes));
        }
        if (isset($columns['tblakk']['stimmberechtigung'])) {
            $db->exec('ALTER TABLE tblakk DROP COLUMN stimmberechtigung');
        }
        $columns = schemaColumns($db);
        foreach (array('nation' => 'varchar(2)', 'geburtsdatum' => 'date') as $name => $type) {
            if (!isset($columns['tbladress'][$name]) || strtolower($columns['tbladress'][$name]['COLUMN_TYPE']) !== $type || $columns['tbladress'][$name]['IS_NULLABLE'] !== 'YES') {
                throw new RuntimeException('Die Schemaänderung konnte nicht bestätigt werden: tbladress.' . $name);
            }
        }
        if (isset($columns['tblakk']['stimmberechtigung'])) {
            throw new RuntimeException('Die Schemaänderung konnte nicht bestätigt werden: tblakk.stimmberechtigung');
        }
}