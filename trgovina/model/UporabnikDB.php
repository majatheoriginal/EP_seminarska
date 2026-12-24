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

        // pri registraciji $razenId ni podan (null), zato pogoj id != 0 ne izloči nikogar
        $stmt = $db->prepare("SELECT COUNT(*) FROM uporabniki WHERE eposta = :eposta AND id != :razen");
        $stmt->bindValue(':eposta', $eposta);
        $stmt->bindValue(':razen', $razenId ?? 0, PDO::PARAM_INT); // id 0 ne obstaja
        $stmt->execute();

        return $stmt->fetchColumn() > 0;
    }

    // -------------------------------------
    // Registracija: nov uporabnik (vloga stranka) + naslov v transakciji
    // -------------------------------------
    public static function registration(string $ime, string $priimek, string $eposta, string $geslo, string $ulica, string $hisnaSt, string $posta, string $postnaSt): int {
        $db = DBInit::getInstance();

        // transakcija: oba INSERT-a ali nobeden
        $db->beginTransaction(); // samo pripravimo, nic se se ne zapise v bazo

        try {
            $stmt = $db->prepare("INSERT INTO uporabniki (ime, priimek, eposta, zgosceno_geslo, vloga) VALUES (:ime, :priimek, :eposta, :geslo, 'stranka')");
            $stmt->execute([
                ':ime'     => $ime,
                ':priimek' => $priimek,
                ':eposta'  => $eposta,
                ':geslo'   => password_hash($geslo, PASSWORD_DEFAULT), // nikoli ne shranimo gesla kot tekst
            ]);

            $id = (int) $db->lastInsertId(); // id, ki ga je baza dodelila novemu uporabniku

            $stmt = $db->prepare("INSERT INTO naslovi (uporabnik_id, ulica, hisna_stevilka, posta, postna_stevilka) VALUES (:id, :ulica, :hisna, :posta, :postna)");
            $stmt->execute([
                ':id'     => $id,
                ':ulica'  => $ulica,
                ':hisna'  => $hisnaSt,
                ':posta'  => $posta,
                ':postna' => $postnaSt,
            ]);

            $db->commit(); // ko oba INSERT-a uspeta, shranimo
            return $id;
        } catch (Exception $e) {
            $db->rollBack(); // prekliči transakcijo
            throw $e;        // napako pošljemo naprej kontrolerju
        }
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
    // vrne osebne podatke in naslov stranke (za profil)
    // -------------------------------------
    public static function getProfil(int $id): ?array {
        $db = DBInit::getInstance(); //vzamem povezavo

        // JOIN: podatki iz uporabniki + naslov iz naslovi v eni vrstici
        $stmt = $db->prepare("SELECT u.ime, u.priimek, u.eposta, n.ulica, n.hisna_stevilka, n.posta, n.postna_stevilka
                              FROM uporabniki u
                              JOIN naslovi n ON n.uporabnik_id = u.id
                              WHERE u.id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $uporabnik = $stmt->fetch(); //ena vrstica ali false
        return $uporabnik ?: null;   //false spremenim v null
    }

    // -------------------------------------
    // posodobitev osebnih podatkov in naslova stranke (v transakciji)
    // -------------------------------------
    public static function updateProfil(int $id, string $ime, string $priimek, string $eposta, string $ulica, string $hisnaSt, string $posta, string $postnaSt): void {
        $db = DBInit::getInstance();

        $db->beginTransaction(); // obe tabeli ali nobena

        try {
            // 1. tabela uporabniki: samo vrstica te stranke
            $stmt = $db->prepare("UPDATE uporabniki SET ime = :ime, priimek = :priimek, eposta = :eposta WHERE id = :id");
            $stmt->execute([
                ':ime'     => $ime,
                ':priimek' => $priimek,
                ':eposta'  => $eposta,
                ':id'      => $id, // samo vrstica te stranke
            ]);

            // 2. tabela naslovi: naslov te stranke
            $stmt = $db->prepare("UPDATE naslovi SET ulica = :ulica, hisna_stevilka = :hisna, posta = :posta, postna_stevilka = :postna WHERE uporabnik_id = :id");
            $stmt->execute([
                ':id'     => $id,
                ':ulica'  => $ulica,
                ':hisna'  => $hisnaSt,
                ':posta'  => $posta,
                ':postna' => $postnaSt,
            ]);

            $db->commit(); // ko oba UPDATE uspeta, shranimo
        } catch (Exception $e) {
            $db->rollBack(); // prekliči transakcijo
            throw $e;        // napako pošljemo naprej kontrolerju
        }
    }

    // -------------------------------------
    // vrne zgoščeno geslo stranke (za preverjanje starega gesla)
    // -------------------------------------
    public static function getGeslo(int $id): ?string {
        $db = DBInit::getInstance();

        $stmt = $db->prepare("SELECT zgosceno_geslo FROM uporabniki WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT); // oznaka se ujema s :id v SQL
        $stmt->execute();

        $geslo = $stmt->fetchColumn(); // zgoščeno geslo kot niz ali false
        return $geslo ?: null;         // false (stranke ni) spremenim v null
    }

    // -------------------------------------
    // shrani novo geslo stranke (zgoščeno)
    // -------------------------------------
    public static function updateGeslo(int $id, string $novoGeslo): void {
        $db = DBInit::getInstance();

        // en sam UPDATE je že sam po sebi "vse ali nič", transakcija ni potrebna
        $stmt = $db->prepare("UPDATE uporabniki SET zgosceno_geslo = :geslo WHERE id = :id");
        $stmt->execute([
            ':geslo' => password_hash($novoGeslo, PASSWORD_DEFAULT), // nikoli ne shranimo gesla kot tekst
            ':id'    => $id,                                         // samo vrstica te stranke
        ]);
    }
    
}
