
<?php // [2] Obrazec za registracijo + CAPTCHA. ?>
<?php // $napake (seznam napak) in $podatki (prej vpisane vrednosti) pošlje UporabnikController ?>

<h1>Registracija</h1>

<?php if (!empty($napake)): ?>
    <ul class="napake">
    <?php foreach ($napake as $napaka): ?>
        <li><?= htmlspecialchars($napaka) ?></li>
    <?php endforeach; ?>
    </ul>
<?php endif; ?>

<!-- POST: geslo ne sme v URL, poleg tega obrazec spreminja bazo -->
<form method="post" action="index.php?stran=registracija">

    <p>
        <label for="ime">Ime</label><br>
        <input type="text" id="ime" name="ime" required maxlength="100"
               value="<?= htmlspecialchars($podatki['ime'] ?? '') ?>">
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
        <label for="geslo">Geslo (vsaj 8 znakov)</label><br>
        <!-- gesla nikoli ne vrnemo v obrazec, zato nima value -->
        <input type="password" id="geslo" name="geslo" required minlength="8">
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

    <!-- TODO: sem pride kasneje CAPTCHA (V1) -->

    <p><button type="submit">Registriraj se</button></p>
</form>

