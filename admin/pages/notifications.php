<?php
/** Bildirimler: yeni teklif, okunmamış mesajlar, hatırlatmalar ve canlı sistem uyarıları. */

$self = u(['p' => 'notifications']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = post('action');
    if ($a === 'read_all') {
        q('UPDATE notifications SET is_read = 1');
        flash('Tüm bildirimler okundu işaretlendi.');
    } elseif ($a === 'read') {
        q('UPDATE notifications SET is_read = 1 WHERE id = ?', [(int) post('nid')]);
    } elseif ($a === 'clear') {
        q('DELETE FROM notifications WHERE is_read = 1');
        flash('Okunmuş bildirimler temizlendi.');
    }
    redirect($self);
}
$total = (int) val('SELECT COUNT(*) FROM notifications');
$pg = paginate($total, 25);
$list = rows('SELECT * FROM notifications ORDER BY id DESC LIMIT ' . (int) $pg['per'] . ' OFFSET ' . (int) $pg['offset']);
$unreadLeads = rows('SELECT id, name, created_at FROM leads WHERE is_read = 0 ORDER BY id DESC LIMIT 10');
$alerts = system_alerts();
$actions = form_open($self, false, 'inline') . '<input type="hidden" name="action" value="read_all"><button class="btn">' . icon('check', 15) . ' Hepsini okundu yap</button></form> '
    . form_open($self, false, 'inline') . '<input type="hidden" name="action" value="clear"><button class="btn" data-confirm="Okunmuş bildirimler silinsin mi?">Okunmuşları temizle</button></form>';
?>
<?php if ($alerts): ?><div class="card"><h2>Sistem uyarıları</h2>
  <?php foreach ($alerts as [$lvl, $msg, $link]): ?><div class="alert sys <?= e($lvl) ?>"><span><?= icon('alert', 16) ?> <?= e($msg) ?></span><?php if ($link): ?><a class="btn sm" href="<?= e($link) ?>">Git</a><?php endif; ?></div><?php endforeach; ?></div><?php endif; ?>
<?php if ($unreadLeads): ?><div class="card"><h2>Okunmamış mesajlar (<?= count($unreadLeads) ?>)</h2>
  <?php foreach ($unreadLeads as $l): ?><div class="filerow"><span><?= icon('mail', 16) ?></span><div class="grow"><a href="<?= e(u(['p' => 'lead', 'id' => $l['id']])) ?>"><?= e($l['name']) ?></a></div><span class="muted"><?= e(time_ago($l['created_at'])) ?></span></div><?php endforeach; ?></div><?php endif; ?>
<div class="card"><h2>Bildirim geçmişi</h2>
<?php if (!$list): ?><div class="empty">Bildirim yok.</div><?php endif; ?>
<?php foreach ($list as $n): ?>
  <div class="filerow"><span><?= icon($n['type'] === 'lead' ? 'leads' : ($n['type'] === 'system' ? 'alert' : 'bell'), 16) ?></span>
    <div class="grow"><?= $n['is_read'] ? '' : '<span class="badge" style="--c:#2563eb">Yeni</span> ' ?><?php if ($n['link']): ?><a href="<?= e($n['link']) ?>"><?= e($n['title']) ?></a><?php else: ?><?= e($n['title']) ?><?php endif; ?></div>
    <span class="muted nowrap"><?= e(time_ago($n['created_at'])) ?></span>
    <?php if (!$n['is_read']): ?><?= form_open($self, false, 'inline') ?><input type="hidden" name="action" value="read"><input type="hidden" name="nid" value="<?= (int) $n['id'] ?>"><button class="btn sm" title="Okundu"><?= icon('check', 14) ?></button></form><?php endif; ?></div>
<?php endforeach; ?><?= pager($pg, ['p' => 'notifications']) ?></div>
