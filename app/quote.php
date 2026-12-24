<?php
/**
 * Teklif (quote) hesaplama ve profesyonel PDF üretimi.
 */

function quote_next_number(): string
{
    $prefix = 'TKL-' . date('Y') . '-';
    $n = (int) val('SELECT COUNT(*) FROM quotes WHERE number LIKE ?', [$prefix . '%']) + 1;
    while (val('SELECT COUNT(*) FROM quotes WHERE number = ?', [$prefix . sprintf('%04d', $n)])) {
        $n++;
    }
    return $prefix . sprintf('%04d', $n);
}

/** Kalemlerden ara toplam, indirim, KDV ve genel toplamı hesaplar. */
function quote_totals(array $items, float $discountPct, float $taxPct): array
{
    $sub = 0.0;
    foreach ($items as $it) {
        $sub += (float) $it['qty'] * (float) $it['unit_price'];
    }
    $disc = round($sub * max(0, min(100, $discountPct)) / 100, 2);
    $base = $sub - $disc;
    $tax = round($base * max(0, $taxPct) / 100, 2);
    return ['subtotal' => round($sub, 2), 'discount' => $disc, 'tax' => $tax, 'total' => round($base + $tax, 2)];
}

/** PDF içinde ₺ glifi olmadığından TRY için "TL" yazılır. */
function pdf_money(float $n, string $cur): string
{
    $sym = ['TRY' => 'TL', 'USD' => '$', 'EUR' => '€'][$cur] ?? $cur;
    return number_format($n, 2, ',', '.') . ' ' . $sym;
}

