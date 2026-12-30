<?php // [2] Seznam artiklov + iskalno polje. $artikli in $isci pošlje ArtikelController::index ?>
<h1>Katalog</h1>


<form method="get" action="index.php"> <!-- get -->
    <input type="hidden" name="stran" value="katalog">
    <input type="text" name="isci" value="<?= htmlspecialchars($isci) ?>" placeholder="npr. -bombažna "> <!-- pise notr -->
    <button type="submit">Išči</button> <!-- button -->
    <?php if ($isci !== ''): ?> <!-- ne ni isici uporabi index.php -->
        <a href="index.php">Počisti</a>
    <?php endif; ?>
</form>

<?php if (empty($artikli)): ?> 
    <p><?= $isci !== '' ? 'Ni zadetkov.' : 'Ni artiklov.' ?></p> <!--ce iskanje ni prazno vrni ni artiklu cene pa ni zadetku -->
<?php else: ?>
    <ul>
    <?php foreach ($artikli as $a): ?>
        <li>
            <a href="index.php?stran=artikel&id=<?= (int) $a['id'] ?>"><?= htmlspecialchars($a['naziv']) ?></a>
            – <?= number_format($a['cena'], 2, ',', '.') ?> €
        </li> <!-- htmlspecialchars: zaščita pred XSS -->
    <?php endforeach; ?>
    </ul>
<?php endif; ?>
