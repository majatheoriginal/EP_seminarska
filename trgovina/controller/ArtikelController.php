<?php
// [2] Katalog, podrobnosti, iskanje, ocenjevanje.
// vrasamo model za podatke - prejme zahtevek iz kontrolerja in vrne podatke iz baze
require_once __DIR__ . '/../model/ArtikelDB.php'; //model
require_once __DIR__ . '/../view/ViewHelper.php'; //izris

class ArtikelController {

    //prikaz kataloga
    public static function index() {
        $artikli = ArtikelDB::getAllActive(); //metoda iz modela, vrne vse podatke aktivnih artiklov
        ViewHelper::render('trgovina/katalog.php', ['artikli' => $artikli]); //iris in katere podatke damo
    }
}
