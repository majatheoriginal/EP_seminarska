<?php // [2] Seznam artiklov + iskalno polje. ?>
<h1>Katalog</h1>
<?php if (empty($artikli)): ?>
    <p>Ni artiklov.</p>
<?php else: ?>
    <ul>
    <?php foreach ($artikli as $a): ?>
        <li><?= htmlspecialchars($a['naziv']) ?> – <?= number_format($a['cena'], 2, ',', '.') ?> €</li>
    <?php endforeach; ?>
    </ul>
<?php endif; ?>