<?php // [2] Skupna glava in navigacija (odvisna od vloge). ?>
<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <title>Spletna trgovina</title>
</head>
<body>
    <nav><a href="index.php">Katalog</a></nav>

    <?php if (isset($_SESSION['stranka_id'])):  //ali je stranka prjavljena:  pokazm se odjava ?> 
        | Pozdravljen,   <?= htmlspecialchars($_SESSION['stranka_ime']) ?> 
            <form method="post" action="index.php?stran=odjava" style="display:inline">
                <button type="submit">Odjava</button>
    <?php else: //ce nisi prjavljen se lahko prjaves oziroma registriras ?>
            | <a href="index.php?stran=prijava">Prijava</a>
            | <a href="index.php?stran=registracija">Registracija</a>
        <?php endif; ?>
    <main>
        <?php if (isset($_SESSION['sporocilo'])): ?>
    <p class="sporocilo"><?= htmlspecialchars($_SESSION['sporocilo']) ?></p>
    <?php unset($_SESSION['sporocilo']); // izbrišemo, da se pokaže samo enkrat ?>
<?php endif; ?>