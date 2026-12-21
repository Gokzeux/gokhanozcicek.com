<?php
/**
 * Saf PHP/PDO ile SQL yedekleme ve geri yükleme (mysqldump gerektirmez).
 * Dump formatı: her INSERT/DDL ifadesi tek satırdır (yeni satırlar kaçışlıdır).
 */

function backup_dir(): string
{
    $d = STORAGE . '/backups';
    if (!is_dir($d)) {
        @mkdir($d, 0750, true);
    }
    return $d;
}

/** Tüm tabloları .sql (varsa .gz) olarak yedekler. Döner: dosya adı */
function create_backup(string $label = 'manual'): string
{
    $pdo = db();
    $name = 'backup_' . date('Ymd_His') . '_' . preg_replace('/[^a-z0-9]/', '', strtolower($label)) . '.sql';
    $path = backup_dir() . '/' . $name;
    $fh = fopen($path, 'wb');
    fwrite($fh, "-- Yedek: " . now() . "\n-- Veritabanı: " . env('DB_NAME') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $t) {
        $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
        fwrite($fh, "DROP TABLE IF EXISTS `$t`;\n" . str_replace("\n", ' ', $create) . ";\n");
        $st = $pdo->query("SELECT * FROM `$t`");
        $batch = [];
        $cols = null;
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $cols ??= '`' . implode('`,`', array_keys($r)) . '`';
            $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($r));
            $batch[] = '(' . implode(',', $vals) . ')';
            if (count($batch) >= 100) {
                fwrite($fh, "INSERT INTO `$t` ($cols) VALUES " . implode(',', $batch) . ";\n");
                $batch = [];
            }
        }
        if ($batch) {
            fwrite($fh, "INSERT INTO `$t` ($cols) VALUES " . implode(',', $batch) . ";\n");
        }
    }
    fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($fh);
    if (function_exists('gzopen')) {
        $gz = gzopen($path . '.gz', 'wb9');
        $in = fopen($path, 'rb');
        while (!feof($in)) {
            gzwrite($gz, fread($in, 1 << 20));
        }
        fclose($in);
        gzclose($gz);
        unlink($path);
        $name .= '.gz';
    }
    @chmod(backup_dir() . '/' . $name, 0640);
    return $name;
}

function list_backups(): array
{
    $out = [];
    foreach (glob(backup_dir() . '/backup_*.sql*') ?: [] as $f) {
        $out[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)];
    }
    usort($out, fn($a, $b) => $b['time'] <=> $a['time']);
    return $out;
}

/** Güvenli dosya adı doğrulaması (path traversal engeli). */
function backup_path(string $name): ?string
{
    if (!preg_match('/^backup_[0-9]{8}_[0-9]{6}_[a-z0-9]*\.sql(\.gz)?$/', $name)) {
        return null;
    }
    $p = backup_dir() . '/' . $name;
    return is_file($p) ? $p : null;
}

/** SQL metnini ifadelere böler (tırnak ve yorumları dikkate alır). */
function split_sql(string $sql): array
{
    $out = [];
    $buf = '';
    $len = strlen($sql);
    $q = null;
    for ($i = 0; $i < $len; $i++) {
        $c = $sql[$i];
        if ($q !== null) {
            $buf .= $c;
            if ($c === '\\' && $q !== '`' && $i + 1 < $len) {
                $buf .= $sql[++$i];
            } elseif ($c === $q) {
                if ($i + 1 < $len && $sql[$i + 1] === $q) {   // '' kaçışı
                    $buf .= $sql[++$i];
                } else {
                    $q = null;
                }
            }
            continue;
        }
        if ($c === '-' && ($sql[$i + 1] ?? '') === '-' && (($sql[$i + 2] ?? ' ') === ' ' || ($sql[$i + 2] ?? '') === "\n")) {
            $e = strpos($sql, "\n", $i);
            $i = $e === false ? $len : $e;
            continue;
        }
        if ($c === '#') {
            $e = strpos($sql, "\n", $i);
            $i = $e === false ? $len : $e;
            continue;
        }
        if ($c === '/' && ($sql[$i + 1] ?? '') === '*') {
            $e = strpos($sql, '*/', $i + 2);
            $i = $e === false ? $len : $e + 1;
            continue;
        }
        if ($c === "'" || $c === '"' || $c === '`') {
            $q = $c;
            $buf .= $c;
            continue;
        }
        if ($c === ';') {
            if (trim($buf) !== '') {
                $out[] = trim($buf);
            }
            $buf = '';
            continue;
        }
        $buf .= $c;
    }
    if (trim($buf) !== '') {
        $out[] = trim($buf);
    }
    return $out;
}

/** Yedeği geri yükler. Önce otomatik güvenlik yedeği alınır. Döner: çalışan ifade sayısı */
function restore_sql(string $sql): int
{
    $pdo = db();
    $n = 0;
    foreach (split_sql($sql) as $stmt) {
        // Sadece beklenen ifade türlerine izin ver (DROP DATABASE, GRANT vb. engellenir)
        if (!preg_match('/^(DROP TABLE IF EXISTS|CREATE TABLE|INSERT INTO|SET (NAMES|FOREIGN_KEY_CHECKS)|ALTER TABLE|LOCK TABLES|UNLOCK TABLES)/i', $stmt)) {
            throw new RuntimeException('İzin verilmeyen SQL ifadesi: ' . mb_substr($stmt, 0, 60));
        }
        $pdo->exec($stmt);
        $n++;
    }
    return $n;
}

function read_backup_file(string $path): string
{
    return str_ends_with($path, '.gz') ? (string) gzdecode((string) file_get_contents($path)) : (string) file_get_contents($path);
}

/** Eski otomatik yedekleri temizler (son $keep adet kalır). */
function prune_backups(int $keep = 14): void
{
    $auto = array_values(array_filter(list_backups(), fn($b) => str_contains($b['name'], '_auto')));
    foreach (array_slice($auto, $keep) as $b) {
        @unlink(backup_dir() . '/' . $b['name']);
    }
}
