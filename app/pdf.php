<?php
/**
 * Bağımlılıksız PDF üretici (TrueType gömme, Türkçe karakter destekli).
 * Koordinatlar milimetre, başlangıç noktası sayfanın SOL-ÜST köşesidir.
 */

/** TTF dosyasından ihtiyaç duyulan metrikleri ve unicode->glyph eşlemesini okur. */
class TtfFont
{
    public string $data;
    public int $upem = 1000;
    public int $ascent = 800;
    public int $descent = -200;
    public int $capHeight = 700;
    public array $bbox = [0, 0, 1000, 1000];
    public int $numHM = 0;
    private array $tables = [];
    private array $cmap = [];
    private array $wcache = [];

    public function __construct(string $path)
    {
        $this->data = (string) file_get_contents($path);
        $n = $this->u16(4);
        for ($i = 0; $i < $n; $i++) {
            $o = 12 + $i * 16;
            $this->tables[substr($this->data, $o, 4)] = [$this->u32($o + 8), $this->u32($o + 12)];
        }
        $h = $this->tables['head'][0];
        $this->upem = $this->u16($h + 18);
        $this->bbox = [$this->s16($h + 36), $this->s16($h + 38), $this->s16($h + 40), $this->s16($h + 42)];
        $hh = $this->tables['hhea'][0];
        $this->ascent = $this->s16($hh + 4);
        $this->descent = $this->s16($hh + 6);
        $this->numHM = $this->u16($hh + 34);
        if (isset($this->tables['OS/2']) && $this->tables['OS/2'][1] >= 90) {
            $cap = $this->s16($this->tables['OS/2'][0] + 88);
            if ($cap > 0) {
                $this->capHeight = $cap;
            }
        }
        $this->parseCmap();
    }

    private function u16(int $o): int { return unpack('n', substr($this->data, $o, 2))[1]; }
    private function s16(int $o): int { $v = $this->u16($o); return $v >= 32768 ? $v - 65536 : $v; }
    private function u32(int $o): int { return unpack('N', substr($this->data, $o, 4))[1]; }

    private function parseCmap(): void
    {
        $base = $this->tables['cmap'][0];
        $num = $this->u16($base + 2);
        $off = null;
        for ($i = 0; $i < $num; $i++) {
            $p = $this->u16($base + 4 + $i * 8);
            $e = $this->u16($base + 6 + $i * 8);
            $o = $this->u32($base + 8 + $i * 8);
            if (($p === 3 && $e === 1) || ($p === 0 && $e <= 4)) {
                if ($this->u16($base + $o) === 4) {
                    $off = $base + $o;
                    if ($p === 3) {
                        break;
                    }
                }
            }
        }
        if ($off === null) {
            throw new RuntimeException('Font cmap (format 4) bulunamadı');
        }
        $segX2 = $this->u16($off + 6);
        $seg = $segX2 / 2;
        $endO = $off + 14;
        $startO = $endO + $segX2 + 2;
        $deltaO = $startO + $segX2;
        $rangeO = $deltaO + $segX2;
        for ($i = 0; $i < $seg; $i++) {
            $end = $this->u16($endO + $i * 2);
            $start = $this->u16($startO + $i * 2);
            $delta = $this->s16($deltaO + $i * 2);
            $ro = $this->u16($rangeO + $i * 2);
            if ($start === 0xFFFF) {
                continue;
            }
            for ($c = $start; $c <= $end; $c++) {
                if ($ro === 0) {
                    $g = ($c + $delta) & 0xFFFF;
                } else {
                    $go = $rangeO + $i * 2 + $ro + ($c - $start) * 2;
                    $g = $this->u16($go);
                    if ($g !== 0) {
                        $g = ($g + $delta) & 0xFFFF;
                    }
                }
                if ($g) {
                    $this->cmap[$c] = $g;
                }
            }
        }
    }

    public function gid(int $cp): int
    {
        return $this->cmap[$cp] ?? ($this->cmap[63] ?? 0); // bulunamazsa '?'
    }

    /** Glyph genişliği (font birimi). */
    public function adv(int $gid): int
    {
        if (isset($this->wcache[$gid])) {
            return $this->wcache[$gid];
        }
        $hm = $this->tables['hmtx'][0];
        $i = min($gid, $this->numHM - 1);
        return $this->wcache[$gid] = $this->u16($hm + $i * 4);
    }
}

class SimplePdf
{
    public const PW = 210.0;
    public const PH = 297.0;
    private const K = 72 / 25.4;               // mm -> pt

    /** @var TtfFont[] */
    private array $fonts = [];
    private array $used = [];                  // fontKey => [gid => unicode]
    private array $pages = [];
    private int $cur = -1;

