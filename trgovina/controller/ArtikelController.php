<?php
// [2] Katalog, podrobnosti, iskanje, ocenjevanje.
// vrasamo model za podatke - prejme zahtevek iz kontrolerja in vrne podatke iz baze
require_once __DIR__ . '/../model/ArtikelDB.php'; //model
require_once __DIR__ . '/../view/ViewHelper.php'; //izris
require_once __DIR__ . '/../model/OcenaDB.php';

class ArtikelController {

    // -------------------------------------
    // prikaz kataloga in prikaz le dolocenih iskanih besed berem iz url
    // -------------------------------------
    public static function index() {
        // iz URL isci=majica, ce ni prazn nic
        $beseda = trim($_GET['isci'] ?? '');

        if ($beseda === '') {
            $artikli = ArtikelDB::getAllActive();      // vsi aktivni artikli
        } else {
            $artikli = ArtikelDB::iskanje($beseda);   // iskanje 
        }

        ViewHelper::render('trgovina/katalog.php', [
            'artikli' => $artikli,
            'isci'    => $beseda,      
        ]);
    }

    // -------------------------------------
    // prikaz podrobnosti artikla
    // -------------------------------------
    public static function show(int $id) {
        $artikel = ArtikelDB::getById($id); //metoda iz modela : po idju dobim podrobnosti artikla


        if ($artikel === null) { //če artikla ni
            ViewHelper::error404(); //prikaz strani 404 --> ne obstaja
        } else {
            $ocena =  OcenaDB::getPovprecje($id);
            ViewHelper::render('trgovina/artikel.php', ['artikel' => $artikel, 
                                                        'ocena' => $ocena]); //prikaz podrobnosti artikla in ocene > html
        }   
    }

    public static function oceni(int $strankaId){
        $artikelId = filter_input(INPUT_POST, 'artikel_id', FILTER_VALIDATE_INT);
        $ocena = filter_input(INPUT_POST, 'ocena', FILTER_VALIDATE_INT,  ['options' => ['min_range' => 1, 'max_range' => 5]]); //preberem iz post na formi od 1 -5 ocena

        if (!$artikelId || !$ocena || ArtikelDB::getById($artikelId) === null) {
            ViewHelper::error404();
            return;
        }else{
            OcenaDB::oceni($strankaId, $ocena, $artikelId);
            $_SESSION['sporocilo'] = 'Hvala za oceno!';
            ViewHelper::redirect('index.php?stran=artikel&id=' . $artikelId);
        }
        
    }

}
