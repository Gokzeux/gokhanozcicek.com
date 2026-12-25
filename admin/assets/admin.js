/* Admin panel JS – satır içi script yok (CSP: script-src 'self'). Tüm davranışlar data-* ile bağlanır. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var store = {
    get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  };

  /* Tema */
  var root = document.documentElement;
  var th = store.get('admin_theme') || (window.matchMedia && matchMedia('(prefers-color-scheme:dark)').matches ? 'dark' : 'light');
  root.setAttribute('data-theme', th);

  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-theme-toggle]');
    if (t) {
      th = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', th); store.set('admin_theme', th);
      return;
    }
    /* Mobil menü */
    var tg = e.target.closest('[data-toggle="side"]');
    if (tg) { $('#side').classList.toggle('open'); $('.scrim').classList.toggle('show'); return; }
    /* Açılır menüleri dışarı tıklayınca kapat */
    $$('details.dd[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
    /* Sekmeler (istemci tarafı) */
    var tab = e.target.closest('[data-tab]');
    if (tab) {
      var grp = tab.closest('[data-tabs]');
      $$('[data-tab]', grp).forEach(function (b) { b.classList.toggle('on', b === tab); });
      $$('.tabpane', grp).forEach(function (p) { p.classList.toggle('on', p.id === tab.getAttribute('data-tab')); });
      store.set('tab_' + (grp.getAttribute('data-tabs')), tab.getAttribute('data-tab'));
      return;
    }
    /* Panoya kopyala */
    var cp = e.target.closest('[data-copy]');
    if (cp) {
      var txt = cp.getAttribute('data-copy');
      (navigator.clipboard ? navigator.clipboard.writeText(txt) : Promise.reject()).then(function () {
        var o = cp.textContent; cp.textContent = 'Kopyalandı ✓'; setTimeout(function () { cp.textContent = o; }, 1500);
      }).catch(function () { window.prompt('Kopyalayın:', txt); });
      return;
    }
    /* Teklif kalemi ekle/sil */
    if (e.target.closest('[data-add-row]')) { addRow(); return; }
    var rm = e.target.closest('[data-del-row]');
    if (rm) { var tr = rm.closest('tr'); if ($$('#qitems tbody tr').length > 1) { tr.remove(); } else { $$('input,textarea', tr).forEach(function (i) { i.value = ''; }); } calc(); return; }
    /* Rastgele şifre */
    var pg = e.target.closest('[data-genpass]');
    if (pg) {
      var a = new Uint32Array(14), chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#$%', s = '';
      crypto.getRandomValues(a);
      for (var i = 0; i < a.length; i++) s += chars[a[i] % chars.length];
      s = s.slice(0, 11) + 'aA7';
      var inp = $(pg.getAttribute('data-genpass')); if (inp) { inp.value = s; inp.type = 'text'; }
      return;
    }
  });

  /* Sekmelerin son seçimini hatırla */
  $$('[data-tabs]').forEach(function (g) {
    var last = store.get('tab_' + g.getAttribute('data-tabs'));
    if (last && $('[data-tab="' + last + '"]', g)) $('[data-tab="' + last + '"]', g).click();
  });

  /* Onay penceresi: <form data-confirm="..."> veya <button data-confirm="..."> */
  document.addEventListener('submit', function (e) {
    var c = e.target.getAttribute('data-confirm') || (e.submitter && e.submitter.getAttribute('data-confirm'));
    if (c && !window.confirm(c)) e.preventDefault();
  });

  /* Karakter sayacı (SEO): <input data-count="60"> */
  $$('[data-count]').forEach(function (el) {
    var max = +el.getAttribute('data-count');
    var out = document.createElement('small'); el.parentNode.appendChild(out);
    var upd = function () { var n = el.value.length; out.textContent = n + ' / ' + max + ' karakter'; out.style.color = n > max ? '#dc2626' : ''; };
    el.addEventListener('input', upd); upd();
  });

  /* Google önizleme */
  $$('[data-serp]').forEach(function (box) {
    var t = $(box.getAttribute('data-title')), d = $(box.getAttribute('data-desc'));
    var upd = function () {
      box.innerHTML = '';
      var a = document.createElement('div'); a.className = 't'; a.textContent = (t.value || 'Sayfa başlığı').slice(0, 70);
      var b = document.createElement('div'); b.className = 'u'; b.textContent = box.getAttribute('data-url');
      var c = document.createElement('div'); c.className = 'd'; c.textContent = (d.value || 'Açıklama').slice(0, 160);
      box.appendChild(a); box.appendChild(b); box.appendChild(c);
    };
    t.addEventListener('input', upd); d.addEventListener('input', upd); upd();
  });

  /* Görsel önizleme */
  $$('input[type=file][data-preview]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var img = $(inp.getAttribute('data-preview')); if (!img || !inp.files[0]) return;
      img.src = URL.createObjectURL(inp.files[0]); img.hidden = false;
    });
  });

  /* Sürükle-bırak sıralama: <tbody data-sortable data-url="?p=projects"> ; satır: <tr class="srow" data-id> */
  $$('[data-sortable]').forEach(function (list) {
    var drag = null;
    list.addEventListener('dragstart', function (e) { drag = e.target.closest('.srow'); if (drag) { drag.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', ''); } catch (x) {} } });
    list.addEventListener('dragover', function (e) {
      e.preventDefault(); var over = e.target.closest('.srow'); if (!drag || !over || over === drag) return;
      var r = over.getBoundingClientRect(); over.parentNode.insertBefore(drag, e.clientY > r.top + r.height / 2 ? over.nextSibling : over);
    });
    list.addEventListener('dragend', function () {
      if (!drag) return; drag.classList.remove('dragging'); drag = null;
      var fd = new FormData();
      fd.append('action', 'reorder'); fd.append('_csrf', $('meta[name=csrf]') ? $('meta[name=csrf]').content : list.getAttribute('data-csrf'));
      $$('.srow', list).forEach(function (r) { fd.append('ids[]', r.getAttribute('data-id')); });
      fetch(list.getAttribute('data-url'), { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) { if (!j.ok) alert('Sıralama kaydedilemedi'); }).catch(function () { alert('Sıralama kaydedilemedi'); });
    });
    $$('.srow', list).forEach(function (r) { r.setAttribute('draggable', 'true'); });
  });

  /* Kullanıcı kartları: çevrimiçi durumunu periyodik güncelle (açık form varsa dokunma) */
  var uc = $('#ucards');
  if (uc) setInterval(function () {
    if (document.hidden || $('#ucards details[open]') || (document.activeElement && /INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName))) return;
    fetch(location.href, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (h) {
      var d = new DOMParser().parseFromString(h, 'text/html'), n = d.querySelector('#ucards'); if (!n || $('#ucards details[open]')) return;
      uc.innerHTML = n.innerHTML; var c = d.querySelector('#online-count'); if (c && $('#online-count')) $('#online-count').textContent = c.textContent;
    }).catch(function () { });
  }, (parseInt(uc.getAttribute('data-autorefresh'), 10) || 45) * 1000);

  /* Teklif satırları ve canlı toplam */
  function addRow() {
    var tb = $('#qitems tbody'), tpl = $('#qrow-tpl'); if (!tb || !tpl) return;
    var tr = document.createElement('tr'); tr.innerHTML = tpl.innerHTML; tb.appendChild(tr);
  }
  function num(v) { return parseFloat(String(v).replace(',', '.')) || 0; }
  function calc() {
    var f = $('#qform'); if (!f) return;
    var sub = 0; $$('#qitems tbody tr').forEach(function (tr) { sub += num($('[name="qty[]"]', tr).value) * num($('[name="price[]"]', tr).value); });
    var disc = sub * Math.min(100, Math.max(0, num($('[name=discount_pct]', f).value))) / 100, base = sub - disc, tax = base * Math.max(0, num($('[name=tax_pct]', f).value)) / 100;
    var fmt = function (n) { return n.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    $('#t-sub').textContent = fmt(sub); $('#t-disc').textContent = '- ' + fmt(disc); $('#t-tax').textContent = fmt(tax); $('#t-total').textContent = fmt(base + tax);
  }
  /* Gelen tekliflerden müşteri seç -> form alanlarını doldur */
  document.addEventListener('change', function (e) {
    var f = $('#qform'); if (!f) return;
    if (e.target.id === 'lead-pick') {
      var o = e.target.options[e.target.selectedIndex], set = function (n, v) { var el = $('[name="' + n + '"]', f); if (el) el.value = v || ''; };
      $('#f_lead_id').value = e.target.value || '';
      if (!e.target.value) return;
      set('client_name', o.getAttribute('data-name')); set('client_company', o.getAttribute('data-company'));
      set('client_email', o.getAttribute('data-email')); set('client_phone', o.getAttribute('data-phone'));
      var lg = o.getAttribute('data-lang'); if (lg === 'tr' || lg === 'en') set('lang', lg);
    }
    /* Katalogdan hizmet seç -> boş satıra (yoksa yeni satıra) ad, açıklama ve fiyatı yaz */
    if (e.target.id === 'cat-pick') {
      var cat = []; try { cat = JSON.parse(f.getAttribute('data-catalog') || '[]'); } catch (x) { }
      var it = cat.filter(function (c) { return String(c.id) === e.target.value; })[0]; if (!it) return;
      var en = ($('[name=lang]', f).value === 'en'), rowEl = null;
      $$('#qitems tbody tr').forEach(function (tr) { if (!rowEl && !$('[name="title[]"]', tr).value.trim()) rowEl = tr; });
      if (!rowEl) { addRow(); var all = $$('#qitems tbody tr'); rowEl = all[all.length - 1]; }
      $('[name="title[]"]', rowEl).value = (en && it.title_en) ? it.title_en : it.title_tr;
      $('[name="detail[]"]', rowEl).value = (en && it.detail_en) ? it.detail_en : it.detail_tr;
      $('[name="price[]"]', rowEl).value = parseFloat(it.price) || 0;
      $('[name="qty[]"]', rowEl).value = $('[name="qty[]"]', rowEl).value || 1;
      e.target.value = ''; calc();
    }
  });
  document.addEventListener('input', function (e) { if (e.target.closest('#qform') && /qty|price|discount_pct|tax_pct/.test(e.target.name || '')) calc(); });
  calc();

  /* Mail yazma: şablon seçilince konu/gövde doldur */
  var mt = $('#mail-tpl');
  if (mt) {
    var data = JSON.parse(mt.getAttribute('data-tpls') || '{}');
    mt.addEventListener('change', function () {
      var t = data[mt.value]; if (!t) return;
      $('#f_subject').value = t.subject; $('#f_body').value = t.body;
    });
  }

  /* WhatsApp metni değişince bağlantıyı güncelle */
  var wa = $('#wa-text');
  if (wa) {
    var link = $('#wa-link'), base = link.getAttribute('data-base');
    wa.addEventListener('input', function () { link.href = base + '?text=' + encodeURIComponent(wa.value); });
  }

  /* Geri yükleme onayı: kullanıcı "GERİ YÜKLE" yazmalı (form veya gönder düğmesinde data-type-confirm) */
  document.addEventListener('submit', function (e) {
    var w = e.target.getAttribute('data-type-confirm') || (e.submitter && e.submitter.getAttribute('data-type-confirm'));
    if (!w) return;
    var v = window.prompt('Bu işlem geri alınamaz. Onaylamak için "' + w + '" yazın:');
    if (v !== w) e.preventDefault();
  });

  /* Tümünü seç */
  document.addEventListener('change', function (e) {
    var c = e.target.closest('[data-check-all]');
    if (c) $$('input[name="ids[]"]', c.closest('form')).forEach(function (i) { i.checked = c.checked; });
  });

  /* Flash mesajlarını kısa süre sonra gizle */
  $$('.alert.success').forEach(function (a) { setTimeout(function () { a.style.transition = 'opacity .4s'; a.style.opacity = '0'; setTimeout(function () { a.remove(); }, 450); }, 5000); });
})();
