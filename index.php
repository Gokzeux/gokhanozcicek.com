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
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">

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
   <link rel="preconnect" href="https://fonts.googleapis.com">
   <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
   <link
      href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Instrument+Sans:wght@400;500;600&display=swap"
      rel="stylesheet">
   <link rel="stylesheet" href="assets/css/style.css">
</head>


<body>
   <header>
      <div class="wrap">
         <a class="logo" href="#top"><?php if ($logo): ?><img src="<?= e($logo) ?>" alt="<?= e($siteName) ?>" style="height:34px;width:auto;display:block"><?php else: ?><?= e($siteName) ?><?php endif; ?></a>
         <nav aria-label="Menu"><a href="#services" data-i="n_s"></a><a href="#work" data-i="n_w"></a><a href="#process"
               data-i="n_p"></a><a href="#faq" data-i="n_f"></a></nav>
         <div class="tools">
            <a class="btn p" href="#contact" data-i="n_c"></a>
            <button id="lang" aria-label="Language / Dil"><img id="flag" alt=""><span id="langText"></span></button>
            <button id="theme" aria-label="Theme / Tema"><svg id="sunIcon" width="20" height="20" fill="none"
                  stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                  <path
                     d="m5.64 17-.71.71a1 1 0 0 0 0 1.41 1 1 0 0 0 1.41 0l.71-.71A1 1 0 0 0 5.64 17M5 12a1 1 0 0 0-1-1H3a1 1 0 0 0 0 2h1a1 1 0 0 0 1-1m7-7a1 1 0 0 0 1-1V3a1 1 0 0 0-2 0v1a1 1 0 0 0 1 1M5.64 7.05a1 1 0 0 0 .7.29 1 1 0 0 0 .71-.29 1 1 0 0 0 0-1.41l-.71-.71a1 1 0 0 0-1.41 1.41Zm12 .29a1 1 0 0 0 .7-.29l.71-.71a1 1 0 1 0-1.41-1.41l-.64.71a1 1 0 0 0 0 1.41 1 1 0 0 0 .66.29ZM21 11h-1a1 1 0 0 0 0 2h1a1 1 0 0 0 0-2m-9 8a1 1 0 0 0-1 1v1a1 1 0 0 0 2 0v-1a1 1 0 0 0-1-1m6.36-2A1 1 0 0 0 17 18.36l.71.71a1 1 0 0 0 1.41 0 1 1 0 0 0 0-1.41ZM12 6.5a5.5 5.5 0 1 0 5.5 5.5A5.51 5.51 0 0 0 12 6.5m0 9a3.5 3.5 0 1 1 3.5-3.5 3.5 3.5 0 0 1-3.5 3.5" />
               </svg><svg id="moonIcon" width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                     d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
               </svg></button>
         </div>
      </div>
   </header>

   <main id="top">
      <section class="hero">
         <div class="wrap">
            <div>
               <h1 data-i="h1"></h1>
               <p class="lead" data-i="lead"></p>
               <div class="cta"><a class="btn p" href="#contact" data-i="cta1"></a><a class="btn"
                     href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener" data-i="cta2"></a></div>
               <ul class="ticks">
                  <li data-i="t1"></li>
                  <li data-i="t2"></li>
                  <li data-i="t3"></li>
               </ul>
            </div>
            <div class="photo"><img src="<?= e($photo) ?>" alt="<?= e($siteName) ?>" width="420" height="525">
            </div>
         </div>
      </section>

      <div class="strip">
         <div class="wrap"><span>PHP</span><span>Laravel</span><span>Symfony</span><span>Shopware
               6</span><span>WordPress</span><span>Joomla</span><span>MySQL</span></div>
      </div>

      <section id="services">
         <div class="wrap">
            <h2 data-i="h_s"></h2>
            <p class="sub" data-i="sub_s"></p>
            <div class="grid" id="svc"></div>
         </div>
      </section>

      <section id="work">
         <div class="wrap">
            <h2 data-i="h_w"></h2>
            <p class="sub" data-i="sub_w"></p>
            <div class="projects" id="projects"></div>
         </div>
      </section>

      <section>
         <div class="wrap">
            <h2 data-i="h_y"></h2>
            <div class="grid" style="margin-top:2rem">
               <div class="card">
                  <h3 data-i="y1t"></h3>
                  <p data-i="y1d"></p>
               </div>
               <div class="card">
                  <h3 data-i="y2t"></h3>
                  <p data-i="y2d"></p>
               </div>
               <div class="card">
                  <h3 data-i="y3t"></h3>
                  <p data-i="y3d"></p>
               </div>
               <div class="card">
                  <h3 data-i="y4t"></h3>
                  <p data-i="y4d"></p>
               </div>
            </div>
         </div>
      </section>

      <section id="process">
         <div class="wrap">
            <h2 data-i="h_p" style="margin-bottom:2rem"></h2>
            <ol class="steps">
               <li>
                  <h3 data-i="st1t"></h3>
                  <p data-i="st1d"></p>
               </li>
               <li>
                  <h3 data-i="st2t"></h3>
                  <p data-i="st2d"></p>
               </li>
               <li>
                  <h3 data-i="st3t"></h3>
                  <p data-i="st3d"></p>
               </li>
               <li>
                  <h3 data-i="st4t"></h3>
                  <p data-i="st4d"></p>
               </li>
            </ol>
         </div>
      </section>

      <section id="faq">
         <div class="wrap">
            <h2 data-i="h_f" style="margin-bottom:1.5rem"></h2>
            <div id="faqs"></div>
         </div>
      </section>

      <section class="contact" id="contact">
         <div class="wrap">
            <div class="box">
               <div>
                  <h2 data-i="h_c"></h2>
                  <p class="sub" data-i="c_t"></p>
                  <div class="direct">
                     <a class="btn p" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener">WhatsApp</a>
                     <a class="btn" href="mailto:<?= e($email) ?>"><?= e($email) ?></a>
                  </div>
               </div>
               <form id="form" action="iletisim.php" method="post">
                  <label><span data-i="f_n"></span><input name="name" required autocomplete="name"></label>
                  <label><span data-i="f_e"></span><input name="email" type="email" required
                        autocomplete="email"></label>
                  <label><span data-i="f_p"></span><input name="phone" type="tel" autocomplete="tel"></label>
                  <label><span data-i="f_c"></span><input name="company" autocomplete="organization" maxlength="150"></label>
                  <label><span data-i="f_t"></span><select name="type">
                        <option value="corporate" data-i="o1"></option>
                        <option value="ecommerce" data-i="o2"></option>
                        <option value="software" data-i="o3"></option>
                        <option value="other" data-i="o4"></option>
                     </select></label>
                  <label><span data-i="f_b"></span><select name="budget">
                        <option value="" data-i="b0"></option>
                        <option value="0-25k" data-i="b1"></option>
                        <option value="25k-75k" data-i="b2"></option>
                        <option value="75k-150k" data-i="b3"></option>
                        <option value="150k+" data-i="b4"></option>
                     </select></label>
                  <label><span data-i="f_m"></span><textarea name="message" required maxlength="5000"></textarea></label>
                  <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
                  <button class="btn p" type="submit" data-i="send"></button>
                  <p id="st" role="status"></p>
               </form>
            </div>
         </div>
      </section>
   </main>
   <footer>
      <div class="wrap"><span id="ftxt"></span><?php foreach ($socials as $sl => $su): ?> · <a class="xlink" href="<?= e($su) ?>" target="_blank" rel="noopener me"><?= e($sl) ?></a><?php endforeach; ?> · <a class="xlink" href="kariyer.html" data-i="to_c"></a>
      </div>
   </footer>
   <a class="wa" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener" aria-label="WhatsApp">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" xml:space="preserve">
         <path d="M17 1C9.3 1 3 7.3 3 15c0 3.4 1.3 6.6 3.3 9L4 31l7.3-3.2C13 28.6 15 29 17 29c7.7 0 14-6.3 14-14S24.7 1 17 1"
            style="fill:none;stroke:#fff;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;stroke-miterlimit:10" />
         <path
            d="M23.7 19.1c.3-.9.3-1.6.2-1.8s-.3-.2-.7-.4-2.2-1.1-2.5-1.2-.7-.1-.9.3c-.4.5-.7 1-1 1.3-.2.2-.6.3-.9.1-.4-.2-1.6-.6-3-1.8-1.1-1-1.8-2.2-2.1-2.6-.2-.4 0-.6.2-.8l.6-.6c.2-.2.3-.3.4-.6.1-.2 0-.5-.1-.7s-.8-2-1.1-2.7c-.2-.6-.4-.6-.8-.6h-.4c-.5 0-1 .1-1.3.5-.4.4-1.3 1.3-1.3 3.1s1.3 3.6 1.5 3.8 2.6 4 6.3 5.6c2.9 1.2 3.8 1.1 4.4 1 1-.3 2.2-1 2.5-1.9z"
            style="fill:none;stroke:#fff;stroke-width:2" transform="translate(1 1)" />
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

      function render() {
         const t = T[lang],
            i = lang === 'tr' ? 0 : 1;
         root.lang = lang;
         document.querySelectorAll('[data-i]').forEach(e => e.textContent = t[e.dataset.i]);
         $('#svc').innerHTML = SERVICES.map(x => `<div class="card"><h3>${esc(x.t[i])}</h3><p>${esc(x.d[i])}</p></div>`).join('');
         $('#faqs').innerHTML = FAQS.map(x => `<details><summary>${esc(x.t[i])}</summary><p>${esc(x.d[i])}</p></details>`).join('');
         $('#projects').innerHTML = PROJECTS.map((p, n) => `<a class="pj" href="${esc(p.href)}" target="_blank" rel="noopener"><div class="pic" style="--h:${(n * 67 + 255) % 360}">${p.img ? `<img src="${esc(p.img)}" alt="" loading="lazy">` : esc(p.t[0].trim()[0] || '')}</div><div class="body"><h3>${esc(p.t[i])}</h3><p>${esc(p.d[i])}</p><div class="tags">${p.tags.map(x => `<span>${esc(x)}</span>`).join('')}${p.gh ? `<span data-gh="${esc(p.gh)}" style="cursor:pointer">GitHub ↗</span>` : ''}</div><span class="go">${esc(t.go)} →</span></div></a>`).join('');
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
            st = $('#st');
         st.textContent = '…';
         try {
            const r = await fetch('iletisim.php', {
               method: 'POST',
               body: (() => {
                  const d = new FormData(f);
                  d.append('lang', lang);
                  return d
               })()
            });
            const j = await r.json();
            if (!j.ok) throw 0;
            st.textContent = T[lang].ok;
            f.reset()
         } catch (_) {
            st.textContent = T[lang].err
         }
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