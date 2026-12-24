<?php
/** Profilim: ad, şifre değiştirme, 2 adımlı doğrulama (TOTP), son girişler. */

$self = u(['p' => 'profile']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = post('action');
    if ($a === 'name' && post('name') !== '') {
        q('UPDATE users SET name = ? WHERE id = ?', [mb_substr(post('name'), 0, 120), $user['id']]);
        flash('Profil güncellendi.');
    } elseif ($a === 'password') {
        $cur = (string) ($_POST['current'] ?? '');
        $new = (string) ($_POST['new'] ?? '');
        if (!password_verify($cur, $user['password_hash'])) {
            flash('Mevcut şifre hatalı.', 'danger');
        } elseif ($new !== (string) ($_POST['new2'] ?? '')) {
            flash('Yeni şifreler eşleşmiyor.', 'danger');
        } elseif ($err = password_policy_error($new)) {
            flash($err, 'danger');
        } elseif (password_verify($new, $user['password_hash'])) {
            flash('Yeni şifre eskisiyle aynı olamaz.', 'danger');
        } else {
            q('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            remember_forget((int) $user['id'], true);
            session_regenerate_id(true);
            log_activity('password', 'Şifre değiştirildi');
            flash('Şifreniz değiştirildi.');
            redirect(u(['p' => 'dashboard']));
        }
    } elseif ($a === '2fa_start') {
        $_SESSION['totp_setup'] = totp_new_secret();
    } elseif ($a === '2fa_confirm' && !empty($_SESSION['totp_setup'])) {
        if (totp_verify($_SESSION['totp_setup'], post('code'))) {
            q('UPDATE users SET totp_secret = ? WHERE id = ?', [encrypt_value($_SESSION['totp_setup']), $user['id']]);
            unset($_SESSION['totp_setup']);
            log_activity('security', '2FA etkinleştirildi');
            flash('2 adımlı doğrulama etkinleştirildi.');
        } else {
            flash('Kod hatalı, tekrar deneyin.', 'danger');
        }
    } elseif ($a === '2fa_disable') {
        if (password_verify((string) ($_POST['current'] ?? ''), $user['password_hash'])) {
            q('UPDATE users SET totp_secret = NULL WHERE id = ?', [$user['id']]);
            log_activity('security', '2FA kapatıldı');
            flash('2 adımlı doğrulama kapatıldı.');
        } else {
            flash('Şifre hatalı.', 'danger');
        }
    }
    redirect($self);
}
$user = current_user();
$setup = $_SESSION['totp_setup'] ?? null;
$logins = rows('SELECT * FROM login_attempts WHERE email = ? ORDER BY id DESC LIMIT 8', [$user['email']]);
?>
<?php if ($user['must_change_password']): ?><div class="alert warning">Güvenliğiniz için şifrenizi şimdi değiştirmeniz gerekiyor.</div><?php endif; ?>
<div class="grid g2">
  <div>
    <div class="card"><h2>Şifre değiştir</h2>
      <?= form_open($self) ?><input type="hidden" name="action" value="password">
      <?= f_input('Mevcut şifre', 'current', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
      <?= f_input('Yeni şifre', 'new', '', ['type' => 'password', 'required' => true, 'minlength' => 10, 'autocomplete' => 'new-password', 'help' => 'En az 10 karakter; büyük harf, küçük harf ve rakam içermeli.']) ?>
      <?= f_input('Yeni şifre (tekrar)', 'new2', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
      <button class="btn primary" type="submit">Şifreyi değiştir</button></form></div>
    <div class="card"><h2>Profil</h2>
      <?= form_open($self) ?><input type="hidden" name="action" value="name"><?= f_input('Ad soyad', 'name', $user['name'], ['required' => true]) ?>
      <p class="muted">E-posta: <?= e($user['email']) ?> · Rol: <?= e(ROLES[$user['role']] ?? $user['role']) ?></p><button class="btn" type="submit">Kaydet</button></form></div>
  </div>
  <div>
    <div class="card"><h2>2 adımlı doğrulama (2FA)</h2>
      <?php if ($user['totp_secret']): ?>
        <p><span class="badge" style="--c:#16a34a">Etkin</span> Girişte doğrulama uygulamasından kod istenir.</p>
        <?= form_open($self) ?><input type="hidden" name="action" value="2fa_disable"><?= f_input('Kapatmak için şifreniz', 'current', '', ['type' => 'password', 'required' => true]) ?><button class="btn danger" type="submit">2FA’yı kapat</button></form>
      <?php elseif ($setup): ?>
        <p>Google Authenticator, Microsoft Authenticator veya benzeri bir uygulamada “anahtar girerek ekle” seçeneğiyle bu kodu girin:</p>
        <p><code style="font-size:15px;letter-spacing:.08em"><?= e(implode(' ', str_split($setup, 4))) ?></code> <button class="btn sm" type="button" data-copy="<?= e($setup) ?>">Kopyala</button></p>
        <p class="muted tiny">Tür: Zaman tabanlı · Hesap: <?= e($user['email']) ?></p>
        <?= form_open($self) ?><input type="hidden" name="action" value="2fa_confirm"><?= f_input('Uygulamadaki 6 haneli kod', 'code', '', ['inputmode' => 'numeric', 'maxlength' => 7, 'required' => true, 'autocomplete' => 'off']) ?><button class="btn primary" type="submit">Doğrula ve etkinleştir</button></form>
      <?php else: ?>
        <p class="muted">Şifre çalınsa bile hesabınızı korur. Önerilir.</p>
        <?= form_open($self) ?><input type="hidden" name="action" value="2fa_start"><button class="btn primary" type="submit"><?= icon('shield', 15) ?> Kurulumu başlat</button></form>
      <?php endif; ?></div>
    <div class="card"><h2>Son giriş hareketleri</h2>
      <ul class="tl"><?php foreach ($logins as $l): ?><li><strong><?= $l['success'] ? 'Başarılı giriş' : 'Başarısız deneme' ?></strong><small><?= e(fdate($l['created_at'])) ?> · <span class="mono"><?= e($l['ip']) ?></span></small></li><?php endforeach; ?></ul></div>
  </div>
</div>
