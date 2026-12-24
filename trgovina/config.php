<?php
// [1] Nastavitve baze. Privzeto za VM z vaj.
// Če obstaja config.local.php (npr. MAMP), njene vrednosti prepišejo privzete.
// config.local.php mora vrniti tabelo z enakimi ključi (samo tiste, ki jih spreminjaš).

$nastavitve = [
    'gostitelj' => 'localhost',
    'port'      => 3306,
    'ime_baze'  => 'EP_trgovina',
    'uporabnik' => 'root',
    'geslo'     => 'ep',
    'zahtevaj_https' => true,
];

if (file_exists(__DIR__ . '/config.local.php')) {
    $nastavitve = array_merge($nastavitve, require __DIR__ . '/config.local.php');
}

return $nastavitve;
