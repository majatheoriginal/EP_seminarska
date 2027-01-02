<?php

if (empty($prijavljen)) exit;

require_once __DIR__ . '/../model/PoslovanjeDB.php';

// Dovoljeni vmesniki glede na vlogo
if ($uporabnik['vloga'] === 'administrator') {
    $meni = ['prodajalci' => 'Prodajalci'];
} else {
    $meni = [
        'artikli' => 'Artikli',
        'stranke' => 'Stranke',
        'narocila' => 'Narocila'
    ];
}

$del = $_GET['del'];

if (!is_string($del) || !isset($meni[$del])) {
    http_response_code(403);
    exit('Dostop zavrnjen.');
}

// Polja obrazcev
$polja = [
    'ime' => 'Ime',
    'priimek' => 'Priimek',
    'eposta' => 'E-posta'
];

if ($del === 'stranke') {
    $polja += [
        'ulica' => 'Ulica',
        'hisna_stevilka' => 'Hisna stevilka',
        'posta' => 'Posta',
        'postna_stevilka' => 'Postna stevilka'
    ];
}

if ($del === 'artikli') {
    $polja = [
        'naziv' => 'Naziv',
        'opis' => 'Opis',
        'cena' => 'Cena v EUR'
    ];
}

$meje = [
    'ulica' => 150,
    'hisna_stevilka' => 20,
    'postna_stevilka' => 10,
    'naziv' => 150,
    'opis' => 16000,
    'eposta' => 255,
    'cena' => 11
];

$vrstice = PoslovanjeDB::seznam($del);
$napaka = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF zascita
    $token = $_POST['csrf'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['uprava_csrf'], $token)) {

        http_response_code(403);
        exit('Neveljaven obrazec.');
    }

    $cilj = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $akcija = $_POST['akcija'] ?? '';

    try {

        // Preverjanje obstoja zapisa
        if ($cilj !== 0 && !isset($vrstice[$cilj])) {
            throw new DomainException('Zapis ne obstaja.');
        }

        // Narocila
        if ($del === 'narocila') {

            if (!$cilj || !in_array($akcija,
                ['potrjeno', 'preklicano', 'stornirano'], true)) {
                throw new DomainException('Neveljavna akcija.');
            }

            PoslovanjeDB::obdelaj(
                $cilj, $akcija, $uporabnik['id']
            );
        }

        // Aktiviranje in deaktiviranje
        elseif ($cilj && in_array($akcija,
            ['vklop', 'izklop'], true)) {

            $stanje = $akcija === 'vklop' ? 1 : 0;

            PoslovanjeDB::aktivnost($del, $cilj, $stanje);
        }

        // Dodajanje in urejanje
        elseif ($akcija === 'shrani') {

            $p = [];

            foreach ($polja as $k => $naziv) {

                $p[$k] = trim(filter_input(INPUT_POST, $k) ?? '');
                $max = $meje[$k] ?? 100;

                if (!preg_match('/^.{1,'.$max.'}$/us', $p[$k])) {
                    throw new DomainException("Preveri polje $naziv.");
                }
            }

            $geslo = '';

            // Preverjanje cene artikla
            if ($del === 'artikli') {

                $p['cena'] = str_replace(',', '.', $p['cena']);

                if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $p['cena'])) {
                    throw new DomainException('Neveljavna cena.');
                }
            }

            else {

                if (!filter_var($p['eposta'], FILTER_VALIDATE_EMAIL)) {
                    throw new DomainException('Neveljavna e-posta.');
                }

                // Geslo potrebujemo ob ustvarjanju racuna
                if (!$cilj) {

                    $geslo = filter_input(INPUT_POST, 'geslo') ?: '';

                    if (!preg_match('/^.{12,}$/u', $geslo) ||
                        strlen($geslo) > 72 ||
                        strpos($geslo, "\0") !== false) {

                        throw new DomainException(
                            'Preveri geslo (vsaj 12 znakov, najvec 72 bajtov).'
                        );
                    }
                }
            }

            PoslovanjeDB::shrani($del, $cilj, $p, $geslo);
        }

        else {
            throw new DomainException('Neveljavna akcija.');
        }

        // Preusmeritev po uspesni spremembi
        header('Location: index.php?stran=uprava&del='.$del, true, 303);
        exit;

    } catch (DomainException $e) {

        $napaka = $e->getMessage();

    } catch (PDOException $e) {

        $napaka = $e->getCode() === '23000'
            ? 'E-posta je ze zasedena.'
            : 'Shranjevanje ni uspelo.';
    }
}

require __DIR__ . '/../view/admin/poslovanje.php';
