<?php

/**
 * Genel site – içerik, projeler, SEO ve ayarlar admin panelinden (veritabanı) gelir.
 * Veritabanına ulaşılamazsa varsayılan içerikle çalışmaya devam eder.
 */

declare(strict_types=1);
define('ROOT', __DIR__);
if (!is_file(ROOT . '/.env')) {
   header('Location: install.php');
   exit;
}
require ROOT . '/app/bootstrap.php';

$defaults = content_defaults();
try {
   $lang = ($_GET['lang'] ?? '') === 'en' ? 'en' : (($_GET['lang'] ?? '') === 'tr' ? 'tr' : (string) setting('default_lang', 'tr'));
   $texts = ['tr' => site_texts('tr'), 'en' => site_texts('en')];
   $services = site_items('service');
   $faqs = site_items('faq');
   $projects = site_projects();
   $seo = seo_for('home');
   remember_source();
   record_visit('page', null, $lang);
   $db = true;
} catch (Throwable $ex) {
   error_log('index.php DB hatası: ' . $ex->getMessage());
   $db = false;
   $lang = 'tr';
   $texts = $defaults['T'];
   $services = [];
   $faqs = [];
   $projects = [];
   $seo = [];
   foreach ([1, 2, 3, 4] as $n) {
      $services[] = ['t' => [$texts['tr']["s{$n}t"], $texts['en']["s{$n}t"]], 'd' => [$texts['tr']["s{$n}d"], $texts['en']["s{$n}d"]]];
   }
   foreach ([1, 2, 3, 4, 5] as $n) {
      $faqs[] = ['t' => [$texts['tr']["q{$n}"], $texts['en']["q{$n}"]], 'd' => [$texts['tr']["a{$n}"], $texts['en']["a{$n}"]]];
   }
}
$S = fn(string $k, string $d = '') => $db ? (string) setting($k, $d) : $d;

$siteName = $S('site_name', 'Gökhan Özçiçek');
$wa = preg_replace('/\D/', '', $S('whatsapp', '905449621223'));
$email = $S('email', 'gokhanozcicek.dev@gmail.com');
$phone = $S('phone', '+905449621223');
$logo = $S('logo');
$photo = $S('profile_photo') ?: 'assets/images/profil.avif';
$base = rtrim((string) env('APP_URL', ''), '/');
$abs = fn(string $p) => preg_match('#^https?://#i', $p) ? $p : $base . '/' . ltrim($p, '/');

$sv = fn(string $k) => (string) ($seo[$k] ?? '');
$pick = fn(string $l, string $a, string $b) => $sv($a . '_' . $l) !== '' ? $sv($a . '_' . $l) : $b;
$seoTitle = $pick($lang, 'title', 'Gökhan Özçiçek – Web Sitesi, E-Ticaret ve Özel Yazılım Geliştirme');
$seoDesc = $pick($lang, 'desc', 'Kurumsal web sitesi, e-ticaret ve yönetim paneli geliştirme.');
$seoKeys = $pick($lang, 'keywords', '');
$canonical = $sv('canonical') !== '' ? $sv('canonical') : $base . '/';
$ogImage = $abs($sv('og_image') !== '' ? $sv('og_image') : $photo);

