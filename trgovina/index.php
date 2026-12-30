<?php
// [1+2] USMERJEVALNIK: preslika URL v metodo kontrolerja, vsili HTTPS za strani stranke.
//---------------
// skozi to datotek gre vsak onisk strani ki jo dostopamo preko url
session_start(); //zazenemo sejo
require_once __DIR__ . '/controller/ArtikelController.php';
require_once __DIR__ . '/controller/AdminController.php'; //nalozi kontroler / razred
require_once __DIR__ . '/controller/UporabnikController.php'; //nalozi kontroler / razred
require_once __DIR__ . '/controller/KosaricaController.php'; //kosarica
require_once __DIR__ . '/controller/NarociloController.php'; // narocilo n predracun
require_once __DIR__ . '/model/Auth.php'; //za https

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
            ArtikelController::show($id); //ce obstaja id ga damo v kontroler
        }
        break;
    case 'registracija':
        zahtevajHttps();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            UporabnikController::registracija();        // oddan obrazec
        } else {
            UporabnikController::registracijaObrazec(); // prvi obisk
        }
        break;
    case 'prijava':
        zahtevajHttps();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            UporabnikController::prijava();        // oddan obrazec
        } else {
            UporabnikController::PrijavaObrazec(); // prvi obisk
        }
        break;
    case 'odjava':
        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            UporabnikController::odjava(); 
        }else{
            ViewHelper::error404();
        }
        break;
    case 'profil':
        $strankaId = zahtevajStranko();
        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            UporabnikController::profil($strankaId); 
        }else{
            UporabnikController::profilObrazec($strankaId);
        }
        break;
    case 'geslo':
        $strankaId = zahtevajStranko();
        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            UporabnikController::geslo($strankaId); 
        }else{
            ViewHelper::error404();
        }
        break;
    case 'kosarica':
        $strankaId = zahtevajStranko(); // HTTPS + prijavljena stranka
        KosaricaController::prikaz($strankaId);
        break;
    case 'predracun': 
        $strankaId = zahtevajStranko(); 
        NarociloController::predracun($strankaId);
        break;
    case 'nakup':
        $strankaId = zahtevajStranko();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            NarociloController::nakup($strankaId);   // gumb 
        } else {
            ViewHelper::error404();                   
        }
        break;
    case 'narocilo':
        $strankaId = zahtevajStranko();
        NarociloController::podrobnosti($strankaId);                   
        break; 
    case 'narocila':
        $strankaId = zahtevajStranko();
        NarociloController::seznam($strankaId);   
        break;
    case 'oceni':
        $strankaId = zahtevajStranko();
        ArtikelController::oceni($strankaId);
        break;
            
    case 'kosarica-dodaj':
    case 'kosarica-kolicina':
    case 'kosarica-odstrani':
        // tri akcije, ki spremenijo košarico: samo POST
        $strankaId = zahtevajStranko();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            ViewHelper::error404();
        } elseif ($stran === 'kosarica-dodaj') {
            KosaricaController::dodaj($strankaId);
        } elseif ($stran === 'kosarica-kolicina') {
            KosaricaController::kolicina($strankaId);
        } else {
            KosaricaController::odstrani($strankaId);
        }
        break;
    default:
        ViewHelper::error404(); //sporocilo
}
