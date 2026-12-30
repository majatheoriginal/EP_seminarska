<?php if (!isset($uporabnik)) exit; ?>

<h1>Uprava</h1>

<?php if ($prijavljen): ?>

    <p>Pozdravljen, <?= htmlspecialchars($uporabnik['ime']) ?></p>
    <p>Vloga: <?= htmlspecialchars($uporabnik['vloga']) ?></p>

    <!-- Obvestila -->
    <?php if ($napaka !== ''): ?>
        <p style="color: red">
            <?= htmlspecialchars($napaka) ?>
        </p>
    <?php elseif (isset($_SESSION['uprava_uspeh'])): ?>
        <p style="color: green">
            <?= htmlspecialchars($_SESSION['uprava_uspeh']) ?>
        </p>
        <?php unset($_SESSION['uprava_uspeh']); ?>
    <?php endif; ?>

    <hr>

    <!-- Urejanje profila -->
    <h2>Moj profil</h2>

    <form method="post" action="index.php?stran=uprava">

        <input type="hidden" name="csrf"
               value="<?= $_SESSION['uprava_csrf'] ?>">

        <p>
            Ime:<br>
            <input type="text" name="ime" required maxlength="100"
                   value="<?= htmlspecialchars($profil['ime']) ?>">
        </p>

        <p>
            Priimek:<br>
            <input type="text" name="priimek" required maxlength="100"
                   value="<?= htmlspecialchars($profil['priimek']) ?>">
        </p>

        <p>
            E-pošta:<br>
            <input type="email" name="eposta" required maxlength="255"
                   value="<?= htmlspecialchars($profil['eposta']) ?>">
        </p>

        <button name="akcija" value="profil">
            Shrani profil
        </button>

    </form>

    <hr>

    <!-- Sprememba gesla -->
    <h2>Sprememba gesla</h2>

    <form method="post" action="index.php?stran=uprava">

        <input type="hidden" name="csrf"
               value="<?= $_SESSION['uprava_csrf'] ?>">

        <p>
            Trenutno geslo:<br>
            <input type="password" name="staro_geslo"
                   autocomplete="current-password" required>
        </p>

        <p>
            Novo geslo (vsaj 12 znakov):<br>
            <input type="password" name="novo_geslo"
                   autocomplete="new-password" minlength="12" required>
        </p>

        <p>
            Ponovi novo geslo:<br>
            <input type="password" name="ponovi_geslo"
                   autocomplete="new-password" minlength="12" required>
        </p>

        <button name="akcija" value="geslo">
            Spremeni geslo
        </button>

    </form>

    <hr>

<?php endif; ?>

<!-- Prijava in odjava -->
<form method="post" action="index.php?stran=uprava">

    <input type="hidden" name="csrf"
           value="<?= $_SESSION['uprava_csrf'] ?>">

    <?php if ($prijavljen): ?>

        <button name="akcija" value="odjava">
            Odjava
        </button>

    <?php else: ?>

        <button name="akcija" value="prijava">
            Prijava s certifikatom
        </button>

    <?php endif; ?>

</form>
<?php if ($prijavljen): ?>

    <hr>

    <a href="?stran=uprava&del=<?= $uporabnik['vloga'] === 'administrator' ? 'prodajalci' : 'artikli' ?>">

        <?= $uporabnik['vloga'] === 'administrator'
            ? 'Upravljanje prodajalcev'
            : 'Artikli, stranke in narocila' ?>

    </a>

<?php endif; ?>