$socials = [];
foreach (['github' => 'GitHub', 'linkedin' => 'LinkedIn', 'instagram' => 'Instagram', 'twitter' => 'X', 'youtube' => 'YouTube'] as $k => $label) {
   if (preg_match('#^https?://#i', $S($k, $k === 'github' ? 'https://github.com/gokzeus' : ''))) {
      $socials[$label] = $S($k, $k === 'github' ? 'https://github.com/gokzeus' : '');
   }
}
$ld = [
   '@context' => 'https://schema.org',
   '@type' => 'ProfessionalService',
   'name' => $siteName,
   'url' => $base ?: null,
   'email' => $email,
   'telephone' => $phone,
   'description' => $S('tagline', 'Web sitesi, e-ticaret ve özel yazılım geliştirme'),
   'areaServed' => array_values(array_filter(array_map('trim', explode(',', $S('areas_served', 'TR,DE'))))),
   'sameAs' => array_values($socials),
];
$J = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$ldJson = json_encode(array_filter($ld, fn($v) => $v !== null && $v !== ''), $J);
$jProjects = json_encode($projects, $J);
$jServices = json_encode($services, $J);
$jFaqs = json_encode($faqs, $J);
$jT = json_encode($texts, $J);
$jSeo = json_encode([
   'tr' => ['title' => $pick('tr', 'title', $seoTitle), 'desc' => $pick('tr', 'desc', $seoDesc), 'keys' => $pick('tr', 'keywords', '')],
   'en' => ['title' => $pick('en', 'title', $seoTitle), 'desc' => $pick('en', 'desc', $seoDesc), 'keys' => $pick('en', 'keywords', '')]
], $J);
$jFoot = json_encode(['tr' => $S('footer_tr'), 'en' => $S('footer_en'), 'name' => $siteName], $J);
header('Content-Type: text/html; charset=utf-8');
?>
<?php
$in = 'mt-1.5 w-full rounded-xl border border-line bg-bg px-4 py-3 text-[15px] text-fg placeholder:text-mut/60 outline-none transition focus:border-acc focus:ring-4 focus:ring-acc/15';
$lbl = 'block text-sm font-medium text-fg';
$btn = 'inline-flex items-center justify-center gap-2 rounded-full border border-line bg-card px-6 py-3 text-[15px] font-semibold text-fg transition hover:-translate-y-0.5 hover:border-acc hover:text-acc';
$btnP = 'inline-flex items-center justify-center gap-2 rounded-full bg-acc px-6 py-3 text-[15px] font-semibold text-white shadow-lg shadow-acc/25 transition hover:-translate-y-0.5 hover:brightness-110';
$h2 = 'font-display text-3xl font-extrabold tracking-tight text-fg sm:text-4xl';
$card = 'rounded-2xl border border-line bg-card p-6 transition hover:-translate-y-1 hover:shadow-xl hover:shadow-black/5';
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" class="scroll-smooth">

<head>
   <meta charset="utf-8">
   <meta name="viewport" content="width=device-width, initial-scale=1">
   <title><?= e($seoTitle) ?></title>
   <meta id="metaDesc" name="description" content="<?= e($seoDesc) ?>">
   <?php if ($seoKeys !== ''): ?>
      <meta id="metaKeys" name="keywords" content="<?= e($seoKeys) ?>">
   <?php endif; ?>
   <link rel="canonical" href="<?= e($canonical) ?>">
   <meta property="og:type" content="website">
   <meta property="og:title" content="<?= e($seoTitle) ?>">
   <meta property="og:description" content="<?= e($seoDesc) ?>">
   <meta property="og:image" content="<?= e($ogImage) ?>">
   <meta property="og:url" content="<?= e($canonical) ?>">
   <meta name="twitter:card" content="summary_large_image">
   <script type="application/ld+json">
      <?= $ldJson ?>
   </script>
   <script>
      /* Tema: sayfa çizilmeden önce uygula (yanıp sönmeyi önler) */
      try {
         var th = localStorage.getItem('theme') || (matchMedia('(prefers-color-scheme:dark)').matches ? 'dark' : 'light');
         document.documentElement.dataset.theme = th;
      } catch (e) {}
   </script>
   <link rel="preconnect" href="https://fonts.googleapis.com">
   <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
   <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
   <link rel="stylesheet" href="assets/css/tailwind.css?v=<?= (int) @filemtime(ROOT . '/assets/css/tailwind.css') ?>">
</head>

