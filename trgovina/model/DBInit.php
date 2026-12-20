<?php
// [1] Ena povezava PDO na bazo.

//ustavrimo povezavo na bazo, deli ga vsem modelom

require_once __DIR__ . '/../config.php'; //nalozim vse konstante dns, usr, pass


class DBInit { //na bazo se povezemo samo enkrat
    private static $db = null; //shranimo povezavo na bazo 

    public static function getInstance(): PDO {
        if (self::$db === null) { //ali obstaja?
            self::$db = new PDO(DB_DSN, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, //ce ne obstaja
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, //vrne asociativno tabelo
            ]);
        }
        return self::$db; //vrni obstojeco povezavo
    }
}