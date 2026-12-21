<?php
/** SEO yönetimi: sayfa bazında title / description / keywords / OG görseli / canonical (TR + EN). */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = post('action');
    if ($a === 'save') {
        $key = post('page_key');
        $row = row('SELECT * FROM seo_pages WHERE page_key = ?', [$key]);
        if ($row) {
            [$ok, $img] = save_public_image('og_file', 'seo');
            if (!$ok) {
                flash($img, 'danger');
            } else {
                $og = $img ?: mb_substr(post('og_image'), 0, 250);
                $canon = post('canonical');
                if ($canon !== '' && !preg_match('#^https?://#i', $canon)) {
                    $canon = '';
                }
                q('UPDATE seo_pages SET title_tr=?, title_en=?, desc_tr=?, desc_en=?, keywords_tr=?, keywords_en=?, og_image=?, canonical=? WHERE page_key=?', [
                    mb_substr(post('title_tr'), 0, 250), mb_substr(post('title_en'), 0, 250), mb_substr(post('desc_tr'), 0, 490), mb_substr(post('desc_en'), 0, 490),
                    mb_substr(post('keywords_tr'), 0, 490), mb_substr(post('keywords_en'), 0, 490), $og, mb_substr($canon, 0, 490), $key,
                ]);
                log_activity('seo', $row['label']);
                flash('“' . $row['label'] . '” SEO bilgileri kaydedildi.');
            }
        }
    } elseif ($a === 'add') {
        $key = slugify(post('new_key'));
        if (post('new_label') !== '' && !val('SELECT COUNT(*) FROM seo_pages WHERE page_key = ?', [$key])) {
            q('INSERT INTO seo_pages (page_key, label) VALUES (?, ?)', [$key, mb_substr(post('new_label'), 0, 110)]);
            flash('Sayfa eklendi.');
        } else {
            flash('Ad boş olamaz ve anahtar benzersiz olmalı.', 'danger');
        }
    } elseif ($a === 'delete' && !in_array(post('page_key'), ['home', 'career'], true)) {
        q('DELETE FROM seo_pages WHERE page_key = ?', [post('page_key')]);
        flash('Sayfa silindi.');
    }
    redirect(u(['p' => 'seo']));
}
$pages = rows('SELECT * FROM seo_pages ORDER BY page_key = ? DESC, label', ['home']);
?>
<p class="muted">Ana sayfanın SEO bilgileri sitede doğrudan kullanılır. Diğer sayfaların bilgilerini kendi şablonlarınızda <code>seo_for('anahtar')</code> ile okuyabilirsiniz.</p>
<?php foreach ($pages as $s): $k = $s['page_key']; ?>
  <details class="fold" <?= $k === 'home' ? 'open' : '' ?>>
    <summary><span><strong><?= e($s['label']) ?></strong> <span class="mono"><?= e($k) ?></span></span></summary>
    <div class="fb">
    <?= form_open(u(['p' => 'seo']), true) ?><input type="hidden" name="action" value="save"><input type="hidden" name="page_key" value="<?= e($k) ?>">
    <div class="row">
      <div><h3 class="mb">Türkçe</h3>
        <?= f_input('Title', "title_tr", $s['title_tr'], ['id' => "tt_$k", 'data-count' => 60]) ?>
        <?= f_text('Description', "desc_tr", $s['desc_tr'], ['id' => "dt_$k", 'rows' => 3, 'data-count' => 160]) ?>
        <?= f_input('Keywords', "keywords_tr", $s['keywords_tr'], ['help' => 'Virgülle ayırın']) ?>
        <div class="serp" data-serp data-title="#tt_<?= e($k) ?>" data-desc="#dt_<?= e($k) ?>" data-url="<?= e(app_url()) ?>"></div></div>
      <div><h3 class="mb">English</h3>
        <?= f_input('Title', "title_en", $s['title_en'], ['id' => "te_$k", 'data-count' => 60]) ?>
        <?= f_text('Description', "desc_en", $s['desc_en'], ['id' => "de_$k", 'rows' => 3, 'data-count' => 160]) ?>
        <?= f_input('Keywords', "keywords_en", $s['keywords_en']) ?>
        <div class="serp" data-serp data-title="#te_<?= e($k) ?>" data-desc="#de_<?= e($k) ?>" data-url="<?= e(app_url()) ?>"></div></div>
    </div>
    <div class="row mt">
      <div><?= f_input('Canonical URL', 'canonical', $s['canonical'], ['type' => 'url', 'placeholder' => app_url(), 'help' => 'Boşsa site adresi kullanılır.']) ?></div>
      <div><?= f_input('OG görseli (yol veya tam URL)', 'og_image', $s['og_image'], ['placeholder' => 'assets/images/profil.avif']) ?>
        <div class="fld"><input type="file" name="og_file" accept="image/jpeg,image/png,image/webp"><small>İsterseniz görsel yükleyin (1200×630 önerilir).</small></div></div>
    </div>
    <div class="gap"><button class="btn primary" type="submit">Kaydet</button></form>
      <?php if (!in_array($k, ['home', 'career'], true)): ?><?= form_open(u(['p' => 'seo']), false, 'inline') ?><input type="hidden" name="action" value="delete"><input type="hidden" name="page_key" value="<?= e($k) ?>"><button class="btn danger" data-confirm="Sayfa silinsin mi?">Sil</button></form><?php endif; ?></div>
    </div>
  </details>
<?php endforeach; ?>
<div class="card mt"><h2>Yeni sayfa ekle</h2>
  <?= form_open(u(['p' => 'seo'])) ?><input type="hidden" name="action" value="add">
  <div class="row"><?= f_input('Sayfa adı', 'new_label', '', ['required' => true, 'placeholder' => 'Hakkımda']) ?><?= f_input('Anahtar', 'new_key', '', ['required' => true, 'placeholder' => 'about']) ?></div>
  <button class="btn primary" type="submit"><?= icon('plus', 15) ?> Ekle</button></form></div>
