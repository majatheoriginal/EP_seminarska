<?php

function povezavaBaza(): PDO
{
    $nastavitve = require __DIR__ . '/baza.local.php';

    $dsn = "mysql:host={$nastavitve['gostitelj']};dbname={$nastavitve['ime_baze']};charset=utf8mb4";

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