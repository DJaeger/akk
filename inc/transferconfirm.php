<?php
/**
 * @var array<int, array<string, mixed>> $rows
 * @var string $transferEvidence
 */
?>
<div class="alert alert-warning" role="alert">
    <strong>Achtung:</strong> Es wird kein Geld eingenommen. Das Mitglied wird anhand des vorgelegten Überweisungsbelegs als bezahlt markiert. Gebucht werden 0,00 €.
</div>
<div class="table-responsive cb" tabindex="0" role="region" aria-label="Überweisung">
<table class="table">
    <tr>
        <th>Mnr</th>
        <th>Nachname</th>
        <th>Vorname</th>
        <th>LV</th>
        <th>Offen</th>
        <th>Gebucht</th>
        <th>Beleg / Anmerkung</th>
    </tr>
    <tr>
        <td><?php echo escapeHtml($rows[0]['mitgliedsnummer'] ?? $rows[0]['refcode'] ?? ''); ?></td>
        <td><?php echo escapeHtml($rows[0]['nachname'] ?? ''); ?></td>
        <td><?php echo escapeHtml($rows[0]['vorname'] ?? ''); ?></td>
        <td><?php echo escapeHtml($rows[0]['lv'] ?? ''); ?></td>
        <td class="r"><?php echo zformat((float)($rows[0]['offenerbeitrag'] ?? 0)); ?></td>
        <td class="r"><?php echo zformat(0); ?></td>
        <td><?php echo escapeHtml('Überweisung nachgewiesen: ' . $transferEvidence); ?></td>
    </tr>
</table>
</div>
<form action="index.php" method="POST">
    <input type="hidden" name="fakkid" value="<?php echo escapeHtml($rows[0]['akkID']); ?>">
    <input type="hidden" name="transferEvidence" value="<?php echo escapeHtml($transferEvidence); ?>">
    <button class="btn btn-warning" type="submit" name="transferconfirm" value="1">Ja, als bezahlt markieren</button>
    <button class="btn btn-default cancel" type="submit" name="transfercancel" value="1">Zurück</button>
</form>
