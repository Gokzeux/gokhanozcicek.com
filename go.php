<?php
/** Proje bağlantısı yönlendirici: tıklamayı sayar (istatistik) ve demo / GitHub adresine yönlendirir. */
declare(strict_types=1);
define('ROOT', __DIR__);
require ROOT . '/app/bootstrap.php';

$fallback = app_url('#work');
try {
    $pr = row('SELECT id, demo_url, github_url FROM projects WHERE id = ? AND active = 1', [(int) ($_GET['p'] ?? 0)]);
    if ($pr) {
        $url = ($_GET['t'] ?? '') === 'gh' ? $pr['github_url'] : ($pr['demo_url'] ?: $pr['github_url']);
        if ($url !== '') {
            if (!preg_match('#^https?://#i', $url)) {
                // site içi göreli adres (örn. projeler/crm/); tehlikeli şemaları reddet
                $url = preg_match('#^[a-z][a-z0-9+.-]*:#i', $url) || str_starts_with($url, '//') ? '' : app_url($url);
            }
            if ($url !== '') {
                record_visit('project', (int) $pr['id'], 'tr');
                header('Location: ' . $url, true, 302);
                exit;
            }
        }
    }
} catch (Throwable $e) {
    error_log('go.php: ' . $e->getMessage());
}
header('Location: ' . $fallback, true, 302);
