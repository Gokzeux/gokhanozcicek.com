<?php
/**
 * .env okuyucu. Basit KEY=VALUE formatını destekler (# ile yorum satırı).
 * Kullanım: env('DB_HOST', 'localhost')
 */
function env(string $key, $default = null)
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        $file = dirname(__DIR__) . '/.env';
        if (is_file($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                    continue;
                }
                [$k, $v] = explode('=', $line, 2);
                $k = trim($k);
                $v = trim($v);
                if (strlen($v) > 1 && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0]) {
                    $v = substr($v, 1, -1);
                }
                $cache[$k] = $v;
            }
        }
    }
    return $cache[$key] ?? $default;
}
