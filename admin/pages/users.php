<?php
/** Kullanıcı yönetimi (yalnızca Süper Admin): ekle, rol, aktif/pasif, şifre sıfırla, 2FA sıfırla, sil. */

$self = u(['p' => 'users']);
function active_supers(?int $except = null): int
{
    return (int) val("SELECT COUNT(*) FROM users WHERE role = 'super_admin' AND active = 1" . ($except ? ' AND id <> ' . (int) $except : ''));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = post('action');
    $uid = (int) post('uid');
    $target = $uid ? row('SELECT * FROM users WHERE id = ?', [$uid]) : null;
    if ($a === 'add') {
        $email = mb_strtolower(post('email'));
        $pw = (string) ($_POST['password'] ?? '');
        if (post('name') === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('Ad ve geçerli e-posta gerekli.', 'danger');
        } elseif (val('SELECT COUNT(*) FROM users WHERE email = ?', [$email])) {
            flash('Bu e-posta zaten kayıtlı.', 'danger');
        } elseif ($err = password_policy_error($pw)) {
            flash($err, 'danger');
        } else {
            q('INSERT INTO users (name, email, password_hash, role, active, must_change_password, created_at) VALUES (?,?,?,?,1,1,?)', [
                mb_substr(post('name'), 0, 120), $email, password_hash($pw, PASSWORD_DEFAULT), isset(ROLES[post('role')]) ? post('role') : 'editor', now(),
            ]);
            log_activity('user', 'Eklendi: ' . $email);
            flash('Kullanıcı eklendi. İlk girişte şifresini değiştirmesi istenecek.');
        }
    } elseif ($target && $a === 'update') {
        $role = isset(ROLES[post('role')]) ? post('role') : $target['role'];
        $active = post('active') === '1' ? 1 : 0;
        if ($target['id'] == $user['id'] && ($role !== 'super_admin' || !$active)) {
            flash('Kendi rolünüzü düşüremez veya hesabınızı pasifleştiremezsiniz.', 'danger');
        } elseif ($target['role'] === 'super_admin' && ($role !== 'super_admin' || !$active) && active_supers((int) $target['id']) < 1) {
            flash('En az bir aktif Süper Admin kalmalı.', 'danger');
        } else {
            q('UPDATE users SET name = ?, role = ?, active = ? WHERE id = ?', [mb_substr(post('name'), 0, 120), $role, $active, $uid]);
            $pw = (string) ($_POST['password'] ?? '');
            if ($pw !== '') {
                if ($err = password_policy_error($pw)) {
                    flash($err, 'danger');
                    redirect($self);
                }
                q('UPDATE users SET password_hash = ?, must_change_password = 1 WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $uid]);
                remember_forget((int) $uid, true);
            }
            log_activity('user', 'Güncellendi: ' . $target['email']);
            flash('Kullanıcı güncellendi.');
        }
    } elseif ($target && $a === 'reset2fa') {
        q('UPDATE users SET totp_secret = NULL WHERE id = ?', [$uid]);
        log_activity('security', '2FA sıfırlandı: ' . $target['email']);
        flash('2 adımlı doğrulama sıfırlandı.');
    } elseif ($target && $a === 'unlock') {
        q('DELETE FROM login_attempts WHERE success = 0 AND email = ?', [$target['email']]);
        flash('Giriş kilidi kaldırıldı.');
    } elseif ($target && $a === 'delete') {
        if ($target['id'] == $user['id']) {
            flash('Kendi hesabınızı silemezsiniz.', 'danger');
        } elseif ($target['role'] === 'super_admin' && active_supers((int) $target['id']) < 1) {
            flash('Son Süper Admin silinemez.', 'danger');
        } else {
            remember_forget((int) $uid, true);
            q('DELETE FROM users WHERE id = ?', [$uid]);
            log_activity('user', 'Silindi: ' . $target['email']);
            flash('Kullanıcı silindi.');
        }
    }
    redirect($self);
}
$users = rows('SELECT * FROM users ORDER BY id');
?>
<div class="card"><div class="tw"><table>
  <thead><tr><th>Kullanıcı</th><th>Rol</th><th>Durum</th><th>2FA</th><th>Son giriş</th><th></th></tr></thead><tbody>
  <?php foreach ($users as $x): ?>
    <tr><td><strong><?= e($x['name']) ?></strong><span class="sub"><?= e($x['email']) ?></span></td>
      <td><span class="pill"><?= e(ROLES[$x['role']] ?? $x['role']) ?></span></td>
      <td><?= $x['active'] ? '<span class="badge" style="--c:#16a34a">Aktif</span>' : '<span class="badge" style="--c:#64748b">Pasif</span>' ?></td>
      <td><?= $x['totp_secret'] ? '✔' : '—' ?></td>
      <td><?= e($x['last_login_at'] ? fdate($x['last_login_at']) : '—') ?><span class="sub mono"><?= e($x['last_login_ip'] ?? '') ?></span></td>
      <td><div class="acts"><a class="btn sm" href="#u<?= (int) $x['id'] ?>"><?= icon('edit', 14) ?> Düzenle</a></div></td></tr>
  <?php endforeach; ?></tbody></table></div></div>

<?php foreach ($users as $x): ?>
  <div class="card" id="u<?= (int) $x['id'] ?>"><h2><?= e($x['name']) ?> <span class="muted tiny"><?= e($x['email']) ?></span></h2>
    <?= form_open($self) ?><input type="hidden" name="action" value="update"><input type="hidden" name="uid" value="<?= (int) $x['id'] ?>">
    <div class="row3 row"><?= f_input('Ad', 'name', $x['name'], ['required' => true]) ?><?= f_select('Rol', 'role', ROLES, $x['role']) ?>
      <?= f_input('Yeni şifre (opsiyonel)', 'password', '', ['type' => 'password', 'autocomplete' => 'new-password', 'id' => 'pw' . $x['id']]) ?></div>
    <?= f_check('Hesap aktif', 'active', (bool) $x['active']) ?>
    <div class="gap mt"><button class="btn primary" type="submit">Kaydet</button></form>
      <?php if ($x['totp_secret']): ?><?= form_open($self, false, 'inline') ?><input type="hidden" name="action" value="reset2fa"><input type="hidden" name="uid" value="<?= (int) $x['id'] ?>"><button class="btn" data-confirm="2FA sıfırlansın mı?">2FA sıfırla</button></form><?php endif; ?>
      <?= form_open($self, false, 'inline') ?><input type="hidden" name="action" value="unlock"><input type="hidden" name="uid" value="<?= (int) $x['id'] ?>"><button class="btn">Giriş kilidini aç</button></form>
      <?php if ($x['id'] != $user['id']): ?><?= form_open($self, false, 'inline') ?><input type="hidden" name="action" value="delete"><input type="hidden" name="uid" value="<?= (int) $x['id'] ?>"><button class="btn danger" data-confirm="Kullanıcı silinsin mi?"><?= icon('trash', 14) ?> Sil</button></form><?php endif; ?></div>
  </div>
<?php endforeach; ?>

<div class="card"><h2>Yeni kullanıcı</h2>
  <?= form_open($self) ?><input type="hidden" name="action" value="add">
  <div class="row3 row"><?= f_input('Ad soyad', 'name', '', ['required' => true]) ?><?= f_input('E-posta', 'email', '', ['type' => 'email', 'required' => true]) ?><?= f_select('Rol', 'role', ROLES, 'editor') ?></div>
  <div class="fld"><label for="newpw">Geçici şifre</label><div class="gap"><input type="text" id="newpw" name="password" required autocomplete="off" style="max-width:320px"><button class="btn" type="button" data-genpass="#newpw">Rastgele üret</button></div><small>En az 10 karakter, büyük/küçük harf ve rakam. Kullanıcı ilk girişte değiştirmek zorundadır.</small></div>
  <p class="muted tiny"><strong>Süper Admin:</strong> her şey · <strong>Editör:</strong> teklifler, projeler, içerik, SEO ve istatistik (ayar, kullanıcı, yedek ve kayıtlara erişemez).</p>
  <button class="btn primary" type="submit"><?= icon('plus', 15) ?> Kullanıcı ekle</button></form></div>