<body class="bg-bg font-sans text-fg antialiased">
   <header class="sticky top-0 z-40 border-b border-line bg-bg/85 backdrop-blur-md">
      <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-5">
         <a class="font-display text-lg font-extrabold tracking-tight" href="#top"><?php if ($logo): ?><img src="<?= e($logo) ?>" alt="<?= e($siteName) ?>" class="block h-[34px] w-auto"><?php else: ?><?= e($siteName) ?><?php endif; ?></a>
         <nav aria-label="Menu" class="hidden items-center gap-7 text-[15px] text-mut md:flex">
            <a class="transition hover:text-fg" href="#services" data-i="n_s"></a>
            <a class="transition hover:text-fg" href="#work" data-i="n_w"></a>
            <a class="transition hover:text-fg" href="#process" data-i="n_p"></a>
            <a class="transition hover:text-fg" href="#faq" data-i="n_f"></a>
         </nav>
         <div class="flex items-center gap-2">
            <a class="<?= $btnP ?> !px-5 !py-2 max-sm:hidden" href="#contact" data-i="n_c"></a>
            <button id="lang" type="button" aria-label="Language / Dil" class="inline-flex h-10 items-center gap-2 rounded-full border border-line bg-card px-3 text-sm font-semibold transition hover:border-acc"><img id="flag" alt="" class="h-4 w-4 rounded-full object-cover"><span id="langText"></span></button>
            <button id="theme" type="button" aria-label="Theme / Tema" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-line bg-card transition hover:border-acc">
               <svg class="hidden dark:block" width="20" height="20" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="m5.64 17-.71.71a1 1 0 0 0 0 1.41 1 1 0 0 0 1.41 0l.71-.71A1 1 0 0 0 5.64 17M5 12a1 1 0 0 0-1-1H3a1 1 0 0 0 0 2h1a1 1 0 0 0 1-1m7-7a1 1 0 0 0 1-1V3a1 1 0 0 0-2 0v1a1 1 0 0 0 1 1M5.64 7.05a1 1 0 0 0 .7.29 1 1 0 0 0 .71-.29 1 1 0 0 0 0-1.41l-.71-.71a1 1 0 0 0-1.41 1.41Zm12 .29a1 1 0 0 0 .7-.29l.71-.71a1 1 0 1 0-1.41-1.41l-.64.71a1 1 0 0 0 0 1.41 1 1 0 0 0 .66.29ZM21 11h-1a1 1 0 0 0 0 2h1a1 1 0 0 0 0-2m-9 8a1 1 0 0 0-1 1v1a1 1 0 0 0 2 0v-1a1 1 0 0 0-1-1m6.36-2A1 1 0 0 0 17 18.36l.71.71a1 1 0 0 0 1.41 0 1 1 0 0 0 0-1.41ZM12 6.5a5.5 5.5 0 1 0 5.5 5.5A5.51 5.51 0 0 0 12 6.5m0 9a3.5 3.5 0 1 1 3.5-3.5 3.5 3.5 0 0 1-3.5 3.5" />
               </svg>
               <svg class="dark:hidden" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
               </svg>
            </button>
         </div>
      </div>
   </header>

   <main id="top">
      <!-- Hero -->
      <section class="relative overflow-hidden">
         <div class="pointer-events-none absolute -top-40 right-[-10%] h-[28rem] w-[28rem] rounded-full bg-acc/15 blur-3xl" aria-hidden="true"></div>
         <div class="relative mx-auto grid max-w-6xl items-center gap-12 px-5 py-16 md:grid-cols-[1.15fr_.85fr] md:py-24">
            <div>
               <h1 data-i="h1" class="font-display text-4xl font-extrabold leading-[1.05] tracking-tight sm:text-5xl lg:text-6xl"></h1>
               <p data-i="lead" class="mt-6 max-w-xl text-lg leading-relaxed text-mut"></p>
               <div class="mt-8 flex flex-wrap gap-3">
                  <a class="<?= $btnP ?>" href="#contact" data-i="cta1"></a>
                  <a class="<?= $btn ?>" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener" data-i="cta2"></a>
               </div>
               <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-mut">
                  <li class="flex items-center gap-2 before:text-acc before:content-['✓']" data-i="t1"></li>
                  <li class="flex items-center gap-2 before:text-acc before:content-['✓']" data-i="t2"></li>
                  <li class="flex items-center gap-2 before:text-acc before:content-['✓']" data-i="t3"></li>
               </ul>
            </div>
            <div class="mx-auto w-full max-w-sm md:max-w-none">
               <div class="relative">
                  <div class="absolute inset-0 translate-x-3 translate-y-3 rotate-2 rounded-[2rem] bg-acc/20" aria-hidden="true"></div>
                  <img src="<?= e($photo) ?>" alt="<?= e($siteName) ?>" width="420" height="525" class="relative aspect-[4/5] w-full rounded-[2rem] border border-line object-cover shadow-2xl shadow-black/10">
               </div>
            </div>
         </div>
      </section>

      <!-- Teknoloji şeridi -->
      <div class="border-y border-line bg-card">
         <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-center gap-x-8 gap-y-2 px-5 py-5 text-sm font-semibold tracking-wide text-mut">
            <span>PHP</span><span>Laravel</span><span>Symfony</span><span>Shopware 6</span><span>WordPress</span><span>Joomla</span><span>MySQL</span><span>+ + +</span>
         </div>
      </div>

      <!-- Hizmetler -->
      <section id="services" class="scroll-mt-16 py-20">
         <div class="mx-auto max-w-6xl px-5">
            <h2 data-i="h_s" class="<?= $h2 ?>"></h2>
            <p data-i="sub_s" class="mt-3 max-w-2xl text-lg text-mut"></p>
            <div id="svc" class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4"></div>
         </div>
      </section>

      <!-- Projeler -->
      <section id="work" class="scroll-mt-16 border-y border-line bg-card/50 py-20">
         <div class="mx-auto max-w-6xl px-5">
            <h2 data-i="h_w" class="<?= $h2 ?>"></h2>
            <p data-i="sub_w" class="mt-3 max-w-2xl text-lg text-mut"></p>
            <div id="projects" class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3"></div>
         </div>
      </section>

      <!-- Neden ben -->
      <section class="py-20">
         <div class="mx-auto max-w-6xl px-5">
            <h2 data-i="h_y" class="<?= $h2 ?>"></h2>
            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
               <?php foreach ([1, 2, 3, 4] as $n): ?>
                  <div class="<?= $card ?>">
                     <h3 data-i="y<?= $n ?>t" class="font-display text-lg font-bold"></h3>
                     <p data-i="y<?= $n ?>d" class="mt-2 leading-relaxed text-mut"></p>
                  </div>
               <?php endforeach; ?>
            </div>
         </div>
      </section>

      <!-- Süreç -->
      <section id="process" class="scroll-mt-16 border-y border-line bg-card/50 py-20">
         <div class="mx-auto max-w-6xl px-5">
            <h2 data-i="h_p" class="<?= $h2 ?>"></h2>
            <ol class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4 [counter-reset:step]">
               <?php foreach ([1, 2, 3, 4] as $n): ?>
                  <li class="relative rounded-2xl border border-line bg-card p-6 pt-12 [counter-increment:step] before:absolute before:left-6 before:top-4 before:font-display before:text-2xl before:font-extrabold before:text-acc before:content-['0'_counter(step)]">
                     <h3 data-i="st<?= $n ?>t" class="font-display text-lg font-bold"></h3>
                     <p data-i="st<?= $n ?>d" class="mt-2 leading-relaxed text-mut"></p>
                  </li>
               <?php endforeach; ?>
            </ol>
         </div>
      </section>

      <!-- SSS -->
      <section id="faq" class="scroll-mt-16 py-20">
         <div class="mx-auto max-w-3xl px-5">
            <h2 data-i="h_f" class="<?= $h2 ?>"></h2>
            <div id="faqs" class="mt-8 space-y-3"></div>
         </div>
      </section>

      <!-- İletişim -->
      <section id="contact" class="scroll-mt-16 px-5 pb-24">
         <div class="mx-auto grid max-w-6xl gap-10 rounded-[2rem] border border-line bg-card p-6 shadow-xl shadow-black/5 sm:p-10 lg:grid-cols-[.9fr_1.1fr]">
            <div>
               <h2 data-i="h_c" class="<?= $h2 ?>"></h2>
               <p data-i="c_t" class="mt-3 text-lg leading-relaxed text-mut"></p>
               <div class="mt-8 flex flex-wrap gap-3">
                  <a class="<?= $btnP ?>" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener">WhatsApp</a>
                  <a class="<?= $btn ?> break-all" href="mailto:<?= e($email) ?>"><?= e($email) ?></a>
               </div>
            </div>
            <form id="form" action="iletisim.php" method="post" class="relative grid gap-4 sm:grid-cols-2">
               <label class="<?= $lbl ?>"><span data-i="f_n"></span><input class="<?= $in ?>" name="name" required autocomplete="name"></label>
               <label class="<?= $lbl ?>"><span data-i="f_e"></span><input class="<?= $in ?>" name="email" type="email" required autocomplete="email"></label>
               <label class="<?= $lbl ?>"><span data-i="f_p"></span><input class="<?= $in ?>" name="phone" type="tel" autocomplete="tel"></label>
               <label class="<?= $lbl ?>"><span data-i="f_c"></span><input class="<?= $in ?>" name="company" autocomplete="organization" maxlength="150"></label>
               <label class="<?= $lbl ?>"><span data-i="f_t"></span><select class="<?= $in ?>" name="type">
                     <option value="corporate" data-i="o1"></option>
                     <option value="ecommerce" data-i="o2"></option>
                     <option value="software" data-i="o3"></option>
                     <option value="other" data-i="o4"></option>
                  </select></label>
               <label class="<?= $lbl ?>"><span data-i="f_b"></span><select class="<?= $in ?>" name="budget">
                     <option value="" data-i="b0"></option>
                     <option value="0-25k" data-i="b1"></option>
                     <option value="25k-75k" data-i="b2"></option>
                     <option value="75k-150k" data-i="b3"></option>
                     <option value="150k+" data-i="b4"></option>
                  </select></label>
               <label class="<?= $lbl ?> sm:col-span-2"><span data-i="f_m"></span><textarea class="<?= $in ?> min-h-32 resize-y" name="message" rows="5" required maxlength="5000"></textarea></label>
               <input class="absolute -left-[9999px] h-0 w-0 opacity-0" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
               <div class="flex flex-wrap items-center gap-4 sm:col-span-2">
                  <button class="<?= $btnP ?> disabled:opacity-60" type="submit" data-i="send"></button>
                  <p id="st" role="status" class="text-sm font-medium"></p>
               </div>
            </form>
         </div>
      </section>
   </main>

   <footer class="border-t border-line py-8 text-sm text-mut">
      <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-center gap-x-2 gap-y-1 px-5 text-center"><span id="ftxt"></span><?php foreach ($socials as $sl => $su): ?> · <a class="underline-offset-4 transition hover:text-acc hover:underline" href="<?= e($su) ?>" target="_blank" rel="noopener me"><?= e($sl) ?></a><?php endforeach; ?> · <a class="underline-offset-4 transition hover:text-acc hover:underline" href="kariyer.html" data-i="to_c"></a>
      </div>
   </footer>

   <a class="fixed bottom-5 right-5 z-50 flex h-14 w-14 items-center justify-center rounded-full bg-[#25d366] p-3 shadow-xl shadow-black/20 transition hover:scale-110" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener" aria-label="WhatsApp">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" class="h-full w-full" aria-hidden="true">
         <path d="M17 1C9.3 1 3 7.3 3 15c0 3.4 1.3 6.6 3.3 9L4 31l7.3-3.2C13 28.6 15 29 17 29c7.7 0 14-6.3 14-14S24.7 1 17 1" style="fill:none;stroke:#fff;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;stroke-miterlimit:10" />
         <path d="M23.7 19.1c.3-.9.3-1.6.2-1.8s-.3-.2-.7-.4-2.2-1.1-2.5-1.2-.7-.1-.9.3c-.4.5-.7 1-1 1.3-.2.2-.6.3-.9.1-.4-.2-1.6-.6-3-1.8-1.1-1-1.8-2.2-2.1-2.6-.2-.4 0-.6.2-.8l.6-.6c.2-.2.3-.3.4-.6.1-.2 0-.5-.1-.7s-.8-2-1.1-2.7c-.2-.6-.4-.6-.8-.6h-.4c-.5 0-1 .1-1.3.5-.4.4-1.3 1.3-1.3 3.1s1.3 3.6 1.5 3.8 2.6 4 6.3 5.6c2.9 1.2 3.8 1.1 4.4 1 1-.3 2.2-1 2.5-1.9z" style="fill:none;stroke:#fff;stroke-width:2" transform="translate(1 1)" />
      </svg>
   </a>

   <script>
      /* İçerik yönetim panelinden (veritabanı) gelir. Düzenlemek için admin paneli kullanın. */
      const PROJECTS = <?= $jProjects ?>;
      const SERVICES = <?= $jServices ?>;
      const FAQS = <?= $jFaqs ?>;
      const T = <?= $jT ?>;
      const SEO = <?= $jSeo ?>;
      const FOOT = <?= $jFoot ?>;
      const DEFAULT_LANG = <?= json_encode($lang) ?>;
      const esc = v => String(v == null ? '' : v).replace(/[&<>"']/g, c => ({
         '&': '&amp;',
         '<': '&lt;',
         '>': '&gt;',
         '"': '&quot;',
         "'": '&#39;'
      } [c]));
      const $ = s => document.querySelector(s),
         root = document.documentElement;
      const get = k => {
            try {
               return localStorage.getItem(k)
            } catch (e) {
               return null
            }
         },
         set = (k, v) => {
            try {
               localStorage.setItem(k, v)
            } catch (e) {}
         };
      let lang = (new URLSearchParams(location.search).get('lang') || get('lang') || ((navigator.language || '').startsWith('tr') ? 'tr' : ((navigator.language || '').startsWith('en') ? 'en' : DEFAULT_LANG))),
         theme = get('theme') || (matchMedia('(prefers-color-scheme:dark)').matches ? 'dark' : 'light');
      if (lang !== 'tr' && lang !== 'en') lang = DEFAULT_LANG;

      /* Tailwind sınıfları (derlenmiş CSS bu dosyadaki sınıfları tarar) */
      const CARD = 'rounded-2xl border border-line bg-card p-6 transition hover:-translate-y-1 hover:shadow-xl hover:shadow-black/5';

      function render() {
         const t = T[lang],
            i = lang === 'tr' ? 0 : 1;
         root.lang = lang;
         document.querySelectorAll('[data-i]').forEach(e => e.textContent = t[e.dataset.i]);
         $('#svc').innerHTML = SERVICES.map(x => `<div class="${CARD}"><h3 class="font-display text-lg font-bold">${esc(x.t[i])}</h3><p class="mt-2 leading-relaxed text-mut">${esc(x.d[i])}</p></div>`).join('');
         $('#faqs').innerHTML = FAQS.map(x => `<details class="group rounded-2xl border border-line bg-card px-6 py-4 open:shadow-lg open:shadow-black/5"><summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold marker:hidden [&::-webkit-details-marker]:hidden">${esc(x.t[i])}<span class="text-xl text-acc transition group-open:rotate-45" aria-hidden="true">+</span></summary><p class="mt-3 leading-relaxed text-mut">${esc(x.d[i])}</p></details>`).join('');
         $('#projects').innerHTML = PROJECTS.map((p, n) => {
            const h = (n * 67 + 255) % 360;
            return `<a class="group flex flex-col overflow-hidden rounded-2xl border border-line bg-card transition hover:-translate-y-1 hover:shadow-xl hover:shadow-black/10" href="${esc(p.href)}" target="_blank" rel="noopener"><div class="flex aspect-[16/10] items-center justify-center overflow-hidden font-display text-6xl font-extrabold text-white/90" style="background:linear-gradient(135deg,hsl(${h} 70% 58%),hsl(${(h + 40) % 360} 70% 42%))">${p.img ? `<img class="h-full w-full object-cover transition duration-500 group-hover:scale-105" src="${esc(p.img)}" alt="" loading="lazy">` : esc(p.t[0].trim()[0] || '')}</div><div class="flex flex-1 flex-col p-6"><h3 class="font-display text-lg font-bold">${esc(p.t[i])}</h3><p class="mt-2 flex-1 leading-relaxed text-mut">${esc(p.d[i])}</p><div class="mt-4 flex flex-wrap gap-2">${p.tags.map(x => `<span class="rounded-full bg-acc/10 px-3 py-1 text-xs font-semibold text-acc">${esc(x)}</span>`).join('')}${p.gh ? `<span data-gh="${esc(p.gh)}" class="cursor-pointer rounded-full border border-line px-3 py-1 text-xs font-semibold text-mut transition hover:border-acc hover:text-acc">GitHub ↗</span>` : ''}</div><span class="mt-5 text-sm font-semibold text-acc">${esc(t.go)} →</span></div></a>`
         }).join('');
         const sp = SEO[lang];
         if (sp) {
            document.title = sp.title;
            $('#metaDesc').content = sp.desc;
            const mk = $('#metaKeys');
            if (mk) mk.content = sp.keys;
         }
         $('#ftxt').textContent = FOOT[lang] || ('© ' + new Date().getFullYear() + ' ' + FOOT.name);
         $('#flag').src = lang === 'tr' ? 'assets/images/turkey.png' : 'assets/images/united-states.png';
         $('#langText').textContent = lang === 'tr' ? 'TR' : 'EN';
         root.dataset.theme = theme;
      }
      $('#lang').onclick = () => {
         lang = lang === 'tr' ? 'en' : 'tr';
         set('lang', lang);
         render()
      };
      $('#theme').onclick = () => {
         theme = theme === 'dark' ? 'light' : 'dark';
         set('theme', theme);
         render()
      };
      $('#form').onsubmit = async e => {
         e.preventDefault();
         const f = e.target,
            st = $('#st'),
            b = f.querySelector('button[type=submit]');
         st.className = 'text-sm font-medium text-mut';
         st.textContent = '…';
         b.disabled = true;
         try {
            const d = new FormData(f);
            d.append('lang', lang);
            const r = await fetch('iletisim.php', {
               method: 'POST',
               body: d
            });
            const j = await r.json();
            if (!j.ok) throw 0;
            st.className = 'text-sm font-medium text-emerald-600';
            st.textContent = T[lang].ok;
            f.reset();
         } catch (_) {
            st.className = 'text-sm font-medium text-red-600';
            st.textContent = T[lang].err
         }
         b.disabled = false;
      };
      document.addEventListener('click', e => {
         const g = e.target.closest('[data-gh]');
         if (g) {
            e.preventDefault();
            e.stopPropagation();
            window.open(g.dataset.gh, '_blank', 'noopener');
         }
      }, true);
      render();
   </script>
</body>

</html>