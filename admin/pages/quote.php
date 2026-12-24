<?php
/** Teklif oluştur / düzenle, PDF önizle, müşteriye mail ile gönder. */

catalog_ready();
$id = (int) get('id');
$leadId = (int) get('lead');
$quote = $id ? row('SELECT * FROM quotes WHERE id = ?', [$id]) : null;
if ($id && !$quote) {
    flash('Teklif bulunamadı.', 'danger');
    redirect(u(['p' => 'quotes']));
}
$lead = null;
if ($quote && $quote['lead_id']) {
    $lead = row('SELECT * FROM leads WHERE id = ?', [$quote['lead_id']]);
} elseif ($leadId) {
    $lead = row('SELECT * FROM leads WHERE id = ?', [$leadId]);
}

$itemsDb = $quote ? rows('SELECT * FROM quote_items WHERE quote_id = ? ORDER BY sort, id', [$id]) : [];
$lang = $quote['lang'] ?? ($lead['lang'] ?? 'tr');
$d = $quote ?? [
    'lang' => $lang, 'currency' => setting('quote_currency', 'TRY'), 'client_name' => $lead['name'] ?? '', 'client_company' => $lead['company'] ?? '',
    'client_email' => $lead['email'] ?? '', 'client_phone' => $lead['phone'] ?? '', 'client_address' => '', 'discount_pct' => 0,
    'tax_pct' => setting('quote_tax', '20'), 'valid_days' => setting('quote_valid_days', '15'), 'delivery_time' => '', 'notes' => '',
    'terms' => setting($lang === 'en' ? 'quote_terms_en' : 'quote_terms_tr', ''), 'status' => 'draft', 'number' => '', 'lead_id' => $lead['id'] ?? null,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = post('do', 'save');
    $titles = (array) ($_POST['title'] ?? []);
    $details = (array) ($_POST['detail'] ?? []);
    $qtys = (array) ($_POST['qty'] ?? []);
    $prices = (array) ($_POST['price'] ?? []);
    $items = [];
    foreach ($titles as $i => $tt) {
        $tt = trim((string) $tt);
        if ($tt === '') {
            continue;
        }
        $items[] = ['title' => mb_substr($tt, 0, 250), 'detail' => mb_substr(trim((string) ($details[$i] ?? '')), 0, 2000), 'qty' => max(0, (float) ($qtys[$i] ?? 1)), 'unit_price' => max(0, (float) ($prices[$i] ?? 0))];
    }
    $cur = in_array(post('currency'), ['TRY', 'USD', 'EUR'], true) ? post('currency') : 'TRY';
    $f = [
        'lang' => post('lang') === 'en' ? 'en' : 'tr', 'client_name' => mb_substr(post('client_name'), 0, 150), 'client_company' => mb_substr(post('client_company'), 0, 150),
        'client_email' => mb_substr(post('client_email'), 0, 190), 'client_phone' => mb_substr(post('client_phone'), 0, 40), 'client_address' => mb_substr(post('client_address'), 0, 250),
        'currency' => $cur, 'discount_pct' => max(0, min(100, (float) post('discount_pct', '0'))), 'tax_pct' => max(0, min(100, (float) post('tax_pct', '0'))),
        'valid_days' => max(1, min(365, (int) post('valid_days', '15'))), 'delivery_time' => mb_substr(post('delivery_time'), 0, 100),
        'notes' => mb_substr((string) ($_POST['notes'] ?? ''), 0, 4000), 'terms' => mb_substr((string) ($_POST['terms'] ?? ''), 0, 4000),
        'status' => isset(QUOTE_STATUSES[post('status')]) ? post('status') : 'draft',
    ];
    // Açılır listeden seçilen müşteri kaydı (doğrulanır; geçersizse mevcut bağ korunur)
    $pickLead = (int) post('lead_id');
    $lead = ($pickLead && ($lr = row('SELECT * FROM leads WHERE id = ?', [$pickLead]))) ? $lr : $lead;
    $f['lead_id'] = $lead['id'] ?? null;
    if ($f['client_name'] === '' || !$items) {
        flash('Müşteri adı ve en az bir hizmet kalemi gerekli.', 'danger');
        $d = $f + $d;
        $itemsDb = $items;
    } else {
        if ($quote) {
            $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($f)));
            q("UPDATE quotes SET $set WHERE id = ?", [...array_values($f), $id]);
        } else {
            $num = quote_next_number();
            q('INSERT INTO quotes (lead_id, number, lang, client_name, client_company, client_email, client_phone, client_address, currency, discount_pct, tax_pct, valid_days, delivery_time, notes, terms, status, created_by, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
                $f['lead_id'], $num, $f['lang'], $f['client_name'], $f['client_company'], $f['client_email'], $f['client_phone'], $f['client_address'], $f['currency'],
                $f['discount_pct'], $f['tax_pct'], $f['valid_days'], $f['delivery_time'], $f['notes'], $f['terms'], $f['status'], $user['id'], now(),
            ]);
            $id = last_id();
            log_activity('quote', $num, $f['lead_id']);
        }
        q('DELETE FROM quote_items WHERE quote_id = ?', [$id]);
        foreach ($items as $i => $it) {
            q('INSERT INTO quote_items (quote_id, sort, title, detail, qty, unit_price) VALUES (?,?,?,?,?,?)', [$id, $i + 1, $it['title'], $it['detail'], $it['qty'], $it['unit_price']]);
        }
        $quote = row('SELECT * FROM quotes WHERE id = ?', [$id]);

        if ($do === 'send') {
            if (!filter_var($quote['client_email'], FILTER_VALIDATE_EMAIL)) {
                flash('Teklif kaydedildi ancak geçerli bir müşteri e-postası olmadığı için gönderilemedi.', 'warning');
            } else {
                $path = quote_pdf_file($id);
                $vars = ['name' => $quote['client_name'], 'quote_number' => $quote['number'], 'email' => $quote['client_email']];
                [$s, $b] = mail_from_template('quote_send', $quote['lang'], $vars);
                [$ok, $err] = send_mail($quote['client_email'], $s, $b, [['path' => $path, 'name' => $quote['number'] . '.pdf']], (string) (setting('notify_email') ?: setting('email')), $quote['lead_id'] ? (int) $quote['lead_id'] : null);
                if ($ok) {
                    q("UPDATE quotes SET status = 'sent', sent_at = ? WHERE id = ?", [now(), $id]);
                    if ($quote['lead_id']) {
                        // PDF'i müşteri dosyalarına da ekle ve durumu ilerlet
                        $stored = bin2hex(random_bytes(12)) . '.pdf';
                        @mkdir(STORAGE . '/leadfiles', 0750, true);
                        copy($path, STORAGE . '/leadfiles/' . $stored);
                        q('INSERT INTO lead_files (lead_id, user_id, orig_name, stored_name, size, kind, created_at) VALUES (?,?,?,?,?,?,?)', [$quote['lead_id'], $user['id'], $quote['number'] . '.pdf', $stored, filesize($path), 'quote', now()]);
                        q("UPDATE leads SET status = 'quoted', updated_at = ? WHERE id = ? AND status IN ('new','contacted')", [now(), $quote['lead_id']]);
                        log_activity('quote_sent', $quote['number'] . ' → ' . $quote['client_email'], (int) $quote['lead_id']);
                    }
                    flash('Teklif kaydedildi ve ' . $quote['client_email'] . ' adresine PDF ile gönderildi.');
                } else {
                    flash('Teklif kaydedildi fakat mail gönderilemedi: ' . $err, 'danger');
                }
            }
        } else {
            flash('Teklif kaydedildi.');
        }
        if ($do === 'pdf') {
            $_SESSION['open_pdf'] = $id;
        }
        redirect(u(['p' => 'quote', 'id' => $id]));
    }
}

