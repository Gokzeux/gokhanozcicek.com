<?php
/**
 * Kimlik doğrulama, oturum güvenliği, yetki kontrolü, brute-force koruması ve TOTP (2FA).
 */

const MAX_FAILS = 5;            // bu kadar başarısız denemeden sonra kilit
const MAX_FAILS_ACCOUNT = 15;   // hesap başına (tüm IP'ler toplamı) eşik
const LOCK_MINUTES = 15;        // kilit süresi / sayım penceresi

/** Güvenli ayarlarla oturumu başlatır. */
function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || str_starts_with((string) env('APP_URL', ''), 'https://');
    session_name('gz_admin');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    $dir = STORAGE . '/sessions';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    if (is_writable($dir)) {
        session_save_path($dir);
    }
    session_start();

    // Boşta kalma ve mutlak süre kontrolü + tarayıcı parmak izi (session hijacking azaltma)
    $idle = (int) env('SESSION_IDLE_MINUTES', '120') * 60;
    $abs = (int) env('SESSION_MAX_HOURS', '12') * 3600;
    if (!empty($_SESSION['uid'])) {
        $fp = hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? '') . app_key());
        if (($_SESSION['fp'] ?? '') !== $fp || time() - ($_SESSION['last'] ?? 0) > $idle || time() - ($_SESSION['born'] ?? 0) > $abs) {
            logout_user(false);
            session_start();
            if (!restore_remembered()) {
                flash('Oturumunuz sona erdi, lütfen tekrar giriş yapın.', 'warning');
            }
        } else {
            $_SESSION['last'] = time();
        }
    } else {
        restore_remembered();
    }
}

/* --------------------------- "Beni hatırla" (kalıcı giriş) --------------------------- */
const REMEMBER_DAYS = 30;
const REMEMBER_COOKIE = 'gz_rm';

/** Tablo eski kurulumlarda yoksa oluşturur. */
function remember_ready(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        db()->query('SELECT 1 FROM remember_tokens LIMIT 1');
    } catch (Throwable $e) {
        db()->exec('CREATE TABLE IF NOT EXISTS remember_tokens (id INT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT UNSIGNED NOT NULL, selector CHAR(24) NOT NULL, token_hash CHAR(64) NOT NULL, ua_hash CHAR(64) NOT NULL, expires_at DATETIME NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (id), UNIQUE KEY ux_rt_selector (selector), KEY ix_rt_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }
}

function remember_cookie_set(string $value, int $expires): void
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || str_starts_with((string) env('APP_URL', ''), 'https://');
    setcookie(REMEMBER_COOKIE, $value, ['expires' => $expires, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
}

/** Kullanıcı için yeni bir hatırlama jetonu üretir ve çereze yazar (veritabanında yalnızca hash saklanır). */
function remember_issue(int $uid): void
{
    remember_ready();
    q('DELETE FROM remember_tokens WHERE expires_at < ?', [now()]);
    $selector = bin2hex(random_bytes(12));
    $token = bin2hex(random_bytes(32));
    $exp = time() + REMEMBER_DAYS * 86400;
    q('INSERT INTO remember_tokens (user_id, selector, token_hash, ua_hash, expires_at, created_at) VALUES (?,?,?,?,?,?)', [
        $uid, $selector, hash('sha256', $token), hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? ''), date('Y-m-d H:i:s', $exp), now(),
    ]);
    remember_cookie_set($selector . ':' . $token, $exp);
}

/** Bu tarayıcıdaki jetonu siler (çıkış). $all=true ise kullanıcının tüm cihazlardaki jetonları silinir (şifre değişimi). */
function remember_forget(?int $uid = null, bool $all = false): void
{
    try {
        remember_ready();
        if ($all && $uid) {
            q('DELETE FROM remember_tokens WHERE user_id = ?', [$uid]);
        }
        $c = (string) ($_COOKIE[REMEMBER_COOKIE] ?? '');
        if ($c !== '' && str_contains($c, ':') && (!$all || $uid === (int) ($_SESSION['uid'] ?? 0))) {
            q('DELETE FROM remember_tokens WHERE selector = ?', [substr(explode(':', $c)[0], 0, 24)]);
        }
    } catch (Throwable $e) {
        error_log('remember_forget: ' . $e->getMessage());
    }
    if (isset($_COOKIE[REMEMBER_COOKIE]) && (!$all || $uid === (int) ($_SESSION['uid'] ?? 0))) {
        remember_cookie_set('', time() - 3600);
        unset($_COOKIE[REMEMBER_COOKIE]);
    }
}

/**
 * Oturum yokken geçerli bir "beni hatırla" çerezi varsa oturumu yeniden açar.
 * Jeton her kullanımda yenilenir; hash, süre, kullanıcı durumu ve tarayıcı doğrulanır.
 */
function restore_remembered(): bool
{
    $c = (string) ($_COOKIE[REMEMBER_COOKIE] ?? '');
    if ($c === '' || !str_contains($c, ':') || !empty($_SESSION['uid'])) {
        return false;
    }
    try {
        remember_ready();
        [$sel, $tok] = array_pad(explode(':', $c, 2), 2, '');
        $r = row('SELECT * FROM remember_tokens WHERE selector = ?', [substr($sel, 0, 24)]);
        $ok = $r && $r['expires_at'] > now() && hash_equals((string) $r['token_hash'], hash('sha256', $tok))
            && hash_equals((string) $r['ua_hash'], hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? ''));
        $u = $ok ? row('SELECT * FROM users WHERE id = ? AND active = 1', [$r['user_id']]) : null;
        if (!$u) {
            if ($r && !$ok) {
                q('DELETE FROM remember_tokens WHERE id = ?', [$r['id']]);   // çalınmış/uyumsuz jeton
            }
            remember_cookie_set('', time() - 3600);
            return false;
        }
        q('DELETE FROM remember_tokens WHERE id = ?', [$r['id']]);
        complete_login($u, 'giriş (beni hatırla)');
        remember_issue((int) $u['id']);
        return true;
    } catch (Throwable $e) {
        error_log('restore_remembered: ' . $e->getMessage());
        return false;
    }
}

