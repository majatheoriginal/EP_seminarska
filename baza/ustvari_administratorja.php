<?php

/*

if (PHP_SAPI !== 'cli') exit; jo prek brskalnika zaustavi, da je nihče ne more zagnati od zunaj.
Preveri, ali admin že obstaja. Če obstaja, se ustavi.
Vpraša za ime, priimek, e-pošto in geslo. stty -echo skrije geslo med tipkanjem.
Preveri e-pošto (FILTER_VALIDATE_EMAIL) in geslo (najmanj 12 znakov).
password_hash() zgosti geslo, v bazo pa gre samo hash, nikoli pravo geslo.

*/

if (PHP_SAPI !== 'cli') {
    exit;
}

require_once __DIR__ . '/../trgovina/model/DBInit.php';


$pdo = povezavaBaza();

if ($pdo->query("SELECT COUNT(*) FROM uporabniki
                 WHERE vloga = 'administrator'")->fetchColumn() > 0) {
    exit("Administrator ze obstaja.\n");
}

$ime = readline("Ime: ");
$priimek = readline("Priimek: ");
$eposta = readline("E-posta: ");
echo "Geslo: ";
system('stty -echo');

try {
    $geslo = rtrim(fgets(STDIN), "\r\n");
} finally {
    system('stty echo');
    echo PHP_EOL;
}

if (trim($ime) === '' || trim($priimek) === '') {
    exit("Ime in priimek sta obvezna.\n");
}

if (!filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
    exit("Neveljaven e-postni naslov.\n");
}

if (strlen($geslo) < 12) {
    exit("Geslo mora imeti vsaj 12 znakov.\n");
}

$hash = password_hash($geslo, PASSWORD_DEFAULT);

$sql = "INSERT INTO uporabniki
        (ime, priimek, eposta, zgosceno_geslo, vloga)
        VALUES (?, ?, ?, ?, 'administrator')";

$stmt = $pdo->prepare($sql);
$stmt->execute([$ime, $priimek, $eposta, $hash]);

echo "Administrator uspesno ustvarjen.\n";