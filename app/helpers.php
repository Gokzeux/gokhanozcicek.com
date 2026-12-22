<?php
/**
 * Genel yardımcı fonksiyonlar: çıktı kaçışlama, CSRF, flash mesaj, ayarlar, IP, cihaz tespiti,
 * bildirim, aktivite kaydı, şifreleme, sayfalama vb.
 */

/** XSS koruması: tüm çıktılar bu fonksiyondan geçer. */
function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function app_url(string $path = ''): string
{
    $base = rtrim((string) env('APP_URL', ''), '/');

    // Sunucuda APP_URL boşsa veya localhost/127.0.0.1 kaldıysa mevcut isteğin host'unu al
    if ($base === '' || stripos($base, 'localhost') !== false || stripos($base, '127.0.0.1') !== false) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443')
            || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($host !== '') {
            $base = ($isHttps ? 'https://' : 'http://') . $host;
        }
    }

    $cleanPath = ltrim($path, '/');
    return $base === '' ? '/' . $cleanPath : $base . '/' . $cleanPath;
}

/* ----------------------------- Oturum / CSRF ----------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** POST isteklerinde token'ı doğrular. Geçersizse 419 ile durur. */
function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($t) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
        http_response_code(419);
        exit('Oturum süresi doldu veya geçersiz istek (CSRF). Sayfayı yenileyip tekrar deneyin.');
    }
}

function flash(?string $msg = null, string $type = 'success'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'][] = [$type, $msg];
        return null;
    }
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function post(string $k, string $default = ''): string
{
    $v = $_POST[$k] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function get(string $k, string $default = ''): string
{
    $v = $_GET[$k] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

/* -------------------------------- Ayarlar -------------------------------- */

/** settings tablosundan değer okur (istek başına bir kez yüklenir). */
function setting(string $key, $default = '')
{
    static $all = null;
    if ($all === null) {
        try {
            $all = [];
            foreach (rows('SELECT skey, svalue FROM settings') as $r) {
                $all[$r['skey']] = $r['svalue'];
            }
        } catch (Throwable $e) {
            $all = [];
        }
    }
    return array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '' ? $all[$key] : $default;
}

/** Ayar kaydeder ve önbelleği sıfırlamak için true döner (sayfa yeniden yüklenmeli). */
function set_setting(string $key, string $value): void
{
    upsert('settings', ['skey' => $key], ['svalue' => $value]);
}

/**
 * Taşınabilir "varsa güncelle yoksa ekle". MySQL'e özel ON DUPLICATE KEY kullanmaz.
 * $keys: eşleşme kolonları, $data: yazılacak diğer kolonlar.
 */
function upsert(string $table, array $keys, array $data): void
{
    $where = implode(' AND ', array_map(fn($k) => "`$k` = ?", array_keys($keys)));
    $set = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($data)));
    $st = q("UPDATE `$table` SET $set WHERE $where", [...array_values($data), ...array_values($keys)]);
    if ($st->rowCount() === 0 && !val("SELECT COUNT(*) FROM `$table` WHERE $where", array_values($keys))) {
        $all = $keys + $data;
        $cols = implode(',', array_map(fn($k) => "`$k`", array_keys($all)));
        $ph = implode(',', array_fill(0, count($all), '?'));
        q("INSERT INTO `$table` ($cols) VALUES ($ph)", array_values($all));
    }
}

/* ------------------------- Şifreleme (SMTP şifresi vb.) ------------------------- */

function app_key(): string
{
    $k = (string) env('APP_KEY', '');
    if (strlen($k) < 16) {
        throw new RuntimeException('APP_KEY .env dosyasında tanımlı olmalı (en az 16 karakter).');
    }
    return hash('sha256', $k, true);
}

function encrypt_value(string $plain): string
{
    if ($plain === '') {
        return '';
    }
    $iv = random_bytes(12);
    $tag = '';
    $c = openssl_encrypt($plain, 'aes-256-gcm', app_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return 'enc:' . base64_encode($iv . $tag . $c);
}

function decrypt_value(string $stored): string
{
    if (!str_starts_with($stored, 'enc:')) {
        return $stored;
    }
    $raw = base64_decode(substr($stored, 4), true);
    if ($raw === false || strlen($raw) < 29) {
        return '';
    }
    $p = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', app_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $p === false ? '' : $p;
}

/* ------------------------------ İstemci bilgisi ------------------------------ */

function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    // Sadece güvenilir bir proxy/CDN arkasındaysanız .env'de TRUSTED_PROXY=true yapın.
    if (env('TRUSTED_PROXY', 'false') === 'true') {
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR'] as $h) {
            if (!empty($_SERVER[$h])) {
                $cand = trim(explode(',', $_SERVER[$h])[0]);
                if (filter_var($cand, FILTER_VALIDATE_IP)) {
                    return $cand;
                }
            }
        }
    }
    return $ip;
}

