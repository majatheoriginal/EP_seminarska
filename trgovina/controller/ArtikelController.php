<?php
// [2] Katalog, podrobnosti, iskanje, ocenjevanje.
// vrasamo model za podatke - prejme zahtevek iz kontrolerja in vrne podatke iz baze
require_once __DIR__ . '/../model/ArtikelDB.php'; //model
require_once __DIR__ . '/../view/ViewHelper.php'; //izris

class ArtikelController {

    // -------------------------------------
    // prikaz kataloga
    // -------------------------------------
    public static function index() {
        $artikli = ArtikelDB::getAllActive(); //metoda iz modela, vrne vse podatke aktivnih artiklov
        ViewHelper::render('trgovina/katalog.php', ['artikli' => $artikli]); //iris in katere podatke damo
    }

    // -------------------------------------
    // prikaz podrobnosti artikla
    // -------------------------------------
    public static function show(int $id) {
        $artikel = ArtikelDB::getById($id); //metoda iz modela : po idju dobim podrobnosti artikla
        if ($artikel === null) { //če artikla ni
            ViewHelper::error404(); //prikaz strani 404 --> ne obstaja
        } else {
            ViewHelper::render('trgovina/artikel.php', ['artikel' => $artikel]); //prikaz podrobnosti artikla: html
        }   
    }
}
