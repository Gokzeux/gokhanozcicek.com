<?php
/**
 * Hizmet kataloğu: teklif sayfasında listelenen hizmetler ve fiyatları.
 * Sıralama: sürükle-bırak veya ok düğmeleri. Teklifte hizmet seçilince fiyat otomatik gelir.
 */
catalog_ready();
$self = u(['p' => 'catalog']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = post('action');
    $cid = (int) post('cid');
    if ($a === 'reorder') {
        save_order('catalog_services', array_map('intval', (array) ($_POST['ids'] ?? [])));
        json_out(['ok' => true]);
    } elseif ($a === 'move') {
        $ids = array_map('intval', array_column(rows('SELECT id FROM catalog_services ORDER BY sort, id'), 'id'));
        $i = array_search($cid, $ids, true);
        $j = post('dir') === 'up' ? $i - 1 : $i + 1;
        if ($i !== false && isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            save_order('catalog_services', $ids);
        }
    } elseif ($a === 'toggle') {
        q('UPDATE catalog_services SET active = 1 - active WHERE id = ?', [$cid]);
    } elseif ($a === 'delete') {
        q('DELETE FROM catalog_services WHERE id = ?', [$cid]);
        log_activity('catalog', 'Hizmet silindi');
        flash('Hizmet silindi.');
    } elseif ($a === 'save') {
        $price = round(max(0, (float) str_replace(',', '.', post('price', '0'))), 2);
        $vals = [mb_substr(post('title_tr'), 0, 250), mb_substr(post('title_en'), 0, 250), mb_substr(post('detail_tr'), 0, 2000), mb_substr(post('detail_en'), 0, 2000), $price, post('active') === '1' ? 1 : 0];
        if ($vals[0] === '') {
            flash('Hizmet adı (TR) gerekli.', 'danger');
            redirect($cid ? u(['p' => 'catalog', 'edit' => $cid]) : $self);
        }
        if ($cid && val('SELECT COUNT(*) FROM catalog_services WHERE id = ?', [$cid])) {
            q('UPDATE catalog_services SET title_tr=?, title_en=?, detail_tr=?, detail_en=?, price=?, active=? WHERE id=?', [...$vals, $cid]);
            log_activity('catalog', 'Hizmet güncellendi: ' . $vals[0]);
            flash('Hizmet kaydedildi.');
        } else {
            $sort = (int) val('SELECT COALESCE(MAX(sort),0) FROM catalog_services') + 1;
            q('INSERT INTO catalog_services (title_tr, title_en, detail_tr, detail_en, price, active, sort, created_at) VALUES (?,?,?,?,?,?,?,?)', [...$vals, $sort, now()]);
            log_activity('catalog', 'Hizmet eklendi: ' . $vals[0]);
            flash('Hizmet eklendi.');
        }
    }
    redirect($self);
}

