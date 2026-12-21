<?php
/** Teklif / müşteri listesi: filtre, arama, durum sekmeleri, toplu işlem, CSV dışa aktarma. */

// ---- Toplu işlemler (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'bulk') {
    $ids = array_values(array_filter(array_map('intval', (array) ($_POST['ids'] ?? []))));
    $do = post('do');
    if (!$ids) {
        flash('Önce kayıt seçin.', 'warning');
    } else {
        $in = implode(',', array_fill(0, count($ids), '?'));
        if ($do === 'read') {
            q("UPDATE leads SET is_read = 1 WHERE id IN ($in)", $ids);
            flash(count($ids) . ' kayıt okundu olarak işaretlendi.');
        } elseif ($do === 'unread') {
            q("UPDATE leads SET is_read = 0 WHERE id IN ($in)", $ids);
            flash(count($ids) . ' kayıt okunmadı yapıldı.');
        } elseif (str_starts_with($do, 'st_') && isset(LEAD_STATUSES[substr($do, 3)])) {
            q("UPDATE leads SET status = ?, updated_at = ? WHERE id IN ($in)", [substr($do, 3), now(), ...$ids]);
            foreach ($ids as $i) {
                log_activity('status', 'Toplu: ' . LEAD_STATUSES[substr($do, 3)][0], $i);
            }
            flash(count($ids) . ' kaydın durumu güncellendi.');
        } elseif ($do === 'delete') {
            foreach ($ids as $i) {
                delete_lead($i);
            }
            flash(count($ids) . ' kayıt silindi.');
        }
    }
    redirect(u(array_diff_key($_GET, ['page' => 1])));
}

// ---- Filtreler
$f = [
    'status' => get('status'), 'source' => get('source'), 'type' => get('type'), 'q' => get('q'),
    'from' => get('from'), 'to' => get('to'), 'unread' => get('unread'), 'reminder' => get('reminder'),
];
$where = ['1=1'];
$par = [];
if (isset(LEAD_STATUSES[$f['status']])) { $where[] = 'status = ?'; $par[] = $f['status']; }
if (isset(LEAD_SOURCES[$f['source']])) { $where[] = 'source = ?'; $par[] = $f['source']; }
if (isset(PROJECT_TYPES[$f['type']])) { $where[] = 'project_type = ?'; $par[] = $f['type']; }
if ($f['q'] !== '') {
    $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $f['q']) . '%';
    $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ? OR company LIKE ? OR message LIKE ?)';
    array_push($par, $like, $like, $like, $like, $like);
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['from'])) { $where[] = 'created_at >= ?'; $par[] = $f['from'] . ' 00:00:00'; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['to'])) { $where[] = 'created_at <= ?'; $par[] = $f['to'] . ' 23:59:59'; }
if ($f['unread'] === '1') { $where[] = 'is_read = 0'; }
if ($f['reminder'] === '1') { $where[] = 'reminder_done = 0 AND reminder_at IS NOT NULL AND reminder_at <= ?'; $par[] = now(); }
$W = implode(' AND ', $where);

// ---- CSV dışa aktarma
if (get('export') === '1') {
    $all = rows("SELECT * FROM leads WHERE $W ORDER BY id DESC", $par);
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="teklifler-' . date('Ymd') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['ID', 'Tarih', 'Ad soyad', 'E-posta', 'Telefon', 'Firma', 'Proje türü', 'Bütçe', 'Durum', 'Kaynak', 'IP', 'Cihaz', 'Mesaj'], ';');
    $safe = fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : $v;   // CSV/Excel formül enjeksiyonu koruması
    foreach ($all as $l) {
        fputcsv($o, array_map($safe, [$l['id'], $l['created_at'], $l['name'], $l['email'], $l['phone'], $l['company'], PROJECT_TYPES[$l['project_type']] ?? $l['project_type'], BUDGETS[$l['budget']] ?? '', LEAD_STATUSES[$l['status']][0] ?? $l['status'], LEAD_SOURCES[$l['source']] ?? $l['source'], $l['ip'], $l['device'], str_replace(["\r", "\n"], ' ', (string) $l['message'])]), ';');
    }
    exit;
}

$total = (int) val("SELECT COUNT(*) FROM leads WHERE $W", $par);
$pg = paginate($total, 20);
$list = rows("SELECT * FROM leads WHERE $W ORDER BY id DESC LIMIT " . (int) $pg['per'] . ' OFFSET ' . (int) $pg['offset'], $par);