/** User-Agent'tan basit cihaz / tarayıcı / işletim sistemi tespiti. */
function parse_ua(string $ua): array
{
    $device = preg_match('/tablet|ipad/i', $ua) ? 'Tablet' : (preg_match('/mobi|android|iphone/i', $ua) ? 'Mobil' : 'Masaüstü');
    $browser = 'Diğer';
    foreach (['Edg' => 'Edge', 'OPR' => 'Opera', 'Chrome' => 'Chrome', 'Firefox' => 'Firefox', 'Safari' => 'Safari'] as $k => $v) {
        if (stripos($ua, $k) !== false) {
            $browser = $v;
            break;
        }
    }
    $os = 'Diğer';
    foreach (['Windows' => 'Windows', 'Android' => 'Android', 'iPhone' => 'iOS', 'iPad' => 'iOS', 'Mac OS' => 'macOS', 'Linux' => 'Linux'] as $k => $v) {
        if (stripos($ua, $k) !== false) {
            $os = $v;
            break;
        }
    }
    return ['device' => $device, 'browser' => $browser, 'os' => $os, 'bot' => (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|headless|monitor/i', $ua)];
}

/** Referrer ve utm bilgisinden lead kaynağı üretir. */
function detect_source(string $ref = '', string $utm = ''): string
{
    $s = strtolower($utm . ' ' . $ref);
    return match (true) {
        str_contains($s, 'google') => 'google',
        str_contains($s, 'whatsapp') || str_contains($s, 'wa.me') => 'whatsapp',
        str_contains($s, 'instagram') => 'instagram',
        str_contains($s, 'linkedin') => 'linkedin',
        str_contains($s, 'facebook') || str_contains($s, 'fb.') => 'facebook',
        str_contains($s, 'github') => 'github',
        trim($ref) === '' && trim($utm) === '' => 'direct',
        default => 'other',
    };
}

/* ------------------------------ Metin yardımcıları ------------------------------ */

function slugify(string $s): string
{
    $map = ['ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'İ' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'Ç' => 'c', 'Ğ' => 'g', 'Ö' => 'o', 'Ş' => 's', 'Ü' => 'u'];
    $s = strtolower(strtr($s, $map));
    $s = trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
    return $s === '' ? 'item' : $s;
}

function money(float $n, string $cur = 'TRY'): string
{
    $sym = ['TRY' => '₺', 'USD' => '$', 'EUR' => '€'][$cur] ?? $cur;
    return number_format($n, 2, ',', '.') . ' ' . $sym;
}

function fdate(?string $d, bool $time = true): string
{
    if (!$d) {
        return '-';
    }
    $t = strtotime($d);
    return $t ? date($time ? 'd.m.Y H:i' : 'd.m.Y', $t) : '-';
}

function time_ago(?string $d): string
{
    $t = $d ? strtotime($d) : 0;
    if (!$t) {
        return '-';
    }
    $diff = time() - $t;
    return match (true) {
        $diff < 60 => 'az önce',
        $diff < 3600 => floor($diff / 60) . ' dk önce',
        $diff < 86400 => floor($diff / 3600) . ' sa önce',
        $diff < 86400 * 7 => floor($diff / 86400) . ' gün önce',
        default => fdate($d, false),
    };
}

function mb_truncate(string $s, int $n = 80): string
{
    return mb_strlen($s) > $n ? mb_substr($s, 0, $n - 1) . '…' : $s;
}

/** Tek telefon numarasını wa.me formatına (sadece rakam, ülke kodlu) çevirir. */
function wa_number(string $phone, string $defaultCountry = '90'): string
{
    $d = preg_replace('/\D+/', '', $phone);
    if ($d === '') {
        return '';
    }
    if (str_starts_with($d, '00')) {
        $d = substr($d, 2);
    } elseif (str_starts_with($d, '0')) {
        $d = $defaultCountry . substr($d, 1);
    } elseif (strlen($d) === 10) {
        $d = $defaultCountry . $d;
    }
    return $d;
}

/** Sayfalama hesaplar: ['page','per','offset','pages','total'] */
function paginate(int $total, int $per = 20): array
{
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $pages = max(1, (int) ceil($total / $per));
    $page = min($page, $pages);
    return ['page' => $page, 'per' => $per, 'offset' => ($page - 1) * $per, 'pages' => $pages, 'total' => $total];
}

/* ------------------------- Aktivite, bildirim, JSON ------------------------- */

/** Panel içi işlem kaydı (denetim günlüğü). */
function log_activity(string $action, string $detail = '', ?int $leadId = null): void
{
    try {
        q('INSERT INTO activity_log (user_id, lead_id, action, detail, ip, created_at) VALUES (?,?,?,?,?,?)', [
            $_SESSION['uid'] ?? null, $leadId, $action, mb_substr($detail, 0, 500), client_ip(), now(),
        ]);
    } catch (Throwable $e) {
        error_log('activity_log: ' . $e->getMessage());
    }
}

/** Admin paneli bildirimi oluşturur. type: lead | message | system | reminder */
function notify(string $type, string $title, string $link = ''): void
{
    try {
        q('INSERT INTO notifications (type, title, link, is_read, created_at) VALUES (?,?,?,0,?)', [$type, mb_substr($title, 0, 190), $link, now()]);
    } catch (Throwable $e) {
        error_log('notify: ' . $e->getMessage());
    }
}

function json_out(array $d, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Basit dosya tabanlı hız sınırı (genel form için). true = izin ver. */
function rate_limit(string $bucket, int $max, int $windowSec): bool
{
    $dir = STORAGE . '/ratelimit';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $f = $dir . '/' . hash('sha256', $bucket) . '.json';
    $hits = [];
    if (is_file($f)) {
        $hits = json_decode((string) file_get_contents($f), true) ?: [];
    }
    $cut = time() - $windowSec;
    $hits = array_values(array_filter($hits, fn($t) => $t > $cut));
    if (count($hits) >= $max) {
        return false;
    }
    $hits[] = time();
    file_put_contents($f, json_encode($hits), LOCK_EX);
    return true;
}

/** Kutu içi SVG çizgi/sütun grafikleri üretir (harici JS gerektirmez). */
function svg_bars(array $labels, array $values, string $color = 'var(--brand)', int $h = 160): string
{
    $n = max(1, count($values));
    $max = max(1, ...($values ?: [1]));
    $w = 600;
    $bw = $w / $n;
    $out = '<svg viewBox="0 0 ' . $w . ' ' . ($h + 26) . '" class="chart" role="img" preserveAspectRatio="none">';
    foreach ($values as $i => $v) {
        $bh = ($v / $max) * ($h - 18);
        $x = $i * $bw + $bw * 0.18;
        $out .= '<rect x="' . round($x, 1) . '" y="' . round($h - $bh, 1) . '" width="' . round($bw * 0.64, 1) . '" height="' . round($bh, 1) . '" rx="3" fill="' . $color . '"><title>' . e($labels[$i] ?? '') . ': ' . $v . '</title></rect>';
        if ($v > 0) {
            $out .= '<text x="' . round($x + $bw * 0.32, 1) . '" y="' . round($h - $bh - 4, 1) . '" text-anchor="middle" class="cv">' . $v . '</text>';
        }
        if ($n <= 16 || $i % ceil($n / 12) === 0) {
            $out .= '<text x="' . round($x + $bw * 0.32, 1) . '" y="' . ($h + 16) . '" text-anchor="middle" class="cl">' . e($labels[$i] ?? '') . '</text>';
        }
    }
    return $out . '</svg>';
}

function svg_line(array $labels, array $values, int $h = 160): string
{
    $n = count($values);
    if ($n < 2) {
        return '<p class="muted">Yeterli veri yok.</p>';
    }
    $max = max(1, ...$values);
    $w = 600;
    $step = $w / ($n - 1);
    $pts = [];
    foreach ($values as $i => $v) {
        $pts[] = round($i * $step, 1) . ',' . round($h - ($v / $max) * ($h - 18) - 2, 1);
    }
    $out = '<svg viewBox="0 0 ' . $w . ' ' . ($h + 26) . '" class="chart" role="img" preserveAspectRatio="none">';
    $out .= '<polygon points="0,' . $h . ' ' . implode(' ', $pts) . ' ' . $w . ',' . $h . '" fill="var(--brand)" opacity=".12"/>';
    $out .= '<polyline points="' . implode(' ', $pts) . '" fill="none" stroke="var(--brand)" stroke-width="2.5" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>';
    foreach ($values as $i => $v) {
        [$x, $y] = explode(',', $pts[$i]);
        $out .= '<circle cx="' . $x . '" cy="' . $y . '" r="3.5" fill="var(--brand)"><title>' . e($labels[$i] ?? '') . ': ' . $v . '</title></circle>';
        if ($i % max(1, (int) ceil($n / 8)) === 0) {
            $out .= '<text x="' . min($w - 14, max(14, $x)) . '" y="' . ($h + 16) . '" text-anchor="middle" class="cl">' . e($labels[$i] ?? '') . '</text>';
        }
    }
    return $out . '</svg>';
}
