<?php
/** Mail şablonları (TR/EN) + test gönderimi + son mail kayıtları. */

$tpls = rows('SELECT * FROM mail_templates ORDER BY tkey');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = post('action');
    if ($a === 'save' && row('SELECT tkey FROM mail_templates WHERE tkey = ?', [post('tkey')])) {
        q('UPDATE mail_templates SET subject_tr=?, subject_en=?, body_tr=?, body_en=? WHERE tkey=?', [
            mb_substr(post('subject_tr'), 0, 250), mb_substr(post('subject_en'), 0, 250), mb_substr((string) $_POST['body_tr'], 0, 8000), mb_substr((string) $_POST['body_en'], 0, 8000), post('tkey'),
        ]);
        log_activity('settings', 'Mail şablonu: ' . post('tkey'));
        flash('Şablon kaydedildi.');
    } elseif ($a === 'reset') {
        $def = default_mail_templates()[post('tkey')] ?? null;
        if ($def) {
            q('UPDATE mail_templates SET subject_tr=?, subject_en=?, body_tr=?, body_en=? WHERE tkey=?', [$def['subject_tr'], $def['subject_en'], $def['body_tr'], $def['body_en'], post('tkey')]);
            flash('Şablon varsayılana döndürüldü.');
        }
    } elseif ($a === 'test') {
        $to = post('to');
        [$s, $b] = mail_from_template(post('tkey'), post('tlang') === 'en' ? 'en' : 'tr', ['name' => 'Test Kullanıcı', 'email' => $to, 'phone' => '0555 000 00 00', 'company' => 'Örnek Ltd.', 'project_type' => 'Kurumsal web sitesi', 'budget' => '25.000 – 75.000 ₺', 'message' => 'Bu bir test mesajıdır.', 'lead_url' => admin_url(), 'quote_number' => 'TKL-TEST-0001']);
        [$ok, $err] = filter_var($to, FILTER_VALIDATE_EMAIL) ? send_mail($to, '[TEST] ' . $s, $b) : [false, 'Geçersiz e-posta'];
        flash($ok ? 'Test maili gönderildi: ' . $to : 'Gönderilemedi: ' . $err, $ok ? 'success' : 'danger');
    }
    redirect(u(['p' => 'mail']));
}
$log = rows('SELECT * FROM mail_log ORDER BY id DESC LIMIT 25');
?>
<div class="alert info">Kullanılabilir yer tutucular: <code>{name}</code> <code>{email}</code> <code>{phone}</code> <code>{company}</code> <code>{project_type}</code> <code>{budget}</code> <code>{message}</code> <code>{date}</code> <code>{site_name}</code> <code>{lead_url}</code> <code>{quote_number}</code>.
SMTP sunucusu “Genel ayarlar → Mail” bölümünden girilir.</div>
<?php foreach ($tpls as $t): ?>
  <details class="fold" <?= $t['tkey'] === 'lead_customer' ? 'open' : '' ?>><summary><strong><?= e($t['name']) ?></strong><span class="mono"><?= e($t['tkey']) ?></span></summary><div class="fb">
    <?= form_open(u(['p' => 'mail'])) ?><input type="hidden" name="action" value="save"><input type="hidden" name="tkey" value="<?= e($t['tkey']) ?>">
    <div class="row">
      <div><h3 class="mb">Türkçe</h3><?= f_input('Konu', 'subject_tr', $t['subject_tr'], ['id' => 's_tr_' . $t['tkey']]) ?><?= f_text('Mesaj', 'body_tr', $t['body_tr'], ['rows' => 9, 'id' => 'b_tr_' . $t['tkey']]) ?></div>
      <div><h3 class="mb">English</h3><?= f_input('Subject', 'subject_en', $t['subject_en'], ['id' => 's_en_' . $t['tkey']]) ?><?= f_text('Body', 'body_en', $t['body_en'], ['rows' => 9, 'id' => 'b_en_' . $t['tkey']]) ?></div>
    </div>
    <div class="gap"><button class="btn primary" type="submit">Kaydet</button></form>
      <?= form_open(u(['p' => 'mail']), false, 'inline') ?><input type="hidden" name="action" value="reset"><input type="hidden" name="tkey" value="<?= e($t['tkey']) ?>"><button class="btn" data-confirm="Varsayılan metne dönülsün mü?">Varsayılana dön</button></form>
      <?= form_open(u(['p' => 'mail']), false, 'inline gap') ?><input type="hidden" name="action" value="test"><input type="hidden" name="tkey" value="<?= e($t['tkey']) ?>">
        <input type="email" name="to" value="<?= e($user['email']) ?>" style="width:220px" aria-label="Test alıcısı" required><select name="tlang" style="width:auto"><option value="tr">TR</option><option value="en">EN</option></select><button class="btn"><?= icon('send', 14) ?> Test gönder</button></form></div>
  </div></details>
<?php endforeach; ?>
<div class="card mt"><h2>Son mail kayıtları</h2>
  <?php if (!$log): ?><p class="muted">Henüz mail gönderilmedi.</p><?php else: ?>
  <div class="tw"><table><thead><tr><th>Tarih</th><th>Alıcı</th><th>Konu</th><th>Durum</th></tr></thead><tbody>
  <?php foreach ($log as $m): ?><tr><td class="nowrap"><?= e(fdate($m['created_at'])) ?></td><td><?= e($m['to_email']) ?></td><td><?= e(mb_truncate($m['subject'], 60)) ?></td>
    <td><?= $m['status'] === 'sent' ? '<span class="badge" style="--c:#16a34a">Gönderildi</span>' : '<span class="badge" style="--c:#dc2626" title="' . e($m['error']) . '">Hata</span><span class="sub">' . e(mb_truncate((string) $m['error'], 80)) . '</span>' ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>
