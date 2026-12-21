<?php
/**
 * PDO bağlantısı ve kısa sorgu yardımcıları.
 * Tüm sorgular hazırlanmış ifade (prepared statement) ile çalışır -> SQL injection koruması.
 */

if (!function_exists('db')) {
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        env('DB_HOST', 'localhost'),
        env('DB_PORT', '3306'),
        env('DB_NAME', '')
    );
    $pdo = new PDO($dsn, (string) env('DB_USER', ''), (string) env('DB_PASS', ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    // MySQL NOW() ile PHP saatinin aynı olması için
    $pdo->exec("SET time_zone = '" . date('P') . "'");
    return $pdo;
}
}

/** Sorguyu çalıştırır, PDOStatement döner. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/** Tek satır döner (yoksa null). */
function row(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

/** Tüm satırları döner. */
function rows(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

/** Tek değer döner. */
function val(string $sql, array $params = [])
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

/** Son eklenen kaydın ID'si. */
function last_id(): int
{
    return (int) db()->lastInsertId();
}
