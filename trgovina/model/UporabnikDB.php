<?php
// [1+2] [2] registracija, prijava, profil, geslo; [1] upravljanje prodajalcev in strank.
// class UporabnikDB
require_once __DIR__ . '/DBInit.php'; //povezava na bazo iz DBInit.php

class UporabnikDB {

    // -------------------------------------
    // ali e-pošta že obstaja; $razenId = id stranke, ki jo izpustimo (za profil)
    // -------------------------------------
    public static function emailExist(string $eposta, ?int $razenId = null): bool {
        $db = DBInit::getInstance();

        // pri registraciji $razenId ni podan (null), zato pogoj u.id != ... ne izloči nikogar
        $stmt = $db->prepare("SELECT COUNT(*) FROM uporabniki WHERE eposta = :eposta AND id != :razen");
        $stmt->bindValue(':eposta', $eposta);
        $stmt->bindValue(':razen', $razenId ?? 0, PDO::PARAM_INT); // id 0 ne obstaja
        $stmt->execute();

        return $stmt->fetchColumn() > 0;
    }


    // -------------------------------------
    // vrne stranko po e-pošti (ali null, če je ni) - za prijavo
    // -------------------------------------
    public static function getByEposta(string $eposta): ?array {
        $db = DBInit::getInstance(); //vzamem povezavo

        // samo vloga 'stranka': admin in prodajalec se prijavljata s certifikatom
        $stmt = $db->prepare("SELECT id, ime, priimek, eposta, zgosceno_geslo, aktiven
                            FROM uporabniki
                            WHERE eposta = :eposta AND vloga = 'stranka'");
        $stmt->bindValue(':eposta', $eposta);
        $stmt->execute();

        $uporabnik = $stmt->fetch(); //ena vrstica ali false
        return $uporabnik ?: null;   //false spremenim v null
    }
    // -------------------------------------
    // vrne stranko 
    // -------------------------------------
    public static function getProfil(int $id): ?array{
        $db = DBInit::getInstance(); //vzamem povezavo

        // samo vloga 'stranka': admin in prodajalec se prijavljata s certifikatom
        $stmt = $db->prepare("SELECT u.ime, u.priimek, u.eposta, n.ulica, n.hisna_stevilka, n.posta, n.postna_stevilka
                                FROM uporabniki u
                                JOIN naslovi n ON n.uporabnik_id = u.id
                                WHERE u.id = :id");
        $stmt->bindValue(':id', $id);
        $stmt->execute();

        $uporabnik = $stmt->fetch(); //ena vrstica ali false
        return $uporabnik ?: null;   //false spremenim v null
    }

     public static function updateProfil(int $id, string $ime, string $priimek, string $eposta, string $ulica, string $hisnaSt, string $posta, string $postnaSt): void {
        $db = DBInit::getInstance();

    //začni transakcijo (dobra praksa, ponavadi za placevanje)
    $db->beginTransaction(); // samo pripravimo, nic se ne zapise se na bazo

        try {
            $stmt = $db->prepare("UPDATE uporabniki  set ime = :ime, priimek = :priimek, eposta = :eposta where id=:id") ;

            $stmt->execute([
                ':ime'     => $ime,
                ':priimek' => $priimek,
                ':eposta'  => $eposta,
                ':id'   => $id, // nikoli ne shranimo gesla kot tekst
            ]);


            // $id = id pravkar vstavljenega uporabnika (lastInsertId), pretvori v int
            $stmt = $db->prepare("UPDATE naslovi SET  ulica = :ulica, hisna_stevilka = :hisna, posta = :posta, postna_stevilka = :postna WHERE uporabnik_id=:id");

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
        } catch (Exception $e) {
            //prekliči transakcijo
            $db->rollBack();
            throw $e; // napako pošljemo naprej kontrolerju
        }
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

