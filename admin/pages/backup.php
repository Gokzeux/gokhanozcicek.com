<?php
/** Yedekleme (yalnızca Süper Admin): SQL yedek al, indir, geri yükle, sil. */

$self = u(['p' => 'backup']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = post('action');
    try {
        if ($a === 'create') {
            $n = create_backup('manual');
            log_activity('backup', 'Oluşturuldu: ' . $n);
            flash('Yedek oluşturuldu: ' . $n);
        } elseif ($a === 'delete' && ($p = backup_path(post('name')))) {
            unlink($p);
            log_activity('backup', 'Silindi: ' . post('name'));
            flash('Yedek silindi.');
        } elseif ($a === 'restore') {
            $sql = null;
            if ($p = backup_path(post('name'))) {
                $sql = read_backup_file($p);
                $src = basename($p);
            } elseif (!empty($_FILES['sqlfile']['tmp_name']) && ($_FILES['sqlfile']['error'] ?? 1) === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['sqlfile']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['sql', 'gz'], true)) {
                    throw new RuntimeException('Yalnızca .sql veya .sql.gz dosyası yüklenebilir.');
                }
                $sql = $ext === 'gz' ? (string) gzdecode((string) file_get_contents($_FILES['sqlfile']['tmp_name'])) : (string) file_get_contents($_FILES['sqlfile']['tmp_name']);
                $src = 'yüklenen dosya';
            }
            if (!$sql) {
                throw new RuntimeException('Geri yüklenecek yedek bulunamadı veya boş.');
            }
            $safety = create_backup('prerestore');       // geri yüklemeden önce otomatik güvenlik yedeği
            $count = restore_sql($sql);
            log_activity('backup', 'Geri yüklendi: ' . $src);
            flash("Geri yükleme tamamlandı ($count ifade). Önceki durumun güvenlik yedeği: $safety");
            // Geri yüklenen veritabanında oturum kullanıcısı olmayabilir
            if (!row('SELECT id FROM users WHERE id = ? AND active = 1', [$user['id']])) {
                logout_user(false);
                redirect('login.php');
            }
        }
    } catch (Throwable $e) {
        flash('İşlem başarısız: ' . $e->getMessage(), 'danger');
    }
    redirect($self);
}
$list = list_backups();
$actions = '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="action" value="create"><button class="btn primary">' . icon('backup', 16) . ' Şimdi yedek al</button></form>';
?>
<div class="alert info">Yedekler <code>storage/backups/</code> klasöründe tutulur ve web’den erişilemez. Yedek <strong>veritabanını</strong> kapsar; yüklenen görseller ve müşteri dosyaları için <code>uploads/</code> ve <code>storage/leadfiles/</code> klasörlerini de hosting panelinizden yedekleyin. Otomatik günlük yedek için <code>cron/daily.php</code> kullanın (README).</div>
<div class="card"><h2>Mevcut yedekler</h2>
<?php if (!$list): ?><div class="empty">Henüz yedek yok.</div><?php else: ?>
<div class="tw"><table><thead><tr><th>Dosya</th><th>Boyut</th><th>Tarih</th><th></th></tr></thead><tbody>
<?php foreach ($list as $b): ?><tr><td class="mono"><?= e($b['name']) ?></td><td class="nowrap"><?= e(round($b['size'] / 1024, 1)) ?> KB</td><td class="nowrap"><?= e(date('d.m.Y H:i', $b['time'])) ?></td>
  <td><div class="acts"><a class="btn sm" href="download.php?t=backup&name=<?= e(urlencode($b['name'])) ?>"><?= icon('download', 14) ?> İndir</a>
    <?= form_open($self, false, 'inline') ?><input type="hidden" name="action" value="restore"><input type="hidden" name="name" value="<?= e($b['name']) ?>"><button class="btn sm" data-type-confirm="GERİ YÜKLE">Geri yükle</button></form>
    <?= form_open($self, false, 'inline') ?><input type="hidden" name="action" value="delete"><input type="hidden" name="name" value="<?= e($b['name']) ?>"><button class="btn sm danger" data-confirm="Yedek dosyası silinsin mi?"><?= icon('trash', 14) ?></button></form></div></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<div class="card"><h2>Dosyadan geri yükle</h2>
  <p class="muted">Daha önce indirdiğiniz <code>.sql</code> veya <code>.sql.gz</code> yedeğini yükleyin. İşlemden önce mevcut veritabanının otomatik güvenlik yedeği alınır. Mevcut veriler yedekteki verilerle <strong>değiştirilir</strong>.</p>
  <?= form_open($self, true, '') ?><input type="hidden" name="action" value="restore">
  <div class="fld"><input type="file" name="sqlfile" accept=".sql,.gz" required></div><button class="btn danger" type="submit" data-type-confirm="GERİ YÜKLE"><?= icon('upload', 15) ?> Yükle ve geri yükle</button></form></div>
