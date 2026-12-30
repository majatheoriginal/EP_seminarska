<?php
// [2] Predracun, potrditev nakupa, zgodovina narocil.

require_once __DIR__ . '/../model/NarociloDB.php';
require_once __DIR__ . '/../model/KosaricaDB.php';
require_once __DIR__ . '/../model/UporabnikDB.php';
require_once __DIR__ . '/../view/ViewHelper.php';

class NarociloController{
    // vidimo seznam arktiklou ki jih hoce stranka naorict
    public static function predracun(int $strankaId){
        $kosarica = KosaricaDB::getVsebina($strankaId); //dobimo kaj je v kosarici stranke

        if (empty($kosarica)) {   // ce ni artiklu napisemo da je kosarica prazna
            $_SESSION['sporocilo'] = 'Košarica je prazna.';
            ViewHelper::redirect('index.php?stran=kosarica'); //pokazemo
        }

        ViewHelper::render('trgovina/predracun.php', [ //redner stvari
            'kosarica' => $kosarica, //kosarice kar je notr
            'skupaj'   => KosaricaDB::skupaj($kosarica), //kolko je vsota
            'stranka'  => UporabnikDB::getProfil($strankaId),  //podatki stranke
        ]);
    }

    //novo narocilo, prepisemo na narocila na bazi, izprazni kosarica
    public static function nakup(int $strankaId){
        $narociloId = NarociloDB::ustvariIzKosarice($strankaId); //kateri id ima narocilo od te stranke

        if ($narociloId === null) { // ce je kosarica prazna damo napako pa pokazemo samo prazno kosarico
            $_SESSION['sporocilo'] = 'Košarica je prazna, naročilo ni bilo oddano.';
            ViewHelper::redirect('index.php?stran=kosarica');
        }

        $_SESSION['sporocilo'] = 'Hvala za nakup! Naročilo št. ' . $narociloId . ' je oddano.';
        ViewHelper::redirect('index.php?stran=narocilo&id=' . $narociloId);
    }

    //pregled preteklih akupov: od prjavljene stranke
    public static function seznam(int $strankaId){
        //izris 
        ViewHelper::render('trgovina/narocila.php', [
            'narocila' => NarociloDB::getNarocilaStranke($strankaId)
        ]);
    }

    //podrobnosti preteklega nakupa: prjavljene stranke
    public static function podrobnosti(int $strankaId){
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT); //stevilka iz url
        $narocilo = $id ? NarociloDB::getNarocilo($id, $strankaId) : null; //tocno naoroile stranke z tem idjem --> ce id ne ostaja daj nakapo pole naprej

        if ($narocilo === null){
            ViewHelper::error404();
            return;
        }

        ViewHelper::render('trgovina/narocilo.php', [
            'narocilo' => $narocilo,
            'postavke' => NarociloDB::getPostavke($id)
        ]);

    }
}
