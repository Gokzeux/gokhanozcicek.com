<?php
/** Dashboard: özet kartlar, grafikler, son aktiviteler, hatırlatmalar, sistem uyarıları. */

$today = date('Y-m-d');
$monthStart = date('Y-m-01 00:00:00');
$total = (int) val('SELECT COUNT(*) FROM leads');
$new = (int) val("SELECT COUNT(*) FROM leads WHERE status = 'new'");
$unread = (int) val('SELECT COUNT(*) FROM leads WHERE is_read = 0');
$month = (int) val('SELECT COUNT(*) FROM leads WHERE created_at >= ?', [$monthStart]);
$won = (int) val("SELECT COUNT(*) FROM leads WHERE status IN ('approved','in_progress','completed')");
$visToday = (int) val("SELECT COUNT(DISTINCT visitor_hash) FROM visits WHERE kind = 'page' AND day = ?", [$today]);
$rate = $total ? round($won / $total * 100) : 0;

// Son 30 gün teklif sayısı
$days = [];
for ($i = 29; $i >= 0; $i--) {
    $days[date('Y-m-d', strtotime("-$i days"))] = 0;
}
foreach (rows('SELECT DATE(created_at) d, COUNT(*) c FROM leads WHERE created_at >= ? GROUP BY DATE(created_at)', [date('Y-m-d 00:00:00', strtotime('-29 days'))]) as $r) {
    if (isset($days[$r['d']])) {
        $days[$r['d']] = (int) $r['c'];
    }
}
// Son 14 gün ziyaretçi
$vis = [];
for ($i = 13; $i >= 0; $i--) {
    $vis[date('Y-m-d', strtotime("-$i days"))] = 0;
}
foreach (rows("SELECT day d, COUNT(DISTINCT visitor_hash) c FROM visits WHERE kind = 'page' AND day >= ? GROUP BY day", [date('Y-m-d', strtotime('-13 days'))]) as $r) {
    if (isset($vis[$r['d']])) {
        $vis[$r['d']] = (int) $r['c'];
    }
}
$types = rows('SELECT project_type t, COUNT(*) c FROM leads GROUP BY project_type ORDER BY c DESC');
$typeMax = max(1, ...array_map(fn($r) => (int) $r['c'], $types ?: [['c' => 1]]));
$statusCounts = [];
foreach (rows('SELECT status s, COUNT(*) c FROM leads GROUP BY status') as $r) {
    $statusCounts[$r['s']] = (int) $r['c'];
}
$latest = rows('SELECT * FROM leads ORDER BY id DESC LIMIT 6');
$reminders = rows('SELECT id, name, reminder_at FROM leads WHERE reminder_done = 0 AND reminder_at IS NOT NULL ORDER BY reminder_at LIMIT 6');
$activity = rows('SELECT a.*, u.name AS uname, l.name AS lname FROM activity_log a LEFT JOIN users u ON u.id = a.user_id LEFT JOIN leads l ON l.id = a.lead_id WHERE a.lead_id IS NOT NULL ORDER BY a.id DESC LIMIT 8');
$alerts = system_alerts();

$actions = '<a class="btn" href="' . e(u(['p' => 'quote'])) . '">' . icon('quotes', 16) . ' Yeni teklif hazırla</a><a class="btn primary" href="' . e(u(['p' => 'leads'])) . '">' . icon('leads', 16) . ' Gelen talepler</a>';
?>
<?php if ($alerts): $hasDanger = (bool) array_filter($alerts, fn($x) => $x[0] === 'danger'); ?>
<details class="fold sysbox"<?= $hasDanger ? ' open' : '' ?>><summary><span><?= icon('alert', 16) ?> Yapılması önerilen <?= count($alerts) ?> ayar var</span><span class="muted tiny">göster / gizle</span></summary>
  <div class="fb">
  <?php foreach ($alerts as [$lvl, $msg, $link]): ?>
    <div class="alert sys <?= e($lvl === 'danger' ? 'danger' : $lvl) ?>"><span><?= e($msg) ?></span><?php if ($link): ?><a class="btn sm" href="<?= e($link) ?>">Git</a><?php endif; ?></div>
  <?php endforeach; ?>
  </div>
</details>
<?php endif; ?>

<div class="grid g4 mb">
  <a class="card stat warn" href="<?= e(u(['p' => 'leads', 'status' => 'new'])) ?>"><div class="ico"><?= icon('bell', 22) ?></div><div><b><?= $new ?></b><span>Yeni gelen talep</span></div></a>
  <a class="card stat bad" href="<?= e(u(['p' => 'leads', 'unread' => '1'])) ?>"><div class="ico"><?= icon('mail', 22) ?></div><div><b><?= $unread ?></b><span>Okunmamış</span></div></a>
  <div class="card stat"><div class="ico"><?= icon('alert', 22) ?></div><div><b><?= count($reminders) ?></b><span>Bekleyen hatırlatma</span></div></div>
  <div class="card stat ok"><div class="ico"><?= icon('clock', 22) ?></div><div><b><?= $month ?></b><span>Bu ay gelen talep</span></div></div>
