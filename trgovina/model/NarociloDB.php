<?php
require_once __DIR__ . '/DBInit.php';
// [2] Narocilo iz kosarice v TRANSAKCIJI (cene ob nakupu, status neobdelano), seznam, podrobnosti; [1] potrdi, preklici, storniraj.
class NarociloDB {

    // ustvari naročilo iz košarice (v transakciji)
    // vrne id novega naročila ali null, če je košarica prazna
    public static function ustvariIzKosarice(int $strankaId): ?int {
        $db = DBInit::getInstance();
        $db->beginTransaction();

        try {
            // ali je v košarici kaj (samo aktivni artikli)?
            $stmt = $db->prepare("SELECT COUNT(*)
                                  FROM kosarica k
                                  JOIN artikli a ON a.id = k.artikel_id
                                  WHERE k.stranka_id = :stranka AND a.aktiven = 1");
            $stmt->execute([':stranka' => $strankaId]);
            if ($stmt->fetchColumn() == 0) {
                $db->rollBack();
                return null;
            }

            // novo naročilo (status in datum nastavi baza: 'neobdelano', CURRENT_TIMESTAMP)
            $stmt = $db->prepare("INSERT INTO narocila (stranka_id) VALUES (:stranka)");
            $stmt->execute([':stranka' => $strankaId]);
            $narociloId = (int) $db->lastInsertId();

            // postavke: prepiše vso košarico naenkrat, s ceno OB NAKUPU
            $stmt = $db->prepare("INSERT INTO postavke_narocil (narocilo_id, artikel_id, kolicina, cena_enote)
                                  SELECT :narocilo, k.artikel_id, k.kolicina, a.cena
                                  FROM kosarica k
                                  JOIN artikli a ON a.id = k.artikel_id
                                  WHERE k.stranka_id = :stranka AND a.aktiven = 1");
            $stmt->execute([':narocilo' => $narociloId, ':stranka' => $strankaId]);

            // izprazni košarico
            $stmt = $db->prepare("DELETE FROM kosarica WHERE stranka_id = :stranka");
            $stmt->execute([':stranka' => $strankaId]);

            $db->commit();
            return $narociloId;
        } catch (Exception $e) {
            $db->rollBack();   // napaka: nič se ne shrani, košarica ostane
            throw $e;
        }
    }
}