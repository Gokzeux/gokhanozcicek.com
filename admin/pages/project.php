<?php
/** Proje ekle / düzenle. */

$id = (int) get('id');
$pr = $id ? row('SELECT * FROM projects WHERE id = ?', [$id]) : null;
if ($id && !$pr) {
    flash('Proje bulunamadı.', 'danger');
    redirect(u(['p' => 'projects']));
}
$d = $pr ?? ['title_tr' => '', 'title_en' => '', 'desc_tr' => '', 'desc_en' => '', 'tags' => '', 'demo_url' => '', 'github_url' => '', 'image' => '', 'active' => 1];

/** Yalnızca http(s) veya site içi göreli bağlantıya izin verir (javascript: vb. engellenir). */
function safe_url(string $u): string
{
    $u = trim($u);
    if ($u === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $u) && filter_var($u, FILTER_VALIDATE_URL)) {
        return mb_substr($u, 0, 500);
    }
    return preg_match('#^[A-Za-z0-9_./\-?=&%\#]+$#', $u) && !preg_match('#^[a-z]+:#i', $u) ? mb_substr($u, 0, 500) : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = [
        'title_tr' => mb_substr(post('title_tr'), 0, 250), 'title_en' => mb_substr(post('title_en'), 0, 250),
        'desc_tr' => mb_substr(post('desc_tr'), 0, 2000), 'desc_en' => mb_substr(post('desc_en'), 0, 2000),
        'tags' => mb_substr(implode(', ', array_filter(array_map('trim', explode(',', post('tags'))))), 0, 250),
        'demo_url' => safe_url(post('demo_url')), 'github_url' => safe_url(post('github_url')), 'active' => post('active') === '1' ? 1 : 0,
    ];
    if ($f['title_tr'] === '') {
        flash('Türkçe proje adı gerekli.', 'danger');
        $d = $f + $d;
    } else {
        [$ok, $img] = save_public_image('image', 'projects');
        if (!$ok) {
            flash($img, 'danger');
            $d = $f + $d;
        } else {
            $image = $pr['image'] ?? null;
            if ($img) {
                delete_public_file($image);
                $image = $img;
            } elseif (post('remove_image') === '1') {
                delete_public_file($image);
                $image = null;
            }
            if ($pr) {
                q('UPDATE projects SET title_tr=?, title_en=?, desc_tr=?, desc_en=?, tags=?, demo_url=?, github_url=?, active=?, image=? WHERE id=?', [...array_values($f), $image, $id]);
            } else {
                $sort = (int) val('SELECT COALESCE(MAX(sort),0) FROM projects') + 1;
                q('INSERT INTO projects (title_tr,title_en,desc_tr,desc_en,tags,demo_url,github_url,active,image,sort,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)', [...array_values($f), $image, $sort, now()]);
                $id = last_id();
            }
            log_activity('project', $f['title_tr']);
            flash('Proje kaydedildi.');
            redirect(u(['p' => 'projects']));
        }
    }
}
$title = $pr ? 'Projeyi düzenle' : 'Yeni proje';
$actions = '<a class="btn" href="' . e(u(['p' => 'projects'])) . '">← Projelere dön</a>';
?>
<?= form_open('', true) ?>
<div class="split">
  <div>
    <div class="card"><h2>Türkçe</h2>
      <?= f_input('Proje adı (TR)', 'title_tr', $d['title_tr'], ['required' => true, 'maxlength' => 250]) ?>
      <?= f_text('Açıklama (TR)', 'desc_tr', $d['desc_tr'], ['rows' => 4]) ?>
    </div>
    <div class="card"><h2>English</h2>
      <?= f_input('Project title (EN)', 'title_en', $d['title_en'], ['maxlength' => 250, 'help' => 'Boş bırakılırsa Türkçe başlık kullanılır.']) ?>
      <?= f_text('Description (EN)', 'desc_en', $d['desc_en'], ['rows' => 4]) ?>
    </div>
  </div>
  <div>
    <div class="card"><h2>Detaylar</h2>
      <?= f_input('Teknoloji etiketleri', 'tags', $d['tags'], ['placeholder' => 'PHP, Laravel, MySQL', 'help' => 'Virgülle ayırın.']) ?>
      <?= f_input('Demo linki', 'demo_url', $d['demo_url'], ['placeholder' => 'https://… veya projeler/crm/']) ?>
      <?= f_input('GitHub linki', 'github_url', $d['github_url'], ['placeholder' => 'https://github.com/…']) ?>
      <?= f_check('Sitede yayında', 'active', (bool) $d['active']) ?>
    </div>
    <div class="card"><h2>Görsel</h2>
      <img id="pv" class="preview" src="<?= $d['image'] ? '../' . e($d['image']) : '' ?>" alt="" <?= $d['image'] ? '' : 'hidden' ?>>
      <div class="fld"><input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/avif" data-preview="#pv"><small>JPG, PNG, WebP veya AVIF · en fazla 5 MB. Yüklenen görseller güvenlik için yeniden işlenir.</small></div>
      <?php if ($d['image']): ?><?= f_check('Mevcut görseli kaldır', 'remove_image', false) ?><?php endif; ?>
    </div>
    <button class="btn primary block" type="submit">Kaydet</button>
  </div>
</div>
</form>
