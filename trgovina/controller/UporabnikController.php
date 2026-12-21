<?php
// [2] Registracija (+CAPTCHA), prijava, odjava, profil, geslo. Samo HTTPS.
require_once __DIR__ . '/../model/UporabnikDB.php'; //model za uporabnike
require_once __DIR__ . '/../view/ViewHelper.php';   //izris
 
class UporabnikController {
 
    // -------------------------------------
    // prikaz praznega obrazca za registracijo (GET)
    // -------------------------------------
    public static function registracijaObrazec() {
        ViewHelper::render('trgovina/registracija.php', [
            'napake'  => [], // še ni napak, ker obrazec še ni bil oddan
            'podatki' => [], // polja so prazna
        ]);
    }
 
    // -------------------------------------
    // obdelava oddanega obrazca za registracijo (POST)
    // -------------------------------------
    public static function registracija() {
        // 1. preberemo polja iz obrazca; trim odstrani presledke na začetku in koncu
        $polja = ['ime', 'priimek', 'eposta', 'ulica', 'hisna_stevilka', 'posta', 'postna_stevilka'];
        $podatki = [];
        foreach ($polja as $polje) {
            $podatki[$polje] = trim($_POST[$polje] ?? ''); // ?? '' : če polja ni, vzamemo prazen niz
        }
        $geslo = $_POST['geslo'] ?? ''; // gesla ne trimamo, presledek je lahko del gesla
 
        // 2. preverimo podatke na strežniku (brskalnikovo preverjanje se da obiti)
        $napake = [];
 
        foreach ($podatki as $vrednost) {
            if ($vrednost === '') {
                $napake[] = 'Izpolni vsa polja.';
                break; // dovolj je, da napako izpišemo enkrat
            }
        }
 
        if ($podatki['eposta'] !== '' && !filter_var($podatki['eposta'], FILTER_VALIDATE_EMAIL)) {
            $napake[] = 'E-pošta ni veljavna.';
        }
 
        if (strlen($geslo) < 8) {
            $napake[] = 'Geslo mora imeti vsaj 8 znakov.';
        }
 
        // v bazo gremo samo, če je e-pošta sploh veljavna
        if (empty($napake) && UporabnikDB::emailExist($podatki['eposta'])) {
            $napake[] = 'Ta e-pošta je že registrirana.';
        }
 
        // 3. če so napake: ponovno pokažemo obrazec z napakami in že vpisanimi podatki
        if (!empty($napake)) {
            ViewHelper::render('trgovina/registracija.php', [
                'napake'  => $napake,
                'podatki' => $podatki, // geslo namenoma ni zraven
            ]);
            return;
        }
 
        // 4. vse je v redu: shranimo stranko (uporabnik + naslov v transakciji)
        UporabnikDB::registration(
            $podatki['ime'],
            $podatki['priimek'],
            $podatki['eposta'],
            $geslo,
            $podatki['ulica'],
            $podatki['hisna_stevilka'],
            $podatki['posta'],
            $podatki['postna_stevilka']
        );
 
        // 5. preusmeritev (POST-Redirect-GET): osvežitev strani ne odda obrazca še enkrat
        $_SESSION['sporocilo'] = 'Registracija je uspela. Zdaj se lahko prijaviš.';
        ViewHelper::redirect('index.php');
    }
}
 