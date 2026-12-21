<?php
/**
 * Genel site (ziyaretçi tarafı) iş mantığı: içerik yükleme, ziyaret kaydı, teklif formu işleme.
 */

function admin_url(string $path = ''): string
{
    return app_url(trim((string) env('ADMIN_DIR', 'admin'), '/') . '/' . ltrim($path, '/'));
}

function content_defaults(): array
{
    static $d = null;
    return $d ??= json_decode((string) file_get_contents(ROOT . '/app/content_defaults.json'), true);
}

/** Dil için tüm metinler: varsayılanlar + veritabanındaki düzenlemeler. */
function site_texts(string $lang): array
{
    $t = content_defaults()['T'][$lang] ?? [];
    foreach (rows('SELECT ckey, cvalue FROM site_content WHERE lang = ?', [$lang]) as $r) {
        $t[$r['ckey']] = $r['cvalue'];
    }
    return $t;
}

function site_items(string $kind): array
{
    $out = [];
    foreach (rows('SELECT * FROM content_items WHERE kind = ? AND active = 1 ORDER BY sort, id', [$kind]) as $r) {
        $out[] = ['t' => [$r['title_tr'], $r['title_en'] ?: $r['title_tr']], 'd' => [(string) $r['body_tr'], (string) ($r['body_en'] ?: $r['body_tr'])]];
    }
    return $out;
}

function site_projects(): array
{
    $out = [];
    foreach (rows('SELECT * FROM projects WHERE active = 1 ORDER BY sort, id') as $p) {
        $out[] = [
            'id' => (int) $p['id'],
            't' => [$p['title_tr'], $p['title_en'] ?: $p['title_tr']],
            'd' => [(string) $p['desc_tr'], (string) ($p['desc_en'] ?: $p['desc_tr'])],
            'tags' => array_values(array_filter(array_map('trim', explode(',', (string) $p['tags'])))),
            'img' => $p['image'] ?: '',
            'href' => 'go.php?p=' . (int) $p['id'],
            'gh' => $p['github_url'] !== '' ? 'go.php?p=' . (int) $p['id'] . '&t=gh' : '',
        ];
    }
    return $out;
}

function seo_for(string $page): array
{
    return row('SELECT * FROM seo_pages WHERE page_key = ?', [$page]) ?? [];
}

/** Ziyaretçiyi (KVKK uyumlu, ham IP saklamadan) kaydeder. kind: page | project */
function record_visit(string $kind = 'page', ?int $projectId = null, string $lang = 'tr'): void
{
    try {
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $info = parse_ua($ua);
        if ($info['bot'] || ($_SERVER['HTTP_DNT'] ?? '') === '1' && setting('respect_dnt', '1') === '1') {
            return;
        }
        $day = date('Y-m-d');
        $hash = sha1(client_ip() . '|' . $ua . '|' . $day . '|' . env('APP_KEY', ''));
        if ($kind === 'page' && val("SELECT COUNT(*) FROM visits WHERE kind = 'page' AND visitor_hash = ? AND day = ?", [$hash, $day])) {
            // aynı ziyaretçinin gün içindeki tekrar yüklemelerini sayma
            return;
        }
        q('INSERT INTO visits (kind, project_id, visitor_hash, day, device, browser, os, source, lang, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)', [
            $kind, $projectId, $hash, $day, $info['device'], $info['browser'], $info['os'], $_COOKIE['gz_src'] ?? 'direct', $lang, now(),
        ]);
    } catch (Throwable $e) {
        error_log('record_visit: ' . $e->getMessage());
    }
}

