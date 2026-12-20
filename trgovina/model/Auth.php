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