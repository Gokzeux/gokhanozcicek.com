<?php
/**
 * Panel yönlendirici (router). Tüm sayfalar ?p=<sayfa> ile açılır; yetki ve CSRF burada merkezi kontrol edilir.
 */
require __DIR__ . '/init.php';

$user = require_login();
touch_presence($user);

// sayfa => [dosya, yetki anahtarı]
const ROUTES = [
    'dashboard' => ['dashboard', 'dashboard'], 'leads' => ['leads', 'leads'], 'lead' => ['lead', 'leads'],
    'quotes' => ['quotes', 'quotes'], 'quote' => ['quote', 'quotes'], 'catalog' => ['catalog', 'catalog'], 'projects' => ['projects', 'projects'], 'project' => ['project', 'projects'],
    'content' => ['content', 'content'], 'services' => ['items', 'services'], 'faq' => ['items', 'faq'], 'seo' => ['seo', 'seo'],
    'stats' => ['stats', 'stats'], 'mail' => ['mail', 'mail'], 'settings' => ['settings', 'settings'], 'users' => ['users', 'users'],
    'backup' => ['backup', 'backup'], 'logs' => ['logs', 'logs'], 'notifications' => ['notifications', 'notifications'], 'profile' => ['profile', 'profile'],
];

$p = get('p', 'dashboard');
if (!isset(ROUTES[$p])) {
    http_response_code(404);
    $p = 'dashboard';
}
[$file, $perm] = ROUTES[$p];
if (!can($perm)) {
    http_response_code(403);
    $title = 'Yetkisiz erişim';
    $content = '<div class="card"><h2>Bu sayfaya erişim yetkiniz yok</h2><p class="muted">Bu bölüm sadece Süper Admin rolüne açıktır.</p></div>';
    require __DIR__ . '/layout.php';
    exit;
}
// İlk girişte varsayılan şifre değiştirilmeden başka sayfaya geçilemez
if ((int) $user['must_change_password'] === 1 && $p !== 'profile') {
    flash('Devam etmeden önce şifrenizi değiştirin.', 'warning');
    redirect(u(['p' => 'profile']));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
}

$title = ADMIN_PAGES[$p] ?? 'Panel';
$actions = '';
ob_start();
require __DIR__ . '/pages/' . $file . '.php';
$content = ob_get_clean();
require __DIR__ . '/layout.php';
