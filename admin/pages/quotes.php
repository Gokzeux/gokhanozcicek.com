<?php
/** Teklif PDF listesi. */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qid = (int) post('qid');
    $a = post('action');
    $qr = row('SELECT * FROM quotes WHERE id = ?', [$qid]);
    if ($qr && $a === 'delete') {
        q('DELETE FROM quote_items WHERE quote_id = ?', [$qid]);
        q('DELETE FROM quotes WHERE id = ?', [$qid]);
        @unlink(STORAGE . '/quotes/' . preg_replace('/[^A-Za-z0-9_-]/', '', $qr['number']) . '.pdf');
        log_activity('quote', 'Silindi: ' . $qr['number'], $qr['lead_id'] ? (int) $qr['lead_id'] : null);
        flash('Teklif silindi.');
    } elseif ($qr && $a === 'duplicate') {
        $num = quote_next_number();
        q('INSERT INTO quotes (lead_id, number, lang, client_name, client_company, client_email, client_phone, client_address, currency, discount_pct, tax_pct, valid_days, delivery_time, notes, terms, status, created_by, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
            $qr['lead_id'], $num, $qr['lang'], $qr['client_name'], $qr['client_company'], $qr['client_email'], $qr['client_phone'], $qr['client_address'], $qr['currency'],
            $qr['discount_pct'], $qr['tax_pct'], $qr['valid_days'], $qr['delivery_time'], $qr['notes'], $qr['terms'], 'draft', $user['id'], now(),
        ]);
        $nid = last_id();
        foreach (rows('SELECT * FROM quote_items WHERE quote_id = ? ORDER BY sort, id', [$qid]) as $it) {
            q('INSERT INTO quote_items (quote_id, sort, title, detail, qty, unit_price) VALUES (?,?,?,?,?,?)', [$nid, $it['sort'], $it['title'], $it['detail'], $it['qty'], $it['unit_price']]);
        }
        flash('Teklif kopyalandı: ' . $num);
        redirect(u(['p' => 'quote', 'id' => $nid]));
    } elseif ($qr && $a === 'status' && isset(QUOTE_STATUSES[post('status')])) {
        q('UPDATE quotes SET status = ? WHERE id = ?', [post('status'), $qid]);
        flash('Durum güncellendi.');
    }
    redirect(u(['p' => 'quotes']));
}

$st = get('status');
$where = isset(QUOTE_STATUSES[$st]) ? 'WHERE q.status = ?' : '';
$par = $where ? [$st] : [];
$total = (int) val("SELECT COUNT(*) FROM quotes q $where", $par);
$pg = paginate($total, 20);
$list = rows("SELECT q.* FROM quotes q $where ORDER BY q.id DESC LIMIT " . (int) $pg['per'] . ' OFFSET ' . (int) $pg['offset'], $par);
$actions = '<a class="btn primary" href="' . e(u(['p' => 'quote'])) . '">' . icon('plus', 16) . ' Yeni teklif</a>';
?>
<div class="chips">
  <a class="<?= $st === '' ? 'on' : '' ?>" href="<?= e(u(['p' => 'quotes'])) ?>">Tümü</a>
  <?php foreach (QUOTE_STATUSES as $k => [$lbl]): ?><a class="<?= $st === $k ? 'on' : '' ?>" href="<?= e(u(['p' => 'quotes', 'status' => $k])) ?>"><?= e($lbl) ?></a><?php endforeach; ?>
</div>
<div class="card">
<?php if (!$list): ?><div class="empty">Henüz teklif yok. “Yeni teklif” ile profesyonel bir teklif PDF’i hazırlayın.</div><?php else: ?>
<div class="tw"><table>
  <thead><tr><th>No</th><th>Müşteri</th><th>Tutar</th><th>Durum</th><th>Tarih</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $r):
      $tt = quote_totals(rows('SELECT * FROM quote_items WHERE quote_id = ?', [$r['id']]), (float) $r['discount_pct'], (float) $r['tax_pct']);
      [$sl, $sc] = QUOTE_STATUSES[$r['status']] ?? [$r['status'], '#64748b']; ?>
    <tr>
      <td><a href="<?= e(u(['p' => 'quote', 'id' => $r['id']])) ?>"><strong><?= e($r['number']) ?></strong></a></td>
      <td><?= e($r['client_name']) ?><span class="sub"><?= e($r['client_company'] ?: $r['client_email']) ?></span><?php if ($r['lead_id']): ?><span class="sub"><a href="<?= e(u(['p' => 'lead', 'id' => $r['lead_id']])) ?>">Müşteri kaydı →</a></span><?php endif; ?></td>
      <td class="nowrap"><strong><?= e(money($tt['total'], $r['currency'])) ?></strong></td>
      <td><span class="badge" style="--c:<?= e($sc) ?>"><?= e($sl) ?></span></td>
      <td class="nowrap"><?= e(fdate($r['created_at'], false)) ?></td>
      <td><div class="acts">
        <a class="btn sm" href="download.php?t=quote&id=<?= (int) $r['id'] ?>" target="_blank" title="PDF önizle"><?= icon('eye', 14) ?></a>
        <a class="btn sm" href="<?= e(u(['p' => 'quote', 'id' => $r['id']])) ?>" title="Düzenle"><?= icon('edit', 14) ?></a>
        <?= form_open('', false, 'inline') ?><input type="hidden" name="action" value="duplicate"><input type="hidden" name="qid" value="<?= (int) $r['id'] ?>"><button class="btn sm" title="Kopyala">⧉</button></form>
        <?= form_open('', false, 'inline') ?><input type="hidden" name="action" value="delete"><input type="hidden" name="qid" value="<?= (int) $r['id'] ?>"><button class="btn sm danger" data-confirm="Teklif silinsin mi?" title="Sil"><?= icon('trash', 14) ?></button></form>
      </div></td>
    </tr>
  <?php endforeach; ?></tbody></table></div>
  <?= pager($pg, ['p' => 'quotes'] + ($st ? ['status' => $st] : [])) ?>
<?php endif; ?>
</div>
