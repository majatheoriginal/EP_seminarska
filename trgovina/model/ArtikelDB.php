<?php
// [1+2] [2] aktivni artikli, artikel po id, FULLTEXT iskanje; [1] dodajanje, urejanje, deaktivacija.

require_once __DIR__ . '/DBInit.php'; //povezava na bazo iz DBInit.php

class ArtikelDB {

    // metoda, ki vrne vrnemo vse aktivne artikle iz baze
    public static function getAllActive(): array { 
        $db = DBInit::getInstance(); //vzamem povezavo
        return $db->query("SELECT id, naziv, cena FROM artikli WHERE aktiven = 1 ORDER BY naziv")->fetchAll(); //dobim vse vrstice kot seznam 
    }
}