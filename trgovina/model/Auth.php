<?php
// [1+2] Preverjanje uporabnika. Certifikat X.509 za admin/prodajalec (član 1).
// [2] kasneje: seja stranke, zahteva HTTPS.

require_once __DIR__ . '/DBInit.php';
function uporabnikIzCertifikata(): ?array
    {
        if (($_SERVER['SSL_CLIENT_VERIFY'] ?? '') !== 'SUCCESS') { //Apache je preveril certifikat brskalnika. Če ni veljaven ali ga ni, uporabnik ni prijavljen.
            return null;
        }

        $certifikat = $_SERVER['SSL_CLIENT_CERT'] ?? '';  //Vzame certifikat in izračuna njegov prstni odti
        $odtis = openssl_x509_fingerprint($certifikat, 'sha256');

        if ($odtis === false) {
            return null;
        }

        $pdo = DBInit::getInstance();

        $sql = "SELECT u.id, u.ime, u.priimek, u.eposta, u.vloga
                FROM uporabniki u
                JOIN certifikati c ON u.id = c.uporabnik_id
                WHERE c.prstni_odtis = ?
                AND u.aktiven = 1
                AND u.vloga IN ('administrator', 'prodajalec')";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$odtis]);

        return $stmt->fetch() ?: null;
}


// preusmeri na HTTPS, če zahteva pride prek HTTP
function zahtevajHttps(): void {
    $nastavitve = require __DIR__ . '/../config.php'; //preberem nastavitve

    if (!$nastavitve['zahtevaj_https']) { //na MAMP (false) ne preusmerjamo
        return;
    }

    if (($_SERVER['HTTPS'] ?? '') === 'on') { //že smo na HTTPS, vse je v redu
        return;
    }

    $url = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; //isti naslov, samo https
    header('Location: ' . $url);
    exit; //ustavimo, da se stran prek HTTP ne izpiše
}

// vrnemo id prijavljene stranke 
function zahtevajStranko(): int{
    zahtevajHttps();
    if(!isset ($_SESSION["stranka_id"])){
        $_SESSION["sporocilo"] = "Za to stran se moraš prijaviti";
        header('Location: index.php?stran=prijava');
        exit; // ustavimo, da se zaščitena stran ne izpiše
    }

    $s = DBInit::getInstance()->prepare("SELECT 1 FROM uporabniki WHERE id=? AND aktiven=1 AND vloga=?");
    $s->execute([$_SESSION["stranka_id"], "stranka"]);
    if (!$s->fetchColumn()) {
        unset($_SESSION["stranka_id"], $_SESSION["stranka_ime"]);
        http_response_code(403);
        exit("Racun ni aktiven.");
    }
    return $_SESSION["stranka_id"];
}