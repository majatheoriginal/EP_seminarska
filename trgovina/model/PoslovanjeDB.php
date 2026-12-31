<?php

require_once __DIR__ . '/DBInit.php';
require_once __DIR__ . '/UporabnikDB.php';
require_once __DIR__ . '/NarociloDB.php';

class PoslovanjeDB {

    // Izvedba pripravljene SQL poizvedbe
    private static function sql($sql, $p = []) {
        $s = DBInit::getInstance()->prepare($sql);
        $s->execute($p);
        return $s;
    }

    // Pridobivanje podatkov
    public static function seznam($del) {

        if ($del === 'artikli') {
            $s = self::sql("SELECT id, naziv, opis, cena, aktiven
                            FROM artikli ORDER BY naziv");
        }

        elseif ($del === 'narocila') {
            $s = self::sql("SELECT n.id, n.status, n.datum_oddaje,
                            u.ime, u.priimek, u.eposta
                            FROM narocila n
                            JOIN uporabniki u ON u.id = n.stranka_id
                            ORDER BY n.datum_oddaje DESC, n.id DESC");
        }

        else {
            $vloga = $del === 'stranke' ? 'stranka' : 'prodajalec';

            $s = self::sql("SELECT u.id, u.ime, u.priimek,
                            u.eposta, u.aktiven, a.ulica,
                            a.hisna_stevilka, a.posta, a.postna_stevilka
                            FROM uporabniki u
                            LEFT JOIN naslovi a ON a.uporabnik_id = u.id
                            WHERE u.vloga = ?
                            ORDER BY u.priimek, u.ime", [$vloga]);
        }

        return array_column($s->fetchAll(), null, 'id');
    }

    // Aktiviranje in deaktiviranje
    public static function aktivnost($del, $id, $stanje) {

        if ($del === 'artikli') {
            self::sql("UPDATE artikli SET aktiven = ?
                       WHERE id = ?", [$stanje, $id]);
        }

        else {
            $vloga = $del === 'stranke' ? 'stranka' : 'prodajalec';

            self::sql("UPDATE uporabniki SET aktiven = ?
                       WHERE id = ? AND vloga = ?",
                       [$stanje, $id, $vloga]);
        }
    }

    // Dodajanje in urejanje
    public static function shrani($del, $id, $p, $geslo) {

        if ($del === 'artikli') {

            if ($id) {
                self::sql("UPDATE artikli
                           SET naziv=?, opis=?, cena=?
                           WHERE id=?",
                           [$p['naziv'], $p['opis'], $p['cena'], $id]);
            }

            else {
                self::sql("INSERT INTO artikli(naziv, opis, cena)
                           VALUES(?,?,?)",
                           [$p['naziv'], $p['opis'], $p['cena']]);
            }

            return;
        }

        // Uporabimo obstojece funkcije za stranke
        if ($del === 'stranke') {

            if ($id) {
                UporabnikDB::updateProfil(
                    $id, $p['ime'], $p['priimek'], $p['eposta'],
                    $p['ulica'], $p['hisna_stevilka'],
                    $p['posta'], $p['postna_stevilka']
                );
            }

            else {
                UporabnikDB::registration(
                    $p['ime'], $p['priimek'], $p['eposta'], $geslo,
                    $p['ulica'], $p['hisna_stevilka'],
                    $p['posta'], $p['postna_stevilka']
                );
            }
        }

        // Urejanje prodajalca
        elseif ($id) {
            self::sql("UPDATE uporabniki
                       SET ime=?, priimek=?, eposta=?
                       WHERE id=? AND vloga='prodajalec'",
                       [$p['ime'], $p['priimek'], $p['eposta'], $id]);
        }

        // Dodajanje prodajalca
        else {
            $hash = password_hash($geslo, PASSWORD_DEFAULT);

            self::sql("INSERT INTO uporabniki
                       (ime, priimek, eposta, zgosceno_geslo, vloga)
                       VALUES(?,?,?,?,'prodajalec')",
                       [$p['ime'], $p['priimek'], $p['eposta'], $hash]);
        }
    }

    // Obdelava narocil
    public static function obdelaj($id, $novo, $prodajalec) {

        $prej = $novo === 'stornirano' ? 'potrjeno' : 'neobdelano';

        $s = self::sql("UPDATE narocila
                        SET status=?, prodajalec_id=?
                        WHERE id=? AND status=?",
                        [$novo, $prodajalec, $id, $prej]);

        if ($s->rowCount() !== 1) {
            throw new DomainException('Nedovoljena sprememba statusa.');
        }
    }
}
