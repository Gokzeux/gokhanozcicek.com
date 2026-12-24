<?php
/** Müşteri / teklif detayı: durum, notlar, hatırlatma, dosyalar, mail, WhatsApp, teklif PDF'leri, zaman çizelgesi. */

$id = (int) get('id');
$lead = row('SELECT * FROM leads WHERE id = ?', [$id]);
if (!$lead) {
    flash('Kayıt bulunamadı.', 'danger');
    redirect(u(['p' => 'leads']));
}
$self = u(['p' => 'lead', 'id' => $id]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = post('action');
    switch ($a) {
        case 'status':
            $st = post('status');
            if (isset(LEAD_STATUSES[$st])) {
                q('UPDATE leads SET status = ?, updated_at = ? WHERE id = ?', [$st, now(), $id]);
                log_activity('status', LEAD_STATUSES[$lead['status']][0] . ' → ' . LEAD_STATUSES[$st][0], $id);
                flash('Durum güncellendi.');
            }
            break;

        case 'edit':
            $email = post('email');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || post('name') === '') {
                flash('Ad ve geçerli bir e-posta gerekli.', 'danger');
                break;
            }
            q('UPDATE leads SET name=?, email=?, phone=?, company=?, project_type=?, budget=?, source=?, lang=?, updated_at=? WHERE id=?', [
                mb_substr(post('name'), 0, 150), $email, mb_substr(post('phone'), 0, 40), mb_substr(post('company'), 0, 150),
                isset(PROJECT_TYPES[post('project_type')]) ? post('project_type') : 'other', isset(BUDGETS[post('budget')]) ? post('budget') : '',
                isset(LEAD_SOURCES[post('source')]) ? post('source') : 'other', post('lang') === 'en' ? 'en' : 'tr', now(), $id,
            ]);
            log_activity('lead_edit', 'Müşteri bilgileri düzenlendi', $id);
            flash('Bilgiler kaydedildi.');
            break;

        case 'note':
            $note = post('note');
            if ($note !== '') {
                q('INSERT INTO lead_notes (lead_id, user_id, note, created_at) VALUES (?,?,?,?)', [$id, $user['id'], mb_substr($note, 0, 5000), now()]);
                log_activity('note', mb_truncate($note, 80), $id);
                flash('Not eklendi.');
            }
            break;

        case 'note_del':
            q('DELETE FROM lead_notes WHERE id = ? AND lead_id = ?', [(int) post('nid'), $id]);
            flash('Not silindi.');
            break;

        case 'reminder':
            $r = post('reminder_at');
            if ($r === '') {
                q('UPDATE leads SET reminder_at = NULL, reminder_done = 0 WHERE id = ?', [$id]);
                flash('Hatırlatma kaldırıldı.');
            } elseif (($ts = strtotime($r)) !== false) {
                q('UPDATE leads SET reminder_at = ?, reminder_done = 0 WHERE id = ?', [date('Y-m-d H:i:s', $ts), $id]);
                log_activity('reminder', fdate(date('Y-m-d H:i:s', $ts)), $id);
                flash('Hatırlatma ayarlandı.');
            }
            break;

        case 'reminder_done':
            q('UPDATE leads SET reminder_done = 1 WHERE id = ?', [$id]);
            flash('Hatırlatma tamamlandı olarak işaretlendi.');
            break;

        case 'upload':
            $isQuote = post('kind') === 'quote';
            $allowed = $isQuote ? ['pdf' => DOC_TYPES['pdf']] : DOC_TYPES + IMAGE_TYPES;
            [$ok, $res, $orig, $size] = save_upload($_FILES['file'] ?? [], STORAGE . '/leadfiles', $allowed, 10_485_760);
            if ($ok) {
                q('INSERT INTO lead_files (lead_id, user_id, orig_name, stored_name, size, kind, created_at) VALUES (?,?,?,?,?,?,?)', [$id, $user['id'], mb_substr(basename($orig), 0, 250), $res, $size, $isQuote ? 'quote' : 'file', now()]);
                log_activity('file', ($isQuote ? 'Teklif PDF: ' : '') . $orig, $id);
                if ($isQuote && post('mark_quoted') === '1' && in_array($lead['status'], ['new', 'contacted'], true)) {
                    q("UPDATE leads SET status = 'quoted', updated_at = ? WHERE id = ?", [now(), $id]);
                }
                flash('Dosya yüklendi.');
            } else {
                flash($res, 'danger');
            }
            break;

        case 'file_del':
            $fr = row('SELECT * FROM lead_files WHERE id = ? AND lead_id = ?', [(int) post('fid'), $id]);
            if ($fr) {
                @unlink(STORAGE . '/leadfiles/' . basename($fr['stored_name']));
                q('DELETE FROM lead_files WHERE id = ?', [$fr['id']]);
                log_activity('file_del', $fr['orig_name'], $id);
                flash('Dosya silindi.');
            }
            break;

        case 'mail':
            $to = post('to');
            $subject = post('subject');
            $body = (string) ($_POST['body'] ?? '');
            if (!filter_var($to, FILTER_VALIDATE_EMAIL) || $subject === '' || trim($body) === '') {
                flash('Alıcı, konu ve mesaj gerekli.', 'danger');
                break;
            }
            $att = [];
            foreach ((array) ($_POST['att_files'] ?? []) as $fid) {
                $fr = row('SELECT * FROM lead_files WHERE id = ? AND lead_id = ?', [(int) $fid, $id]);
                if ($fr) {
                    $att[] = ['path' => STORAGE . '/leadfiles/' . basename($fr['stored_name']), 'name' => $fr['orig_name']];
                }
            }
            foreach ((array) ($_POST['att_quotes'] ?? []) as $qid) {
                $qr = row('SELECT * FROM quotes WHERE id = ? AND lead_id = ?', [(int) $qid, $id]);
                if ($qr && ($path = quote_pdf_file((int) $qr['id']))) {
                    $att[] = ['path' => $path, 'name' => $qr['number'] . '.pdf'];
                }
            }
            [$ok, $err] = send_mail($to, $subject, $body, $att, (string) (setting('notify_email') ?: setting('email')), $id);
            if ($ok) {
                log_activity('mail', $subject, $id);
                if ($lead['status'] === 'new') {
                    q("UPDATE leads SET status = 'contacted', updated_at = ? WHERE id = ?", [now(), $id]);
                }
                flash('Mail gönderildi.');
            } else {
                flash('Mail gönderilemedi: ' . $err, 'danger');
            }
            break;

        case 'delete':
            delete_lead($id);
            flash('Kayıt silindi.');
            redirect(u(['p' => 'leads']));
    }
    redirect($self);
}

