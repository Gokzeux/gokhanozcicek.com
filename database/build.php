<?php
/**
 * database.sql üretici: schema.sql + varsayılan veriler (ayarlar, hizmetler, SSS, projeler, SEO, mail şablonları, varsayılan admin).
 * Kullanım:  php database/build.php
 * (Yalnızca geliştirme içindir; kurulumda doğrudan database.sql kullanılır.)
 */
define('ROOT', dirname(__DIR__));
require ROOT . '/app/defaults.php';

const DEFAULT_ADMIN_EMAIL = 'admin@gokhanozcicek.com';
const DEFAULT_ADMIN_PASS = 'Admin!2026-Degistir';

function sq($v): string
{
    if ($v === null) {
        return 'NULL';
    }
    if (is_int($v) || is_float($v)) {
        return (string) $v;
    }
    return "'" . strtr((string) $v, ["\\" => "\\\\", "'" => "\\'", "\0" => "\\0", "\n" => "\\n", "\r" => "\\r", "\x1a" => "\\Z"]) . "'";
}

function ins(string $table, array $row): string
{
    return "INSERT INTO `$table` (`" . implode('`,`', array_keys($row)) . '`) VALUES (' . implode(',', array_map('sq', $row)) . ");\n";
}

$d = json_decode(file_get_contents(ROOT . '/app/content_defaults.json'), true);
$T = $d['T'];
$now = date('Y-m-d H:i:s');
$sql = "-- ============================================================\n-- Gökhan Özçiçek – Admin Panel veritabanı (şema + varsayılan veriler)\n-- phpMyAdmin > İçe Aktar ile yükleyebilir veya install.php kullanabilirsiniz.\n-- ============================================================\n";
$sql .= file_get_contents(__DIR__ . '/schema.sql') . "\n";

// --- Ayarlar
$settings = [
    'site_name' => 'Gökhan Özçiçek', 'tagline' => 'Web sitesi, e-ticaret ve özel yazılım geliştirme',
    'phone' => '+905449621223', 'email' => 'gokhanozcicek.dev@gmail.com', 'whatsapp' => '905449621223',
    'github' => 'https://github.com/gokzeus', 'linkedin' => '', 'instagram' => '', 'twitter' => '', 'youtube' => '',
    'address' => '', 'tax_info' => '', 'footer_tr' => '', 'footer_en' => '',
    'notify_email' => 'gokhanozcicek.dev@gmail.com', 'mail_from' => '', 'mail_from_name' => 'Gökhan Özçiçek',
    'smtp_host' => '', 'smtp_port' => '587', 'smtp_secure' => 'tls', 'smtp_user' => '', 'smtp_pass' => '',
    'default_lang' => 'tr', 'logo' => '', 'profile_photo' => '', 'respect_dnt' => '1', 'areas_served' => 'TR,DE',
    'wa_template_tr' => DEFAULT_WA_TEMPLATE_TR, 'wa_template_en' => DEFAULT_WA_TEMPLATE_EN,
    'quote_currency' => 'TRY', 'quote_tax' => '20', 'quote_valid_days' => '15',
    'quote_terms_tr' => "Ödeme planı: %50 işe başlarken, %50 teslimde.\nTeklif, geçerlilik süresi içinde onaylanmalıdır.\nKapsam dışı talepler ayrıca fiyatlandırılır.",
    'quote_terms_en' => "Payment: 50% upfront, 50% on delivery.\nThe quote must be accepted within its validity period.\nOut-of-scope requests are priced separately.",
    'auto_reply_enabled' => '1', 'admin_notify_enabled' => '1',
];
foreach ($settings as $k => $v) {
    $sql .= ins('settings', ['skey' => $k, 'svalue' => $v]);
}

// --- Hizmetler (s1..s4) ve SSS (q1..q5)
foreach ([1, 2, 3, 4] as $i => $n) {
    $sql .= ins('content_items', ['kind' => 'service', 'sort' => $i + 1, 'title_tr' => $T['tr']["s{$n}t"], 'title_en' => $T['en']["s{$n}t"], 'body_tr' => $T['tr']["s{$n}d"], 'body_en' => $T['en']["s{$n}d"], 'active' => 1]);
}
foreach ([1, 2, 3, 4, 5] as $i => $n) {
    $sql .= ins('content_items', ['kind' => 'faq', 'sort' => $i + 1, 'title_tr' => $T['tr']["q{$n}"], 'title_en' => $T['en']["q{$n}"], 'body_tr' => $T['tr']["a{$n}"], 'body_en' => $T['en']["a{$n}"], 'active' => 1]);
}

