<?php
/**
 * Profil: herkes kendi profilini düzenler (fotoğraf, bilgiler, şifre, 2FA); ?id= ile diğer ekip üyelerinin profili salt okunur görülür.
 * 2 adımlı doğrulaması açık hesaplar "doğrulanmış" (mavi tik) olur.
 */

$self = u(['p' => 'profile']);
$viewId = (int) get('id');
$isSelf = !$viewId || $viewId === (int) $user['id'];
if (!$isSelf) {
    $profile = row('SELECT * FROM users WHERE id = ?', [$viewId]);
    if (!$profile) {
        flash('Kullanıcı bulunamadı.', 'danger');
        redirect($self);
    }
}
if ($isSelf && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = post('action');
    if ($a === 'profile') {
        if (post('name') === '') {
            flash('Ad soyad gerekli.', 'danger');
        } else {
            [$ok, $img] = save_public_image('avatar', 'avatars');
            if (!$ok) {
                flash($img, 'danger');
            } else {
                $avatar = $user['avatar'] ?? null;
                if ($img) {
                    delete_public_file($avatar);
                    $avatar = $img;
                } elseif (post('remove_avatar') === '1') {
                    delete_public_file($avatar);
                    $avatar = null;
                }
                q('UPDATE users SET name = ?, job_title = ?, phone = ?, bio = ?, avatar = ? WHERE id = ?', [
                    mb_substr(post('name'), 0, 120), mb_substr(post('job_title'), 0, 120), mb_substr(post('phone'), 0, 40), mb_substr((string) ($_POST['bio'] ?? ''), 0, 500), $avatar, $user['id'],
                ]);
                flash('Profiliniz güncellendi.');
            }
        }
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
$profile = $isSelf ? $user : $profile;
$title = $isSelf ? 'Profilim' : $profile['name'];
$setup = $isSelf ? ($_SESSION['totp_setup'] ?? null) : null;
$logins = $isSelf ? rows('SELECT * FROM login_attempts WHERE email = ? ORDER BY id DESC LIMIT 8', [$user['email']]) : [];
if (!$isSelf && can('users')) {
    $actions = '<a class="btn" href="' . e(u(['p' => 'users'])) . '#u' . (int) $profile['id'] . '">Kullanıcıyı yönet</a>';
}
if (!$isSelf) {
    $actions = ($actions ?? '') . '<a class="btn" href="' . e(u(['p' => 'profile'])) . '">Profilim</a>';
}
?>
<div class="card pro-head">
  <div class="pro-av"><?= avatar_html($profile, 112) ?></div>
  <div class="pro-info">
    <h2><?= e($profile['name']) ?><?= is_verified($profile) ? verified_badge(24) : '' ?></h2>
    <p class="muted"><?= e($profile['job_title'] ?: (ROLES[$profile['role']] ?? $profile['role'])) ?> · <span class="presence <?= user_online($profile) ? 'on' : '' ?>"><?= e(presence_text($profile)) ?></span></p>
    <?php if (!empty($profile['bio'])): ?><p><?= nl2br(e($profile['bio'])) ?></p><?php endif; ?>
    <p class="muted tiny"><?= e($profile['email']) ?><?= !empty($profile['phone']) ? ' · ' . e($profile['phone']) : '' ?> · <?= e(ROLES[$profile['role']] ?? $profile['role']) ?> · Üyelik: <?= e(fdate($profile['created_at'], false)) ?></p>
    <?php if (is_verified($profile)): ?><p class="vnote ok"><?= verified_badge(16) ?> Doğrulanmış hesap: 2 adımlı doğrulama etkin.</p>
    <?php elseif ($isSelf): ?><p class="vnote">2 adımlı doğrulamayı etkinleştirin, profilinizde <?= verified_badge(14) ?> doğrulanmış işareti görünsün. <a href="#twofa">Şimdi kur →</a></p><?php endif; ?>
  </div>
</div>
<?php if (!$isSelf) { return; } ?>
<?php if ($user['must_change_password']): ?><div class="alert warning">Güvenliğiniz için şifrenizi şimdi değiştirmeniz gerekiyor.</div><?php endif; ?>
<div class="grid g2">
  <div>
    <div class="card"><h2>Profil bilgileri</h2>
      <?= form_open($self, true) ?><input type="hidden" name="action" value="profile">
      <div class="avrow"><?= avatar_html($user, 64, false) ?>
        <div class="fld grow"><label for="f_avatar">Profil fotoğrafı</label><input type="file" id="f_avatar" name="avatar" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG veya WebP · en fazla 5 MB · kare fotoğraf en iyi görünür.</small></div></div>
      <?php if (!empty($user['avatar'])): ?><?= f_check('Mevcut fotoğrafı kaldır', 'remove_avatar', false) ?><?php endif; ?>
      <?= f_input('Ad soyad', 'name', $user['name'], ['required' => true, 'maxlength' => 120]) ?>
      <div class="row"><?= f_input('Ünvan', 'job_title', (string) $user['job_title'], ['maxlength' => 120, 'placeholder' => 'örn. Proje yöneticisi']) ?><?= f_input('Telefon', 'phone', (string) $user['phone'], ['maxlength' => 40]) ?></div>
      <?= f_text('Hakkımda', 'bio', (string) $user['bio'], ['rows' => 3, 'maxlength' => 500]) ?>
      <p class="muted tiny">E-posta: <?= e($user['email']) ?> · Rol: <?= e(ROLES[$user['role']] ?? $user['role']) ?></p>
      <button class="btn primary" type="submit">Kaydet</button></form></div>
    <div class="card"><h2>Şifre değiştir</h2>
      <?= form_open($self) ?><input type="hidden" name="action" value="password">
      <?= f_input('Mevcut şifre', 'current', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
      <?= f_input('Yeni şifre', 'new', '', ['type' => 'password', 'required' => true, 'minlength' => 10, 'autocomplete' => 'new-password', 'help' => 'En az 10 karakter; büyük harf, küçük harf ve rakam içermeli.']) ?>
      <?= f_input('Yeni şifre (tekrar)', 'new2', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
      <button class="btn primary" type="submit">Şifreyi değiştir</button></form></div>
  </div>
  <div>
    <div class="card" id="twofa"><h2>2 adımlı doğrulama (2FA) <?= is_verified($user) ? verified_badge(20) : '' ?></h2>
      <?php if ($user['totp_secret']): ?>
        <p><span class="badge" style="--c:#16a34a">Etkin</span> Girişte doğrulama uygulamasından kod istenir. Hesabınız <strong>doğrulanmış</strong> olarak işaretlendi.</p>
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
