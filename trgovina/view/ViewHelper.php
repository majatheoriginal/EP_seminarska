<?php
// [2] render(pogled, podatki), redirect(url).
// skupne funkcije za izris strani in preusmeritev
class ViewHelper {
    
    // -------------------------------------
    //izris vsebine header + vsebina + footer
    // $file = 'trgovina/katalog.php', $vars = ["artikli" => ...]
    // -------------------------------------
    public static function render(string $file, array $vars = []) {
        extract($vars);            // ["artikli" => ...] postane $artikli

        require __DIR__ . '/layout/header.php';     //izris headerja
        require __DIR__ . '/' . $file;              //izris vsebine
        require __DIR__ . '/layout/footer.php';     //izris footerja
    }

    // -------------------------------------
    // preusmeritev na drugo stran
    // -------------------------------------
    public static function redirect(string $url) {
        header("Location: $url");
        exit; //ustavitev izvajanja : brez izpisa
    }

    // -------------------------------------
    // izris strani 404
    // -------------------------------------
    public static function error404() { 
        http_response_code(404); //nastavitev kode 404
        self::render('trgovina/error404.php'); //izris strani 404
    }
}