    public function __construct(string $regularTtf, string $boldTtf)
    {
        $this->fonts = ['R' => new TtfFont($regularTtf), 'B' => new TtfFont($boldTtf)];
        $this->used = ['R' => [], 'B' => []];
    }

    public function addPage(): void
    {
        $this->pages[] = '';
        $this->cur = count($this->pages) - 1;
    }

    public function pageCount(): int { return count($this->pages); }
    public function setPage(int $i): void { $this->cur = $i; }

    private function out(string $s): void { $this->pages[$this->cur] .= $s . "\n"; }
    private function pt(float $mm): string { return sprintf('%.2f', $mm * self::K); }
    private function y(float $mm): string { return sprintf('%.2f', (self::PH - $mm) * self::K); }

    private function rgb(string $hex): string
    {
        $hex = ltrim($hex, '#');
        return sprintf('%.3f %.3f %.3f', hexdec(substr($hex, 0, 2)) / 255, hexdec(substr($hex, 2, 2)) / 255, hexdec(substr($hex, 4, 2)) / 255);
    }

    public function rect(float $x, float $y, float $w, float $h, string $fill): void
    {
        $this->out($this->rgb($fill) . ' rg ' . $this->pt($x) . ' ' . $this->y($y + $h) . ' ' . $this->pt($w) . ' ' . $this->pt($h) . ' re f');
    }

    public function line(float $x1, float $y1, float $x2, float $y2, string $color = '#cccccc', float $wd = 0.2): void
    {
        $this->out($this->rgb($color) . ' RG ' . sprintf('%.2f', $wd * self::K) . ' w ' . $this->pt($x1) . ' ' . $this->y($y1) . ' m ' . $this->pt($x2) . ' ' . $this->y($y2) . ' l S');
    }

    /** Metnin mm cinsinden genişliği. */
    public function width(string $s, float $size, string $f = 'R'): float
    {
        $font = $this->fonts[$f];
        $w = 0;
        foreach (mb_str_split($s) as $ch) {
            $w += $font->adv($font->gid(mb_ord($ch)));
        }
        return $w / $font->upem * $size / self::K;
    }

    /** Tek satır metin. $y: yazı taban çizgisi (mm, üstten). $align: L | R | C (x = hizalama noktası). */
    public function text(float $x, float $y, string $s, float $size = 10, string $f = 'R', string $color = '#111111', string $align = 'L'): void
    {
        if ($s === '') {
            return;
        }
        $font = $this->fonts[$f];
        $hex = '';
        foreach (mb_str_split($s) as $ch) {
            $cp = mb_ord($ch);
            if ($cp < 32) {
                continue;
            }
            $g = $font->gid($cp);
            $this->used[$f][$g] = $cp;
            $hex .= sprintf('%04X', $g);
        }
        $w = $this->width($s, $size, $f);
        if ($align === 'R') {
            $x -= $w;
        } elseif ($align === 'C') {
            $x -= $w / 2;
        }
        $this->out('BT ' . $this->rgb($color) . ' rg /' . $f . ' ' . sprintf('%.2f', $size) . ' Tf ' . $this->pt($x) . ' ' . $this->y($y) . ' Td <' . $hex . '> Tj ET');
    }

    /** Verilen genişliğe göre kelime kaydırır, satır dizisi döner. */
    public function wrap(string $s, float $maxW, float $size, string $f = 'R'): array
    {
        $lines = [];
        foreach (preg_split('/\R/u', $s) as $para) {
            $cur = '';
            foreach (preg_split('/\s+/u', $para, -1, PREG_SPLIT_NO_EMPTY) as $word) {
                // çok uzun kelimeyi karakter bazında böl
                while ($this->width($word, $size, $f) > $maxW && mb_strlen($word) > 1) {
                    $cut = mb_strlen($word) - 1;
                    while ($cut > 1 && $this->width(mb_substr($word, 0, $cut), $size, $f) > $maxW) {
                        $cut--;
                    }
                    if ($cur !== '') {
                        $lines[] = $cur;
                        $cur = '';
                    }
                    $lines[] = mb_substr($word, 0, $cut);
                    $word = mb_substr($word, $cut);
                }
                $try = $cur === '' ? $word : $cur . ' ' . $word;
                if ($this->width($try, $size, $f) <= $maxW) {
                    $cur = $try;
                } else {
                    $lines[] = $cur;
                    $cur = $word;
                }
            }
            $lines[] = $cur;
        }
        return $lines;
    }

    /** Çok satırlı metin yazar; son satırın altındaki y değerini döner. */
    public function paragraph(float $x, float $y, float $maxW, string $s, float $size = 10, string $f = 'R', string $color = '#111111', float $lh = 1.45): float
    {
        $step = $size * $lh / self::K;
        foreach ($this->wrap($s, $maxW, $size, $f) as $ln) {
            $this->text($x, $y, $ln, $size, $f, $color);
            $y += $step;
        }
        return $y;
    }

