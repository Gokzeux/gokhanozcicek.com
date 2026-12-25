<?php
/** Çıkış: yalnızca POST + CSRF ile (başka sitenin sizi çıkış yaptırmasını önler). */
require __DIR__ . '/init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($u = current_user()) {
        q('UPDATE users SET logged_out_at = ? WHERE id = ?', [now(), $u['id']]);
    }
    remember_forget();
    logout_user();
}
redirect('login.php');
