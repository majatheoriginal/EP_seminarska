<?php // [2] Podrobnosti, vse slike, ocena. ?>
<?php // $artikel pride iz ArtikelController::show() prek ViewHelper::render ?>

<h1><?= htmlspecialchars($artikel['naziv']) ?></h1> <!-- htmlspecialchars: HTML v nazivu se izpiše kot tekst (zaščita pred XSS) -->

<p><?= nl2br(htmlspecialchars($artikel['opis'])) ?></p> <!-- najprej htmlspecialchars, nato nl2br -->

<!-- ocena -->
<?php if ($ocena['stevilo'] == 0): ?>
    <p>Ocena: izdelek še ni ocenjen</p>
<?php else: ?>
    <p>Ocena: <?= number_format($ocena['povprecje'], 1, ',') ?> / 5 <!-- zapise se na eno decimalno mesto -->

       (<?= $ocena['stevilo'] ?> ocen)</p>
<?php endif; ?>


<p>Cena: <strong><?= number_format($artikel['cena'], 2, ',', '.') ?> €</strong></p> <!-- enak zapis cene kot v katalogu: 15,99 € -->

<?php if (isset($_SESSION['stranka_id'])): // samo prijavljena stranka ima košarico ?>
    <!-- POST, ker spremeni košarico v bazi -->
    <form method="post" action="index.php?stran=kosarica-dodaj">
        <!-- skrito polje: kateri artikel dodajamo (uporabnik ga ne vidi) -->
        <input type="hidden" name="artikel_id" value="<?= (int) $artikel['id'] ?>">

        <label for="kolicina">Količina</label>
        <input type="number" id="kolicina" name="kolicina" value="1" min="1">

        <button type="submit">Dodaj v košarico</button>
    </form>
    <form method="post" action="index.php?stran=oceni">
        <!-- artikel id-->
        <input type="hidden" name="artikel_id" value="<?= (int) $artikel['id'] ?>">
        <label for="ocena">Tvoja ocena</label>
        <select id="ocena" name = "ocena">
            <option value = "1">1</option>
            <option value = "2">2</option>
            <option value = "3">3</option>
            <option value = "4">4</option>
            <option value = "5">5</option>
        </select>


        <button type="submit">Oceni</button>
    </form>
<?php else: // anonimni odjemalec ?>
    <p><a href="index.php?stran=prijava">Za nakup se prijavi</a></p>
<?php endif; ?>

<p><a href="index.php">← Nazaj na katalog</a></p>
