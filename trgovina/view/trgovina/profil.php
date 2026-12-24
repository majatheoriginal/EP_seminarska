<?php // [2] Profil stranke: urejanje osebnih podatkov in gesla. ?>
<?php // $podatki (trenutni podatki iz baze) in $napake pošlje UporabnikController::profil() ?>

<h1>Moj profil</h1>

<?php if (!empty($napake)): ?>
    <ul class="napake">
    <?php foreach ($napake as $napaka): ?>
        <li><?= htmlspecialchars($napaka) ?></li>
    <?php endforeach; ?>
    </ul>
<?php endif; ?>

<!-- osebni podatki --> 
<h2>Osebni podatki</h2>
<!-- POST, ker spreminja podatke v bazi -->
<form method="post" action="index.php?stran=profil">

    <p>
        <label for="ime">Ime</label><br>
        <input type="text" id="ime" name="ime" required maxlength="100"  
               value="<?= htmlspecialchars($podatki['ime'] ?? '') ?>">  <!-- najvec 1000 --> 
    </p>

    <p>
        <label for="priimek">Priimek</label><br>
        <input type="text" id="priimek" name="priimek" required maxlength="100"
               value="<?= htmlspecialchars($podatki['priimek'] ?? '') ?>">
    </p>

    <p>
        <label for="eposta">E-pošta</label><br>
        <input type="email" id="eposta" name="eposta" required maxlength="255"
               value="<?= htmlspecialchars($podatki['eposta'] ?? '') ?>">
    </p>

    <p>
        <label for="ulica">Ulica</label><br>
        <input type="text" id="ulica" name="ulica" required maxlength="150"
               value="<?= htmlspecialchars($podatki['ulica'] ?? '') ?>">
    </p>

    <p>
        <label for="hisna_stevilka">Hišna številka</label><br>
        <input type="text" id="hisna_stevilka" name="hisna_stevilka" required maxlength="20"
               value="<?= htmlspecialchars($podatki['hisna_stevilka'] ?? '') ?>">
    </p>

    <p>
        <label for="posta">Pošta</label><br>
        <input type="text" id="posta" name="posta" required maxlength="100"
               value="<?= htmlspecialchars($podatki['posta'] ?? '') ?>">
    </p>

    <p>
        <label for="postna_stevilka">Poštna številka</label><br>
        <input type="text" id="postna_stevilka" name="postna_stevilka" required maxlength="10"
               value="<?= htmlspecialchars($podatki['postna_stevilka'] ?? '') ?>">
    </p>

    <p><button type="submit">Shrani podatke</button></p>
</form>

<!--sprememba gesla -->
<h2>Sprememba gesla</h2>
<!-- ločen obrazec: geslo spreminjamo posebej in zahtevamo staro geslo -->
<form method="post" action="index.php?stran=geslo">

    <p>
        <label for="staro_geslo">Trenutno geslo</label><br>
        <input type="password" id="staro_geslo" name="staro_geslo" required autocomplete="current-password">
    </p>

    <p>
        <label for="novo_geslo">Novo geslo (vsaj 8 znakov)</label><br>
        <input type="password" id="novo_geslo" name="novo_geslo" required minlength="8" autocomplete="new-password">
    </p>

    <p>
        <label for="novo_geslo2">Ponovi novo geslo</label><br>
        <input type="password" id="novo_geslo2" name="novo_geslo2" required minlength="8" autocomplete="new-password">
    </p>

    <p><button type="submit">Spremeni geslo</button></p>
</form>

<p><a href="index.php?stran=narocila">Moja naročila</a> | <a href="index.php">Nazaj na katalog</a></p>
