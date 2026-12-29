-- [1] Zacetni podatki; [2] doda primere strank in narocil za [3]
-- [1] Zacetni podatki; [2] doda primere strank in narocil za [3]
--
-- Uvoz (po shema.sql):  mysql -u root -p EP_trgovina < baza/podatki.sql
-- ali v phpMyAdmin: izberi bazo EP_trgovina -> Uvozi.
--
-- Testni uporabniki (gesla so v bazi samo kot password_hash):
--   administrator  admin@trgovina.si       Admin12345678
--   prodajalec     prodajalec@trgovina.si  Prodajalec1234
--   stranka        janez@primer.si         Stranka1234   (aktiven)
--   stranka        mojca@primer.si         Stranka1234   (aktivna)
--   stranka        eva@primer.si           Stranka5678   (DEAKTIVIRANA, se ne more prijaviti)

USE `EP_trgovina`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE ocene;
TRUNCATE TABLE slike_artiklov;
TRUNCATE TABLE postavke_narocil;
TRUNCATE TABLE narocila;
TRUNCATE TABLE kosarica;
TRUNCATE TABLE certifikati;
TRUNCATE TABLE naslovi;
TRUNCATE TABLE uporabniki;
TRUNCATE TABLE artikli;
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- [1] ADMINISTRATOR IN PRODAJALEC (clan 1 lahko zamenja s svojimi)
-- Administrator je lahko samo eden.
-- =====================================================================
INSERT INTO uporabniki (id, ime, priimek, eposta, zgosceno_geslo, vloga, aktiven) VALUES
(1, 'Ana',   'Administratorka', 'admin@trgovina.si',      '$2y$10$0iRCoQqMUj9J8josik68Du9mhD2NHJOTKzdZNSfx0OKjKIEZ6HeUq', 'administrator', 1),
(2, 'Peter', 'Prodajalec',      'prodajalec@trgovina.si', '$2y$10$7.JNepBjFLgWoiR5ZmTQ8O6tSxPomCPTrycGZaPxQu4FmKSZWirky', 'prodajalec',    1);

-- =====================================================================
-- [1] ARTIKLI (daljsi opisi za iskanje FULLTEXT; id 10 je deaktiviran)
-- =====================================================================
INSERT INTO artikli (id, naziv, opis, cena, aktiven) VALUES
(1,  'Bombažna majica',       'Udobna bela majica iz organskega bombaža, kratki rokavi, primerna za vsak dan.', 15.99, 1),
(2,  'Zimska kapa',           'Topla pletena kapa iz volne, ena velikost, siva barva.', 9.50, 1),
(3,  'Rdeča majica',          'Rdeča bombažna majica s potiskom, kratki rokavi, unisex kroj.', 17.90, 1),
(4,  'Športni pulover',       'Pulover s kapuco iz mehkega bombaža, primeren za šport in prosti čas.', 39.99, 1),
(5,  'Kavbojke',              'Klasične modre kavbojke iz trpežnega denima, ravni kroj.', 49.00, 1),
(6,  'Volnene nogavice',      'Tople nogavice iz merino volne za pohode in zimske dni, paket dveh parov.', 12.50, 1),
(7,  'Nahrbtnik',             'Vodoodporen nahrbtnik s prostornino 20 litrov in predalom za prenosnik.', 54.90, 1),
(8,  'Lonček za kavo',        'Keramični lonček za kavo ali čaj, 350 ml, primeren za pomivalni stroj.', 8.90, 1),
(9,  'Steklenica za vodo',    'Termo steklenica iz nerjavnega jekla, ohranja pijačo hladno 24 ur ali toplo 12 ur.', 22.00, 1),
(10, 'Stara majica',          'Majica iz stare kolekcije, ni več v prodaji.', 5.00, 0),
(11, 'Dežnik',                'Zložljiv dežnik s samodejnim odpiranjem, črne barve.', 14.90, 1),
(12, 'Sončna očala',          'Sončna očala z UV400 zaščito in lahkim plastičnim okvirjem.', 29.90, 1);

-- =====================================================================
-- [2] STRANKE Z NASLOVI
-- =====================================================================
INSERT INTO uporabniki (id, ime, priimek, eposta, zgosceno_geslo, vloga, aktiven) VALUES
(3, 'Janez', 'Novak',     'janez@primer.si', '$2y$10$v0aeCQyuAW5Q0HGn6KzzZunNq7u5IUKD0hoMrifLDajTgmRuVt3Pi', 'stranka', 1),
(4, 'Mojca', 'Kovač',     'mojca@primer.si', '$2y$10$v0aeCQyuAW5Q0HGn6KzzZunNq7u5IUKD0hoMrifLDajTgmRuVt3Pi', 'stranka', 1),
(5, 'Eva',   'Horvat',    'eva@primer.si',   '$2y$10$Vg7ExmTRZSmyNg2DjVXVwuzscxfkZL9b86NFQn0IRDtYFkK6myMHa', 'stranka', 0);

INSERT INTO naslovi (uporabnik_id, ulica, hisna_stevilka, posta, postna_stevilka) VALUES
(3, 'Slovenska cesta', '12',  'Ljubljana', '1000'),
(4, 'Glavni trg',      '5a',  'Maribor',   '2000'),
(5, 'Prešernova ulica','8',   'Kranj',     '4000');

-- =====================================================================
-- [2] NAROCILA V VSEH STIRIH STATUSIH
-- cena_enote je cena ob nakupu (lahko se razlikuje od trenutne cene).
-- prodajalec_id je NULL, dokler naročila ne obdela prodajalec.
-- =====================================================================
INSERT INTO narocila (id, stranka_id, prodajalec_id, status, datum_oddaje) VALUES
(1, 3, 2,    'potrjeno',    '2026-12-10 10:15:00'),
(2, 3, 2,    'stornirano',  '2026-12-14 18:40:00'),
(3, 3, 2,    'preklicano',  '2026-12-20 09:05:00'),
(4, 3, NULL, 'neobdelano',  '2026-12-28 21:30:00'),
(5, 4, 2,    'potrjeno',    '2026-12-18 12:00:00'),
(6, 4, NULL, 'neobdelano',  '2026-12-29 16:20:00');

INSERT INTO postavke_narocil (narocilo_id, artikel_id, kolicina, cena_enote) VALUES
(1, 1, 2, 14.99),   -- majica je bila takrat cenejša
(1, 2, 1,  9.50),
(2, 5, 1, 49.00),
(3, 7, 1, 54.90),
(3, 8, 2,  8.90),
(4, 4, 1, 39.99),
(4, 6, 2, 12.50),
(5, 9, 1, 22.00),
(6, 3, 1, 17.90),
(6, 11, 1, 14.90);

-- =====================================================================
-- [2] KOSARICA (Janez ima nekaj v kosarici, za test A4/A5)
-- =====================================================================
INSERT INTO kosarica (stranka_id, artikel_id, kolicina) VALUES
(3, 1, 1),
(3, 12, 1);

-- =====================================================================
-- [2] OCENE (za UI4)
-- =====================================================================
INSERT INTO ocene (stranka_id, artikel_id, ocena) VALUES
(3, 1, 5),
(4, 1, 4),
(3, 5, 3),
(4, 9, 5);

-- AUTO_INCREMENT naj se nadaljuje za vstavljenimi id-ji
ALTER TABLE uporabniki AUTO_INCREMENT = 6;
ALTER TABLE artikli    AUTO_INCREMENT = 13;
ALTER TABLE narocila   AUTO_INCREMENT = 7;
