<?php
/** Çıkış: yalnızca POST + CSRF ile (başka sitenin sizi çıkış yaptırmasını önler). */
require __DIR__ . '/init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    remember_forget();
    logout_user();
}
redirect('login.php');
