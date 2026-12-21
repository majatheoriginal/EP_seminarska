<?php
declare(strict_types=1);

function posljiJson(int $status, array $podatki): void
{
    $json = json_encode($podatki, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo $json;
    exit;
}

function povzetekArtikla(array $artikel): array
{
    // PDO vrne MySQL DECIMAL kot niz. Pretvorba v cente ohrani točen znesek.
    [$evri, $centi] = explode('.', (string) $artikel['cena'], 2);

    return [
        'id' => (string) $artikel['id'],
        'name' => $artikel['naziv'],
        'priceInCents' => (int) ($evri . $centi),
    ];
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET');
        posljiJson(405, ['error' => 'Dovoljena je samo metoda GET.']);
    }

    if (($_GET['vir'] ?? null) !== 'artikli') {
        posljiJson(404, ['error' => 'Vir ne obstaja.']);
    }

    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        posljiJson(400, ['error' => 'ID artikla mora biti pozitivno celo število.']);
    }

    require_once __DIR__ . '/../model/ArtikelDB.php';

    if ($id === null) {
        posljiJson(200, array_map('povzetekArtikla', ArtikelDB::getAllActive()));
    }

    $artikel = ArtikelDB::getById($id);
    if ($artikel === null) {
        posljiJson(404, ['error' => 'Artikel ne obstaja.']);
    }

    $podatki = povzetekArtikla($artikel);
    $podatki['description'] = $artikel['opis'] ?? '';
    posljiJson(200, $podatki);
} catch (Throwable $napaka) {
    error_log('API kataloga: ' . $napaka->getMessage());
    posljiJson(500, ['error' => 'Prišlo je do napake na strežniku.']);
}
