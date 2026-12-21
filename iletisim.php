<?php
/**
 * Teklif formu uç noktası (index.php içindeki form buraya POST eder).
 * Koruma: sadece POST, aynı-origin kontrolü, honeypot, IP başına hız sınırı, sunucu tarafı doğrulama.
 * Mailler yanıt tarayıcıya gönderildikten SONRA gönderilir (SMTP gecikmesi ziyaretçiyi bekletmez).
 */
declare(strict_types=1);
define('ROOT', __DIR__);
require ROOT . '/app/bootstrap.php';

header('X-Robots-Tag: noindex');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    json_out(['ok' => false, 'error' => 'method'], 405);
}
// Başka bir sitenin formdan istek atmasını engelle: Origin, bu isteğin Host'u (veya APP_URL) ile aynı olmalı.
// (www / www'suz ya da farklı port gibi yapılandırma farkları formu bozmasın diye Host ile de karşılaştırılır.)
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '') {
    $oHost = strtolower((string) parse_url($origin, PHP_URL_HOST));
    $oPort = parse_url($origin, PHP_URL_PORT);
    $reqHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $ok = $oHost === strtolower((string) parse_url((string) env('APP_URL', ''), PHP_URL_HOST))
        || $reqHost === $oHost . ($oPort ? ':' . $oPort : '');
    if (!$ok) {
        json_out(['ok' => false, 'error' => 'origin'], 403);
    }
}
// Honeypot: botlar gizli alanı doldurur; sessizce "başarılı" dön
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    json_out(['ok' => true]);
}
if (!rate_limit('lead:' . client_ip(), 5, 3600)) {
    json_out(['ok' => false, 'error' => 'rate'], 429);
}

try {
    remember_source();
    [$ok, $err, $lead] = create_lead($_POST);
} catch (Throwable $e) {
    error_log('iletisim.php: ' . $e->getMessage());
    json_out(['ok' => false, 'error' => 'server'], 500);
}
if (!$ok) {
    json_out(['ok' => false, 'error' => $err], 422);
}

// Yanıtı hemen gönder, mailleri arka planda yolla
ignore_user_abort(true);
$body = json_encode(['ok' => true]);
header('Content-Type: application/json; charset=utf-8');
header('Content-Length: ' . strlen($body));
header('Connection: close');
echo $body;
while (ob_get_level()) {
    ob_end_flush();
}
flush();
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
}
if ($lead) {
    try {
        send_lead_mails($lead);
    } catch (Throwable $e) {
        error_log('lead mail: ' . $e->getMessage());
        notify('system', 'Mail gönderilemedi (yeni teklif): ' . mb_substr($e->getMessage(), 0, 120), '?p=settings');
    }
}
