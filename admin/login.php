<?php

/**
 * Giriş sayfası: e-posta + şifre, (varsa) 2 adımlı doğrulama. Brute-force koruması auth.php içindedir.
 */
require __DIR__ . '/init.php';

if (current_user()) {
  redirect('index.php');
}

$err = '';
$step2 = !empty($_SESSION['pending_2fa']) && time() - ($_SESSION['pending_2fa_at'] ?? 0) < 300;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  if ($step2 && isset($_POST['code'])) {
    $u = row('SELECT * FROM users WHERE id = ? AND active = 1', [$_SESSION['pending_2fa']]);
    $ip = client_ip();
    if (!$u || is_locked($ip, $u['email'])) {
      $err = 'Çok fazla başarısız deneme. Daha sonra tekrar deneyin.';
    } elseif (totp_verify(decrypt_value((string) $u['totp_secret']), (string) $_POST['code'])) {
      complete_login($u);
      log_activity('login', '2FA ile giriş');
      redirect('index.php');
    } else {
      record_attempt($u['email'], false, '2FA hatalı');
      $err = 'Doğrulama kodu hatalı.';
    }
  } else {
    $email = post('email');
    $_SESSION['want_rm'] = !empty($_POST['remember']);
    [$ok, $err, $need2fa] = attempt_login($email, (string) ($_POST['password'] ?? ''));
    if ($ok && !$need2fa) {
      log_activity('login');
      redirect('index.php');
    }
    $step2 = $ok && $need2fa;
  }
}
?>
<!doctype html>
<html lang="tr">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>Giriş · <?= e(setting('site_name', 'Panel')) ?></title>
  <link rel="stylesheet" href="assets/admin.css?v=<?= filemtime(__DIR__ . '/assets/admin.css') ?>">
  <script src="assets/admin.js?v=<?= filemtime(__DIR__ . '/assets/admin.js') ?>" defer></script>
</head>

<body class="login">
  <main class="login-box">
    <div class="login-brand"><span class="logo"><?= e(mb_substr((string) setting('site_name', 'P'), 0, 1)) ?></span>
      <h1><?= e(setting('site_name', 'Panel')) ?></h1>
      <p class="muted">Yönetim paneli girişi</p>
    </div>
    <?php foreach (flash() ?? [] as [$type, $msg]): ?><div class="alert <?= e($type) ?>"><?= e($msg) ?></div><?php endforeach; ?>
    <?php if ($err): ?><div class="alert danger" role="alert"><?= e($err) ?></div><?php endif; ?>
    <?php if ($step2): ?>
      <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <p class="muted">Doğrulama uygulamanızdaki 6 haneli kodu girin.</p>
        <?= f_input('Doğrulama kodu', 'code', '', ['inputmode' => 'numeric', 'pattern' => '[0-9 ]*', 'maxlength' => 7, 'autocomplete' => 'one-time-code', 'required' => true, 'autofocus' => true]) ?>
        <button class="btn primary block" type="submit">Doğrula</button>
      </form>
    <?php else: ?>
      <form method="post">
        <?= csrf_field() ?>
        <?= f_input('E-posta', 'email', $email, ['type' => 'email', 'required' => true, 'autocomplete' => 'username', 'autofocus' => true]) ?>
        <?= f_input('Şifre', 'password', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
        <label class="chk chk-remember">
          <input class="chk-input" type="checkbox" name="remember" value="1">
          <span class="chk-box" aria-hidden="true">
            <svg viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="2.5 7.5 5.8 10.8 11.5 3.5"></polyline>
            </svg>
          </span>
          <span class="chk-text">
            <span>Beni hatırla</span>
            <span class="chk-badge"><?= REMEMBER_DAYS ?> gün</span>
          </span>
        </label> <button class="btn primary block btn-login" type="submit" data-loading-text="Giriş yapılıyor...">
          <span class="btn-spinner" aria-hidden="true"></span>
          <span class="btn-label">Giriş yap</span>
        </button>
      </form>
    <?php endif; ?>
    <p class="muted tiny center">Tüm giriş denemeleri kaydedilir. <?= MAX_FAILS ?> hatalı denemede hesap <?= LOCK_MINUTES ?> dk kilitlenir.</p>
  </main>
</body>

</html>