$counts = [];
foreach (rows('SELECT status s, COUNT(*) c FROM leads GROUP BY status') as $r) {
    $counts[$r['s']] = (int) $r['c'];
}
$allCount = array_sum($counts);
$qs = array_filter($f, fn($v) => $v !== '');
$actions = '<a class="btn" href="' . e(u(['export' => 1] + $qs + ['p' => 'leads'])) . '">' . icon('download', 16) . ' CSV indir</a>';
?>
<div class="chips">
  <a class="<?= $f['status'] === '' ? 'on' : '' ?>" href="<?= e(u(['p' => 'leads'])) ?>">Tümü<i><?= $allCount ?></i></a>
  <?php foreach (LEAD_STATUSES as $k => [$lbl]): ?>
    <a class="<?= $f['status'] === $k ? 'on' : '' ?>" href="<?= e(u(['p' => 'leads', 'status' => $k])) ?>"><?= e($lbl) ?><i><?= $counts[$k] ?? 0 ?></i></a>
  <?php endforeach; ?>
</div>

<div class="card">
  <form method="get" class="filters">
    <input type="hidden" name="p" value="leads"><?php if ($f['status']): ?><input type="hidden" name="status" value="<?= e($f['status']) ?>"><?php endif; ?>
    <?= f_input('Ara', 'q', $f['q'], ['type' => 'search', 'placeholder' => 'Ad, e-posta, telefon, firma…']) ?>
    <?= f_select('Hizmet', 'type', ['' => 'Tümü'] + PROJECT_TYPES, $f['type']) ?>
    <?= f_select('Kaynak', 'source', ['' => 'Tümü'] + LEAD_SOURCES, $f['source']) ?>
    <?= f_input('Başlangıç', 'from', $f['from'], ['type' => 'date']) ?>
    <?= f_input('Bitiş', 'to', $f['to'], ['type' => 'date']) ?>
    <label class="chk"><input type="checkbox" name="unread" value="1" <?= $f['unread'] === '1' ? 'checked' : '' ?>> Okunmamış</label>
    <label class="chk"><input type="checkbox" name="reminder" value="1" <?= $f['reminder'] === '1' ? 'checked' : '' ?>> Hatırlatma zamanı gelen</label>
    <button class="btn primary" type="submit">Filtrele</button><a class="btn" href="<?= e(u(['p' => 'leads'])) ?>">Temizle</a>
  </form>

  <?php if (!$list): ?><div class="empty">Bu filtreyle eşleşen kayıt yok.</div><?php else: ?>
  <?= form_open(u(['p' => 'leads'] + $qs)) ?><input type="hidden" name="action" value="bulk">
  <div class="tw"><table>
    <thead><tr><th><input type="checkbox" data-check-all aria-label="Hepsini seç"></th><th>Müşteri</th><th>İletişim</th><th>Hizmet / Bütçe</th><th>Durum</th><th>Kaynak</th><th>Tarih</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $l): $wa = lead_whatsapp_link($l); ?>
      <tr class="<?= $l['is_read'] ? '' : 'unread' ?>">
        <td><input type="checkbox" name="ids[]" value="<?= (int) $l['id'] ?>" aria-label="Seç"></td>
        <td><a class="nm" href="<?= e(u(['p' => 'lead', 'id' => $l['id']])) ?>"><?= e($l['name']) ?></a><span class="sub"><?= e($l['company'] ?: '—') ?></span></td>
        <td><?= e($l['email']) ?><span class="sub"><?= e($l['phone'] ?: '—') ?></span></td>
        <td><?= e(PROJECT_TYPES[$l['project_type']] ?? $l['project_type']) ?><span class="sub"><?= e(BUDGETS[$l['budget']] ?? '') ?></span></td>
        <td><?= status_badge($l['status']) ?><?php if ($l['reminder_at'] && !$l['reminder_done']): ?><span class="sub" title="Hatırlatma"><?= icon('clock', 13) ?> <?= e(fdate($l['reminder_at'])) ?></span><?php endif; ?></td>
        <td><?= e(LEAD_SOURCES[$l['source']] ?? $l['source']) ?></td>
        <td class="nowrap"><?= e(fdate($l['created_at'])) ?></td>
        <td><div class="acts">
          <?php if ($wa): ?><a class="btn sm" href="<?= e($wa) ?>" target="_blank" rel="noopener" title="WhatsApp"><?= icon('whatsapp', 15) ?></a><?php endif; ?>
          <a class="btn sm" href="<?= e(u(['p' => 'lead', 'id' => $l['id']])) ?>" title="Aç"><?= icon('eye', 15) ?></a>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="gap mt">
    <select name="do" aria-label="Toplu işlem" style="width:auto">
      <option value="">Toplu işlem…</option><option value="read">Okundu işaretle</option><option value="unread">Okunmadı işaretle</option>
      <?php foreach (LEAD_STATUSES as $k => [$lbl]): ?><option value="st_<?= e($k) ?>">Durum: <?= e($lbl) ?></option><?php endforeach; ?>
      <option value="delete">Seçilenleri sil</option>
    </select>
    <button class="btn" type="submit" data-confirm="Seçili kayıtlara bu işlem uygulansın mı?">Uygula</button>
  </div>
  </form>
  <?= pager($pg, ['p' => 'leads'] + $qs) ?>
  <?php endif; ?>
</div>
