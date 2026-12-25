<?php
/**
 * Panel arayüz yardımcıları: ikonlar, rozetler, form alanları, sayfalama, sistem uyarıları.
 */

/** Feather tarzı satır ikonları (stroke). */
function icon(string $n, int $s = 18): string
{
    static $p = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'leads' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
        'quotes' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
        'projects' => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>',
        'content' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'services' => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
        'faq' => '<circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01"/>',
        'seo' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'stats' => '<path d="M18 20V10M12 20V4M6 20v-6"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'backup' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>',
        'logs' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'bell' => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 0 1-3.46 0"/>',
        'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'trash' => '<path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M10 11v6M14 11v6"/>',
        'edit' => '<path d="M17 3a2.8 2.8 0 0 1 4 4L7.5 20.5 2 22l1.5-5.5z"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
        'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
        'whatsapp' => '<path d="M21 11.5a8.4 8.4 0 0 1-12.4 7.4L3 21l2.1-5.4A8.4 8.4 0 1 1 21 11.5z"/>',
        'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'up' => '<path d="m18 15-6-6-6 6"/>',
        'down' => '<path d="m6 9 6 6 6-6"/>',
        'menu' => '<path d="M3 12h18M3 6h18M3 18h18"/>',
        'sun' => '<circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.2 4.2l1.4 1.4M18.4 18.4l1.4 1.4M1 12h2M21 12h2M4.2 19.8l1.4-1.4M18.4 5.6l1.4-1.4"/>',
        'moon' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
        'clip' => '<path d="m21.4 11.1-9.2 9.2a6 6 0 0 1-8.5-8.5l9.2-9.2a4 4 0 0 1 5.7 5.7l-9.2 9.2a2 2 0 0 1-2.8-2.8l8.5-8.5"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'send' => '<path d="M22 2 11 13M22 2l-7 20-4-9-9-4z"/>',
        'alert' => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0zM12 9v4M12 17h.01"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'globe' => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20z"/>',
        'external' => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14 21 3"/>',
        'drag' => '<circle cx="9" cy="6" r="1"/><circle cx="15" cy="6" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="9" cy="18" r="1"/><circle cx="15" cy="18" r="1"/>',
    ];
    return '<svg class="ic" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

function status_badge(string $s): string
{
    [$label, $color] = LEAD_STATUSES[$s] ?? [$s, '#64748b'];
    return '<span class="badge" style="--c:' . e($color) . '">' . e($label) . '</span>';
}

/** Sorgu parametreleriyle panel adresi üretir:  u(['p'=>'leads','id'=>3]) */
function u(array $q = []): string
{
    return '?' . http_build_query($q);
}

/* ------------------------------ Form alanları ------------------------------ */

function f_attrs(array $a): string
{
    $o = '';
    foreach ($a as $k => $v) {
        if ($v === true) {
            $o .= ' ' . e($k);
        } elseif ($v !== false && $v !== null) {
            $o .= ' ' . e($k) . '="' . e($v) . '"';
        }
    }
    return $o;
}

function f_input(string $label, string $name, $val = '', array $a = []): string
{
    $help = $a['help'] ?? '';
    unset($a['help']);
    $a += ['type' => 'text', 'name' => $name, 'id' => 'f_' . $name, 'value' => (string) $val];
    return '<div class="fld"><label for="' . e($a['id']) . '">' . e($label) . '</label><input' . f_attrs($a) . '>' . ($help ? '<small>' . e($help) . '</small>' : '') . '</div>';
}

function f_text(string $label, string $name, $val = '', array $a = []): string
{
    $help = $a['help'] ?? '';
    unset($a['help']);
    $a += ['name' => $name, 'id' => 'f_' . $name, 'rows' => 4];
    return '<div class="fld"><label for="' . e($a['id']) . '">' . e($label) . '</label><textarea' . f_attrs($a) . '>' . e($val) . '</textarea>' . ($help ? '<small>' . e($help) . '</small>' : '') . '</div>';
}

function f_select(string $label, string $name, array $opts, $val = '', array $a = []): string
{
    $a += ['name' => $name, 'id' => 'f_' . $name];
    $o = '';
    foreach ($opts as $k => $t) {
        $o .= '<option value="' . e($k) . '"' . ((string) $k === (string) $val ? ' selected' : '') . '>' . e($t) . '</option>';
    }
    return '<div class="fld"><label for="' . e($a['id']) . '">' . e($label) . '</label><select' . f_attrs($a) . '>' . $o . '</select></div>';
}

function f_check(string $label, string $name, bool $on, string $value = '1'): string
{
    return '<label class="chk"><input type="checkbox" name="' . e($name) . '" value="' . e($value) . '"' . ($on ? ' checked' : '') . '> <span>' . e($label) . '</span></label>';
}

function form_open(string $action = '', bool $multipart = false, string $class = ''): string
{
    return '<form method="post" action="' . e($action) . '"' . ($multipart ? ' enctype="multipart/form-data"' : '') . ($class ? ' class="' . e($class) . '"' : '') . '>' . csrf_field();
}

