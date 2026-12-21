<?php
/**
 * Uygulama başlangıç dosyası. Hem admin panel hem de genel site endpoint'leri bunu yükler.
 */
declare(strict_types=1);

if (!defined('ROOT')) {
    define('ROOT', dirname(__DIR__));
}
define('STORAGE', ROOT . '/storage');
define('UPLOADS', ROOT . '/uploads');

require __DIR__ . '/env.php';

date_default_timezone_set((string) env('TIMEZONE', 'Europe/Istanbul'));
mb_internal_encoding('UTF-8');

// Production'da hatalar ekrana basılmaz, storage/logs/php-error.log dosyasına yazılır.
$debug = env('APP_DEBUG', 'false') === 'true';
ini_set('display_errors', $debug ? '1' : '0');
error_reporting(E_ALL);
ini_set('log_errors', '1');
if (is_dir(STORAGE . '/logs') && is_writable(STORAGE . '/logs')) {
    ini_set('error_log', STORAGE . '/logs/php-error.log');
}

foreach (['helpers', 'db', 'defaults', 'mailer', 'upload', 'pdf', 'quote', 'backup', 'auth', 'site'] as $lib) {
    require __DIR__ . "/$lib.php";
}