/** Teklifi PDF'e çevirir ve ikili veriyi döner. */
function quote_pdf_binary(array $q, array $items): string
{
    $en = ($q['lang'] ?? 'tr') === 'en';
    $L = $en ? [
        'quote' => 'QUOTE', 'no' => 'Quote No', 'date' => 'Date', 'valid' => 'Valid until', 'delivery' => 'Delivery time',
        'from' => 'FROM', 'to' => 'PREPARED FOR', 'svc' => 'Service', 'qty' => 'Qty', 'unit' => 'Unit price', 'amt' => 'Amount',
        'sub' => 'Subtotal', 'disc' => 'Discount', 'tax' => 'VAT', 'total' => 'TOTAL', 'notes' => 'NOTES', 'terms' => 'TERMS', 'page' => 'Page',
    ] : [
        'quote' => 'TEKLİF', 'no' => 'Teklif No', 'date' => 'Tarih', 'valid' => 'Geçerlilik', 'delivery' => 'Teslim süresi',
        'from' => 'HAZIRLAYAN', 'to' => 'MÜŞTERİ', 'svc' => 'Hizmet', 'qty' => 'Adet', 'unit' => 'Birim fiyat', 'amt' => 'Tutar',
        'sub' => 'Ara toplam', 'disc' => 'İndirim', 'tax' => 'KDV', 'total' => 'GENEL TOPLAM', 'notes' => 'NOTLAR', 'terms' => 'ŞARTLAR', 'page' => 'Sayfa',
    ];
    $brand = '#1d4ed8';
    $ink = '#111827';
    $muted = '#6b7280';
    $cur = $q['currency'] ?: 'TRY';
    $t = quote_totals($items, (float) $q['discount_pct'], (float) $q['tax_pct']);

    $p = new SimplePdf(ROOT . '/app/fonts/LiberationSans-Regular.ttf', ROOT . '/app/fonts/LiberationSans-Bold.ttf');
    $mx = 15.0;
    $right = SimplePdf::PW - $mx;
    $bottom = 268.0;

    $header = function () use ($p, $q, $L, $brand, $mx, $right) {
        $p->addPage();
        $p->rect(0, 0, SimplePdf::PW, 36, $brand);
        $p->text($mx, 17, (string) setting('site_name', 'Web'), 20, 'B', '#ffffff');
        $p->text($mx, 25, (string) setting('tagline', ''), 9.5, 'R', '#dbeafe');
        $p->text($right, 17, $L['quote'], 22, 'B', '#ffffff', 'R');
        $p->text($right, 25, $q['number'], 10.5, 'R', '#dbeafe', 'R');
    };
    $header();
    $y = 48.0;

    // Hazırlayan / Müşteri kutuları
    $colW = 85.0;
    $p->text($mx, $y, $L['from'], 8, 'B', $brand);
    $p->text($mx + 95, $y, $L['to'], 8, 'B', $brand);
    $y1 = $y + 6;
    $y1 = $p->paragraph($mx, $y1, $colW, (string) setting('site_name', ''), 11, 'B', $ink);
    $from = array_filter([setting('email'), setting('phone'), app_url(), setting('address'), setting('tax_info')]);
    $y1 = $p->paragraph($mx, $y1, $colW, implode("\n", $from), 9, 'R', $muted, 1.5);
    $y2 = $y + 6;
    $y2 = $p->paragraph($mx + 95, $y2, $colW, (string) $q['client_name'], 11, 'B', $ink);
    $cl = array_filter([$q['client_company'], $q['client_email'], $q['client_phone'], $q['client_address']]);
    $y2 = $p->paragraph($mx + 95, $y2, $colW, implode("\n", $cl), 9, 'R', $muted, 1.5);
    $y = max($y1, $y2) + 4;

    // Meta satırı
    $p->rect($mx, $y, $right - $mx, 14, '#f3f4f6');
    $meta = [
        [$L['no'], $q['number']],
        [$L['date'], fdate($q['created_at'], false)],
        [$L['valid'], fdate(date('Y-m-d', strtotime($q['created_at'] . ' +' . (int) $q['valid_days'] . ' days')), false)],
        [$L['delivery'], (string) ($q['delivery_time'] ?: '-')],
    ];
    foreach ($meta as $i => [$k, $v]) {
        $x = $mx + 4 + $i * 45;
        $p->text($x, $y + 5.2, $k, 7.5, 'R', $muted);
        $p->text($x, $y + 10.5, mb_truncate($v, 22), 9.5, 'B', $ink);
    }
    $y += 24;

    // Tablo başlığı
    $cx = ['svc' => $mx + 2, 'qty' => 120.0, 'unit' => 158.0, 'amt' => $right - 2];
    $tableHead = function (float $yy) use ($p, $L, $cx, $mx, $right, $ink): float {
        $p->rect($mx, $yy, $right - $mx, 8, $ink);
        $p->text($cx['svc'], $yy + 5.4, $L['svc'], 8.5, 'B', '#ffffff');
        $p->text($cx['qty'], $yy + 5.4, $L['qty'], 8.5, 'B', '#ffffff', 'R');
        $p->text($cx['unit'], $yy + 5.4, $L['unit'], 8.5, 'B', '#ffffff', 'R');
        $p->text($cx['amt'], $yy + 5.4, $L['amt'], 8.5, 'B', '#ffffff', 'R');
        return $yy + 8;
    };
    $y = $tableHead($y);

    foreach ($items as $it) {
        $titleLines = $p->wrap((string) $it['title'], 95, 10, 'B');
        $detailLines = trim((string) $it['detail']) !== '' ? $p->wrap((string) $it['detail'], 95, 8.5, 'R') : [];
        $h = count($titleLines) * 4.9 + count($detailLines) * 4.0 + 5;
        if ($y + $h > $bottom) {
            $header();
            $y = $tableHead(46);
        }
        $ty = $y + 5.6;
        foreach ($titleLines as $ln) {
            $p->text($cx['svc'], $ty, $ln, 10, 'B', $ink);
            $ty += 4.9;
        }
        foreach ($detailLines as $ln) {
            $p->text($cx['svc'], $ty - 0.4, $ln, 8.5, 'R', $muted);
            $ty += 4.0;
        }
        $qty = rtrim(rtrim(number_format((float) $it['qty'], 2, ',', ''), '0'), ',');
        $p->text($cx['qty'], $y + 5.6, $qty, 10, 'R', $ink, 'R');
        $p->text($cx['unit'], $y + 5.6, pdf_money((float) $it['unit_price'], $cur), 10, 'R', $ink, 'R');
        $p->text($cx['amt'], $y + 5.6, pdf_money((float) $it['qty'] * (float) $it['unit_price'], $cur), 10, 'B', $ink, 'R');
        $y += $h;
        $p->line($mx, $y, $right, $y, '#e5e7eb', 0.25);
    }

    // Toplamlar
    if ($y + 40 > $bottom) {
        $header();
        $y = 46;
    }
    $y += 6;
    $lx = 128.0;
    $row = function (string $k, string $v, bool $bold = false) use ($p, &$y, $lx, $right, $ink, $muted) {
        $p->text($lx, $y, $k, $bold ? 10.5 : 9.5, $bold ? 'B' : 'R', $bold ? $ink : $muted);
        $p->text($right - 2, $y, $v, $bold ? 10.5 : 9.5, $bold ? 'B' : 'R', $ink, 'R');
        $y += 6;
    };
    $row($L['sub'], pdf_money($t['subtotal'], $cur));
    if ($t['discount'] > 0) {
        $row($L['disc'] . ' (%' . rtrim(rtrim(number_format((float) $q['discount_pct'], 2, ',', ''), '0'), ',') . ')', '- ' . pdf_money($t['discount'], $cur));
    }
    if ((float) $q['tax_pct'] > 0) {
        $row($L['tax'] . ' (%' . rtrim(rtrim(number_format((float) $q['tax_pct'], 2, ',', ''), '0'), ',') . ')', pdf_money($t['tax'], $cur));
    }
    $p->rect($lx - 4, $y - 4.6, $right - $lx + 4, 10, $brand);
    $p->text($lx, $y + 2, $L['total'], 10.5, 'B', '#ffffff');
    $p->text($right - 2, $y + 2, pdf_money($t['total'], $cur), 11.5, 'B', '#ffffff', 'R');
    $y += 16;

    // Not ve şartlar
    foreach ([['notes', 'notes'], ['terms', 'terms']] as [$lk, $fk]) {
        $txt = trim((string) $q[$fk]);
        if ($txt === '') {
            continue;
        }
        $lines = $p->wrap($txt, $right - $mx, 9, 'R');
        if ($y + 10 + count($lines) * 4.4 > $bottom) {
            $header();
            $y = 46;
        }
        $p->text($mx, $y, $L[$lk], 8, 'B', $brand);
        $y += 5.5;
        foreach ($lines as $ln) {
            if ($y > $bottom) {
                $header();
                $y = 46;
            }
            $p->text($mx, $y, $ln, 9, 'R', $ink);
            $y += 4.4;
        }
        $y += 5;
    }

    // Alt bilgi: sayfa numaraları
    $n = $p->pageCount();
    for ($i = 0; $i < $n; $i++) {
        $p->setPage($i);
        $p->line($mx, 281, $right, 281, '#e5e7eb', 0.25);
        $p->text($mx, 287, (string) setting('site_name', '') . ' · ' . app_url(), 8, 'R', $muted);
        $p->text($right, 287, $L['page'] . ' ' . ($i + 1) . ' / ' . $n, 8, 'R', $muted, 'R');
    }
    return $p->output($q['number'] . ' ' . $q['client_name']);
}

