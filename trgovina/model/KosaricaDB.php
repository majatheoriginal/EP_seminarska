<?php
// [2] Kosarica v bazi: dodaj, odstrani, kolicina, izprazni. Uporablja tudi REST API [3].
// Košarica je tabela kosarica (stranka_id, artikel_id, kolicina) z ključem (stranka_id, artikel_id):
// vsaka stranka ima vsak artikel največ enkrat, s količino.

require_once __DIR__ . '/DBInit.php'; //povezava na bazo

class KosaricaDB {

    // -------------------------------------
    // vsebina košarice stranke: artikli z nazivom, ceno in količino
    // -------------------------------------
    public static function getVsebina(int $strankaId): array {
        $db = DBInit::getInstance();

        // JOIN: naziv in cena sta v tabeli artikli, količina v kosarica
        // a.aktiven = 1: deaktiviranega artikla (prodajalec ga je umaknil) ni več mogoče kupiti
        $stmt = $db->prepare("SELECT k.artikel_id, a.naziv, a.cena, k.kolicina
                              FROM kosarica k
                              JOIN artikli a ON a.id = k.artikel_id
                              WHERE k.stranka_id = :id AND a.aktiven = 1
                              ORDER BY a.naziv");
        $stmt->bindValue(':id', $strankaId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(); // seznam vrstic; prazna košarica = []
    }

    // -------------------------------------
    // dodaj artikel v košarico; če je že notri, povečaj količino
    // -------------------------------------
    public static function dodaj(int $strankaId, int $artikelId, int $kolicina): void {
        $db = DBInit::getInstance();

        // ON DUPLICATE KEY UPDATE: če vrstica s tem ključem (stranka + artikel) že obstaja,
        // MySQL namesto napake naredi UPDATE in prišteje količino
        $stmt = $db->prepare("INSERT INTO kosarica (stranka_id, artikel_id, kolicina)
                              VALUES (:stranka, :artikel, :kolicina)
                              ON DUPLICATE KEY UPDATE kolicina = kolicina + :dodatek");
        $stmt->execute([
            ':stranka'  => $strankaId,
            ':artikel'  => $artikelId,
            ':kolicina' => $kolicina,
            ':dodatek'  => $kolicina, // ista vrednost, a vsaka oznaka se sme uporabiti le enkrat
        ]);
    }

    // -------------------------------------
    // nastavi novo količino artikla v košarici
    // -------------------------------------
    public static function spremeniKolicino(int $strankaId, int $artikelId, int $kolicina): void {
        $db = DBInit::getInstance();

        // WHERE z obema stolpcema: samo ta artikel v košarici te stranke
        $stmt = $db->prepare("UPDATE kosarica SET kolicina = :kolicina
                              WHERE stranka_id = :stranka AND artikel_id = :artikel");
        $stmt->execute([
            ':kolicina' => $kolicina,
            ':stranka'  => $strankaId,
            ':artikel'  => $artikelId,
        ]);
    }

    // -------------------------------------
    // odstrani artikel iz košarice
    // -------------------------------------
    public static function odstrani(int $strankaId, int $artikelId): void {
        $db = DBInit::getInstance();

        $stmt = $db->prepare("DELETE FROM kosarica WHERE stranka_id = :stranka AND artikel_id = :artikel");
        $stmt->execute([
            ':stranka' => $strankaId,
            ':artikel' => $artikelId,
        ]);
    }

    // -------------------------------------
    // izprazni celo košarico (po nakupu)
    // -------------------------------------
    public static function izprazni(int $strankaId): void {
        $db = DBInit::getInstance();

        $stmt = $db->prepare("DELETE FROM kosarica WHERE stranka_id = :stranka");
        $stmt->execute([':stranka' => $strankaId]);
    }

    // -------------------------------------
    // skupna cena košarice (vsota cena * kolicina)
    // -------------------------------------
    public static function skupaj(array $vsebina): float {
        $skupaj = 0;
        foreach ($vsebina as $vrstica) {
            $skupaj += $vrstica['cena'] * $vrstica['kolicina'];
        }
        return $skupaj;
    }
}
