<?php // [2] Skupna glava in navigacija (odvisna od vloge). ?>
<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <title>Spletna trgovina</title>
</head>
<body>
    <nav><a href="index.php">Katalog</a></nav>
    <main>
        <?php if (isset($_SESSION['sporocilo'])): ?>
    <p class="sporocilo"><?= htmlspecialchars($_SESSION['sporocilo']) ?></p>
    <?php unset($_SESSION['sporocilo']); // izbrišemo, da se pokaže samo enkrat ?>
<?php endif; ?>