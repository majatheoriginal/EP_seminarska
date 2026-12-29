
<h1>Predračun</h1>
<?php // [2] Predracun + gumb za potrditev. ?>
<h2>Kupec in naslov za dostavo</h2>
<p>
    <?= htmlspecialchars($stranka['ime'] . ' ' . $stranka['priimek']) ?><br>
    <?= htmlspecialchars($stranka['ulica'] . ' ' . $stranka['hisna_stevilka']) ?><br>
    <?= htmlspecialchars($stranka['postna_stevilka'] . ' ' . $stranka['posta']) ?>
</p>
<p><a href="index.php?stran=profil">Spremeni naslov</a></p>

<h2>Postavke</h2>
<table>
    <tr>
        <th>Artikel</th>
        <th>Cena</th>
        <th>Količina</th>
        <th>Vmesna vsota</th>
    </tr>
    <?php foreach ($kosarica as $k): ?>
        <tr>
            <td><?= htmlspecialchars($k['naziv']) ?></td>
            <td><?= number_format($k['cena'], 2, ',', '.') ?> €</td>
            <td><?= (int) $k['kolicina'] ?></td>
            <td><?= number_format($k['cena'] * $k['kolicina'], 2, ',', '.') ?> €</td>
        </tr>
    <?php endforeach; ?>
</table>

<p><strong>Skupaj za plačilo: <?= number_format($skupaj, 2, ',', '.') ?> €</strong></p>

<!-- POST, ker ustvari naročilo v bazi -->
<form method="post" action="index.php?stran=nakup">
    <button type="submit">Potrdi nakup</button>
</form>

<p><a href="index.php?stran=kosarica">Nazaj v košarico</a></p>