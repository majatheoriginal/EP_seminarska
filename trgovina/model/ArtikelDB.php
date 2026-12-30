<?php
// [1+2] [2] aktivni artikli, artikel po id, FULLTEXT iskanje; [1] dodajanje, urejanje, deaktivacija.

require_once __DIR__ . '/DBInit.php'; //povezava na bazo iz DBInit.php

class ArtikelDB {

    // -------------------------------------
    // metoda, ki vrne vrnemo vse aktivne artikle iz baze
    // -------------------------------------
    public static function getAllActive(): array { 
        $db = DBInit::getInstance(); //vzamem povezavo
        return $db->query("SELECT id, naziv, cena FROM artikli WHERE aktiven = 1 ORDER BY naziv")->fetchAll(); //dobim vse vrstice kot seznam 
    }

    // -------------------------------------
    // metoda, ki vrne en aktiven artikel po id-ju (ali null, če ga ni)
    // -------------------------------------
    public static function getById(int $id): ?array {
        $db = DBInit::getInstance(); //vzamem povezavo

        // :id je oznaka, vrednost pošljemo bazi posebej, zato SQL injection ni mogoč
        $stmt = $db->prepare("SELECT id, naziv, opis, cena FROM artikli WHERE id = :id AND aktiven = 1"); //kjer id = id in je aktiven
        $stmt->bindValue(':id', $id, PDO::PARAM_INT); //povem, da je id celo število --> da se ne bo pretvoril v string in SQL injection ni mogoč
        $stmt->execute(); //izvedem poizvedbo

        $artikel = $stmt->fetch(); //ena vrstica ali false, če je ni (ne dalamo seznama)
        return $artikel ?: null;   //ce artikla ni posli null
    }

    // binarno iskanje 
    public static function iskanje($beseda): array{
        $db = DBInit::getInstance(); //vzamem povezavo

        try{ //ko sm probla +* -kapa se jesesulo zato trycatch
        $stmt = $db->prepare("SELECT id, naziv, cena FROM artikli WHERE MATCH(naziv, opis) AGAINST(:beseda IN BOOLEAN MODE) AND aktiven = 1"); //aktivn, MATCH AGAINS in boolean! gledamo naziv pa opis!
        $stmt->bindValue(':beseda', $beseda, PDO::PARAM_STR); 
        $stmt->execute(); //izvedem poizvedbo
               } catch (PDOException $e) {
            return [];  //vrnemo kr prazn seznam bo bralo kot da ni zadetkou (!$artikli)
        }
        return $stmt->fetchAll();       
    }


    
}