$openPdf = null;
$catalog = rows('SELECT id, title_tr, title_en, detail_tr, detail_en, price FROM catalog_services WHERE active = 1 ORDER BY sort, id');
$leadList = rows('SELECT id, name, company, email, phone, lang, status, created_at FROM leads ORDER BY created_at DESC, id DESC LIMIT 500');
$curSym = ['TRY' => '₺', 'USD' => '$', 'EUR' => '€'][(string) setting('quote_currency', 'TRY')] ?? '';
if (!empty($_SESSION['open_pdf']) && (int) $_SESSION['open_pdf'] === $id) {
    $openPdf = $id;
    unset($_SESSION['open_pdf']);
}
$title = $quote ? 'Teklif ' . $quote['number'] : 'Yeni teklif';
$actions = '<a class="btn" href="' . e(u(['p' => 'quotes'])) . '">← Tekliflere dön</a>' . ($quote ? '<a class="btn" target="_blank" href="download.php?t=quote&id=' . $id . '">' . icon('eye', 16) . ' PDF önizle</a><a class="btn" href="download.php?t=quote&id=' . $id . '&dl=1">' . icon('download', 16) . ' PDF indir</a>' : '');
if ($itemsDb === []) {
    $itemsDb = [['title' => '', 'detail' => '', 'qty' => 1, 'unit_price' => '']];
}

