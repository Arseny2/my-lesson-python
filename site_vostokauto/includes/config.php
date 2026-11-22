<?php
/**
 * Общие настройки сайта «ВостокАвто».
 */
declare(strict_types=1);

const SITE_NAME = 'ВостокАвто';
const SITE_CITY = 'Красноярск';
const SITE_PHONE = '+7 (391) 200-45-45';
const SITE_EMAIL = 'hello@vostokauto.example';
const SITE_ADDRESS = 'г. Красноярск, ул. Партизана Железняка, 18, офис 305';
const DEFAULT_CITY = 'Красноярск';

define('ROOT_DIR', dirname(__DIR__));
define('DATA_DIR', ROOT_DIR . '/data');
define('DB_PATH', DATA_DIR . '/vostokauto.sqlite');
define('RATES_CACHE', DATA_DIR . '/rates.json');

date_default_timezone_set('Asia/Krasnoyarsk');
mb_internal_encoding('UTF-8');

// Сессии: только cookie, недоступны из JavaScript, защита от подмены с других сайтов
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_name('vostokauto');
    session_start();
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/rates.php';
require_once __DIR__ . '/cities.php';
require_once __DIR__ . '/calc.php';
require_once __DIR__ . '/cars.php';
require_once __DIR__ . '/trims.php';
require_once __DIR__ . '/layout.php';
