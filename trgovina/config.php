<?php
// Skupne nastavitve baze (VM z vaj: localhost:3306, root / ep).
// Če obstaja config.local.php (npr. MAMP), se uporabijo vrednosti iz nje.

if (file_exists(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

defined('DB_DSN')  || define('DB_DSN',  'mysql:host=localhost;port=3306;dbname=EP_trgovina;charset=utf8mb4');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_PASS') || define('DB_PASS', 'ep');