function security_headers(): void
{
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
    header('Cache-Control: no-store');
}

/** İsteğe bağlı IP beyaz listesi: .env -> ADMIN_ALLOWED_IPS=1.2.3.4,5.6.7.8 */
function enforce_ip_allowlist(): void
{
    $list = array_filter(array_map('trim', explode(',', (string) env('ADMIN_ALLOWED_IPS', ''))));
    if ($list && !in_array(client_ip(), $list, true)) {
        http_response_code(403);
        exit('Erişim engellendi.');
    }
}

/** Eski kurulumlarda profil/çevrimiçi sütunları yoksa ekler (yükseltme güvenliği). */
function users_ready(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    foreach (['avatar' => 'VARCHAR(255) NULL', 'job_title' => 'VARCHAR(120) NULL', 'phone' => 'VARCHAR(40) NULL', 'bio' => 'VARCHAR(500) NULL', 'last_seen_at' => 'DATETIME NULL', 'logged_out_at' => 'DATETIME NULL'] as $col => $def) {
        try {
            db()->query("SELECT $col FROM users LIMIT 1");
        } catch (Throwable $e) {
            try {
                db()->exec("ALTER TABLE users ADD COLUMN $col $def");
            } catch (Throwable $e2) {
                error_log('users_ready: ' . $e2->getMessage());
            }
        }
    }
}

const ONLINE_WINDOW = 300;   // saniye: bu süre içinde etkinlik varsa "çevrimiçi"

/** Kullanıcı çevrimiçi mi? Son 5 dakikada istek yaptıysa ve çıkış yapmadıysa. */
function user_online(array $u): bool
{
    $seen = (string) ($u['last_seen_at'] ?? '');
    if ($seen === '' || strtotime($seen) < time() - ONLINE_WINDOW) {
        return false;
    }
    $out = (string) ($u['logged_out_at'] ?? '');
    return $out === '' || $out < $seen;
}

/** Etkinlik zamanını (en fazla dakikada bir) kaydeder. */
function touch_presence(array $u): void
{
    if (time() - (int) ($_SESSION['seen_ts'] ?? 0) < 60) {
        return;
    }
    $_SESSION['seen_ts'] = time();
    q('UPDATE users SET last_seen_at = ? WHERE id = ?', [now(), $u['id']]);
}

function current_user(): ?array
{
    static $u = false;
    if ($u === false) {
        users_ready();
        $u = empty($_SESSION['uid']) ? null : row('SELECT * FROM users WHERE id = ? AND active = 1', [$_SESSION['uid']]);
        if (!$u && !empty($_SESSION['uid'])) {
            logout_user(false);
        }
    }
    return $u;
}

function can(string $page): bool
{
    $u = current_user();
    if (!$u) {
        return false;
    }
    $perms = ROLE_PERMS[$u['role']] ?? [];
    return in_array('*', $perms, true) || in_array($page, $perms, true);
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        redirect('login.php');
    }
    return $u;
}

/**
 * Brute-force kilidi.
 *  - Aynı IP'den MAX_FAILS başarısız deneme  -> o IP kilitlenir (meşru yönetici başka IP'den girebilir)
 *  - Aynı hesaba (tüm IP'lerden) MAX_FAILS_ACCOUNT başarısız deneme -> dağıtık saldırı koruması
 */
function is_locked(string $ip, string $email): bool
{
    $since = date('Y-m-d H:i:s', time() - LOCK_MINUTES * 60);
    if ((int) val('SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND ip = ? AND created_at > ?', [$ip, $since]) >= MAX_FAILS) {
        return true;
    }
    return $email !== '' && (int) val('SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND email = ? AND created_at > ?', [$email, $since]) >= MAX_FAILS_ACCOUNT;
}

