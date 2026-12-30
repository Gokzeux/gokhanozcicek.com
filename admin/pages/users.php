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
                mb_substr(post('name'), 0, 120),
                $email,
                password_hash($pw, PASSWORD_DEFAULT),
                isset(ROLES[post('role')]) ? post('role') : 'editor',
                now(),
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
$onlineCount = count(array_filter($users, 'user_online'));
// $actions = '<a class="btn primary" href="#new-user">' . icon('plus', 16) . ' Yeni kullanıcı</a>';
?>
<p class="muted"><span class="pdot on inl"></span> <strong id="online-count"><?= $onlineCount ?></strong> kişi çevrimiçi · toplam <?= count($users) ?> kullanıcı. <span class="vb-inline"><?= verified_badge(15) ?></span> 2 adımlı doğrulama aktif doğrulanmış Hesap .</p>
<div class="ucards" id="ucards" data-autorefresh="45">
    <?php foreach ($users as $x): $isMe = (int) $x['id'] === (int) $user['id']; ?>
        <div class="card ucard<?= $x['active'] ? '' : ' inactive' ?>" id="u<?= (int) $x['id'] ?>">
            <a class="ucard-top" href="<?= e(u(['p' => 'profile', 'id' => $x['id']])) ?>">
                <?= avatar_html($x, 84) ?>
                <span class="uname"><?= e($x['name']) ?><?= is_verified($x) ? verified_badge(18) : '' ?><?= $isMe ? ' <em class="you">siz</em>' : '' ?></span>
                <span class="muted tiny"><?= e($x['job_title'] ?: $x['email']) ?></span>
                <span class="presence <?= user_online($x) ? 'on' : '' ?>"><?= e(presence_text($x)) ?></span>
            </a>
            <div class="ucard-meta">
                <span class="pill"><?= e(ROLES[$x['role']] ?? $x['role']) ?></span>
                <?= $x['active'] ? '<span class="badge" style="--c:#16a34a">Aktif</span>' : '<span class="badge" style="--c:#64748b">Pasif</span>' ?>
                <?= is_verified($x) ? '<span class="badge" style="--c:#3897f0">2FA</span>' : '' ?>
            </div>
            <div class="gap ucard-act"><a class="btn sm" href="<?= e(u(['p' => 'profile', 'id' => $x['id']])) ?>"><?= icon('user', 14) ?> Profil</a></div>
            <details class="manage">
                <summary>Yönet</summary>
                <?= form_open($self) ?><input type="hidden" name="action" value="update"><input type="hidden" name="uid" value="<?= (int) $x['id'] ?>">
                <?= f_input('Ad', 'name', $x['name'], ['required' => true, 'id' => 'n' . $x['id']]) ?><?= f_select('Rol', 'role', ROLES, $x['role'], ['id' => 'r' . $x['id']]) ?>
                <?= f_input('Yeni şifre (opsiyonel)', 'password', '', ['type' => 'password', 'autocomplete' => 'new-password', 'id' => 'pw' . $x['id']]) ?>
                <?= f_check('Hesap aktif', 'active', (bool) $x['active']) ?>
                <div class="gap mt"><button class="btn primary sm" type="submit">Kaydet</button></form>
                    <?php if ($x['totp_secret']): ?><?= form_open($self, false, 'inline') ?><input type="hidden" name="action" value="reset2fa"><input type="hidden" name="uid" value="<?= (int) $x['id'] ?>"><button class="btn sm" data-confirm="2FA sıfırlansın mı? Kullanıcı doğrulanmış işaretini kaybeder.">2FA sıfırla</button></form><?php endif; ?>
                <?= form_open($self, false, 'inline') ?><input type="hidden" name="action" value="unlock"><input type="hidden" name="uid" value="<?= (int) $x['id'] ?>"><button class="btn sm">Kilidi aç</button></form>
                <?php if (!$isMe): ?><?= form_open($self, false, 'inline') ?><input type="hidden" name="action" value="delete"><input type="hidden" name="uid" value="<?= (int) $x['id'] ?>"><button class="btn sm danger" data-confirm="Kullanıcı silinsin mi?"><?= icon('trash', 14) ?> Sil</button></form><?php endif; ?></div>
            </details>
        </div>
    <?php endforeach; ?>
</div>

<details class="card cfold" id="new-user">
    <summary>Yeni kullanıcı ekle</summary>
    <div class="cfb">
        <?= form_open($self) ?><input type="hidden" name="action" value="add">
        <div class="row3 row"><?= f_input('Ad soyad', 'name', '', ['required' => true]) ?><?= f_input('E-posta', 'email', '', ['type' => 'email', 'required' => true]) ?><?= f_select('Rol', 'role', ROLES, 'editor') ?></div>
        <div class="fld"><label for="newpw">Geçici şifre</label>
            <div class="gap"><input type="text" id="newpw" name="password" required autocomplete="off" style="max-width:320px"><button class="btn" type="button" data-genpass="#newpw">Rastgele üret</button></div><small>En az 10 karakter, büyük/küçük harf ve rakam. Kullanıcı ilk girişte değiştirmek zorundadır; profil fotoğrafını ve bilgilerini kendi profilinden ekler.</small>
        </div>
        <p class="muted tiny"><strong>Süper Admin:</strong> her şey · <strong>Editör:</strong> talepler, teklifler, projeler, içerik, SEO ve istatistik (ayar, kullanıcı, yedek ve kayıtlara erişemez).</p>
        <button class="btn primary" type="submit"><?= icon('plus', 15) ?> Kullanıcı ekle</button></form>
    </div>
</details>