/** İlk ziyaretin kaynağını 30 günlük çerezde saklar (teklif formuna kaynak olarak aktarılır). */
function remember_source(): void
{
    if (!empty($_COOKIE['gz_src'])) {
        return;
    }
    $utm = (string) ($_GET['utm_source'] ?? $_GET['src'] ?? '');
    $src = detect_source((string) ($_SERVER['HTTP_REFERER'] ?? ''), $utm);
    $ref = (string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_HOST);
    $own = (string) parse_url((string) env('APP_URL', ''), PHP_URL_HOST);
    if ($ref !== '' && $ref === $own) {
        $src = 'direct';
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    setcookie('gz_src', $src, ['expires' => time() + 30 * 86400, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    $_COOKIE['gz_src'] = $src;
    if ($ref !== '' && $ref !== $own) {
        setcookie('gz_ref', mb_substr($ref, 0, 120), ['expires' => time() + 30 * 86400, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
        $_COOKIE['gz_ref'] = $ref;
    }
}

/** Mail şablonlarında kullanılan değişkenler. */
function lead_vars(array $l): array
{
    return [
        'name' => $l['name'], 'email' => $l['email'], 'phone' => $l['phone'] ?: '-', 'company' => $l['company'] ?: '-',
        'project_type' => PROJECT_TYPES[$l['project_type']] ?? ($l['project_type'] ?: '-'),
        'budget' => BUDGETS[$l['budget']] ?? '-', 'message' => (string) $l['message'],
        'lead_url' => admin_url('?p=lead&id=' . (int) $l['id']),
    ];
}

/** Müşteriye WhatsApp ile dönüş yapmak için wa.me bağlantısı üretir. */
function lead_whatsapp_link(array $l, ?string $customText = null): string
{
    $num = wa_number((string) $l['phone']);
    if ($num === '') {
        return '';
    }
    $tpl = $l['lang'] === 'en'
        ? (string) setting('wa_template_en', DEFAULT_WA_TEMPLATE_EN)
        : (string) setting('wa_template_tr', DEFAULT_WA_TEMPLATE_TR);
    $text = $customText ?? render_template($tpl, ['name' => $l['name'], 'project_type' => PROJECT_TYPES[$l['project_type']] ?? '']);
    return 'https://wa.me/' . $num . '?text=' . rawurlencode($text);
}

/**
 * Formdan gelen teklifi doğrular ve kaydeder.
 * Döner: [bool ok, string hata, ?array lead]  (mailler çağıran tarafından, yanıttan sonra gönderilir)
 */
function create_lead(array $in): array
{
    $name = trim((string) ($in['name'] ?? ''));
    $email = trim((string) ($in['email'] ?? ''));
    $msg = trim((string) ($in['message'] ?? ''));
    $phone = trim((string) ($in['phone'] ?? ''));
    $company = trim((string) ($in['company'] ?? ''));
    $type = (string) ($in['type'] ?? '');
    $budget = (string) ($in['budget'] ?? '');
    $lang = ($in['lang'] ?? 'tr') === 'en' ? 'en' : 'tr';

    if (mb_strlen($name) < 2 || mb_strlen($name) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190
        || mb_strlen($msg) < 3 || mb_strlen($msg) > 5000 || mb_strlen($phone) > 40 || mb_strlen($company) > 150
        || ($phone !== '' && !preg_match('/^[0-9+()\-\s.]{5,40}$/', $phone))) {
        return [false, 'invalid', null];
    }
    if (!isset(PROJECT_TYPES[$type])) {
        $type = 'other';
    }
    if (!isset(BUDGETS[$budget])) {
        $budget = '';
    }
    // Aynı kişiden 10 dk içinde aynı mesaj tekrar gelirse yeni kayıt açma
    $dup = val('SELECT id FROM leads WHERE email = ? AND message = ? AND created_at > ?', [$email, $msg, date('Y-m-d H:i:s', time() - 600)]);
    if ($dup) {
        return [true, '', null];
    }
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    $ts = now();
    q('INSERT INTO leads (name,email,phone,company,project_type,budget,message,lang,ip,user_agent,device,source,referrer,status,is_read,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
        $name, $email, $phone, $company, $type, $budget, $msg, $lang, client_ip(), mb_substr($ua, 0, 250), parse_ua($ua)['device'],
        in_array($_COOKIE['gz_src'] ?? '', array_keys(LEAD_SOURCES), true) ? $_COOKIE['gz_src'] : 'direct',
        mb_substr((string) ($_COOKIE['gz_ref'] ?? ''), 0, 250), 'new', 0, $ts, $ts,
    ]);
    $id = last_id();
    notify('lead', 'Yeni teklif: ' . $name, '?p=lead&id=' . $id);
    log_activity('lead_new', $name . ' · ' . (PROJECT_TYPES[$type] ?? $type), $id);
    return [true, '', row('SELECT * FROM leads WHERE id = ?', [$id])];
}

/** Yeni teklif için otomatik mailleri (müşteri + yönetici) gönderir. Ayarlardan kapatılabilir. */
function send_lead_mails(array $lead): void
{
    $vars = lead_vars($lead);
    $adminTo = (string) (setting('notify_email') ?: setting('email'));
    if (setting('auto_reply_enabled', '1') === '1') {
        [$s, $b] = mail_from_template('lead_customer', $lead['lang'], $vars);
        if ($s !== '') {
            send_mail($lead['email'], $s, $b, [], $adminTo ?: null, (int) $lead['id']);
        }
    }
    if ($adminTo !== '' && setting('admin_notify_enabled', '1') === '1') {
        [$s, $b] = mail_from_template('lead_admin', 'tr', $vars);
        send_mail($adminTo, $s, $b, [], $lead['email'], (int) $lead['id']);
    }
}

/** Müşteri kaydını ve ona bağlı notları, dosyaları siler (teklifler korunur, bağı kopar). */
function delete_lead(int $id): void
{
    $l = row('SELECT name FROM leads WHERE id = ?', [$id]);
    if (!$l) {
        return;
    }
    foreach (rows('SELECT stored_name FROM lead_files WHERE lead_id = ?', [$id]) as $f) {
        @unlink(STORAGE . '/leadfiles/' . basename($f['stored_name']));
    }
    q('DELETE FROM lead_files WHERE lead_id = ?', [$id]);
    q('DELETE FROM lead_notes WHERE lead_id = ?', [$id]);
    q('UPDATE quotes SET lead_id = NULL WHERE lead_id = ?', [$id]);
    q('UPDATE mail_log SET lead_id = NULL WHERE lead_id = ?', [$id]);
    q('DELETE FROM activity_log WHERE lead_id = ?', [$id]);
    q('DELETE FROM notifications WHERE link = ?', ['?p=lead&id=' . $id]);
    q('DELETE FROM leads WHERE id = ?', [$id]);
    log_activity('lead_del', $l['name']);
}