// Açılınca okundu say
if (!$lead['is_read']) {
    q('UPDATE leads SET is_read = 1 WHERE id = ?', [$id]);
    q('UPDATE notifications SET is_read = 1 WHERE link = ?', ['?p=lead&id=' . $id]);
    $lead['is_read'] = 1;
}

$notes = rows('SELECT n.*, u.name uname FROM lead_notes n LEFT JOIN users u ON u.id = n.user_id WHERE n.lead_id = ? ORDER BY n.id DESC', [$id]);
$files = rows('SELECT * FROM lead_files WHERE lead_id = ? ORDER BY id DESC', [$id]);
$quotes = rows('SELECT * FROM quotes WHERE lead_id = ? ORDER BY id DESC', [$id]);
$timeline = rows('SELECT a.*, u.name uname FROM activity_log a LEFT JOIN users u ON u.id = a.user_id WHERE a.lead_id = ? ORDER BY a.id DESC LIMIT 30', [$id]);
$mails = rows('SELECT * FROM mail_log WHERE lead_id = ? ORDER BY id DESC LIMIT 10', [$id]);
$waNum = wa_number((string) $lead['phone']);
$waLink = lead_whatsapp_link($lead);
$waText = $waLink ? render_template($lead['lang'] === 'en' ? (string) setting('wa_template_en', DEFAULT_WA_TEMPLATE_EN) : (string) setting('wa_template_tr', DEFAULT_WA_TEMPLATE_TR), ['name' => $lead['name'], 'project_type' => '']) : '';

// Mail şablonları (istemci tarafında doldurulur)
$tpls = [];
foreach (['followup', 'lead_customer', 'quote_send'] as $tk) {
    [$s, $b] = mail_from_template($tk, $lead['lang'], lead_vars($lead) + ['quote_number' => $quotes[0]['number'] ?? '']);
    if ($s !== '') {
        $tpls[$tk] = ['subject' => $s, 'body' => $b];
    }
}
$title = $lead['name'];
$actions = '<a class="btn" href="' . e(u(['p' => 'leads'])) . '">← Listeye dön</a>'
    . '<a class="btn primary" href="' . e(u(['p' => 'quote', 'lead' => $id])) . '">' . icon('quotes', 16) . ' Teklif PDF hazırla</a>';
