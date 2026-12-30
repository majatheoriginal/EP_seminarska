<?php
// [2] Shrani oceno 1-5, povprecje artikla (UI4). ocenjevanje artiklov prijavljenega uporabnika ter predstavitev povprečne ocene

class OcenaDB{

    // getPovprece za dolocen artikl
    public static function getPovprecje($artikelId){
        $db = DBInit::getInstance();
        $stmt = $db->prepare("SELECT AVG(ocena) AS povprecje, COUNT(*)  AS stevilo FROM ocene 
                            WHERE artikel_id = :id ");

        $stmt->bindValue(':id', $artikelId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(); // seznam vrstic  avrg ocena ==> povvprecje in vse ocene => stevilo
    }

    // shranjevanje v bazo ce kdo oceni
    public static function oceni($strankaId, $ocena, $artikelId): void{ 
        $db = DBInit::getInstance();
        $stmt = $db->prepare("INSERT INTO ocene (stranka_id, artikel_id, ocena) VALUES (:stranka, :artikel, :ocena)
                            ON DUPLICATE KEY UPDATE ocena = :nova"); //ce je oseba ze ocnla se ocena sam zamenja 

        $stmt->bindValue(':ocena', $ocena, PDO::PARAM_INT);
        $stmt->bindValue(':nova', $ocena, PDO::PARAM_INT);
        $stmt->bindValue(':stranka', $strankaId, PDO::PARAM_INT);
        $stmt->bindValue(':artikel', $artikelId, PDO::PARAM_INT);
        $stmt->execute();

    }
}
