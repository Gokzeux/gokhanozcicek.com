<?php
/** Proje (portföy) listesi: sürükle-bırak / ok ile sıralama, aktif-pasif, silme. */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = post('action');
    $pid = (int) post('pid');
    if ($a === 'reorder') {
        save_order('projects', array_map('intval', (array) ($_POST['ids'] ?? [])));
        log_activity('project', 'Sıralama değişti');
        json_out(['ok' => true]);
    } elseif ($a === 'move') {
        $ids = array_map('intval', array_column(rows('SELECT id FROM projects ORDER BY sort, id'), 'id'));
        $i = array_search($pid, $ids, true);
        $j = post('dir') === 'up' ? $i - 1 : $i + 1;
        if ($i !== false && isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            save_order('projects', $ids);
        }
    } elseif ($a === 'toggle') {
        q('UPDATE projects SET active = 1 - active WHERE id = ?', [$pid]);
    } elseif ($a === 'delete') {
        $pr = row('SELECT * FROM projects WHERE id = ?', [$pid]);
        if ($pr) {
            delete_public_file($pr['image']);
            q('DELETE FROM projects WHERE id = ?', [$pid]);
            q('UPDATE visits SET project_id = NULL WHERE project_id = ?', [$pid]);
            log_activity('project', 'Silindi: ' . $pr['title_tr']);
            flash('Proje silindi.');
        }
    }
    redirect(u(['p' => 'projects']));
}

$list = rows('SELECT p.*, (SELECT COUNT(*) FROM visits v WHERE v.project_id = p.id) AS clicks FROM projects p ORDER BY p.sort, p.id');
$actions = '<a class="btn primary" href="' . e(u(['p' => 'project'])) . '">' . icon('plus', 16) . ' Yeni proje</a>';
?>
<div class="card">
<?php if (!$list): ?><div class="empty">Henüz proje yok.</div><?php else: ?>
<p class="muted">Sırayı değiştirmek için satırları sürükleyin veya okları kullanın. Değişiklik sitede anında yansır.</p>
<div class="tw"><table>
  <thead><tr><th></th><th>Görsel</th><th>Proje</th><th>Etiketler</th><th>Tıklama</th><th>Durum</th><th></th></tr></thead>
  <tbody data-sortable data-url="<?= e(u(['p' => 'projects'])) ?>">
  <?php foreach ($list as $pr): ?>
    <tr class="srow" data-id="<?= (int) $pr['id'] ?>">
      <td class="handle" title="Sürükle"><?= icon('drag', 18) ?></td>
      <td><?php if ($pr['image']): ?><img class="thumb" src="../<?= e($pr['image']) ?>" alt=""><?php else: ?><span class="thumb" style="display:grid;place-items:center;color:#94a3b8"><?= e(mb_substr($pr['title_tr'], 0, 1)) ?></span><?php endif; ?></td>
      <td><a href="<?= e(u(['p' => 'project', 'id' => $pr['id']])) ?>"><strong><?= e($pr['title_tr']) ?></strong></a><span class="sub"><?= e($pr['title_en']) ?></span></td>
      <td><?php foreach (array_filter(array_map('trim', explode(',', $pr['tags']))) as $tg): ?><span class="pill"><?= e($tg) ?></span> <?php endforeach; ?></td>
      <td><?= (int) $pr['clicks'] ?></td>
      <td><?= $pr['active'] ? '<span class="badge" style="--c:#16a34a">Yayında</span>' : '<span class="badge" style="--c:#64748b">Gizli</span>' ?></td>
      <td><div class="acts">
        <?php foreach (['up' => 'up', 'down' => 'down'] as $dir => $ic): ?>
          <?= form_open('', false, 'inline') ?><input type="hidden" name="action" value="move"><input type="hidden" name="pid" value="<?= (int) $pr['id'] ?>"><input type="hidden" name="dir" value="<?= $dir ?>"><button class="btn sm" title="<?= $dir === 'up' ? 'Yukarı' : 'Aşağı' ?>"><?= icon($ic, 14) ?></button></form>
        <?php endforeach; ?>
        <?= form_open('', false, 'inline') ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="pid" value="<?= (int) $pr['id'] ?>"><button class="btn sm" title="Göster / gizle"><?= icon('eye', 14) ?></button></form>
        <a class="btn sm" href="<?= e(u(['p' => 'project', 'id' => $pr['id']])) ?>" title="Düzenle"><?= icon('edit', 14) ?></a>
        <?= form_open('', false, 'inline') ?><input type="hidden" name="action" value="delete"><input type="hidden" name="pid" value="<?= (int) $pr['id'] ?>"><button class="btn sm danger" data-confirm="Proje kalıcı olarak silinsin mi?" title="Sil"><?= icon('trash', 14) ?></button></form>
      </div></td>
    </tr>
  <?php endforeach; ?></tbody></table></div>
<?php endif; ?>
</div>
