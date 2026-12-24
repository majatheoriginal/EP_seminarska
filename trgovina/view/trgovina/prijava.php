
<?php // [2] Obrazec za prijavo ?>
<?php // $napake (seznam napak) in $podatki (prej vpisane vrednosti) pošlje UporabnikController ?>

<h1>Prijava</h1>

<?php if (!empty($napake)): ?>
    <ul class="napake">
    <?php foreach ($napake as $napaka): ?>
        <li><?= htmlspecialchars($napaka) ?></li>
    <?php endforeach; ?>
    </ul>
<?php endif; ?>

<!-- POST: geslo ne sme v URL, poleg tega obrazec spreminja sejo (uporanik postane prijavljen) -->
<form method="post" action="index.php?stran=prijava">


    <p>
        <label for="eposta">E-pošta</label><br>
        <input type="email" id="eposta" name="eposta" required maxlength="255"
               value="<?= htmlspecialchars($podatki['eposta'] ?? '') ?>">
    </p>

    <p>
        <label for="geslo">Geslo</label><br>
        <!-- gesla nikoli ne vrnemo v obrazec, zato nima value -->
        <input type="password" id="geslo" name="geslo">
    </p>

   

    <p><button type="submit">Prijavi se</button></p>
</form>

<p>Še nimaš računa? <a href="index.php?stran=registracija">Registriraj se</a></p>


