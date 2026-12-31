<?php
declare(strict_types=1);

require_once __DIR__ . '/../model/NarociloDB.php';

function povzetekNarocila(array $narocilo, int $znesek): array
{
    return [
        'id' => (string) $narocilo['id'],
        'orderedAt' => $narocilo['datum_oddaje'],
        'status' => $narocilo['status'],
        'totalInCents' => $znesek,
    ];
}

function posljiNarocila(): void
{
    header('Cache-Control: no-store');
    if (($_SERVER['HTTPS'] ?? '') !== 'on') {
        posljiJson(403, ['error' => 'Potreben je HTTPS.']);
    }
    $strankaId = zahtevajAktivnoSejoApi();
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        posljiJson(400, ['error' => 'ID naročila mora biti pozitivno celo število.']);
    }
    if ($id === null) {
        $narocila = [];
        foreach (NarociloDB::getNarocilaStranke($strankaId) as $narocilo) {
            $narocila[] = povzetekNarocila($narocilo, cenaVCentih((string) $narocilo['skupaj']));
        }
        posljiJson(200, $narocila);
    }

    $narocilo = NarociloDB::getNarocilo($id, $strankaId);
    if ($narocilo === null) {
        posljiJson(404, ['error' => 'Naročilo ne obstaja.']);
    }

    $postavke = [];
    $skupaj = 0;
    foreach (NarociloDB::getPostavke($id) as $vrstica) {
        $postavka = povzetekArtikla([
            'id' => $vrstica['artikel_id'],
            'naziv' => $vrstica['naziv'],
            'cena' => $vrstica['cena_enote'],
        ]);
        $postavka['quantity'] = (int) $vrstica['kolicina'];
        $postavka['lineTotalInCents'] = $postavka['quantity'] * $postavka['priceInCents'];
        $skupaj += $postavka['lineTotalInCents'];
        if (!is_int($skupaj)) {
            throw new OverflowException('Znesek naročila je previsok.');
        }
        $postavke[] = $postavka;
    }
    posljiJson(200, povzetekNarocila($narocilo, $skupaj) + ['items' => $postavke]);
}
