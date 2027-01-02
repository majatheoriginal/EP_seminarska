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
            $stmt = $db->prepare("SELECT k.artikel_id
                                  FROM kosarica k
                                  JOIN artikli a ON a.id = k.artikel_id
                                  WHERE k.stranka_id = :stranka AND a.aktiven = 1 FOR UPDATE");
            $stmt->execute([':stranka' => $strankaId]);
            if ($stmt->fetchColumn() === false) {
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


    //get seznam vseh narocil stranke
    public static function getNarocilaStranke(int $strankaId){
        $db = DBInit::getInstance();
        $stmt = $db->prepare("SELECT n.id, n.datum_oddaje, n.status,
                             SUM(p.kolicina * p.cena_enote) AS skupaj
                      FROM narocila n
                      JOIN postavke_narocil p ON p.narocilo_id = n.id
                      WHERE n.stranka_id = :stranka
                      GROUP BY n.id, n.datum_oddaje, n.status
                      ORDER BY n.datum_oddaje DESC");

        $stmt->bindValue(':stranka', $strankaId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(); // seznam vrstic 
    }

    // kaj je narocilo get, id in datum odddaje, status 
    public static function getNarocilo(int $narociloId, int $strankaId): ?array{
        $db = DBInit::getInstance();
        $stmt = $db->prepare("SELECT id, datum_oddaje, status FROM narocila 
                            WHERE id = :id AND stranka_id = :stranka ");

        $stmt->bindValue(':stranka', $strankaId, PDO::PARAM_INT);
        $stmt->bindValue(':id', $narociloId, PDO::PARAM_INT);

        $stmt->execute();

        $narocilo = $stmt->fetch();
        return $narocilo ?: null; //ce ga ni vrni null
    }    

    // kateri arktikli so v narocilu? : naziv, kolicina, cena enota
    public static function getPostavke(int $narociloId): array{
        $db = DBInit::getInstance();
        $stmt = $db->prepare("SELECT p.artikel_id, a.naziv, p.kolicina, p.cena_enote FROM postavke_narocil p
                                    JOIN artikli a ON a.id = p.artikel_id
                                    WHERE p.narocilo_id = :id");

        $stmt->bindValue(':id', $narociloId, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll();        
    } 
}