</div>
<details class="fold mb"><summary><span>Diğer rakamlar</span><span class="muted tiny">toplam · ziyaretçi · kazanılan iş · dönüşüm</span></summary>
  <div class="fb"><div class="grid g4">
    <div class="card stat"><div class="ico"><?= icon('leads', 22) ?></div><div><b><?= $total ?></b><span>Toplam talep</span></div></div>
    <div class="card stat"><div class="ico"><?= icon('eye', 22) ?></div><div><b><?= $visToday ?></b><span>Bugünkü ziyaretçi</span></div></div>
    <div class="card stat ok"><div class="ico"><?= icon('check', 22) ?></div><div><b><?= $won ?></b><span>Kazanılan iş</span></div></div>
    <div class="card stat"><div class="ico"><?= icon('stats', 22) ?></div><div><b>%<?= $rate ?></b><span>Dönüşüm oranı</span></div></div>
  </div></div>
</details>

<div class="split">
  <div>
    <div class="card"><div class="card-h"><h2>Son 30 günde gelen talepler</h2></div><?= svg_bars(array_map(fn($d) => date('d.m', strtotime($d)), array_keys($days)), array_values($days)) ?></div>
    <div class="card"><div class="card-h"><h2>Son 14 gün ziyaretçi</h2><a class="btn sm" href="<?= e(u(['p' => 'stats'])) ?>">Detay</a></div><?= svg_line(array_map(fn($d) => date('d.m', strtotime($d)), array_keys($vis)), array_values($vis)) ?></div>
    <div class="card">
      <div class="card-h"><h2>Son gelen talepler</h2><a class="btn sm" href="<?= e(u(['p' => 'leads'])) ?>">Tümü</a></div>
      <?php if (!$latest): ?><div class="empty">Henüz teklif talebi yok. Siteden form gönderildiğinde burada görünür.</div><?php else: ?>
      <div class="tw"><table><thead><tr><th>Müşteri</th><th>Hizmet</th><th>Durum</th><th>Tarih</th></tr></thead><tbody>
        <?php foreach ($latest as $l): ?>
          <tr class="<?= $l['is_read'] ? '' : 'unread' ?>"><td><a class="nm" href="<?= e(u(['p' => 'lead', 'id' => $l['id']])) ?>"><?= e($l['name']) ?></a><span class="sub"><?= e($l['email']) ?></span></td>
          <td><?= e(PROJECT_TYPES[$l['project_type']] ?? $l['project_type']) ?></td><td><?= status_badge($l['status']) ?></td><td class="nowrap"><?= e(time_ago($l['created_at'])) ?></td></tr>
        <?php endforeach; ?></tbody></table></div>
      <?php endif; ?>
    </div>
  </div>
  <div>
    <div class="card"><h2>En çok istenen hizmetler</h2>
      <?php if (!$types): ?><p class="muted">Veri yok.</p><?php endif; ?>
      <?php foreach ($types as $t): ?><div class="hbar"><span><?= e(PROJECT_TYPES[$t['t']] ?? ($t['t'] ?: 'Belirtilmedi')) ?></span><div class="bar"><i style="width:<?= round($t['c'] / $typeMax * 100) ?>%"></i></div><b><?= (int) $t['c'] ?></b></div><?php endforeach; ?>
    </div>
    <div class="card"><h2>Durum dağılımı</h2>
      <?php foreach (LEAD_STATUSES as $k => [$lbl, $col]): $c = $statusCounts[$k] ?? 0; ?>
        <div class="hbar"><span><?= e($lbl) ?></span><div class="bar"><i style="width:<?= $total ? round($c / $total * 100) : 0 ?>%;background:<?= e($col) ?>"></i></div><b><?= $c ?></b></div>
      <?php endforeach; ?>
    </div>
    <div class="card"><div class="card-h"><h2>Yaklaşan hatırlatmalar</h2></div>
      <?php if (!$reminders): ?><p class="muted">Hatırlatma yok.</p><?php endif; ?>
      <ul class="tl"><?php foreach ($reminders as $r): $late = strtotime($r['reminder_at']) <= time(); ?>
        <li><a href="<?= e(u(['p' => 'lead', 'id' => $r['id']])) ?>"><?= e($r['name']) ?></a><small style="<?= $late ? 'color:#dc2626;font-weight:600' : '' ?>"><?= $late ? 'Gecikti · ' : '' ?><?= e(fdate($r['reminder_at'])) ?></small></li>
      <?php endforeach; ?></ul>
    </div>
    <div class="card"><h2>Son müşteri aktiviteleri</h2>
      <?php if (!$activity): ?><p class="muted">Henüz aktivite yok.</p><?php endif; ?>
      <ul class="tl"><?php foreach ($activity as $a): ?>
        <li><strong><?= e(ACTION_LABELS[$a['action']] ?? $a['action']) ?></strong> · <a href="<?= e(u(['p' => 'lead', 'id' => $a['lead_id']])) ?>"><?= e($a['lname'] ?? '#' . $a['lead_id']) ?></a>
        <small><?= e($a['uname'] ?? 'Sistem') ?> · <?= e(time_ago($a['created_at'])) ?></small></li>
      <?php endforeach; ?></ul>
    </div>
  </div>
</div>
