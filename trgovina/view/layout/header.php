<?php // [2] Skupna glava in navigacija (odvisna od vloge). ?>
<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <link rel="stylesheet" href = "static/css/style.css" >
    <title>Spletna trgovina</title>
</head>
<body>
    <nav>
        <a href="index.php">Katalog</a>

        <?php if (isset($_SESSION['stranka_id'])): //ali je stranka prijavljena: pokazem pozdrav, profil in odjavo ?>
            | Pozdravljen, <?= htmlspecialchars($_SESSION['stranka_ime']) ?>
            | <a href="index.php?stran=kosarica">Košarica</a>
            | <a href="index.php?stran=narocila">Moja naročila</a>
            | <a href="index.php?stran=profil">Profil</a>
            | <form method="post" action="index.php?stran=odjava" style="display:inline">
                <button type="submit">Odjava</button>
              </form>
        <?php else: //ce nisi prijavljen se lahko prijavis oziroma registriras ?>
            | <a href="index.php?stran=prijava">Prijava</a>
            | <a href="index.php?stran=registracija">Registracija</a>
        <?php endif; ?>
    </nav>

    <main>
        <?php if (isset($_SESSION['sporocilo'])): ?> <!-- sporocila ki pridjjo iz controllerja -->
            <p class="sporocilo"><?= htmlspecialchars($_SESSION['sporocilo']) ?></p>
            <?php unset($_SESSION['sporocilo']); // izbrišemo, da se pokaže samo enkrat ?>
        <?php endif; ?>

