<?php

if (empty($prijavljen)) exit;

function izpis($x) {
    return htmlspecialchars((string)$x, ENT_QUOTES, 'UTF-8');
}

?>

<meta charset="utf-8">

<title><?= $meni[$del] ?></title>

<nav>
    <a href="?stran=uprava">Profil in odjava</a>

    <?php foreach ($meni as $k => $ime): ?>
        |
        <a href="?stran=uprava&del=<?= $k ?>">
            <?= $ime ?>
        </a>
    <?php endforeach; ?>
</nav>

<h1><?= $meni[$del] ?></h1>

<p style="color:red"><?= izpis($napaka) ?></p>

<?php
// Prazen obrazec za dodajanje
if ($del !== 'narocila') {
    $vrstice = [0 => []] + $vrstice;
}
?>

<?php if (!$vrstice): ?>
    <p>Ni narocil.</p>
<?php endif; ?>

<?php foreach ($vrstice as $key => $r): ?>

<form method="post">

    <input type="hidden" name="csrf"
           value="<?= $_SESSION['uprava_csrf'] ?>">

    <input type="hidden" name="id"
           value="<?= (int)$key ?>">

    <?php if ($del === 'narocila'): ?>

        <h3>
            Narocilo #<?= (int)$key ?>
            - <?= izpis($r['status']) ?>
            - <?= izpis($r['datum_oddaje']) ?>
        </h3>

        <p>
            <?= izpis($r['ime'].' '.$r['priimek']) ?>
            - <?= izpis($r['eposta']) ?>
        </p>

        <ul>

        <?php
        $skupaj = 0;

        foreach (NarociloDB::getPostavke($key) as $p):

            $skupaj += $p['kolicina'] * $p['cena_enote'];
        ?>

            <li>
                <?= izpis($p['naziv']) ?>
                - <?= (int)$p['kolicina'] ?> x
                <?= izpis($p['cena_enote']) ?> EUR
            </li>

        <?php endforeach; ?>

        </ul>

        <p>
            <strong>
                Skupaj: <?= number_format($skupaj,2,',','.') ?> EUR
            </strong>
        </p>

        <?php if ($r['status'] === 'neobdelano'): ?>

            <button name="akcija" value="potrjeno">
                Potrdi
            </button>

            <button name="akcija" value="preklicano">
                Preklici
            </button>

        <?php elseif ($r['status'] === 'potrjeno'): ?>

            <button name="akcija" value="stornirano">
                Storniraj
            </button>

        <?php endif; ?>

    <?php else: ?>

        <h3>
            <?= $key
                ? '#'.$key.($r['aktiven'] ? ' - aktiven' : ' - neaktiven')
                : 'Nov vnos' ?>
        </h3>

        <?php foreach ($polja as $k => $naziv): ?>

            <p>
                <label>

                    <?= $naziv ?><br>

                    <?php if ($k === 'opis'): ?>

                        <textarea name="opis" required><?= izpis($r[$k] ?? '') ?></textarea>

                    <?php else: ?>

                        <input name="<?= $k ?>"
                               value="<?= izpis($r[$k] ?? '') ?>"
                               required>

                    <?php endif; ?>

                </label>
            </p>

        <?php endforeach; ?>

        <?php if (!$key && $del !== 'artikli'): ?>

            <p>
                Zacetno geslo (vsaj 12 znakov):<br>

                <input type="password" name="geslo"
                       autocomplete="new-password"
                       minlength="12" required>
            </p>

        <?php endif; ?>

        <button name="akcija" value="shrani">
            <?= $key ? 'Shrani' : 'Dodaj' ?>
        </button>

        <?php if ($key): ?>

            <button name="akcija"
                    value="<?= $r['aktiven'] ? 'izklop' : 'vklop' ?>"
                    formnovalidate>

                <?= $r['aktiven'] ? 'Deaktiviraj' : 'Aktiviraj' ?>

            </button>

        <?php endif; ?>

    <?php endif; ?>

</form>

<hr>

<?php endforeach; ?>