/** Teklifi kaydedilmiş PDF dosyası olarak üretir; mutlak yolu döner. */
function quote_pdf_file(int $id): ?string
{
    $q = row('SELECT * FROM quotes WHERE id = ?', [$id]);
    if (!$q) {
        return null;
    }
    $items = rows('SELECT * FROM quote_items WHERE quote_id = ? ORDER BY sort, id', [$id]);
    $bin = quote_pdf_binary($q, $items);
    $dir = STORAGE . '/quotes';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $path = $dir . '/' . preg_replace('/[^A-Za-z0-9_-]/', '', $q['number']) . '.pdf';
    file_put_contents($path, $bin, LOCK_EX);
    return $path;
}

/**
 * Hizmet kataloğu tablosu eski kurulumlarda yoksa oluşturur (yükseltme güvenliği).
 * Tablo varsa tek bir ucuz sorgudan ibarettir.
 */
function catalog_ready(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        db()->query('SELECT 1 FROM catalog_services LIMIT 1');
    } catch (Throwable $e) {
        db()->exec("CREATE TABLE IF NOT EXISTS catalog_services (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT, title_tr VARCHAR(255) NOT NULL, title_en VARCHAR(255) NOT NULL DEFAULT '',
            detail_tr VARCHAR(2000) NOT NULL DEFAULT '', detail_en VARCHAR(2000) NOT NULL DEFAULT '', price DECIMAL(12,2) NOT NULL DEFAULT 0,
            sort INT NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL,
            PRIMARY KEY (id), KEY ix_cs_sort (sort)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}
