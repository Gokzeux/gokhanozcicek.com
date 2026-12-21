<?php
/** Site içeriği: TR / EN metinleri ayrı sekmelerde düzenlenir. Boş bırakılan alan varsayılan metne döner. */

$lang = get('lang', 'tr') === 'en' ? 'en' : 'tr';
$self = u(['p' => 'content', 'lang' => $lang]);
$defaults = content_defaults()['T'][$lang];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $n = 0;
    foreach (CONTENT_GROUPS as $keys) {
        foreach ($keys as $k) {
            if (!isset($_POST['c'][$k]) || !is_string($_POST['c'][$k])) {
                continue;
            }
            $v = trim($_POST['c'][$k]);
            if ($v === '' || $v === ($defaults[$k] ?? '')) {
                q('DELETE FROM site_content WHERE lang = ? AND ckey = ?', [$lang, $k]);
            } else {
                upsert('site_content', ['lang' => $lang, 'ckey' => $k], ['cvalue' => mb_substr($v, 0, 2000)]);
            }
            $n++;
        }
    }
    log_activity('content', strtoupper($lang) . ' site içeriği kaydedildi');
    flash(strtoupper($lang) . ' içerik kaydedildi. Değişiklikler sitede anında görünür.');
    redirect($self);
}

$texts = site_texts($lang);
$labels = [
    'n_s' => 'Menü: Hizmetler', 'n_w' => 'Menü: Projeler', 'n_p' => 'Menü: Süreç', 'n_f' => 'Menü: Sorular', 'n_c' => 'Menü butonu: Teklif al',
    'h1' => 'Ana başlık (H1)', 'lead' => 'Ana açıklama', 'cta1' => 'Birincil buton', 'cta2' => 'WhatsApp butonu', 't1' => 'Madde 1', 't2' => 'Madde 2', 't3' => 'Madde 3',
    'h_s' => 'Bölüm başlığı', 'sub_s' => 'Alt açıklama', 'h_w' => 'Bölüm başlığı', 'sub_w' => 'Alt açıklama', 'go' => 'Proje kartı bağlantı metni',
    'h_y' => 'Bölüm başlığı', 'h_p' => 'Bölüm başlığı', 'h_f' => 'Bölüm başlığı', 'h_c' => 'Form başlığı', 'c_t' => 'Form açıklaması',
    'f_n' => 'Etiket: Ad', 'f_e' => 'Etiket: E-posta', 'f_p' => 'Etiket: Telefon', 'f_c' => 'Etiket: Firma', 'f_b' => 'Etiket: Bütçe', 'f_t' => 'Etiket: Hizmet türü', 'f_m' => 'Etiket: Mesaj',
    'o1' => 'Seçenek: Kurumsal site', 'o2' => 'Seçenek: E-ticaret', 'o3' => 'Seçenek: Yönetim paneli', 'o4' => 'Seçenek: Diğer',
    'b0' => 'Bütçe: belirtmek istemiyorum', 'b1' => 'Bütçe 1', 'b2' => 'Bütçe 2', 'b3' => 'Bütçe 3', 'b4' => 'Bütçe 4',
    'send' => 'Gönder butonu', 'ok' => 'Başarı mesajı', 'err' => 'Hata mesajı', 'to_c' => 'Alt bilgi: kariyer sayfası bağlantısı',
];
foreach (['y1t' => 'Kart 1 başlık', 'y1d' => 'Kart 1 metin', 'y2t' => 'Kart 2 başlık', 'y2d' => 'Kart 2 metin', 'y3t' => 'Kart 3 başlık', 'y3d' => 'Kart 3 metin', 'y4t' => 'Kart 4 başlık', 'y4d' => 'Kart 4 metin',
    'st1t' => 'Adım 1 başlık', 'st1d' => 'Adım 1 metin', 'st2t' => 'Adım 2 başlık', 'st2d' => 'Adım 2 metin', 'st3t' => 'Adım 3 başlık', 'st3d' => 'Adım 3 metin', 'st4t' => 'Adım 4 başlık', 'st4d' => 'Adım 4 metin'] as $k => $v) {
    $labels[$k] = $v;
}
// Form bölümüne yeni anahtarları ekle (CONTENT_GROUPS sabitinde olmayabilir)
$groups = CONTENT_GROUPS;
$groups['İletişim formu'] = array_values(array_unique(array_merge($groups['İletişim formu'], ['f_c', 'f_b', 'b0', 'b1', 'b2', 'b3', 'b4'])));
?>
<div class="tabs"><a class="<?= $lang === 'tr' ? 'on' : '' ?>" href="<?= e(u(['p' => 'content', 'lang' => 'tr'])) ?>">🇹🇷 Türkçe</a><a class="<?= $lang === 'en' ? 'on' : '' ?>" href="<?= e(u(['p' => 'content', 'lang' => 'en'])) ?>">🇬🇧 English</a></div>
<p class="muted">Hizmetler ve SSS içeriği için soldaki “Hizmetler” ve “SSS” sayfalarını, iletişim bilgileri ve sosyal medya için “Genel ayarlar”ı kullanın. Bir alanı boşaltıp kaydederseniz varsayılan metin geri gelir.</p>
<?= form_open($self) ?>
<?php foreach ($groups as $gname => $keys): ?>
  <details class="fold" <?= $gname === 'Ana bölüm (hero)' ? 'open' : '' ?>><summary><?= e($gname) ?> <span class="muted tiny"><?= count($keys) ?> alan</span></summary><div class="fb">
    <?php foreach ($keys as $k): $long = mb_strlen((string) ($texts[$k] ?? '')) > 70; ?>
      <?= $long ? f_text(($labels[$k] ?? $k), 'c[' . $k . ']', $texts[$k] ?? '', ['rows' => 3, 'id' => 'c_' . $k]) : f_input(($labels[$k] ?? $k), 'c[' . $k . ']', $texts[$k] ?? '', ['id' => 'c_' . $k]) ?>
    <?php endforeach; ?>
  </div></details>
<?php endforeach; ?>
<div class="mt"><button class="btn primary" type="submit">Tümünü kaydet</button></div>
</form>
