<?php
/** Genel ayarlar: marka, iletişim, sosyal medya, görseller, footer, SMTP, WhatsApp, teklif varsayılanları. */

$self = u(['p' => 'settings']);
const URL_KEYS = ['github', 'linkedin', 'instagram', 'twitter', 'youtube'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'smtp_test') {
        [$ok, $err] = send_mail($user['email'], 'SMTP test – ' . setting('site_name'), "Bu bir SMTP test mesajıdır.\nAyarlarınız doğru çalışıyor.");
        flash($ok ? 'Test maili ' . $user['email'] . ' adresine gönderildi.' : 'SMTP hatası: ' . $err, $ok ? 'success' : 'danger');
        redirect($self . '#mail');
    }
    $errors = [];
    $text = ['site_name' => 100, 'tagline' => 200, 'address' => 300, 'tax_info' => 300, 'footer_tr' => 500, 'footer_en' => 500, 'mail_from_name' => 100,
        'smtp_host' => 150, 'smtp_user' => 190, 'wa_template_tr' => 500, 'wa_template_en' => 500, 'quote_terms_tr' => 3000, 'quote_terms_en' => 3000];
    foreach ($text as $k => $max) {
        set_setting($k, mb_substr(post($k), 0, $max));
    }
    // E-posta alanları
    foreach (['email', 'notify_email', 'mail_from'] as $k) {
        $v = post($k);
        if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "$k geçerli bir e-posta değil.";
        } else {
            set_setting($k, $v);
        }
    }
    set_setting('phone', mb_substr(preg_replace('/[^0-9+()\-\s]/', '', post('phone')), 0, 30));
    set_setting('whatsapp', preg_replace('/\D/', '', post('whatsapp')));
    foreach (URL_KEYS as $k) {
        $v = post($k);
        if ($v !== '' && !preg_match('#^https?://#i', $v)) {
            $errors[] = ucfirst($k) . ' bağlantısı http(s):// ile başlamalı.';
        } else {
            set_setting($k, mb_substr($v, 0, 300));
        }
    }
    set_setting('default_lang', post('default_lang') === 'en' ? 'en' : 'tr');
    set_setting('smtp_port', (string) max(1, min(65535, (int) post('smtp_port', '587'))));
    set_setting('smtp_secure', in_array(post('smtp_secure'), ['tls', 'ssl', 'none'], true) ? post('smtp_secure') : 'tls');
    if ($_POST['smtp_pass'] !== '') {            // boş bırakılırsa eski şifre korunur
        set_setting('smtp_pass', encrypt_value((string) $_POST['smtp_pass']));
    }
    set_setting('quote_currency', in_array(post('quote_currency'), ['TRY', 'USD', 'EUR'], true) ? post('quote_currency') : 'TRY');
    set_setting('quote_tax', (string) max(0, min(100, (float) post('quote_tax', '0'))));
    set_setting('quote_valid_days', (string) max(1, min(365, (int) post('quote_valid_days', '15'))));
    foreach (['respect_dnt', 'auto_reply_enabled', 'admin_notify_enabled'] as $k) {
        set_setting($k, post($k) === '1' ? '1' : '0');
    }
    // Görseller
    foreach (['logo' => 'logo', 'profile_photo' => 'profile'] as $k => $field) {
        [$ok, $img] = save_public_image($field . '_file', 'branding');
        if (!$ok) {
            $errors[] = $img;
        } elseif ($img) {
            delete_public_file((string) setting($k));
            set_setting($k, $img);
        } elseif (post('remove_' . $k) === '1') {
            delete_public_file((string) setting($k));
            set_setting($k, '');
        }
    }
    log_activity('settings', 'Genel ayarlar kaydedildi');
    foreach ($errors as $er) {
        flash($er, 'danger');
    }
    if (!$errors) {
        flash('Ayarlar kaydedildi.');
    }
    redirect($self);
}

$s = fn($k, $d = '') => (string) setting($k, $d);
$has = fn($k) => $s($k) !== '';
?>
<?= form_open($self, true) ?>
<div class="card" id="general"><h2>Genel</h2>
  <div class="row"><?= f_input('Site / marka adı', 'site_name', $s('site_name'), ['required' => true]) ?><?= f_input('Slogan', 'tagline', $s('tagline')) ?></div>
  <?= f_select('Varsayılan site dili', 'default_lang', ['tr' => 'Türkçe', 'en' => 'English'], $s('default_lang', 'tr')) ?>
</div>
<div class="card"><h2>İletişim bilgileri</h2>
  <div class="row3 row"><?= f_input('Telefon', 'phone', $s('phone')) ?><?= f_input('WhatsApp (ülke kodlu, sadece rakam)', 'whatsapp', $s('whatsapp'), ['placeholder' => '905xxxxxxxxx']) ?><?= f_input('Genel e-posta', 'email', $s('email'), ['type' => 'email']) ?></div>
  <div class="row"><?= f_input('Adres (teklif PDF’inde görünür)', 'address', $s('address')) ?><?= f_input('Vergi bilgisi (PDF)', 'tax_info', $s('tax_info'), ['placeholder' => 'Vergi Dairesi / No']) ?></div>
</div>
<div class="card"><h2>Sosyal medya</h2>
  <div class="row"><?php foreach (URL_KEYS as $k): ?><?= f_input(ucfirst($k), $k, $s($k), ['type' => 'url', 'placeholder' => 'https://…']) ?><?php endforeach; ?></div>
