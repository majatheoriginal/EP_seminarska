<?php // [2] Seznam artiklov + iskalno polje. ?>
<h1>Katalog</h1>
<?php if (empty($artikli)): ?>
    <p>Ni artiklov.</p> <!-- če ni artiklov vrni NI ARTIKLOV-->
<?php else: ?>
    <ul>
    <?php foreach ($artikli as $a): ?>
        <li>
            <a href="index.php?stran=artikel&id=<?= (int) $a['id'] ?>"><?= htmlspecialchars($a['naziv']) ?></a>
            – <?= number_format($a['cena'], 2, ',', '.') ?> €
        </li> <!-- htmlspecialchars: če bi bila v nazivu HTML koda (npr. oznaka script),
             se izpiše kot tekst in se ne izvede (zaščita pred XSS) -->
    <?php endforeach; ?>
    </ul>
<?php endif; ?>