<?php
/** Hizmetler ve SSS yönetimi (aynı mantık; $p == 'services' | 'faq'). */

$kind = $p === 'faq' ? 'faq' : 'service';
$L = $kind === 'faq'
    ? ['one' => 'Soru', 'tit' => 'Soru', 'bod' => 'Cevap', 'new' => 'Yeni soru ekle']
    : ['one' => 'Hizmet', 'tit' => 'Hizmet başlığı', 'bod' => 'Açıklama', 'new' => 'Yeni hizmet ekle'];
$self = u(['p' => $p]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = post('action');
    $iid = (int) post('iid');
    if ($a === 'save') {
        $vals = [mb_substr(post('title_tr'), 0, 250), mb_substr(post('title_en'), 0, 250), mb_substr(post('body_tr'), 0, 3000), mb_substr(post('body_en'), 0, 3000), post('active') === '1' ? 1 : 0];
        if ($vals[0] === '') {
            flash('Türkçe başlık gerekli.', 'danger');
        } elseif ($iid && val('SELECT COUNT(*) FROM content_items WHERE id = ? AND kind = ?', [$iid, $kind])) {
            q('UPDATE content_items SET title_tr=?, title_en=?, body_tr=?, body_en=?, active=? WHERE id=?', [...$vals, $iid]);
            log_activity('content', $L['one'] . ' güncellendi');
            flash('Kaydedildi.');
        } elseif (!$iid) {
            $sort = (int) val('SELECT COALESCE(MAX(sort),0) FROM content_items WHERE kind = ?', [$kind]) + 1;
            q('INSERT INTO content_items (kind, sort, title_tr, title_en, body_tr, body_en, active) VALUES (?,?,?,?,?,?,?)', [$kind, $sort, ...$vals]);
            flash('Eklendi.');
        }
    } elseif ($a === 'delete') {
        q('DELETE FROM content_items WHERE id = ? AND kind = ?', [$iid, $kind]);
        flash('Silindi.');
    } elseif ($a === 'move') {
        $ids = array_map('intval', array_column(rows('SELECT id FROM content_items WHERE kind = ? ORDER BY sort, id', [$kind]), 'id'));
        $i = array_search($iid, $ids, true);
        $j = post('dir') === 'up' ? $i - 1 : $i + 1;
        if ($i !== false && isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            save_order('content_items', $ids);
        }
    }
    redirect($self);
}

$list = rows('SELECT * FROM content_items WHERE kind = ? ORDER BY sort, id', [$kind]);
?>
<p class="muted">Bu içerik sitede hem Türkçe hem İngilizce olarak görünür. Sıralamayı ok düğmeleriyle değiştirebilirsiniz.</p>
<?php foreach ($list as $it): ?>
  <details class="fold">
    <summary><span><?= $it['active'] ? '' : '<span class="badge" style="--c:#64748b">Gizli</span> ' ?><strong><?= e($it['title_tr']) ?></strong></span>
      <span class="acts"><?= icon('edit', 15) ?></span></summary>
    <div class="fb">
      <?= form_open($self) ?><input type="hidden" name="action" value="save"><input type="hidden" name="iid" value="<?= (int) $it['id'] ?>">
      <div class="row">
        <div><?= f_input($L['tit'] . ' (TR)', 'title_tr', $it['title_tr'], ['required' => true]) ?><?= f_text($L['bod'] . ' (TR)', 'body_tr', $it['body_tr'], ['rows' => 3]) ?></div>
        <div><?= f_input($L['tit'] . ' (EN)', 'title_en', $it['title_en']) ?><?= f_text($L['bod'] . ' (EN)', 'body_en', $it['body_en'], ['rows' => 3]) ?></div>
      </div>
      <?= f_check('Sitede göster', 'active', (bool) $it['active']) ?>
      <div class="gap mt"><button class="btn primary" type="submit">Kaydet</button></form>
        <?php foreach (['up', 'down'] as $dir): ?><?= form_open($self, false, 'inline') ?><input type="hidden" name="action" value="move"><input type="hidden" name="iid" value="<?= (int) $it['id'] ?>"><input type="hidden" name="dir" value="<?= $dir ?>"><button class="btn" title="<?= $dir === 'up' ? 'Yukarı' : 'Aşağı' ?>"><?= icon($dir, 15) ?></button></form><?php endforeach; ?>
        <?= form_open($self, false, 'inline') ?><input type="hidden" name="action" value="delete"><input type="hidden" name="iid" value="<?= (int) $it['id'] ?>"><button class="btn danger" data-confirm="Silinsin mi?"><?= icon('trash', 15) ?> Sil</button></form></div>
    </div>
  </details>
<?php endforeach; ?>
<div class="card mt"><h2><?= e($L['new']) ?></h2>
  <?= form_open($self) ?><input type="hidden" name="action" value="save">
  <div class="row">
    <div><?= f_input($L['tit'] . ' (TR)', 'title_tr', '', ['required' => true]) ?><?= f_text($L['bod'] . ' (TR)', 'body_tr', '', ['rows' => 3]) ?></div>
    <div><?= f_input($L['tit'] . ' (EN)', 'title_en', '') ?><?= f_text($L['bod'] . ' (EN)', 'body_en', '', ['rows' => 3]) ?></div>
  </div>
  <?= f_check('Sitede göster', 'active', true) ?>
  <button class="btn primary" type="submit"><?= icon('plus', 15) ?> Ekle</button></form>
</div>
