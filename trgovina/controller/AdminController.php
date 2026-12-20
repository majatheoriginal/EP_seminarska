<?php
// [1] Uprava: administrator in prodajalec, dostop samo s certifikatom X.509.

require_once __DIR__ . '/../model/Auth.php';

class AdminController {

    public static function index() {
        $uporabnik = uporabnikIzCertifikata();

        if ($uporabnik === null) {
            http_response_code(403);
            exit("Dostop zavrnjen.");
        }

        echo "Pozdravljen, " . htmlspecialchars($uporabnik['ime']);
        echo "<br>Vloga: " . htmlspecialchars($uporabnik['vloga']);
    }
}
