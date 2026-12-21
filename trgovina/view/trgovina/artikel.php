<?php // [2] Podrobnosti, vse slike, ocena.?>
<?php // $artikel pride iz ArtikelController::show() prek ViewHelper::render ?>

<h1><?= htmlspecialchars($artikel['naziv']) ?></h1> <!-- htmlspecialchars: HTML v nazivu se izpiše kot tekst (zaščita pred XSS) -->

<p><?= nl2br(htmlspecialchars($artikel['opis'])) ?></p> <!-- najprej htmlspecialchars, nato nl2br: prelomi vrstic postanejo <br>,
    ki se ne smejo spremeniti nazaj v tekst -->

<p>Cena: <strong><?= number_format($artikel['cena'], 2, ',', '.') ?> €</strong></p> <!-- enak zapis cene kot v katalogu: 15,99 € -->

<p><a href="index.php">← Nazaj na katalog</a></p>
