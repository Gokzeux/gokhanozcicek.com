<?php
/** Kayıtlar (Süper Admin): giriş denemeleri, panel işlemleri, mailler. Kilitli IP'leri açma. */

$tab = in_array(get('tab'), ['login', 'activity', 'mail'], true) ? get('tab') : 'login';
$self = u(['p' => 'logs', 'tab' => $tab]);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'unlock_ip') {
    q('DELETE FROM login_attempts WHERE success = 0 AND ip = ?', [post('ip')]);
    flash('IP kilidi kaldırıldı.');
    redirect($self);
}
$tables = ['login' => 'login_attempts', 'activity' => 'activity_log', 'mail' => 'mail_log'];
$total = (int) val('SELECT COUNT(*) FROM ' . $tables[$tab]);
$pg = paginate($total, 30);
$lim = ' ORDER BY id DESC LIMIT ' . (int) $pg['per'] . ' OFFSET ' . (int) $pg['offset'];
$since = date('Y-m-d H:i:s', time() - LOCK_MINUTES * 60);
$locked = rows('SELECT ip, COUNT(*) c FROM login_attempts WHERE success = 0 AND created_at > ? GROUP BY ip HAVING COUNT(*) >= ?', [$since, MAX_FAILS]);
?>
<div class="tabs"><?php foreach (['login' => 'Giriş kayıtları', 'activity' => 'Panel işlemleri', 'mail' => 'Mail kayıtları'] as $k => $t): ?><a class="<?= $tab === $k ? 'on' : '' ?>" href="<?= e(u(['p' => 'logs', 'tab' => $k])) ?>"><?= e($t) ?></a><?php endforeach; ?></div>
<?php foreach ($locked as $l): ?><div class="alert warning alert sys"><span><?= icon('shield', 16) ?> <span class="mono"><?= e($l['ip']) ?></span> adresi <?= (int) $l['c'] ?> başarısız denemeyle geçici kilitli.</span>
  <?= form_open($self, false, 'inline') ?><input type="hidden" name="action" value="unlock_ip"><input type="hidden" name="ip" value="<?= e($l['ip']) ?>"><button class="btn sm">Kilidi aç</button></form></div><?php endforeach; ?>
<div class="card"><div class="tw"><table>
<?php if ($tab === 'login'): $r = rows('SELECT * FROM login_attempts' . $lim); ?>
  <thead><tr><th>Tarih</th><th>E-posta</th><th>IP</th><th>Sonuç</th><th>Not</th><th>Tarayıcı</th></tr></thead><tbody>
  <?php foreach ($r as $x): ?><tr><td class="nowrap"><?= e(fdate($x['created_at'])) ?></td><td><?= e($x['email']) ?></td><td class="mono"><?= e($x['ip']) ?></td>
    <td><?= $x['success'] ? '<span class="badge" style="--c:#16a34a">Başarılı</span>' : '<span class="badge" style="--c:#dc2626">Başarısız</span>' ?></td><td><?= e($x['note']) ?></td><td class="muted tiny"><?= e(mb_truncate((string) $x['user_agent'], 50)) ?></td></tr><?php endforeach; ?>
<?php elseif ($tab === 'activity'): $r = rows('SELECT a.*, u.name uname FROM activity_log a LEFT JOIN users u ON u.id = a.user_id' . str_replace('ORDER BY id', 'ORDER BY a.id', $lim)); ?>
  <thead><tr><th>Tarih</th><th>Kullanıcı</th><th>İşlem</th><th>Detay</th><th>IP</th></tr></thead><tbody>
  <?php foreach ($r as $x): ?><tr><td class="nowrap"><?= e(fdate($x['created_at'])) ?></td><td><?= e($x['uname'] ?? 'Sistem / ziyaretçi') ?></td><td><?= e(ACTION_LABELS[$x['action']] ?? $x['action']) ?></td>
    <td><?= $x['lead_id'] ? '<a href="' . e(u(['p' => 'lead', 'id' => $x['lead_id']])) . '">#' . (int) $x['lead_id'] . '</a> ' : '' ?><?= e(mb_truncate((string) $x['detail'], 90)) ?></td><td class="mono"><?= e($x['ip']) ?></td></tr><?php endforeach; ?>
<?php else: $r = rows('SELECT * FROM mail_log' . $lim); ?>
  <thead><tr><th>Tarih</th><th>Alıcı</th><th>Konu</th><th>Durum</th></tr></thead><tbody>
  <?php foreach ($r as $x): ?><tr><td class="nowrap"><?= e(fdate($x['created_at'])) ?></td><td><?= e($x['to_email']) ?></td><td><?= e(mb_truncate($x['subject'], 70)) ?></td>
    <td><?= $x['status'] === 'sent' ? '<span class="badge" style="--c:#16a34a">Gönderildi</span>' : '<span class="badge" style="--c:#dc2626">Hata</span> <span class="muted tiny">' . e(mb_truncate((string) $x['error'], 90)) . '</span>' ?></td></tr><?php endforeach; ?>
<?php endif; ?>
  </tbody></table></div><?php if (!$r): ?><div class="empty">Kayıt yok.</div><?php endif; ?><?= pager($pg, ['p' => 'logs', 'tab' => $tab]) ?></div>