// --- Teklif hizmet kataloğu (örnek kalemler; panelden düzenlenir)
foreach ([
    ['Kurumsal web sitesi', 'Corporate website', 'Tasarım, geliştirme, mobil uyum, SEO altyapısı', 'Design, development, responsive layout, SEO setup', 25000],
    ['E-ticaret sitesi', 'E-commerce website', 'Ürün, sipariş ve ödeme yönetimi olan mağaza', 'Store with product, order and payment management', 60000],
    ['Yönetim paneli / özel yazılım', 'Admin panel / custom software', 'CRM, teklif ve rapor gibi işinize özel araçlar', 'Custom tools such as CRM, quotes and reports', 45000],
    ['Aylık bakım ve destek', 'Monthly maintenance & support', 'Güncelleme, yedekleme, küçük değişiklikler', 'Updates, backups and minor changes', 3000],
] as $i => $c) {
    $sql .= ins('catalog_services', ['title_tr' => $c[0], 'title_en' => $c[1], 'detail_tr' => $c[2], 'detail_en' => $c[3], 'price' => $c[4], 'sort' => $i + 1, 'active' => 1, 'created_at' => $now]);
}

// --- Projeler
foreach ($d['P'] as $i => $p) {
    $sql .= ins('projects', [
        'title_tr' => $p['t'][0], 'title_en' => $p['t'][1], 'desc_tr' => $p['d'][0], 'desc_en' => $p['d'][1],
        'tags' => implode(', ', $p['tags']), 'demo_url' => 'projeler/' . $p['f'] . '/', 'github_url' => '', 'image' => null,
        'sort' => $i + 1, 'active' => 1, 'created_at' => $now,
    ]);
}

// --- SEO
$sql .= ins('seo_pages', [
    'page_key' => 'home', 'label' => 'Ana sayfa',
    'title_tr' => 'Gökhan Özçiçek – Web Sitesi, E-Ticaret ve Özel Yazılım Geliştirme',
    'title_en' => 'Gökhan Özçiçek – Web Development, E-Commerce and Custom Software',
    'desc_tr' => 'Kurumsal web sitesi, e-ticaret ve yönetim paneli geliştirme. PHP, Laravel, Symfony, Shopware. Ücretsiz teklif için yazın.',
    'desc_en' => 'Company websites, e-commerce and admin panel development. PHP, Laravel, Symfony, Shopware. Write for a free quote.',
    'keywords_tr' => 'web sitesi, e-ticaret, php, laravel, shopware, özel yazılım, yönetim paneli',
    'keywords_en' => 'web development, e-commerce, php, laravel, shopware, custom software, admin panel',
    'og_image' => 'assets/images/profil.avif', 'canonical' => '',
]);
$sql .= ins('seo_pages', ['page_key' => 'career', 'label' => 'Kariyer sayfası (kariyer.html)', 'title_tr' => '', 'title_en' => '', 'desc_tr' => '', 'desc_en' => '', 'keywords_tr' => '', 'keywords_en' => '', 'og_image' => '', 'canonical' => '']);

// --- Mail şablonları
foreach (default_mail_templates() as $k => $t) {
    $sql .= ins('mail_templates', ['tkey' => $k] + $t);
}

// --- Varsayılan süper admin (ilk girişte şifre değiştirmek zorunlu)
$sql .= ins('users', [
    'name' => 'Gökhan Özçiçek', 'email' => DEFAULT_ADMIN_EMAIL, 'password_hash' => password_hash(DEFAULT_ADMIN_PASS, PASSWORD_DEFAULT),
    'role' => 'super_admin', 'active' => 1, 'must_change_password' => 1, 'totp_secret' => null, 'last_login_at' => null, 'last_login_ip' => null, 'created_at' => $now,
]);
$sql .= ins('notifications', ['type' => 'system', 'title' => 'Hoş geldiniz! Güvenlik için varsayılan şifreyi değiştirin ve SMTP ayarlarını girin.', 'link' => '?p=settings', 'is_read' => 0, 'created_at' => $now]);

file_put_contents(__DIR__ . '/database.sql', $sql);
echo "database.sql yazıldı (" . strlen($sql) . " bayt)\n";
