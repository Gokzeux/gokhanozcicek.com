<?php
/**
 * Bağımlılıksız SMTP istemcisi (SSL / STARTTLS / şifresiz) + mail() yedeği.
 * Ayarlar önce panelden (settings tablosu), yoksa .env dosyasından okunur.
 * Her gönderim mail_log tablosuna yazılır.
 */

function mail_cfg(): array
{
    return [
        'host'   => (string) (setting('smtp_host') ?: env('SMTP_HOST', '')),
        'port'   => (int) (setting('smtp_port') ?: env('SMTP_PORT', '587')),
        'secure' => (string) (setting('smtp_secure') ?: env('SMTP_SECURE', 'tls')), // ssl | tls | none
        'user'   => (string) (setting('smtp_user') ?: env('SMTP_USER', '')),
        'pass'   => decrypt_value((string) (setting('smtp_pass') ?: env('SMTP_PASS', ''))),
        'from'   => (string) (setting('mail_from') ?: env('MAIL_FROM', '')),
        'name'   => (string) (setting('mail_from_name') ?: setting('site_name', 'Web')),
    ];
}

/** Başlık enjeksiyonunu (CR/LF) engeller. */
function mail_clean(string $s): string
{
    return trim(str_replace(["\r", "\n", "\0"], ' ', $s));
}

function mail_encode_header(string $s): string
{
    $s = mail_clean($s);
    return preg_match('/[^\x20-\x7e]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
}

/**
 * E-posta gönderir.
 * @param array $attachments [['path'=>..., 'name'=>...], ...]
 * @return array [bool başarılı, string hata]
 */
function send_mail(string $to, string $subject, string $text, array $attachments = [], ?string $replyTo = null, ?int $leadId = null): array
{
    $c = mail_cfg();
    $to = mail_clean($to);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return [false, 'Geçersiz alıcı adresi'];
    }
    $from = $c['from'] ?: ($c['user'] ?: 'no-reply@localhost');
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
        $from = 'no-reply@localhost';
    }

    $b1 = 'b1_' . bin2hex(random_bytes(8));
    $b2 = 'b2_' . bin2hex(random_bytes(8));
    $domain = substr(strrchr($from, '@') ?: '@localhost', 1);

    $h = [
        'Date: ' . date('r'),
        'From: ' . mail_encode_header($c['name']) . ' <' . $from . '>',
        'To: <' . $to . '>',
        'Subject: ' . mail_encode_header($subject),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
        'MIME-Version: 1.0',
    ];
    if ($replyTo && filter_var(mail_clean($replyTo), FILTER_VALIDATE_EMAIL)) {
        $h[] = 'Reply-To: <' . mail_clean($replyTo) . '>';
    }

    $html = '<!doctype html><html><body style="margin:0;background:#f3f4f6;padding:24px;font-family:Arial,sans-serif">'
        . '<div style="max-width:600px;margin:auto;background:#fff;border-radius:10px;padding:28px;color:#1f2937;font-size:15px;line-height:1.6">'
        . nl2br(e($text)) . '</div></body></html>';

    $alt = "--$b2\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($text))
        . "--$b2\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($html))
        . "--$b2--\r\n";

    if ($attachments) {
        $h[] = "Content-Type: multipart/mixed; boundary=\"$b1\"";
        $body = "--$b1\r\nContent-Type: multipart/alternative; boundary=\"$b2\"\r\n\r\n$alt";
        foreach ($attachments as $a) {
            if (!is_file($a['path'])) {
                continue;
            }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($a['path']) ?: 'application/octet-stream';
            $fn = mail_encode_header($a['name'] ?? basename($a['path']));
            $body .= "--$b1\r\nContent-Type: $mime; name=\"$fn\"\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"$fn\"\r\n\r\n"
                . chunk_split(base64_encode((string) file_get_contents($a['path'])));
        }
        $body .= "--$b1--\r\n";
    } else {
        $h[] = "Content-Type: multipart/alternative; boundary=\"$b2\"";
        $body = $alt;
    }

    $raw = implode("\r\n", $h) . "\r\n\r\n" . $body;

    try {
        if ($c['host'] !== '') {
            smtp_deliver($c, $from, $to, $raw);
        } else {
            // SMTP tanımlı değilse PHP mail() ile dene (paylaşımlı hostinglerde çoğunlukla çalışır).
            $pos = strpos($raw, "\r\n\r\n");
            $hdr = preg_replace('/^(To|Subject): .*\r\n/m', '', substr($raw, 0, $pos) . "\r\n");
            if (!mail($to, mail_encode_header($subject), substr($raw, $pos + 4), trim($hdr))) {
                throw new RuntimeException('mail() başarısız oldu; SMTP ayarlarını girin.');
            }
        }
        $res = [true, ''];
    } catch (Throwable $ex) {
        $res = [false, $ex->getMessage()];
    }

    try {
        q('INSERT INTO mail_log (lead_id, to_email, subject, status, error, created_at) VALUES (?,?,?,?,?,?)', [
            $leadId, $to, mb_substr($subject, 0, 250), $res[0] ? 'sent' : 'failed', mb_substr($res[1], 0, 500), now(),
        ]);
    } catch (Throwable $e) {
        // log tablosu yoksa sessizce geç
    }
    return $res;
}

