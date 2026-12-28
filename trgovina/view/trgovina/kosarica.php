<?php // [2] Tabela kosarice s kolicinami. ?>
<?php // $kosarica (seznam: artikel_id, naziv, cena, kolicina) in $skupaj pošlje KosaricaController::prikaz ?>

<h1>Košarica</h1>

<?php if (empty($kosarica)): ?>
    <p>Košarica je prazna.</p>
    <p><a href="index.php">Nazaj na katalog</a></p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Artikel</th>
                <th>Cena</th>
                <th>Količina</th>
                <th>Vmesna vsota</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($kosarica as $k): ?>
            <tr>
                <td>
                    <a href="index.php?stran=artikel&id=<?= (int) $k['artikel_id'] ?>"><?= htmlspecialchars($k['naziv']) ?></a>
                </td>
                <td><?= number_format($k['cena'], 2, ',', '.') ?> €</td>
                <td>
                    <!-- sprememba količine: POST, ker spremeni košarico v bazi -->
                    <form method="post" action="index.php?stran=kosarica-kolicina">
                        <input type="hidden" name="artikel_id" value="<?= (int) $k['artikel_id'] ?>">
                        <input type="number" name="kolicina" value="<?= (int) $k['kolicina'] ?>" min="1" aria-label="Količina">
                        <button type="submit">Posodobi</button>
                    </form>
                </td>
                <td><?= number_format($k['cena'] * $k['kolicina'], 2, ',', '.') ?> €</td>
                <td>
                    <form method="post" action="index.php?stran=kosarica-odstrani">
                        <input type="hidden" name="artikel_id" value="<?= (int) $k['artikel_id'] ?>">
                        <button type="submit">Odstrani</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <p><strong>Skupaj: <?= number_format($skupaj, 2, ',', '.') ?> €</strong></p>

    <p>
        <a href="index.php">Nadaljuj z nakupovanjem</a>
        | <a href="index.php?stran=predracun">Na predračun</a>
    </p>
<?php endif; ?>