function pager(array $pg, array $query): string
{
    if ($pg['pages'] <= 1) {
        return '';
    }
    $o = '<nav class="pager" aria-label="Sayfalama">';
    $link = function (int $n, string $t, bool $cur = false) use ($query) {
        return '<a class="' . ($cur ? 'on' : '') . '" href="' . e(u(['page' => $n] + $query)) . '">' . $t . '</a>';
    };
    if ($pg['page'] > 1) {
        $o .= $link($pg['page'] - 1, '‹');
    }
    for ($i = max(1, $pg['page'] - 2); $i <= min($pg['pages'], $pg['page'] + 2); $i++) {
        $o .= $link($i, (string) $i, $i === $pg['page']);
    }
    if ($pg['page'] < $pg['pages']) {
        $o .= $link($pg['page'] + 1, '›');
    }
    return $o . '<span class="muted">' . $pg['total'] . ' kayıt</span></nav>';
}

/* ------------------------------ Sistem uyarıları ------------------------------ */

/** Canlı hesaplanan sistem uyarıları: [seviye, metin, bağlantı] */
function system_alerts(): array
{
    $a = [];
    $u = current_user();
    if ($u && (int) $u['must_change_password'] === 1) {
        $a[] = ['danger', 'Varsayılan şifreyi değiştirmeniz gerekiyor.', u(['p' => 'profile'])];
    }
    if (is_file(ROOT . '/install.php')) {
        $a[] = ['danger', 'install.php dosyası sunucuda duruyor. Güvenlik için silin.', ''];
    }
    if (env('APP_DEBUG', 'false') === 'true') {
        $a[] = ['warning', 'APP_DEBUG açık. Canlı sitede .env içinde APP_DEBUG=false olmalı.', ''];
    }
    if (trim((string) env('ADMIN_DIR', 'admin'), '/') === 'admin' && !env('ADMIN_ALLOWED_IPS')) {
        $a[] = ['info', 'Panel adresi tahmin edilebilir (/admin). Klasörü yeniden adlandırıp .env ADMIN_DIR değerini güncelleyin veya IP kısıtı ekleyin.', ''];
    }
    $mc = mail_cfg();
    if ($mc['host'] === '') {
        $a[] = ['warning', 'SMTP ayarlanmamış; mailler PHP mail() ile gidiyor ve spam’e düşebilir.', u(['p' => 'settings']) . '#mail'];
    }
    if (can('backup')) {
        $b = list_backups();
        if (!$b) {
            $a[] = ['warning', 'Henüz hiç yedek alınmamış.', u(['p' => 'backup'])];
        } elseif (time() - $b[0]['time'] > 7 * 86400) {
            $a[] = ['warning', 'Son yedek ' . floor((time() - $b[0]['time']) / 86400) . ' gün önce alındı.', u(['p' => 'backup'])];
        }
    }
    if (!is_writable(STORAGE) || !is_writable(UPLOADS)) {
        $a[] = ['danger', 'storage/ veya uploads/ klasörü yazılabilir değil.', ''];
    }
    $due = (int) val('SELECT COUNT(*) FROM leads WHERE reminder_done = 0 AND reminder_at IS NOT NULL AND reminder_at <= ?', [now()]);
    if ($due > 0) {
        $a[] = ['warning', $due . ' müşteri için hatırlatma zamanı geldi.', u(['p' => 'leads', 'reminder' => 1])];
    }
    return $a;
}

/** ids sırasına göre sort alanını 1..n yazar. */
function save_order(string $table, array $ids): void
{
    foreach (array_values($ids) as $i => $id) {
        q("UPDATE `$table` SET sort = ? WHERE id = ?", [$i + 1, (int) $id]);
    }
}



/** Instagram tarzı mavi "doğrulanmış" tiki (2 adımlı doğrulaması açık hesaplar). */
function verified_badge(int $size = 16): string
{
    static $path = null;
    if ($path === null) {
        $pts = [];
        for ($i = 0; $i < 20; $i++) {
            $r = $i % 2 === 0 ? 11.0 : 9.4;
            $a = M_PI * 2 * $i / 20 - M_PI / 2;
            $pts[] = round(12 + $r * cos($a), 2) . ',' . round(12 + $r * sin($a), 2);
        }
        $path = 'M' . implode('L', $pts) . 'Z';
    }
    return '<svg class="vbadge" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" role="img" aria-label="Doğrulanmış hesap"><title>Doğrulanmış hesap (2 adımlı doğrulama etkin)</title>'
        . '<path d="' . $path . '" fill="#3897f0" stroke="#3897f0" stroke-width="1.6" stroke-linejoin="round"/>'
        . '<path d="M7.4 12.4l3.1 3.1 6.1-6.5" fill="none" stroke="#fff" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

function is_verified(array $u): bool
{
    return !empty($u['totp_secret']);
}

/** Profil fotoğrafı (yoksa baş harf) + isteğe bağlı çevrimiçi göstergesi. */
function avatar_html(array $u, int $size = 48, bool $dot = true): string
{
    $hue = (crc32((string) ($u['email'] ?? '')) % 360);
    $inner = !empty($u['avatar'])
        ? '<img src="../' . e($u['avatar']) . '" alt="" loading="lazy">'
        : '<span>' . e(mb_strtoupper(mb_substr((string) $u['name'], 0, 1))) . '</span>';
    $on = user_online($u);
    return '<span class="av" style="--s:' . $size . 'px;--h:' . $hue . '">' . $inner
        . ($dot ? '<i class="pdot ' . ($on ? 'on' : 'off') . '" title="' . ($on ? 'Çevrimiçi' : 'Çevrimdışı') . '"></i>' : '') . '</span>';
}

function presence_text(array $u): string
{
    if (user_online($u)) {
        return 'Çevrimiçi';
    }
    return !empty($u['last_seen_at']) ? 'Son görülme: ' . time_ago($u['last_seen_at']) : 'Çevrimdışı';
}
