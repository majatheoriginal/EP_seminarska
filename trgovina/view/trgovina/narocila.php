
<?php // [2] Seznam preteklih narocil.?>
<h1>Moja naročila</h1>

<?php if (empty($narocila)): ?>
    <p>Še nimaš nobenega naročila.</p>
    <p><a href="index.php">Na katalog</a></p>
<?php else: ?>
    <table>
        <tr>
            <th>Št.</th>
            <th>Datum</th>
            <th>Status</th>
            <th>Znesek</th>
        </tr>
        <?php foreach ($narocila as $n): ?>
            <tr>
                <td><a href="index.php?stran=narocilo&id=<?= (int) $n['id'] ?>"><?= (int) $n['id'] ?></a></td>
                <td><?= htmlspecialchars(date('d. m. Y H:i', strtotime($n['datum_oddaje']))) ?></td>
                <td><?= htmlspecialchars(ucfirst($n['status'])) ?></td>
                <td><?= number_format($n['skupaj'], 2, ',', '.') ?> €</td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
