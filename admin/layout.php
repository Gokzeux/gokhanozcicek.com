<?php

/** Ortak panel düzeni. Değişkenler: $title, $content, $actions, $p, $user */
$nav = [
  // [grup adı, katlanabilir mi, [[sayfa, yetki], ...]]
  ['', false, [['dashboard', 'dashboard'], ['leads', 'leads'], ['quotes', 'quotes'], ['catalog', 'catalog'], ['projects', 'projects']]],
  ['Web sitesi', true, [['content', 'content'], ['services', 'services'], ['faq', 'faq'], ['seo', 'seo']]],
  ['Ayarlar ve sistem', true, [['stats', 'stats'], ['mail', 'mail'], ['settings', 'settings'], ['users', 'users'], ['backup', 'backup'], ['logs', 'logs']]],
];
$activeKey = match ($p) {
  'lead' => 'leads',
  'quote' => 'quotes',
  'project' => 'projects',
  default => $p
};
$unreadLeads = (int) val('SELECT COUNT(*) FROM leads WHERE is_read = 0');
$unreadNotifs = (int) val('SELECT COUNT(*) FROM notifications WHERE is_read = 0');
$latestNotifs = rows('SELECT * FROM notifications ORDER BY id DESC LIMIT 6');
$siteName = (string) setting('site_name', 'Panel');
$initial = mb_strtoupper(mb_substr($user['name'], 0, 1));
?>
<!doctype html>
<html lang="tr">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <meta name="csrf" content="<?= e(csrf_token()) ?>">
  <title><?= e($title) ?> · <?= e($siteName) ?> Panel</title>
  <link rel="stylesheet" href="assets/admin.css?v=<?= filemtime(__DIR__ . '/assets/admin.css') ?>">
  <script src="assets/admin.js?v=<?= filemtime(__DIR__ . '/assets/admin.js') ?>" defer></script>
</head>

<body>
  <div class="app">
    <aside class="side" id="side">
      <a class="brand" href="<?= e(u(['p' => 'dashboard'])) ?>"><span class="logo"><?= e(mb_substr($siteName, 0, 1)) ?></span><span><?= e($siteName) ?><small>Yönetim paneli</small></span></a>
      <nav>
        <?php foreach ($nav as [$group, $fold, $items]): $vis = array_filter($items, fn($i) => can($i[1]));
          if (!$vis) continue;
          $hasActive = (bool) array_filter($vis, fn($i) => $i[0] === $activeKey); ?>
          <?php if ($fold): ?><details class="navgrp" <?= $hasActive ? ' open' : 'open' ?>>
              <summary><?= e($group) ?></summary><?php endif; ?>
            <?php foreach ($vis as [$key, $perm]): ?>
              <a href="<?= e(u(['p' => $key])) ?>" class="<?= $activeKey === $key ? 'on' : '' ?>">
                <?= icon($key === 'catalog' ? 'services' : $key) ?><span><?= e(ADMIN_PAGES[$key]) ?></span>
                <?php if ($key === 'leads' && $unreadLeads): ?><em class="cnt"><?= $unreadLeads ?></em><?php endif; ?>
              </a>
            <?php endforeach; ?>
            <?php if ($fold): ?>
            </details><?php endif; ?>
        <?php endforeach; ?>
      </nav>
      <div class="side-foot"><a href="<?= e(app_url()) ?>" target="_blank" rel="noopener"><?= icon('external', 16) ?> Siteyi görüntüle</a></div>
      <div class="side-foot">
        <form method="post" action="logout.php"><?= csrf_field() ?><button class="btn-link" style="color:#fff;" type="submit"><?= icon('logout', 16) ?> Çıkış yap</button></form>
      </div>
    </aside>
    <div class="scrim" data-toggle="side"></div>

    <div class="main">
      <header class="top">
        <button class="icon-btn menu" type="button" data-toggle="side" aria-label="Menü"><?= icon('menu', 20) ?></button>
        <h1><?= e($title) ?></h1>
        <form class="search" method="get"><input type="hidden" name="p" value="leads"><input type="search" name="q" placeholder="Müşteri ara…" aria-label="Müşteri ara"></form>
        <div class="top-r">
          <button class="icon-btn" type="button" data-theme-toggle aria-label="Tema"><?= icon('moon', 19) ?></button>
          <details class="dd bell">
            <summary class="icon-btn" aria-label="Bildirimler"><?= icon('bell', 19) ?><?php if ($unreadNotifs): ?><em class="dot"><?= min(99, $unreadNotifs) ?></em><?php endif; ?></summary>
            <div class="dd-menu">
              <div class="dd-h">Bildirimler <a href="<?= e(u(['p' => 'notifications'])) ?>">Tümü</a></div>
              <?php foreach ($latestNotifs as $n): ?>
                <a class="ni <?= $n['is_read'] ? '' : 'unread' ?>" href="<?= e($n['link'] !== '' ? $n['link'] : u(['p' => 'notifications'])) ?>"><strong><?= e($n['title']) ?></strong><small><?= e(time_ago($n['created_at'])) ?></small></a>
              <?php endforeach; ?>
              <?php if (!$latestNotifs): ?><p class="muted pad">Bildirim yok.</p><?php endif; ?>
            </div>
          </details>
          <details class="dd">
            <summary class="avatar" aria-label="Hesap"><?= !empty($user['avatar']) ? '<img src="../' . e($user['avatar']) . '" alt="">' : e($initial) ?><i class="pdot on"></i></summary>
            <div class="dd-menu narrow">
              <div class="dd-h"><span><?= e($user['name']) ?><?= is_verified($user) ? verified_badge(15) : '' ?><small class="block muted"><?= e(ROLES[$user['role']] ?? $user['role']) ?></small></span></div>
              <a class="ni" href="<?= e(u(['p' => 'profile'])) ?>"><?= icon('user', 16) ?> Profilim</a>
              <form method="post" action="logout.php"><?= csrf_field() ?><button class="ni btn-link" type="submit"><?= icon('logout', 16) ?> Çıkış yap</button></form>
            </div>
          </details>
        </div>
      </header>
      <main class="content">
        <?php foreach (flash() ?? [] as [$type, $msg]): ?><div class="alert <?= e($type) ?>" role="status"><?= e($msg) ?></div><?php endforeach; ?>
        <?php if ($actions): ?><div class="actions"><?= $actions ?></div><?php endif; ?>
        <?= $content ?>
      </main>
    </div>
  </div>
</body>

</html>