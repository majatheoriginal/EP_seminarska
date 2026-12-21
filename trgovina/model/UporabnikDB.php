<?php
// [1+2] [2] registracija, prijava, profil, geslo; [1] upravljanje prodajalcev in strank.
// class UporabnikDB
require_once __DIR__ . '/DBInit.php'; //povezava na bazo iz DBInit.php

class UporabnikDB {


    // -------------------------------------
    // preverjanje, ali e-pošta že obstaja (true = že zasedena)
    // -------------------------------------
    public static function emailExist(string $eposta): bool {
        $db = DBInit::getInstance(); //vzamem povezavo

        // :eposta je oznaka (isce dobesedno ta niz, ki je podan "z luknjo"), e-pošto pošljemo bazi posebej (zaščita pred SQL injection)
        $stmt = $db->prepare("SELECT COUNT(*) FROM uporabniki WHERE eposta = :eposta"); //stevilo kolko jih je s tem majlom
        $stmt->bindValue(':eposta', $eposta); //besedilo, zato tip ni potreben (privzeto PARAM_STR)
        $stmt->execute(); //izvedem poizvedbo

        return $stmt->fetchColumn() > 0; //fetchColumn: stevilo vrstic vrne eno število: 0 = ne obstaja, 1 = obstaja (false / true)
    }

    // -------------------------------------
    // Registracija: dodajanje emailja, imena, priimka, gesla, ulice, hisna st, posta,  postna st
    // -------------------------------------
    public static function registration(string $ime, string $priimek, string $eposta, string $geslo, string $ulica, string $hisnaSt, string $posta, string $postnaSt): int {
    $db = DBInit::getInstance();

    //začni transakcijo (dobra praksa, ponavadi za placevanje)
    $db->beginTransaction(); // samo pripravimo, nic se ne zapise se na bazo

        try {
            $stmt = $db->prepare("INSERT INTO uporabniki (ime, priimek, eposta, zgosceno_geslo, vloga) VALUES (:ime, :priimek, :eposta, :geslo, 'stranka')");

            $stmt->execute([
                ':ime'     => $ime,
                ':priimek' => $priimek,
                ':eposta'  => $eposta,
                ':geslo'   => password_hash($geslo, PASSWORD_DEFAULT), // nikoli ne shranimo gesla kot tekst
            ]);

            $id = (int) $db->lastInsertId(); // id, ki ga je baza dodelila novemu uporabniku

            // $id = id pravkar vstavljenega uporabnika (lastInsertId), pretvori v int
            $stmt = $db->prepare("INSERT INTO naslovi (uporabnik_id, ulica, hisna_stevilka, posta, postna_stevilka) VALUES (:id, :ulica, :hisna, :posta, :postna)");

            // execute s tabelo vrednosti
            $stmt->execute([
                ':id'     => $id,
                ':ulica'  => $ulica,
                ':hisna'  => $hisnaSt,
                ':posta'  => $posta,
                ':postna' => $postnaSt,
            ]);

            // potrdi transakcijo
            $db->commit(); //ko oba inserta sta konec koncno naredimo

            return $id;
        } catch (Exception $e) {
            //prekliči transakcijo
            $db->rollBack();
            throw $e; // napako pošljemo naprej kontrolerju
        }
    }
}

