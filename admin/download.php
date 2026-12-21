<?php
/**
 * Yetkili dosya indirme: müşteri dosyaları, teklif PDF'leri ve yedekler web kökünden DIŞ erişime kapalıdır;
 * yalnızca oturum + yetki kontrolünden sonra buradan servis edilir.
 */
require __DIR__ . '/init.php';
require_login();

$t = get('t');
$send = function (string $path, string $name, string $mime, bool $inline = false): never {
    while (ob_get_level()) {
        ob_end_clean();
    }
    $safe = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name);
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $safe . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
};

switch ($t) {
    case 'file':
        if (!can('leads')) break;
        $f = row('SELECT * FROM lead_files WHERE id = ?', [(int) get('id')]);
        $p = $f ? STORAGE . '/leadfiles/' . basename($f['stored_name']) : '';
        if ($f && is_file($p)) {
            $send($p, $f['orig_name'], 'application/octet-stream');
        }
        break;
    case 'quote':
        if (!can('quotes')) break;
        $path = quote_pdf_file((int) get('id'));
        $q = row('SELECT number FROM quotes WHERE id = ?', [(int) get('id')]);
        if ($path && $q) {
            $send($path, $q['number'] . '.pdf', 'application/pdf', get('dl') !== '1');
        }
        break;
    case 'backup':
        if (!can('backup')) break;
        $p = backup_path(get('name'));
        if ($p) {
            log_activity('backup', 'İndirildi: ' . basename($p));
            $send($p, basename($p), 'application/octet-stream');
        }
        break;
}
http_response_code(404);
exit('Dosya bulunamadı veya yetkiniz yok.');