?>
<div class="split">
  <div>
    <div class="card">
      <div class="card-h"><h2><?= e($lead['name']) ?> <?= status_badge($lead['status']) ?></h2>
        <div class="gap">
          <?php if ($waLink): ?><a class="btn ok sm" id="wa-link" data-base="https://wa.me/<?= e($waNum) ?>" href="<?= e($waLink) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 15) ?> WhatsApp</a><?php endif; ?>
          <a class="btn sm" href="mailto:<?= e($lead['email']) ?>"><?= icon('mail', 15) ?> E-posta</a>
          <?php if ($lead['phone']): ?><a class="btn sm" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $lead['phone'])) ?>">Ara</a><?php endif; ?>
        </div></div>
      <dl class="dl">
        <dt>E-posta</dt><dd><?= e($lead['email']) ?></dd>
        <dt>Telefon</dt><dd><?= e($lead['phone'] ?: '—') ?></dd>
        <dt>Firma</dt><dd><?= e($lead['company'] ?: '—') ?></dd>
        <dt>Proje türü</dt><dd><?= e(PROJECT_TYPES[$lead['project_type']] ?? $lead['project_type']) ?></dd>
        <dt>Bütçe</dt><dd><?= e(BUDGETS[$lead['budget']] ?? '—') ?></dd>
        <dt>Tarih</dt><dd><?= e(fdate($lead['created_at'])) ?></dd>
        <dt>Kaynak</dt><dd><?= e(LEAD_SOURCES[$lead['source']] ?? $lead['source']) ?><?= $lead['referrer'] ? ' <span class="muted">(' . e($lead['referrer']) . ')</span>' : '' ?></dd>
        <dt>IP / Cihaz</dt><dd><span class="mono"><?= e($lead['ip']) ?></span> · <?= e($lead['device']) ?> <span class="muted tiny" title="<?= e($lead['user_agent']) ?>">(<?= e(parse_ua($lead['user_agent'])['browser']) ?>, <?= e(parse_ua($lead['user_agent'])['os']) ?>)</span></dd>
        <dt>Dil</dt><dd><?= strtoupper(e($lead['lang'])) ?></dd>
      </dl>
      <h3 class="mt mb">Açıklama</h3>
      <div class="msgbox"><?= e($lead['message']) ?></div>
      <details class="fold mt"><summary>Bilgileri düzenle <?= icon('edit', 15) ?></summary><div class="fb">
        <?= form_open($self) ?><input type="hidden" name="action" value="edit">
        <div class="row"><?= f_input('Ad soyad', 'name', $lead['name'], ['required' => true]) ?><?= f_input('E-posta', 'email', $lead['email'], ['type' => 'email', 'required' => true]) ?></div>
        <div class="row"><?= f_input('Telefon', 'phone', $lead['phone']) ?><?= f_input('Firma', 'company', $lead['company']) ?></div>
        <div class="row3 row"><?= f_select('Proje türü', 'project_type', PROJECT_TYPES, $lead['project_type']) ?><?= f_select('Bütçe', 'budget', BUDGETS, $lead['budget']) ?><?= f_select('Kaynak', 'source', LEAD_SOURCES, $lead['source']) ?></div>
        <?= f_select('Müşteri dili (otomatik mail dili)', 'lang', ['tr' => 'Türkçe', 'en' => 'English'], $lead['lang']) ?>
        <button class="btn primary" type="submit">Kaydet</button></form></div></details>
    </div>

    <details class="card cfold"<?= (false) ? ' open' : '' ?>><summary>Mail gönder</summary><div class="cfb">
      <?= form_open($self, false) ?><input type="hidden" name="action" value="mail">
      <div class="row"><?= f_input('Alıcı', 'to', $lead['email'], ['type' => 'email', 'required' => true]) ?>
        <div class="fld"><label for="mail-tpl">Şablon</label><select id="mail-tpl" data-tpls="<?= e(json_encode($tpls, JSON_UNESCAPED_UNICODE)) ?>"><option value="">— Şablon seç —</option>
          <option value="followup">Takip maili</option><option value="lead_customer">Talep alındı</option><option value="quote_send">Teklif gönderimi</option></select></div></div>
      <?= f_input('Konu', 'subject', '', ['required' => true, 'maxlength' => 200]) ?>
      <?= f_text('Mesaj', 'body', '', ['rows' => 7, 'required' => true]) ?>
      <?php if ($files || $quotes): ?><div class="fld"><span class="lbl">Ekler</span>
        <?php foreach ($quotes as $qq): ?><label class="chk"><input type="checkbox" name="att_quotes[]" value="<?= (int) $qq['id'] ?>"> <span><?= icon('quotes', 14) ?> <?= e($qq['number']) ?>.pdf (oluşturulan teklif)</span></label><?php endforeach; ?>
        <?php foreach ($files as $ff): ?><label class="chk"><input type="checkbox" name="att_files[]" value="<?= (int) $ff['id'] ?>"> <span><?= icon('clip', 14) ?> <?= e($ff['orig_name']) ?></span></label><?php endforeach; ?></div><?php endif; ?>
      <button class="btn primary" type="submit"><?= icon('send', 15) ?> Gönder</button></form>
    </div></details>

    <div class="card">
      <h2>Notlar</h2>
      <?= form_open($self) ?><input type="hidden" name="action" value="note"><?= f_text('Yeni not', 'note', '', ['rows' => 3, 'required' => true, 'placeholder' => 'Görüşme özeti, istekler, sonraki adım…']) ?><button class="btn primary sm" type="submit"><?= icon('plus', 14) ?> Not ekle</button></form>
      <div class="mt">
      <?php foreach ($notes as $n): ?>
        <div class="note"><?= nl2br(e($n['note'])) ?><small><?= e($n['uname'] ?? '—') ?> · <?= e(fdate($n['created_at'])) ?>
          <?= form_open($self, false, 'inline') ?><input type="hidden" name="action" value="note_del"><input type="hidden" name="nid" value="<?= (int) $n['id'] ?>"><button class="btn-link" style="display:inline;width:auto;color:#b91c1c" data-confirm="Not silinsin mi?">Sil</button></form></small></div>
      <?php endforeach; if (!$notes): ?><p class="muted">Henüz not yok.</p><?php endif; ?>
      </div>
    </div>
  </div>

  <div>
    <div class="card">
      <h2>Durum</h2>
      <?= form_open($self) ?><input type="hidden" name="action" value="status">
      <?= f_select('Durumu değiştir', 'status', array_map(fn($s) => $s[0], LEAD_STATUSES), $lead['status']) ?>
      <button class="btn primary block" type="submit">Güncelle</button></form>
    </div>

    <details class="card cfold"<?= (!empty($lead['reminder_at'])) ? ' open' : '' ?>><summary>Hatırlatma <?= $lead['reminder_at'] ? '<span class="hint">' . e(fdate($lead['reminder_at'])) . '</span>' : '' ?></summary><div class="cfb">
      <?php if ($lead['reminder_at']): $late = strtotime($lead['reminder_at']) <= time() && !$lead['reminder_done']; ?>
        <p><?= icon('clock', 16) ?> <strong><?= e(fdate($lead['reminder_at'])) ?></strong>
        <?= $lead['reminder_done'] ? '<span class="badge" style="--c:#16a34a">Tamamlandı</span>' : ($late ? '<span class="badge" style="--c:#dc2626">Gecikti</span>' : '<span class="badge" style="--c:#d97706">Bekliyor</span>') ?></p>
        <?php if (!$lead['reminder_done']): ?><?= form_open($self) ?><input type="hidden" name="action" value="reminder_done"><button class="btn sm ok" type="submit"><?= icon('check', 14) ?> Tamamlandı</button></form><?php endif; ?>
      <?php endif; ?>
      <?= form_open($self) ?><input type="hidden" name="action" value="reminder">
      <?= f_input('Yeni hatırlatma tarihi', 'reminder_at', $lead['reminder_at'] ? date('Y-m-d\TH:i', strtotime($lead['reminder_at'])) : '', ['type' => 'datetime-local', 'help' => 'Boş bırakıp kaydederseniz hatırlatma silinir.']) ?>
      <button class="btn block" type="submit">Kaydet</button></form>
    </div></details>

    <?php if ($waLink): ?>
    <details class="card cfold"<?= (false) ? ' open' : '' ?>><summary>WhatsApp mesajı</summary><div class="cfb">
      <?= f_text('Gönderilecek metin', 'wa_text', $waText, ['id' => 'wa-text', 'rows' => 3, 'help' => 'Metni düzenleyin; yukarıdaki WhatsApp düğmesi güncel metinle açılır.']) ?>
    </div></details>
    <?php endif; ?>

    <div class="card">
      <div class="card-h"><h2>Teklifler</h2><a class="btn sm" href="<?= e(u(['p' => 'quote', 'lead' => $id])) ?>"><?= icon('plus', 14) ?> Yeni</a></div>
      <?php foreach ($quotes as $qq): $t = quote_totals(rows('SELECT * FROM quote_items WHERE quote_id = ?', [$qq['id']]), (float) $qq['discount_pct'], (float) $qq['tax_pct']); ?>
        <div class="filerow"><div class="grow"><a href="<?= e(u(['p' => 'quote', 'id' => $qq['id']])) ?>"><?= e($qq['number']) ?></a><span class="sub muted"><?= e(money($t['total'], $qq['currency'])) ?> · <?= e(fdate($qq['created_at'], false)) ?></span></div>
        <a class="btn sm" href="download.php?t=quote&id=<?= (int) $qq['id'] ?>" target="_blank" title="PDF"><?= icon('download', 14) ?></a></div>
      <?php endforeach; if (!$quotes): ?><p class="muted">Bu müşteri için teklif yok.</p><?php endif; ?>
    </div>

    <details class="card cfold"<?= ((bool) $files) ? ' open' : '' ?>><summary>Dosyalar <span class="hint"><?= count($files) ?></span></summary><div class="cfb">
      <?php foreach ($files as $ff): ?>
        <div class="filerow"><span><?= icon($ff['kind'] === 'quote' ? 'quotes' : 'clip', 16) ?></span>
          <div class="grow"><?= e($ff['orig_name']) ?><span class="sub muted"><?= $ff['kind'] === 'quote' ? 'Teklif PDF · ' : '' ?><?= e(round($ff['size'] / 1024)) ?> KB · <?= e(fdate($ff['created_at'])) ?></span></div>
          <a class="btn sm" href="download.php?t=file&id=<?= (int) $ff['id'] ?>" title="İndir"><?= icon('download', 14) ?></a>
          <?= form_open($self, false, 'inline') ?><input type="hidden" name="action" value="file_del"><input type="hidden" name="fid" value="<?= (int) $ff['id'] ?>"><button class="btn sm danger" data-confirm="Dosya silinsin mi?" title="Sil"><?= icon('trash', 14) ?></button></form></div>
      <?php endforeach; if (!$files): ?><p class="muted">Dosya yok.</p><?php endif; ?>
      <?= form_open($self, true, 'mt') ?><input type="hidden" name="action" value="upload">
      <div class="fld"><label for="f_file">Dosya yükle (PDF, Office, görsel, zip – en fazla 10 MB)</label><input type="file" id="f_file" name="file" required></div>
      <?= f_select('Tür', 'kind', ['file' => 'Genel dosya', 'quote' => 'Teklif PDF (sadece .pdf)'], 'file') ?>
      <?= f_check('Teklif PDF ise durumu "Teklif gönderildi" yap', 'mark_quoted', false) ?>
      <button class="btn block" type="submit"><?= icon('upload', 15) ?> Yükle</button></form>
    </div></details>

    <details class="card cfold"<?= (false) ? ' open' : '' ?>><summary>Geçmiş (zaman çizelgesi)</summary><div class="cfb">
      <ul class="tl">
        <?php foreach ($timeline as $t): ?><li><strong><?= e(ACTION_LABELS[$t['action']] ?? $t['action']) ?></strong><?= $t['detail'] !== '' ? ' · ' . e(mb_truncate($t['detail'], 70)) : '' ?><small><?= e($t['uname'] ?? 'Sistem') ?> · <?= e(fdate($t['created_at'])) ?></small></li><?php endforeach; ?>
        <?php foreach ($mails as $m): ?><li><strong>Mail <?= $m['status'] === 'sent' ? 'gönderildi' : 'HATA' ?></strong> · <?= e(mb_truncate($m['subject'], 50)) ?><small><?= e($m['to_email']) ?> · <?= e(fdate($m['created_at'])) ?><?= $m['error'] ? ' · ' . e($m['error']) : '' ?></small></li><?php endforeach; ?>
        <li><strong>Teklif talebi alındı</strong><small><?= e(fdate($lead['created_at'])) ?></small></li>
      </ul>
    </div></details>

    <details class="card cfold"<?= (false) ? ' open' : '' ?>><summary>Kaydı silme</summary><div class="cfb">
      <?= form_open($self) ?><input type="hidden" name="action" value="delete"><button class="btn danger block" data-confirm="Bu müşteri kaydı, notları ve dosyaları kalıcı olarak silinsin mi?"><?= icon('trash', 15) ?> Kaydı sil</button></form>
    </div></details>
  </div>
</div>
