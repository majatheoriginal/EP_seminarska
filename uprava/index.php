<?php

require_once __DIR__ . '/../konfiguracija/avtentikacija.php';

$uporabnik = uporabnikIzCertifikata();

if ($uporabnik === null) {
    http_response_code(403);
    exit("Dostop zavrnjen.");
}

echo "Pozdravljen, " . htmlspecialchars($uporabnik['ime']);
echo "<br>Vloga: " . htmlspecialchars($uporabnik['vloga']);