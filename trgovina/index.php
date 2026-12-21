<?php
// [1+2] USMERJEVALNIK: preslika URL v metodo kontrolerja, vsili HTTPS za strani stranke.
//---------------
// skozi to datotek gre vsak onisk strani ki jo dostopamo preko url
session_start(); //zazenemo sejo
require_once __DIR__ . '/controller/ArtikelController.php';
require_once __DIR__ . '/controller/AdminController.php'; //nalozi kontroler / razred

$stran = $_GET['stran'] ?? 'katalog'; //pogledam kaksno koncnico ima url- ce je neveljavna vrzemo katalog

switch ($stran) {
    case 'katalog':
        ArtikelController::index(); //damo na index metode kontrolerja
        break;
    case 'uprava':
        AdminController::index();
        break;
    case 'artikel':
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT); // celo število, false (neveljaven) ali null (ga ni)
        if ($id === false || $id === null) { //ce je false al je null damo da ne obstaja
            ViewHelper::error404(); //sporocilo
        } else {
            ArtikelController::show((int)$id); //ce obstaja id ga damo v kontroler
        }
        break;
    default:
        http_response_code(404); //ce ne obstaja stran vrzemo 404
        echo '404 Stran ne obstaja.'; //sporocilo
}