</div>
<div class="card"><h2>Görseller</h2>
  <div class="row">
    <?php foreach (['logo' => ['Logo', 'logo'], 'profile_photo' => ['Profil fotoğrafı', 'profile']] as $k => [$lbl, $fld]): ?>
      <div><span class="lbl"><?= e($lbl) ?></span>
        <img class="preview" id="pv_<?= $k ?>" src="<?= $has($k) ? '../' . e($s($k)) : '' ?>" alt="" <?= $has($k) ? '' : 'hidden' ?>>
        <div class="fld"><input type="file" name="<?= $fld ?>_file" accept="image/jpeg,image/png,image/webp,image/avif" data-preview="#pv_<?= $k ?>"><small>Boşsa sitedeki mevcut görsel kullanılır.</small></div>
        <?php if ($has($k)): ?><?= f_check('Kaldır', 'remove_' . $k, false) ?><?php endif; ?></div>
    <?php endforeach; ?>
  </div>
</div>
<div class="card"><h2>Footer</h2>
  <div class="row"><?= f_text('Footer metni (TR)', 'footer_tr', $s('footer_tr'), ['rows' => 2, 'help' => 'Boşsa “© yıl Ad” kullanılır.']) ?><?= f_text('Footer text (EN)', 'footer_en', $s('footer_en'), ['rows' => 2]) ?></div>
</div>
<div class="card" id="mail"><h2>Mail (SMTP)</h2>
  <div class="row3 row"><?= f_input('SMTP sunucu', 'smtp_host', $s('smtp_host'), ['placeholder' => 'smtp.gmail.com']) ?><?= f_input('Port', 'smtp_port', $s('smtp_port', '587'), ['type' => 'number']) ?><?= f_select('Şifreleme', 'smtp_secure', ['tls' => 'STARTTLS (587)', 'ssl' => 'SSL (465)', 'none' => 'Yok'], $s('smtp_secure', 'tls')) ?></div>
  <div class="row"><?= f_input('Kullanıcı adı', 'smtp_user', $s('smtp_user'), ['autocomplete' => 'off']) ?><?= f_input('Şifre', 'smtp_pass', '', ['type' => 'password', 'autocomplete' => 'new-password', 'placeholder' => $has('smtp_pass') ? '•••••••• (değiştirmek için yazın)' : '', 'help' => 'Veritabanında şifreli (AES-256-GCM) saklanır. Gmail için “Uygulama şifresi” kullanın.']) ?></div>
  <div class="row3 row"><?= f_input('Gönderen adres', 'mail_from', $s('mail_from'), ['type' => 'email', 'placeholder' => 'info@alanadiniz.com']) ?><?= f_input('Gönderen adı', 'mail_from_name', $s('mail_from_name')) ?><?= f_input('Yeni teklif bildirimi alıcısı', 'notify_email', $s('notify_email'), ['type' => 'email']) ?></div>
  <?= f_check('Müşteriye otomatik “talebiniz alındı” maili gönder', 'auto_reply_enabled', $s('auto_reply_enabled', '1') === '1') ?>
  <?= f_check('Bana “yeni teklif geldi” maili gönder', 'admin_notify_enabled', $s('admin_notify_enabled', '1') === '1') ?>
  <p class="muted tiny">Ayarları kaydettikten sonra “SMTP’yi test et” düğmesini kullanın.</p>
</div>
<div class="card"><h2>WhatsApp mesaj şablonu</h2>
  <div class="row"><?= f_text('Türkçe', 'wa_template_tr', $s('wa_template_tr', DEFAULT_WA_TEMPLATE_TR), ['rows' => 2, 'help' => '{name} müşteri adıyla değişir.']) ?><?= f_text('English', 'wa_template_en', $s('wa_template_en', DEFAULT_WA_TEMPLATE_EN), ['rows' => 2]) ?></div>
</div>
<div class="card"><h2>Teklif PDF varsayılanları</h2>
  <div class="row3 row"><?= f_select('Para birimi', 'quote_currency', ['TRY' => 'TL', 'USD' => 'USD', 'EUR' => 'EUR'], $s('quote_currency', 'TRY')) ?><?= f_input('KDV %', 'quote_tax', $s('quote_tax', '20'), ['type' => 'number', 'step' => '0.01']) ?><?= f_input('Geçerlilik (gün)', 'quote_valid_days', $s('quote_valid_days', '15'), ['type' => 'number']) ?></div>
  <div class="row"><?= f_text('Varsayılan şartlar (TR)', 'quote_terms_tr', $s('quote_terms_tr'), ['rows' => 4]) ?><?= f_text('Default terms (EN)', 'quote_terms_en', $s('quote_terms_en'), ['rows' => 4]) ?></div>
</div>
<div class="card"><h2>Gizlilik</h2><?= f_check('“Do Not Track” isteyen ziyaretçileri istatistiğe dahil etme', 'respect_dnt', $s('respect_dnt', '1') === '1') ?></div>
<div class="gap mt"><button class="btn primary" type="submit">Tüm ayarları kaydet</button></div>
</form>
<?= form_open($self, false, 'mt') ?><input type="hidden" name="action" value="smtp_test"><button class="btn" type="submit"><?= icon('send', 15) ?> SMTP’yi test et (<?= e($user['email']) ?>)</button></form>