function record_attempt(string $email, bool $ok, string $note = ''): void
{
    q('INSERT INTO login_attempts (email, ip, success, user_agent, note, created_at) VALUES (?,?,?,?,?,?)', [
        mb_substr($email, 0, 190), client_ip(), $ok ? 1 : 0, mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250), $note, now(),
    ]);
}

/**
 * Giriş denemesi. Döner: [bool ok, string hata, bool 2fa gerekli]
 * 2FA etkinse ilk adım başarılı olunca oturuma 'pending_2fa' yazılır.
 */
function attempt_login(string $email, string $password): array
{
    $email = mb_strtolower(trim($email));
    $ip = client_ip();
    if (is_locked($ip, $email)) {
        record_attempt($email, false, 'kilitli');
        return [false, 'Çok fazla başarısız deneme. ' . LOCK_MINUTES . ' dakika sonra tekrar deneyin.', false];
    }
    $u = row('SELECT * FROM users WHERE email = ? AND active = 1', [$email]);
    // Kullanıcı yoksa da hash doğrulaması yapılır (zamanlama farkıyla kullanıcı tespitini önler)
    $hash = $u['password_hash'] ?? '$2y$12$abcdefghijklmnopqrstuuT2xK1QJ6m7c1Qm9m0kqk9mVwq2h6dX2';
    $ok = password_verify($password, $hash) && $u;
    if (!$ok) {
        record_attempt($email, false, 'hatalı bilgi');
        usleep(random_int(200000, 500000));
        return [false, 'E-posta veya şifre hatalı.', false];
    }
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
    }
    session_regenerate_id(true);
    if (!empty($u['totp_secret'])) {
        $_SESSION['pending_2fa'] = (int) $u['id'];
        $_SESSION['pending_2fa_at'] = time();
        return [true, '', true];
    }
    complete_login($u);
    return [true, '', false];
}

function complete_login(array $u, string $note = 'giriş'): void
{
    $wantRemember = !empty($_SESSION['want_rm']);
    session_regenerate_id(true);
    unset($_SESSION['pending_2fa'], $_SESSION['pending_2fa_at'], $_SESSION['want_rm']);
    $_SESSION['uid'] = (int) $u['id'];
    $_SESSION['born'] = time();
    $_SESSION['last'] = time();
    $_SESSION['fp'] = hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? '') . app_key());
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    q('UPDATE users SET last_login_at = ?, last_login_ip = ?, last_seen_at = ? WHERE id = ?', [now(), client_ip(), now(), $u['id']]);
    $_SESSION['seen_ts'] = time();
    record_attempt($u['email'], true, $note);
    if ($wantRemember) {
        remember_issue((int) $u['id']);
    }
    // başarılı giriş sonrası bu IP'nin başarısız sayaçlarını sıfırla
    q('DELETE FROM login_attempts WHERE success = 0 AND ip = ?', [client_ip()]);
}

function logout_user(bool $log = true): void
{
    if ($log && !empty($_SESSION['uid'])) {
        log_activity('logout');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/** Şifre politikası: en az 10 karakter, büyük + küçük harf + rakam. Hata metni ya da null. */
function password_policy_error(string $pw): ?string
{
    if (mb_strlen($pw) < 10) {
        return 'Şifre en az 10 karakter olmalı.';
    }
    if (!preg_match('/[a-zçğıöşü]/u', $pw) || !preg_match('/[A-ZÇĞİÖŞÜ]/u', $pw) || !preg_match('/\d/', $pw)) {
        return 'Şifre büyük harf, küçük harf ve rakam içermeli.';
    }
    return null;
}

/* ------------------------------ TOTP (RFC 6238) ------------------------------ */

function base32_encode(string $bin): string
{
    $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($bin) as $c) {
        $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 5) as $chunk) {
        $out .= $a[bindec(str_pad($chunk, 5, '0'))];
    }
    return $out;
}

function base32_decode(string $s): string
{
    $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split(strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $s))) as $c) {
        $bits .= str_pad(decbin(strpos($a, $c)), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 8) as $byte) {
        if (strlen($byte) === 8) {
            $out .= chr(bindec($byte));
        }
    }
    return $out;
}

function totp_code(string $secretB32, ?int $time = null): string
{
    $counter = intdiv($time ?? time(), 30);
    $h = hash_hmac('sha1', pack('J', $counter), base32_decode($secretB32), true);
    $o = ord($h[19]) & 0xF;
    $n = ((ord($h[$o]) & 0x7F) << 24) | (ord($h[$o + 1]) << 16) | (ord($h[$o + 2]) << 8) | ord($h[$o + 3]);
    return str_pad((string) ($n % 1000000), 6, '0', STR_PAD_LEFT);
}

function totp_verify(string $secretB32, string $code): bool
{
    $code = preg_replace('/\D/', '', $code);
    foreach ([-1, 0, 1] as $w) {
        if (hash_equals(totp_code($secretB32, time() + $w * 30), $code)) {
            return true;
        }
    }
    return false;
}

function totp_new_secret(): string
{
    return base32_encode(random_bytes(20));
}