$edit = ($eid = (int) get('edit')) ? row('SELECT * FROM catalog_services WHERE id = ?', [$eid]) : null;
$list = rows('SELECT * FROM catalog_services ORDER BY sort, id');
$cur = ['TRY' => '₺', 'USD' => '$', 'EUR' => '€'][(string) setting('quote_currency', 'TRY')] ?? '';
$d = $edit ?: ['id' => 0, 'title_tr' => '', 'title_en' => '', 'detail_tr' => '', 'detail_en' => '', 'price' => '', 'active' => 1];
?>
<div class="split">
  <div class="card">
    <h2>Hizmetler</h2>
    <?php if (!$list): ?><div class="empty">Henüz hizmet yok. Sağdan ekleyin.</div><?php else: ?>
    <p class="muted">Sırayı sürükleyerek veya oklarla değiştirin; teklif ekranındaki liste aynı sırayla gelir. Fiyat, teklifte hizmet seçilince otomatik doldurulur.</p>
    <div class="tw"><table>
      <thead><tr><th></th><th>Hizmet</th><th>Fiyat</th><th>Durum</th><th></th></tr></thead>
      <tbody data-sortable data-url="<?= e($self) ?>">
      <?php foreach ($list as $c): ?>
        <tr class="srow" data-id="<?= (int) $c['id'] ?>">
          <td class="handle" title="Sürükle"><?= icon('drag', 18) ?></td>
          <td><a href="<?= e(u(['p' => 'catalog', 'edit' => $c['id']])) ?>"><strong><?= e($c['title_tr']) ?></strong></a><span class="sub"><?= e($c['title_en']) ?></span></td>
          <td style="white-space:nowrap"><strong><?= e(number_format((float) $c['price'], 2, ',', '.')) ?> <?= e($cur) ?></strong></td>
          <td><?= $c['active'] ? '<span class="badge" style="--c:#16a34a">Aktif</span>' : '<span class="badge" style="--c:#64748b">Pasif</span>' ?></td>
          <td><div class="acts">
            <?php foreach (['up', 'down'] as $dir): ?><?= form_open($self, false, 'inline') ?><input type="hidden" name="action" value="move"><input type="hidden" name="cid" value="<?= (int) $c['id'] ?>"><input type="hidden" name="dir" value="<?= $dir ?>"><button class="btn sm" title="<?= $dir === 'up' ? 'Yukarı' : 'Aşağı' ?>"><?= icon($dir, 14) ?></button></form><?php endforeach; ?>
            <?= form_open($self, false, 'inline') ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="cid" value="<?= (int) $c['id'] ?>"><button class="btn sm" title="Aktif / pasif"><?= icon('eye', 14) ?></button></form>
            <a class="btn sm" href="<?= e(u(['p' => 'catalog', 'edit' => $c['id']])) ?>" title="Düzenle"><?= icon('edit', 14) ?></a>
            <?= form_open($self, false, 'inline') ?><input type="hidden" name="action" value="delete"><input type="hidden" name="cid" value="<?= (int) $c['id'] ?>"><button class="btn sm danger" data-confirm="Hizmet silinsin mi? (Mevcut tekliflerdeki kalemler etkilenmez.)" title="Sil"><?= icon('trash', 14) ?></button></form>
          </div></td>
        </tr>
      <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </div>
  <div class="card">
    <h2><?= $edit ? 'Hizmeti düzenle' : 'Yeni hizmet' ?></h2>
    <?= form_open($self) ?><input type="hidden" name="action" value="save"><input type="hidden" name="cid" value="<?= (int) $d['id'] ?>">
      <?= f_input('Hizmet adı (TR)', 'title_tr', $d['title_tr'], ['required' => true, 'maxlength' => 250]) ?>
      <?= f_input('Hizmet adı (EN)', 'title_en', $d['title_en'], ['maxlength' => 250, 'help' => 'İngilizce PDF’lerde kullanılır; boşsa Türkçe adı kullanılır.']) ?>
      <?= f_text('Açıklama (TR)', 'detail_tr', $d['detail_tr'], ['rows' => 2, 'maxlength' => 2000]) ?>
      <?= f_text('Açıklama (EN)', 'detail_en', $d['detail_en'], ['rows' => 2, 'maxlength' => 2000]) ?>
      <?= f_input('Birim fiyat (' . $cur . ')', 'price', $d['price'] === '' ? '' : (string) (float) $d['price'], ['type' => 'number', 'min' => 0, 'step' => '0.01', 'required' => true]) ?>
      <?= f_check('Teklif listesinde göster', 'active', (bool) $d['active']) ?>
      <div class="gap mt"><button class="btn primary" type="submit"><?= $edit ? 'Kaydet' : icon('plus', 15) . ' Ekle' ?></button><?php if ($edit): ?><a class="btn" href="<?= e($self) ?>">Vazgeç</a><?php endif; ?></div>
    </form>
  </div>
</div>
