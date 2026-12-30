<?php

require_once __DIR__ . '/../model/Auth.php';
require_once __DIR__ . '/../model/UpravaDB.php';
require_once __DIR__ . '/../model/UporabnikDB.php';

class AdminController {

    public static function index() {
        zahtevajHttps();
        header('Cache-Control: no-store');

        // Preverimo certifikat
        $uporabnik = uporabnikIzCertifikata();

        if ($uporabnik === null) {
            http_response_code(403);
            exit('Dostop zavrnjen.');
        }

        $id = (int) $uporabnik['id'];

        // Preverimo, ali je uporabnik prijavljen
        $prijavljen = ($_SESSION['uprava_id'] ?? null) === $id;

        // Zaščita pred CSRF
        $_SESSION['uprava_csrf'] ??= bin2hex(random_bytes(32));

        $napaka = '';
        $profil = $uporabnik;

        if ($prijavljen && isset($_GET["del"])) {
            require __DIR__ . "/Poslovanje.php";
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            // Preverjanje CSRF žetona
            $token = $_POST['csrf'] ?? '';

            if (!is_string($token) ||
                !hash_equals($_SESSION['uprava_csrf'], $token)) {
                http_response_code(403);
                exit('Neveljaven obrazec.');
            }

            $akcija = $_POST['akcija'] ?? '';

            // Prijava
            if ($akcija === 'prijava') {
                $_SESSION['uprava_id'] = $id;
                session_regenerate_id(true);
            }

            // Odjava
            elseif ($akcija === 'odjava') {
                unset($_SESSION['uprava_id']);
                unset($_SESSION['uprava_uspeh']);
                session_regenerate_id(true);
            }

            // Urejanje profila
            elseif ($akcija === 'profil' && $prijavljen) {

                foreach (['ime', 'priimek', 'eposta'] as $polje) {
                    $profil[$polje] = trim(filter_input(INPUT_POST, $polje) ?? '');
                }

                $napaka = self::shraniProfil($id, $profil);
            }

            // Sprememba gesla
            elseif ($akcija === 'geslo' && $prijavljen) {
                $napaka = self::spremeniGeslo($id);
            }

            else {
                http_response_code(403);
                exit('Dostop zavrnjen.');
            }

            // Preusmeritev po uspešni akciji
            if ($napaka === '') {
                unset($_SESSION['uprava_csrf']);
                header('Location: index.php?stran=uprava', true, 303);
                exit;
            }
        }

        require __DIR__ . '/../view/admin/index.php';
    }

    // Urejanje osebnih podatkov
    private static function shraniProfil($id, $profil) {

        $ime = $profil['ime'];
        $priimek = $profil['priimek'];
        $eposta = $profil['eposta'];

        if (!preg_match('/^.{1,100}$/u', $ime) ||
            !preg_match('/^.{1,100}$/u', $priimek)) {
            return 'Ime in priimek morata imeti od 1 do 100 znakov.';
        }

        if (!filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
            return 'Neveljavna e-pošta.';
        }

        if (!UpravaDB::posodobiProfil($id, $ime, $priimek, $eposta)) {
            return 'Ta e-pošta je že zasedena.';
        }

        $_SESSION['uprava_uspeh'] = 'Profil je shranjen.';
        return '';
    }

    // Sprememba gesla
    private static function spremeniGeslo($id) {

        $staro = filter_input(INPUT_POST, 'staro_geslo') ?: '';
        $novo = filter_input(INPUT_POST, 'novo_geslo') ?: '';
        $ponovitev = filter_input(INPUT_POST, 'ponovi_geslo') ?: '';

        $hash = UporabnikDB::getGeslo($id);

        if (!$hash || !password_verify($staro, $hash)) {
            return 'Trenutno geslo ni pravilno.';
        }

        if ($novo !== $ponovitev) {
            return 'Novi gesli se ne ujemata.';
        }

        if (!preg_match('/^.{12,}$/u', $novo)) {
            return 'Geslo mora imeti vsaj 12 znakov.';
        }

        if (strlen($novo) > 72 || strpos($novo, "\0") !== false) {
            return 'Geslo je predolgo ali vsebuje neveljaven znak.';
        }

        if (password_verify($novo, $hash)) {
            return 'Novo geslo mora biti drugačno.';
        }

        // Obstoječa funkcija že uporablja password_hash
        UporabnikDB::updateGeslo($id, $novo);

        session_regenerate_id(true);

        $_SESSION['uprava_uspeh'] = 'Geslo je spremenjeno.';
        return '';
    }
}