<?php // [2] Podrobnosti narocila.?>
<h1>Naročilo št. <?= (int) $narocilo['id'] ?></h1>

<p>
    Datum: <?= htmlspecialchars(date('d. m. Y H:i', strtotime($narocilo['datum_oddaje']))) ?><br>
    Status: <strong><?= htmlspecialchars(ucfirst($narocilo['status'])) ?></strong>
</p>

<?php $skupaj = 0; ?>
<table>
    <tr>
        <th>Artikel</th>
        <th>Cena ob nakupu</th>
        <th>Količina</th>
        <th>Vmesna vsota</th>
    </tr>
    <?php foreach ($postavke as $p): ?>
        <?php $vmesna = $p['cena_enote'] * $p['kolicina']; $skupaj += $vmesna; ?>
        <tr>
            <td><?= htmlspecialchars($p['naziv']) ?></td>
            <td><?= number_format($p['cena_enote'], 2, ',', '.') ?> €</td>
            <td><?= (int) $p['kolicina'] ?></td>
            <td><?= number_format($vmesna, 2, ',', '.') ?> €</td>
        </tr>
    <?php endforeach; ?>
</table>

<p><strong>Skupaj: <?= number_format($skupaj, 2, ',', '.') ?> €</strong></p>

<p><a href="index.php?stran=narocila">Nazaj na naročila</a></p>
