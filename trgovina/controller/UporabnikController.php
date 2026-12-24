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

    // -------------------------------------
    // prikaz praznega obrazca za prijavo (GET)
    // -------------------------------------

    public static function PrijavaObrazec() {
        ViewHelper::render('trgovina/prijava.php', [
            'napake'  => [], // še ni napake
            'podatki' => [], // polja so prazna
        ]);
    }


    // -------------------------------------
    // obdelava oddanega obrazca za prijavo (POST)
    // -------------------------------------

    public static function prijava() {
        //preberemo podatke
        $eposta = trim($_POST['eposta'] ?? '');
        $geslo  = $_POST['geslo'] ?? '';

        //  poiščemo stranko po e-pošti (tabela ali null)
        $uporabnik = UporabnikDB::getByEposta($eposta);

        // ce je upornik null alpa ce geslo ni pravo alpa ce ni akiven damo napako
        if ($uporabnik === null
            || !password_verify($geslo, $uporabnik['zgosceno_geslo'])
            || !$uporabnik['aktiven']) {
            ViewHelper::render('trgovina/prijava.php', [
                'napake'  => ['Napačna e-pošta ali geslo.'], 
                'podatki' => ['eposta' => $eposta],          
            ]);
            return;
        }

        // nova ID seje (zaščita pred session fixation): piskotek
        session_regenerate_id(true); 

        // sejo shranimo, kdo je prijavljen
        $_SESSION['stranka_id']  = (int) $uporabnik['id'];
        $_SESSION['stranka_ime'] = $uporabnik['ime']; // za pozdrav v navigaciji

        // preusmeritev na katalog (POST-Redirect-GET)
        $_SESSION['sporocilo'] = 'Prijava je uspela.';
        ViewHelper::redirect('index.php'); //redirect na zacetno stran
    }

    // -------------------------------------
    // odjava
    // -------------------------------------

    public static function odjava(){
        unset($_SESSION['stranka_id'], $_SESSION['stranka_ime']);
        session_regenerate_id(true);
        
        $_SESSION['sporocilo'] = 'Odjava je uspela.';
        ViewHelper::redirect('index.php'); 
    }


    // -------------------------------------
    // prikaz profila prijavljene stranke (GET)
    // -------------------------------------

    public static function profilObrazec(int $id) {
            $podatki = UporabnikDB::getProfil($id); // trenutni podatki iz baze (uporabniki + naslovi)

            ViewHelper::render('trgovina/profil.php', [
                'podatki' => $podatki ?? [], // če naslova ni, pokažemo prazna polja
                'napake'  => [],
            ]);
        }

    // -------------------------------------
    // shranjevanje spremenjenih osebnih podatkov (POST)
    // -------------------------------------

    public static function profil(int $id) {
            // preberemo polja
            $polja = ['ime', 'priimek', 'eposta', 'ulica', 'hisna_stevilka', 'posta', 'postna_stevilka'];
            $podatki = [];
            foreach ($polja as $polje) {
                $podatki[$polje] = trim($_POST[$polje] ?? '');
            }

            // preverjanje
            $napake = [];
            foreach ($podatki as $vrednost) {
                if ($vrednost === '') { //ce so vsa polja izpolnjena
                    $napake[] = 'Izpolni vsa polja.';
                    break;
                }
            }
            if ($podatki['eposta'] !== '' && !filter_var($podatki['eposta'], FILTER_VALIDATE_EMAIL)) {
                $napake[] = 'E-pošta ni veljavna.';
            }

            // e-pošto ima lahko samo ena stranka
            if (empty($napake) && UporabnikDB::emailExist($podatki['eposta'], $id)) {
                $napake[] = 'Ta e-pošta je že registrirana.';
            }

            // 3. napake: obrazec ponovno z vpisanimi (še ne shranjenimi) podatki
            if (!empty($napake)) {
                ViewHelper::render('trgovina/profil.php', ['podatki' => $podatki, 'napake' => $napake]);
                return;
            }

            // 4. shranimo (uporabniki + naslovi v transakciji)
            UporabnikDB::updateProfil($id, $podatki['ime'], $podatki['priimek'], $podatki['eposta'],
                $podatki['ulica'], $podatki['hisna_stevilka'], $podatki['posta'], $podatki['postna_stevilka']);

            // 5. novo ime tudi v navigaciji
            $_SESSION['stranka_ime'] = $podatki['ime'];

            // 6. POST-Redirect-GET
            $_SESSION['sporocilo'] = 'Podatki so shranjeni.';
            ViewHelper::redirect('index.php?stran=profil');
        }

    // -------------------------------------
    // sprememba gesla prijavljene stranke (POST)
    // -------------------------------------
    public static function geslo(int $id) {
        // preberemo polja 
        $staro = $_POST['staro_geslo'] ?? '';
        $novo  = $_POST['novo_geslo'] ?? '';
        $novo2 = $_POST['novo_geslo2'] ?? '';

        // 2. preverjanje
        $napake = [];

        if (!password_verify($staro, UporabnikDB::getGeslo($id) ?? '')) {
            $napake[] = 'Trenutno geslo ni pravilno.';
        }

        if (strlen($novo) < 8) {
            $napake[] = 'Novo geslo mora imeti vsaj 8 znakov.';
        }

        if ($novo !== $novo2) {
            $napake[] = 'Novi gesli se ne ujemata.';
        }

        if ($novo === $staro) {
            $napake[] = 'Novo geslo mora biti drugačno od trenutnega.';
        }

        if (!empty($napake)) {
            ViewHelper::render('trgovina/profil.php', [
                'podatki' => UporabnikDB::getProfil($id) ?? [],
                'napake'  => $napake,
            ]);
            return;
        }

    
        UporabnikDB::updateGeslo($id, $novo); //shranim geslo

        $_SESSION['sporocilo'] = 'Geslo je spremenjeno.';
        ViewHelper::redirect('index.php?stran=profil'); //redirect
    }


}
 