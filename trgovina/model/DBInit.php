<?php
// [1] Povezava PDO na bazo
// povezavaBaza() ustvari povezavo, DBInit::getInstance() jo ustvari samo enkrat.

function povezavaBaza(): PDO
{
    $nastavitve = require __DIR__ . '/../config.php'; // Nastavitve baze 

    $dsn = "mysql:host={$nastavitve['gostitelj']};port={$nastavitve['port']};dbname={$nastavitve['ime_baze']};charset=utf8mb4";

    return new PDO( 
        $dsn,
        $nastavitve['uporabnik'],
        $nastavitve['geslo'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
}

class DBInit {
    private static $db = null;

    public static function getInstance(): PDO {
        if (self::$db === null) {
            self::$db = povezavaBaza();
        }
        return self::$db;
    }
}