    /** PDF ikilisini üretir. */
    public function output(string $title = ''): string
    {
        $objs = [];
        $add = function (string $body) use (&$objs): int { $objs[] = $body; return count($objs); };

        // 1: katalog, 2: sayfa ağacı (sonradan doldurulur)
        $add('');
        $add('');
        $fontRefs = [];
        foreach (['R', 'B'] as $key) {
            $font = $this->fonts[$key];
            $s = 1000 / $font->upem;
            $ff = gzcompress($font->data, 6);
            $file = $add('<< /Length ' . strlen($ff) . ' /Length1 ' . strlen($font->data) . " /Filter /FlateDecode >>\nstream\n" . $ff . "\nendstream");
            $name = 'LiberationSans' . ($key === 'B' ? '-Bold' : '');
            $desc = $add('<< /Type /FontDescriptor /FontName /' . $name . ' /Flags 32 /FontBBox [' . implode(' ', array_map(fn($v) => (int) round($v * $s), $font->bbox)) . '] /ItalicAngle 0 /Ascent ' . (int) round($font->ascent * $s) . ' /Descent ' . (int) round($font->descent * $s) . ' /CapHeight ' . (int) round($font->capHeight * $s) . ' /StemV ' . ($key === 'B' ? 140 : 80) . " /FontFile2 $file 0 R >>");
            $w = '';
            $map = $this->used[$key];
            ksort($map);
            foreach ($map as $gid => $cp) {
                $w .= $gid . ' [' . (int) round($font->adv($gid) * $s) . '] ';
            }
            $cid = $add('<< /Type /Font /Subtype /CIDFontType2 /BaseFont /' . $name . ' /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> /FontDescriptor ' . "$desc 0 R /DW 600 /W [ $w ] /CIDToGIDMap /Identity >>");
            // ToUnicode: kopyala/ara ve metin çıkarma için
            $cm = "/CIDInit /ProcSet findresource begin 12 dict begin begincmap /CMapName /Adobe-Identity-UCS def /CMapType 2 def\n1 begincodespacerange <0000> <FFFF> endcodespacerange\n";
            $chunks = array_chunk($map, 100, true);
            foreach ($chunks as $chunk) {
                $cm .= count($chunk) . " beginbfchar\n";
                foreach ($chunk as $gid => $cp) {
                    $cm .= sprintf("<%04X> <%s>\n", $gid, strtoupper(bin2hex(mb_convert_encoding(mb_chr($cp), 'UTF-16BE', 'UTF-8'))));
                }
                $cm .= "endbfchar\n";
            }
            $cm .= "endcmap CMapName currentdict /CMap defineresource pop end end";
            $tu = $add('<< /Length ' . strlen($cm) . " >>\nstream\n$cm\nendstream");
            $fontRefs[$key] = $add("<< /Type /Font /Subtype /Type0 /BaseFont /$name /Encoding /Identity-H /DescendantFonts [$cid 0 R] /ToUnicode $tu 0 R >>");
        }

        $pageRefs = [];
        foreach ($this->pages as $content) {
            $z = gzcompress($content, 6);
            $c = $add('<< /Length ' . strlen($z) . " /Filter /FlateDecode >>\nstream\n$z\nendstream");
            $pageRefs[] = $add('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . sprintf('%.2f %.2f', self::PW * self::K, self::PH * self::K) . "] /Resources << /Font << /R {$fontRefs['R']} 0 R /B {$fontRefs['B']} 0 R >> >> /Contents $c 0 R >>");
        }
        $objs[0] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[1] = '<< /Type /Pages /Kids [' . implode(' ', array_map(fn($r) => "$r 0 R", $pageRefs)) . '] /Count ' . count($pageRefs) . ' >>';
        $info = $add('<< /Title <FEFF' . strtoupper(bin2hex(mb_convert_encoding($title, 'UTF-16BE', 'UTF-8'))) . '> /Producer (Admin Panel) /CreationDate (D:' . date('YmdHis') . ") >>");

        $pdf = "%PDF-1.5\n%\xE2\xE3\xCF\xD3\n";
        $offs = [];
        foreach ($objs as $i => $body) {
            $offs[$i + 1] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n$body\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($offs as $o) {
            $pdf .= sprintf("%010d 00000 n \n", $o);
        }
        return $pdf . 'trailer << /Size ' . (count($objs) + 1) . " /Root 1 0 R /Info $info 0 R >>\nstartxref\n$xref\n%%EOF";
    }
}
