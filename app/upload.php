<?php
/**
 * Güvenli dosya yükleme.
 *  - Uzantı beyaz listesi + gerçek MIME (finfo) doğrulaması
 *  - Rastgele dosya adı (orijinal ad asla kullanılmaz)
 *  - Görseller GD ile yeniden kodlanır (gömülü kötü kod / EXIF temizlenir)
 *  - uploads/ klasöründe PHP çalıştırma .htaccess ile kapalıdır
 */

const IMAGE_TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'avif' => 'image/avif', 'gif' => 'image/gif'];
const DOC_TYPES = [
    'pdf' => 'application/pdf', 'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'txt' => 'text/plain', 'zip' => 'application/zip', 'csv' => 'text/csv',
];

/**
 * Tek dosyayı doğrulayıp hedef klasöre kaydeder.
 * @param array  $file    $_FILES[x] öğesi
 * @param string $destDir mutlak klasör yolu
 * @param array  $allowed izinli uzantı => mime
 * @return array [bool, string dosyaAdı|hata, string orijinalAd, int boyut]
 */
function save_upload(array $file, string $destDir, array $allowed, int $maxBytes = 8_388_608): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return [false, upload_error_text((int) ($file['error'] ?? 4)), '', 0];
    }
    if (!is_uploaded_file($file['tmp_name']) && env('APP_ENV') !== 'testing') {
        return [false, 'Geçersiz yükleme', '', 0];
    }
    if ($file['size'] > $maxBytes) {
        return [false, 'Dosya çok büyük (en fazla ' . round($maxBytes / 1048576) . ' MB)', '', 0];
    }
    $orig = (string) $file['name'];
    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
    if (!isset($allowed[$ext])) {
        return [false, 'İzin verilmeyen dosya türü: .' . $ext, $orig, 0];
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $expected = $allowed[$ext];
    // zip tabanlı ofis dosyaları bazen application/zip görünür; txt/csv text/plain olabilir
    $okMime = $mime === $expected
        || (in_array($ext, ['docx', 'xlsx'], true) && in_array($mime, ['application/zip', 'application/octet-stream'], true))
        || (in_array($ext, ['txt', 'csv'], true) && str_starts_with((string) $mime, 'text/'))
        || (in_array($ext, ['doc', 'xls'], true) && in_array($mime, ['application/octet-stream', 'application/CDFV2', 'application/x-ole-storage'], true))
        || ($ext === 'jpeg' && $mime === 'image/jpeg');
    if (!$okMime) {
        return [false, 'Dosya içeriği uzantıyla uyuşmuyor (' . $mime . ')', $orig, 0];
    }
    if (isset(IMAGE_TYPES[$ext]) && @getimagesize($file['tmp_name']) === false) {
        return [false, 'Geçerli bir görsel değil', $orig, 0];
    }
    if (!is_dir($destDir) && !@mkdir($destDir, 0750, true)) {
        return [false, 'Yükleme klasörü oluşturulamadı', $orig, 0];
    }

    $name = bin2hex(random_bytes(12)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
    $dest = rtrim($destDir, '/') . '/' . $name;

    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && function_exists('imagecreatefromstring')) {
        $img = @imagecreatefromstring((string) file_get_contents($file['tmp_name']));
        if ($img === false) {
            return [false, 'Görsel işlenemedi', $orig, 0];
        }
        // çok büyük görselleri 2400px'e küçült (hız optimizasyonu)
        $w = imagesx($img);
        $h = imagesy($img);
        if (max($w, $h) > 2400) {
            $r = 2400 / max($w, $h);
            $img2 = imagescale($img, (int) ($w * $r), (int) ($h * $r));
            if ($img2) {
                $img = $img2;
            }
        }
        $ok = match ($ext) {
            'png' => (imagesavealpha($img, true) && imagepng($img, $dest, 6)),
            'webp' => imagewebp($img, $dest, 85),
            default => imagejpeg($img, $dest, 86),
        };
        if (!$ok) {
            return [false, 'Görsel kaydedilemedi', $orig, 0];
        }
    } else {
        $moved = env('APP_ENV') === 'testing' ? copy($file['tmp_name'], $dest) : move_uploaded_file($file['tmp_name'], $dest);
        if (!$moved) {
            return [false, 'Dosya kaydedilemedi', $orig, 0];
        }
    }
    @chmod($dest, 0640);
    return [true, $name, $orig, (int) filesize($dest)];
}

function upload_error_text(int $c): string
{
    return match ($c) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Dosya sunucu limitini aşıyor',
        UPLOAD_ERR_NO_FILE => 'Dosya seçilmedi',
        default => 'Yükleme hatası (kod ' . $c . ')',
    };
}

/** Görseli uploads/<alt>/ altına kaydeder, veritabanına yazılacak göreli yolu döner (ya da null). */
function save_public_image(string $field, string $sub = 'images'): array
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? 4) === UPLOAD_ERR_NO_FILE) {
        return [true, null];
    }
    [$ok, $res] = save_upload($_FILES[$field], UPLOAD_DIR_PUBLIC() . '/' . $sub, IMAGE_TYPES, 5_242_880);
    return $ok ? [true, 'uploads/' . $sub . '/' . $res] : [false, $res];
}

function UPLOAD_DIR_PUBLIC(): string
{
    return UPLOADS;
}

/** Yüklenmiş public dosyayı güvenle siler (sadece uploads/ altında). */
function delete_public_file(?string $rel): void
{
    if (!$rel || !str_starts_with($rel, 'uploads/') || str_contains($rel, '..')) {
        return;
    }
    $p = ROOT . '/' . $rel;
    if (is_file($p)) {
        @unlink($p);
    }
}
