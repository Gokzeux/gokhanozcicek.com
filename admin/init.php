<?php
/**
 * Admin paneli ortak başlangıç: uygulamayı yükler, güvenlik başlıklarını ve oturumu başlatır.
 */
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
if (!is_file(ROOT . '/.env')) {
    exit('Kurulum yapılmamış. Lütfen ' . htmlspecialchars(dirname(dirname($_SERVER['SCRIPT_NAME'])) . '/install.php') . ' adresini açın.');
}
require ROOT . '/app/bootstrap.php';
require __DIR__ . '/ui.php';

security_headers();
enforce_ip_allowlist();
start_session();