/** Ham SMTP konuşması. Hata durumunda RuntimeException fırlatır. */
function smtp_deliver(array $c, string $from, string $to, string $raw): void
{
    $secure = $c['secure'];
    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $c['host'] . ':' . $c['port'];
    $ctx = stream_context_create(['ssl' => ['verify_peer' => env('SMTP_VERIFY_TLS', 'true') !== 'false', 'verify_peer_name' => env('SMTP_VERIFY_TLS', 'true') !== 'false']]);
    $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        throw new RuntimeException("SMTP bağlantı hatası: $errstr ($errno)");
    }
    stream_set_timeout($fp, 20);

    $read = function () use ($fp): array {
        $code = 0;
        $msg = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $msg .= $line;
            $code = (int) substr($line, 0, 3);
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return [$code, $msg];
    };
    $cmd = function (string $c, array $ok) use ($fp, $read): string {
        fwrite($fp, $c . "\r\n");
        [$code, $msg] = $read();
        if (!in_array($code, $ok, true)) {
            throw new RuntimeException('SMTP hata: ' . trim($msg));
        }
        return $msg;
    };

    [$code, $msg] = $read();
    if ($code !== 220) {
        throw new RuntimeException('SMTP karşılama hatası: ' . trim($msg));
    }
    $ehloHost = preg_replace('/[^a-z0-9.-]/i', '', (string) ($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';
    $caps = $cmd("EHLO $ehloHost", [250]);
    if ($secure === 'tls') {
        $cmd('STARTTLS', [220]);
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            throw new RuntimeException('STARTTLS başlatılamadı');
        }
        $caps = $cmd("EHLO $ehloHost", [250]);
    }
    if ($c['user'] !== '') {
        if (stripos($caps, 'AUTH') !== false && stripos($caps, 'PLAIN') !== false && stripos($caps, 'LOGIN') === false) {
            $cmd('AUTH PLAIN ' . base64_encode("\0" . $c['user'] . "\0" . $c['pass']), [235]);
        } else {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode($c['user']), [334]);
            $cmd(base64_encode($c['pass']), [235]);
        }
    }
    $cmd('MAIL FROM:<' . $from . '>', [250]);
    $cmd('RCPT TO:<' . $to . '>', [250, 251]);
    $cmd('DATA', [354]);
    $data = preg_replace('/(?<!\r)\n/', "\r\n", $raw);          // satır sonlarını normalize et
    $data = preg_replace('/^\./m', '..', $data);                // dot-stuffing
    fwrite($fp, $data . "\r\n.\r\n");
    [$code, $msg] = $read();
    if ($code !== 250) {
        throw new RuntimeException('SMTP gönderim hatası: ' . trim($msg));
    }
    @fwrite($fp, "QUIT\r\n");
    fclose($fp);
}

/** Şablonu veritabanından yükleyip doldurur. Döner: [subject, body] */
function mail_from_template(string $key, string $lang, array $vars): array
{
    $t = row('SELECT * FROM mail_templates WHERE tkey = ?', [$key]);
    if (!$t) {
        $def = default_mail_templates()[$key] ?? null;
        $t = $def ? ['subject_tr' => $def['subject_tr'], 'subject_en' => $def['subject_en'], 'body_tr' => $def['body_tr'], 'body_en' => $def['body_en']] : null;
    }
    if (!$t) {
        return ['', ''];
    }
    $l = $lang === 'en' ? 'en' : 'tr';
    $vars += ['site_name' => setting('site_name', 'Web'), 'date' => fdate(now())];
    return [render_template($t["subject_$l"], $vars), render_template($t["body_$l"], $vars)];
}
