<?php
declare(strict_types=1);

require_once __DIR__ . '/../model/KosaricaDB.php';

function posljiKosarico(int $strankaId): void
{
    $items = [];
    $totalInCents = 0;
    foreach (KosaricaDB::getVsebina($strankaId) as $vrstica) {
        $item = povzetekArtikla([
            'id' => $vrstica['artikel_id'],
            'naziv' => $vrstica['naziv'],
            'cena' => $vrstica['cena'],
        ]);
        $item['quantity'] = (int) $vrstica['kolicina'];
        $item['lineTotalInCents'] = $item['quantity'] * $item['priceInCents'];
        $totalInCents += $item['lineTotalInCents'];
        if (!is_int($totalInCents)) {
            throw new OverflowException('Znesek košarice je previsok.');
        }
        $items[] = $item;
    }
    posljiJson(200, ['items' => $items, 'totalInCents' => $totalInCents]);
}

function kosaricaAliNakup(string $vir): void
{
    header('Cache-Control: no-store');
    $metoda = $_SERVER['REQUEST_METHOD'];
    if ($metoda !== 'POST' && !($vir === 'kosarica' && $metoda === 'GET')) {
        header($vir === 'kosarica' ? 'Allow: GET, POST' : 'Allow: POST');
        posljiJson(405, ['error' => 'Metoda za ta vir ni dovoljena.']);
    }
    if (($_SERVER['HTTPS'] ?? '') !== 'on') {
        posljiJson(403, ['error' => 'Potreben je HTTPS.']);
    }
    $strankaId = zahtevajAktivnoSejoApi();

    if ($metoda === 'GET') {
        posljiKosarico($strankaId);
    }
    $tip = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
    if ($tip !== 'application/json') {
        posljiJson(415, ['error' => 'Pričakovan je Content-Type: application/json.']);
    }
    $vnos = preberiObjektJson();

    if ($vir === 'nakup') {
        require_once __DIR__ . '/../model/NarociloDB.php';
        $id = NarociloDB::ustvariIzKosarice($strankaId);
        if ($id === null) {
            posljiJson(409, ['error' => 'Košarica je prazna.']);
        }
        posljiJson(201, ['orderId' => (string) $id, 'status' => 'neobdelano']);
    }

    $akcija = $vnos->akcija ?? null;
    $artikelId = $vnos->artikel_id ?? null;
    if ((!is_string($artikelId) && !is_int($artikelId))
        || !($artikelId = filter_var($artikelId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]))
        || !in_array($akcija, ['dodaj', 'kolicina', 'odstrani'], true)) {
        posljiJson(422, ['error' => 'Neveljaven artikel ali dejanje.']);
    }
    if ($akcija === 'odstrani') {
        KosaricaDB::odstrani($strankaId, $artikelId);
        posljiKosarico($strankaId);
    }
    $kolicina = $vnos->kolicina ?? null;
    if (!is_int($kolicina) || $kolicina < 1 || $kolicina > 10000) {
        posljiJson(422, ['error' => 'Količina mora biti celo število med 1 in 10000.']);
    }
    require_once __DIR__ . '/../model/ArtikelDB.php';
    if (ArtikelDB::getById($artikelId) === null) {
        posljiJson(404, ['error' => 'Artikel ne obstaja.']);
    }

    if ($akcija === 'dodaj') {
        KosaricaDB::dodaj($strankaId, $artikelId, $kolicina);
    } else {
        KosaricaDB::spremeniKolicino($strankaId, $artikelId, $kolicina);
    }
    posljiKosarico($strankaId);
}
