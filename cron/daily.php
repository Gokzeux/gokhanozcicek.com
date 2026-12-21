<?php
/**
 * Günlük bakım görevi. Önerilen cron (her gün 03:00):
 *   0 3 * * *  php /yol/cron/daily.php
 * CLI kullanılamıyorsa web cron: https://siteniz.com/cron/daily.php?token=<.env CRON_TOKEN>
 * Yapılanlar: otomatik SQL yedeği, eski yedek temizliği, hatırlatma bildirimleri, eski kayıt temizliği.
 */
declare(strict_types=1);
define('ROOT', dirname(__DIR__));
require ROOT . '/app/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    $tok = (string) env('CRON_TOKEN', '');
    if ($tok === '' || !hash_equals($tok, (string) ($_GET['token'] ?? ''))) {
        http_response_code(403);
        exit('Forbidden');
    }
    header('Content-Type: text/plain; charset=utf-8');
}

$out = [];
try {
    $out[] = 'Yedek: ' . create_backup('auto');
    prune_backups(14);
} catch (Throwable $e) {
    $out[] = 'Yedek HATASI: ' . $e->getMessage();
    notify('system', 'Otomatik yedek başarısız: ' . mb_substr($e->getMessage(), 0, 100), '?p=backup');
}

// Zamanı gelen hatırlatmalar için günde bir kez bildirim
foreach (rows('SELECT id, name FROM leads WHERE reminder_done = 0 AND reminder_at IS NOT NULL AND reminder_at <= ?', [now()]) as $l) {
    $link = '?p=lead&id=' . $l['id'];
    if (!val('SELECT COUNT(*) FROM notifications WHERE type = ? AND link = ? AND created_at >= ?', ['reminder', $link, date('Y-m-d 00:00:00')])) {
        notify('reminder', 'Hatırlatma: ' . $l['name'] . ' ile iletişime geçin', $link);
        $out[] = 'Hatırlatma: ' . $l['name'];
    }
}

// Eski kayıtları temizle (veri minimizasyonu)
q('DELETE FROM visits WHERE day < ?', [date('Y-m-d', strtotime('-400 days'))]);
q('DELETE FROM login_attempts WHERE created_at < ?', [date('Y-m-d H:i:s', strtotime('-90 days'))]);
q('DELETE FROM mail_log WHERE created_at < ?', [date('Y-m-d H:i:s', strtotime('-180 days'))]);
q('DELETE FROM notifications WHERE is_read = 1 AND created_at < ?', [date('Y-m-d H:i:s', strtotime('-60 days'))]);
foreach (glob(STORAGE . '/ratelimit/*.json') ?: [] as $f) {
    if (filemtime($f) < time() - 86400) {
        @unlink($f);
    }
}
$out[] = 'Temizlik tamam.';
echo implode("\n", $out), "\n";
