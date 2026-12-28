<?php
// [2] Akcije kosarice (HTML in JSON za AJAX).
// Vse metode dobijo $strankaId iz seje (zahtevajStranko v index.php), nikoli iz obrazca.
require_once __DIR__ . '/../model/KosaricaDB.php'; //model košarice
require_once __DIR__ . '/../model/ArtikelDB.php';  //za preverjanje, ali artikel obstaja in je aktiven
require_once __DIR__ . '/../view/ViewHelper.php';  //izris

class KosaricaController {

    // -------------------------------------
    // prikaz košarice (GET)
    // -------------------------------------
    public static function prikaz(int $strankaId) {
        $kosarica = KosaricaDB::getVsebina($strankaId); //artikli v košarici

        ViewHelper::render('trgovina/kosarica.php', [
            'kosarica' => $kosarica,
            'skupaj'   => KosaricaDB::skupaj($kosarica), //skupna cena
        ]);
    }

    // -------------------------------------
    // dodaj artikel v košarico (POST iz podrobnosti artikla)
    // -------------------------------------
    public static function dodaj(int $strankaId) {
        // filter_input: samo celo število >= 1, sicer false/null
        $artikelId = filter_input(INPUT_POST, 'artikel_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $kolicina  = filter_input(INPUT_POST, 'kolicina', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        // artikel mora obstajati in biti aktiven (getById vrne null za neaktivne)
        if (!$artikelId || ArtikelDB::getById($artikelId) === null) {
            ViewHelper::error404();
            return;
        }

        if (!$kolicina) {
            $_SESSION['sporocilo'] = 'Količina mora biti vsaj 1.';
            ViewHelper::redirect('index.php?stran=artikel&id=' . $artikelId);
        }

        KosaricaDB::dodaj($strankaId, $artikelId, $kolicina);

        // POST-Redirect-GET
        $_SESSION['sporocilo'] = 'Artikel je dodan v košarico.';
        ViewHelper::redirect('index.php?stran=kosarica');
    }

    // -------------------------------------
    // sprememba količine (POST iz košarice)
    // -------------------------------------
    public static function kolicina(int $strankaId) {
        $artikelId = filter_input(INPUT_POST, 'artikel_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $kolicina  = filter_input(INPUT_POST, 'kolicina', FILTER_VALIDATE_INT);

        if (!$artikelId || $kolicina === false || $kolicina === null) {
            $_SESSION['sporocilo'] = 'Neveljavna količina.';
        } elseif ($kolicina < 1) {
            // količina 0 (ali manj) pomeni: odstrani iz košarice
            KosaricaDB::odstrani($strankaId, $artikelId);
            $_SESSION['sporocilo'] = 'Artikel je odstranjen iz košarice.';
        } else {
            KosaricaDB::spremeniKolicino($strankaId, $artikelId, $kolicina);
            $_SESSION['sporocilo'] = 'Količina je posodobljena.';
        }

        ViewHelper::redirect('index.php?stran=kosarica');
    }

    // -------------------------------------
    // odstrani artikel iz košarice (POST iz košarice)
    // -------------------------------------
    public static function odstrani(int $strankaId) {
        $artikelId = filter_input(INPUT_POST, 'artikel_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($artikelId) {
            KosaricaDB::odstrani($strankaId, $artikelId); //WHERE stranka_id: tujega ne more odstraniti
            $_SESSION['sporocilo'] = 'Artikel je odstranjen iz košarice.';
        }

        ViewHelper::redirect('index.php?stran=kosarica');
    }
}

