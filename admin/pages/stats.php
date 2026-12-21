<?php
/** İstatistikler: ziyaretçi, form gönderimi, proje tıklamaları, cihaz / tarayıcı / kaynak kırılımı. */

$range = in_array((int) get('r'), [7, 30, 90], true) ? (int) get('r') : 30;
$from = date('Y-m-d', strtotime('-' . ($range - 1) . ' days'));
$days = [];
for ($i = $range - 1; $i >= 0; $i--) {
    $days[date('Y-m-d', strtotime("-$i days"))] = ['v' => 0, 'l' => 0];
}
foreach (rows("SELECT day d, COUNT(DISTINCT visitor_hash) c FROM visits WHERE kind = 'page' AND day >= ? GROUP BY day", [$from]) as $r) {
    if (isset($days[$r['d']])) $days[$r['d']]['v'] = (int) $r['c'];
}
foreach (rows('SELECT DATE(created_at) d, COUNT(*) c FROM leads WHERE created_at >= ? GROUP BY DATE(created_at)', [$from . ' 00:00:00']) as $r) {
    if (isset($days[$r['d']])) $days[$r['d']]['l'] = (int) $r['c'];
}
$visitors = array_sum(array_column($days, 'v'));
$leadsN = array_sum(array_column($days, 'l'));
$projClicks = (int) val("SELECT COUNT(*) FROM visits WHERE kind = 'project' AND day >= ?", [$from]);
$labels = array_map(fn($d) => date('d.m', strtotime($d)), array_keys($days));

$top = rows("SELECT p.title_tr t, COUNT(*) c FROM visits v JOIN projects p ON p.id = v.project_id WHERE v.kind = 'project' AND v.day >= ? GROUP BY p.id, p.title_tr ORDER BY c DESC LIMIT 8", [$from]);
$break = function (string $col) use ($from): array {
    $allowed = ['device', 'browser', 'os', 'source', 'lang'];
    if (!in_array($col, $allowed, true)) return [];
    return rows("SELECT $col k, COUNT(*) c FROM visits WHERE kind = 'page' AND day >= ? GROUP BY $col ORDER BY c DESC", [$from]);
};
$blocks = ['Cihaz' => $break('device'), 'Tarayıcı' => $break('browser'), 'İşletim sistemi' => $break('os'), 'Trafik kaynağı' => $break('source'), 'Dil' => $break('lang')];
$srcLabel = fn($k) => LEAD_SOURCES[$k] ?? ($k === 'tr' ? 'Türkçe' : ($k === 'en' ? 'English' : $k));
?>
<div class="chips"><?php foreach ([7, 30, 90] as $r): ?><a class="<?= $range === $r ? 'on' : '' ?>" href="<?= e(u(['p' => 'stats', 'r' => $r])) ?>">Son <?= $r ?> gün</a><?php endforeach; ?></div>
<div class="grid g4 mb">
  <div class="card stat"><div class="ico"><?= icon('eye', 22) ?></div><div><b><?= $visitors ?></b><span>Tekil ziyaretçi (gün bazlı)</span></div></div>
  <div class="card stat ok"><div class="ico"><?= icon('send', 22) ?></div><div><b><?= $leadsN ?></b><span>Form gönderimi</span></div></div>
  <div class="card stat"><div class="ico"><?= icon('stats', 22) ?></div><div><b>%<?= $visitors ? round($leadsN / $visitors * 100, 1) : 0 ?></b><span>Ziyaretçi → teklif oranı</span></div></div>
  <div class="card stat warn"><div class="ico"><?= icon('projects', 22) ?></div><div><b><?= $projClicks ?></b><span>Proje tıklaması</span></div></div>
</div>
<div class="grid g2 mb">
  <div class="card"><h2>Günlük ziyaretçi</h2><?= svg_line($labels, array_column($days, 'v')) ?></div>
  <div class="card"><h2>Günlük form gönderimi</h2><?= svg_bars($labels, array_column($days, 'l')) ?></div>
</div>
<div class="grid g3">
  <div class="card"><h2>En çok ziyaret edilen projeler</h2>
    <?php if (!$top): ?><p class="muted">Henüz proje tıklaması yok.</p><?php endif; $m = max(1, ...array_map(fn($r) => (int) $r['c'], $top ?: [['c' => 1]])); ?>
    <?php foreach ($top as $t): ?><div class="hbar"><span><?= e($t['t']) ?></span><div class="bar"><i style="width:<?= round($t['c'] / $m * 100) ?>%"></i></div><b><?= (int) $t['c'] ?></b></div><?php endforeach; ?></div>
  <?php foreach ($blocks as $name => $data): $sum = max(1, array_sum(array_column($data, 'c'))); ?>
    <div class="card"><h2><?= e($name) ?></h2>
      <?php if (!$data): ?><p class="muted">Veri yok.</p><?php endif; ?>
      <?php foreach ($data as $r): ?><div class="hbar"><span><?= e($srcLabel($r['k'] ?: '—')) ?></span><div class="bar"><i style="width:<?= round($r['c'] / $sum * 100) ?>%"></i></div><b>%<?= round($r['c'] / $sum * 100) ?></b></div><?php endforeach; ?></div>
  <?php endforeach; ?>
</div>
<p class="muted tiny mt">Ziyaretçi sayımı KVKK/GDPR uyumludur: ham IP saklanmaz, gün bazlı tek yönlü bir hash kullanılır. Botlar ve “Do Not Track” isteyenler sayılmaz.</p>