$row = function (array $it): string {
    return '<td><input type="text" name="title[]" value="' . e($it['title']) . '" placeholder="Hizmet / kalem adı" maxlength="250">'
        . '<input type="text" name="detail[]" value="' . e($it['detail']) . '" placeholder="Açıklama (isteğe bağlı)" style="margin-top:6px"></td>'
        . '<td class="w-qty"><input type="number" name="qty[]" value="' . e((string) ($it['qty'] === '' ? 1 : (float) $it['qty'])) . '" min="0" step="0.01"></td>'
        . '<td class="w-price"><input type="number" name="price[]" value="' . e($it['unit_price'] === '' ? '' : (string) (float) $it['unit_price']) . '" min="0" step="0.01" placeholder="0.00"></td>'
        . '<td class="w-act"><button class="btn sm danger" type="button" data-del-row title="Satırı sil">' . icon('x', 14) . '</button></td>';
};
?>
<?php if ($openPdf): ?><div class="alert info">PDF hazır. <a href="download.php?t=quote&id=<?= (int) $openPdf ?>" target="_blank">Yeni sekmede aç →</a></div><?php endif; ?>
<?= form_open(u(array_filter(['p' => 'quote', 'id' => $id ?: null, 'lead' => $id ? null : ($lead['id'] ?? null)])), false, '') ?>
<div id="qform" data-catalog="<?= e(json_encode($catalog, JSON_UNESCAPED_UNICODE)) ?>">
<input type="hidden" name="lead_id" id="f_lead_id" value="<?= (int) ($lead['id'] ?? 0) ?>">
<?php if ($lead): ?><div class="alert info">Müşteri kaydı: <a href="<?= e(u(['p' => 'lead', 'id' => $lead['id']])) ?>"><?= e($lead['name']) ?></a> – gönderilen teklif otomatik olarak bu müşterinin dosyalarına eklenir.</div><?php endif; ?>
<div class="split">
  <div>
    <div class="card"><h2>Müşteri bilgileri</h2>
      <div class="fld"><label for="lead-pick">Gelen tekliflerden müşteri seç</label>
        <select id="lead-pick"><option value="">— Seçin (bilgiler otomatik dolar) —</option>
          <?php foreach ($leadList as $l): ?><option value="<?= (int) $l['id'] ?>" data-name="<?= e($l['name']) ?>" data-company="<?= e($l['company']) ?>" data-email="<?= e($l['email']) ?>" data-phone="<?= e($l['phone']) ?>" data-lang="<?= e($l['lang']) ?>"<?= (int) ($lead['id'] ?? 0) === (int) $l['id'] ? ' selected' : '' ?>><?= e($l['name'] . ($l['company'] !== '' ? ' · ' . $l['company'] : '') . ' — ' . substr((string) $l['created_at'], 0, 10)) ?></option><?php endforeach; ?>
        </select><small>Gelen talepler veritabanından listelenir. Seçince ad, firma, e-posta, telefon ve dil formu doldurur; teklif bu müşteri kaydına bağlanır.</small></div>
      <div class="row"><?= f_input('Ad soyad', 'client_name', $d['client_name'], ['required' => true]) ?><?= f_input('Firma', 'client_company', $d['client_company']) ?></div>
      <div class="row"><?= f_input('E-posta', 'client_email', $d['client_email'], ['type' => 'email']) ?><?= f_input('Telefon', 'client_phone', $d['client_phone']) ?></div>
      <?= f_input('Adres', 'client_address', $d['client_address']) ?>
    </div>
    <div class="card"><h2>Hizmet kalemleri</h2>
      <div class="fld"><label for="cat-pick">Hizmet kataloğundan ekle</label>
        <select id="cat-pick"><option value="">— Hizmet seçin (fiyat otomatik gelir) —</option>
          <?php foreach ($catalog as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['title_tr'] . ' — ' . number_format((float) $c['price'], 2, ',', '.') . ' ' . $curSym) ?></option><?php endforeach; ?>
        </select><small><?= $catalog ? 'Fiyatlar “Hizmet kataloğu” sayfasından yönetilir; seçtikten sonra satırdaki fiyatı değiştirebilirsiniz.' : 'Katalog boş. “Hizmet kataloğu” sayfasından hizmet ekleyin.' ?></small></div>
      <div class="tw"><table class="qi" id="qitems"><thead><tr><th>Hizmet</th><th>Adet</th><th>Birim fiyat</th><th></th></tr></thead>
        <tbody><?php foreach ($itemsDb as $it): ?><tr><?= $row($it) ?></tr><?php endforeach; ?></tbody></table></div>
      <template id="qrow-tpl"><?= $row(['title' => '', 'detail' => '', 'qty' => 1, 'unit_price' => '']) ?></template>
      <button class="btn sm mt" type="button" data-add-row><?= icon('plus', 14) ?> Satır ekle</button>
      <div class="totals mt">
        <div><span class="muted">Ara toplam</span><span id="t-sub">0,00</span></div>
        <div><span class="muted">İndirim</span><span id="t-disc">0,00</span></div>
        <div><span class="muted">KDV</span><span id="t-tax">0,00</span></div>
        <div class="gt"><span>Genel toplam</span><span id="t-total">0,00</span></div>
      </div>
    </div>
    <div class="card"><h2>Notlar ve şartlar</h2>
      <?= f_text('Notlar (PDF’te görünür)', 'notes', $d['notes'], ['rows' => 3]) ?>
      <?= f_text('Şartlar (ödeme, kapsam, vb.)', 'terms', $d['terms'], ['rows' => 4]) ?>
    </div>
  </div>
  <div>
    <div class="card"><h2>Teklif ayarları</h2>
      <?php if ($quote): ?><p class="muted">No: <strong><?= e($quote['number']) ?></strong></p><?php endif; ?>
      <div class="row"><?= f_select('PDF dili', 'lang', ['tr' => 'Türkçe', 'en' => 'English'], $d['lang']) ?><?= f_select('Para birimi', 'currency', ['TRY' => 'TL (₺)', 'USD' => 'USD ($)', 'EUR' => 'EUR (€)'], $d['currency']) ?></div>
      <div class="row"><?= f_input('İndirim %', 'discount_pct', (string) (float) $d['discount_pct'], ['type' => 'number', 'min' => 0, 'max' => 100, 'step' => '0.01']) ?><?= f_input('KDV %', 'tax_pct', (string) (float) $d['tax_pct'], ['type' => 'number', 'min' => 0, 'max' => 100, 'step' => '0.01']) ?></div>
      <div class="row"><?= f_input('Geçerlilik (gün)', 'valid_days', (string) $d['valid_days'], ['type' => 'number', 'min' => 1, 'max' => 365]) ?><?= f_input('Teslim süresi', 'delivery_time', $d['delivery_time'], ['placeholder' => 'örn. 3–4 hafta']) ?></div>
      <?= f_select('Durum', 'status', array_map(fn($s) => $s[0], QUOTE_STATUSES), $d['status']) ?>
    </div>
    <div class="card"><h2>İşlem</h2>
      <button class="btn primary block" type="submit" name="do" value="save">Kaydet</button>
      <button class="btn block mt" type="submit" name="do" value="pdf"><?= icon('quotes', 15) ?> Kaydet ve PDF aç</button>
      <button class="btn ok block mt" type="submit" name="do" value="send" data-confirm="Teklif PDF olarak müşteriye e-posta ile gönderilsin mi?"><?= icon('send', 15) ?> Kaydet ve müşteriye mail gönder</button>
      <p class="muted tiny mt">Mail şablonunu “Mail şablonları” sayfasından değiştirebilirsiniz.</p>
    </div>
  </div>
</div>
</div>
</form>
