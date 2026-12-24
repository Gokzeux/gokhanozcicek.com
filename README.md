# Gökhan Özçiçek – Admin Panel (PHP 8 + MySQL)

Portföy sitenizin tüm içeriğini, gelen teklifleri (CRM), projeleri, SEO'yu, mailleri ve yedekleri yöneten yönetim paneli.
Bağımlılık yoktur (Composer / npm gerekmez); Bootstrap/Tailwind yerine hafif, özel bir CSS kullanılır, harici CDN çağrısı yapılmaz.

## 1. Gereksinimler
PHP 8.0+ (eklentiler: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zlib`) · MySQL 5.7+ / MariaDB 10.3+ · Apache (`mod_rewrite` önerilir) veya Nginx.

## 2. Kurulum (5 dk)
1. Zip içeriğini sitenizin kök klasörüne yükleyin (mevcut `assets/`, `projeler/`, `kariyer.html` klasörlerinizin yanına; **`assets/css/style.css` ve görselleriniz aynen kalır**). Eski `index.html` yerine `index.php` kullanılır (otomatik yönlendirme vardır).
2. Hosting panelinden boş bir MySQL veritabanı + kullanıcı oluşturun.
3. Tarayıcıdan `https://alanadiniz.com/install.php` açın → gereksinimleri kontrol eder, veritabanı bilgilerini ve **kendi admin e-posta/şifrenizi** sorar, `.env` dosyasını yazar, tabloları ve varsayılan içeriği kurar, kendini siler.
4. `https://alanadiniz.com/admin/` adresinden giriş yapın.

**Elle kurulum (alternatif):** `.env.example` → `.env` olarak kopyalayıp doldurun; phpMyAdmin ile `database/database.sql` dosyasını içe aktarın; aşağıdaki varsayılan hesapla girin.

### Varsayılan admin (yalnızca elle kurulumda)
| E-posta | Şifre |
|---|---|
| `admin@gokhanozcicek.com` | `Admin!2026-Degistir` |

İlk girişte şifre değiştirmeniz **zorunludur**. `install.php` kullanırsanız bu hesap sizin seçtiğiniz bilgilerle değiştirilir.

## 3. Klasör yapısı
```
index.php, iletisim.php, go.php   Genel site, form uç noktası, proje tıklama sayacı
install.php                       Kurulum sihirbazı (kurulumdan sonra silinir)
admin/                            Panel (index.php router, login.php, pages/*, assets/)
app/                              Çekirdek: db, auth, mailer, pdf, quote, backup, upload, helpers  (web'den kapalı)
database/database.sql             Şema + varsayılan veri
cron/daily.php                    Günlük bakım (yedek, hatırlatma, temizlik)
storage/                          Yedekler, müşteri dosyaları, loglar, oturumlar (web'den kapalı)
uploads/                          Panelden yüklenen görseller (PHP çalıştırma kapalı)
.env                              Gizli ayarlar (web'den kapalı)
```

## 4. Özellikler ve kullanım
- **Dashboard:** toplam / yeni / okunmamış / bu ay talepler, dönüşüm oranı, en çok istenen hizmetler, durum dağılımı, 30 günlük teklif ve 14 günlük ziyaretçi grafiği, son aktiviteler, yaklaşan hatırlatmalar, **canlı sistem uyarıları**.
- **Teklifler / CRM:** formdan gelenler otomatik düşer (ad, e-posta, telefon, firma, hizmet, bütçe, mesaj, tarih, IP, cihaz, kaynak). 7 durum, filtre/arama, toplu işlem, CSV dışa aktarma. Detayda: not, hatırlatma, dosya/teklif PDF yükleme (indirme yetkili), mail gönderme (şablon + ek), WhatsApp bağlantısı (düzenlenebilir metin), zaman çizelgesi.
- **Teklif PDF:** kalem kalem hizmet, indirim, KDV, süre, not, şartlar; TR/EN; TL/USD/EUR. Önizle, indir, **müşteriye PDF ekli mail gönder** (müşterinin dosyalarına otomatik eklenir ve durum “Teklif gönderildi” olur).
- **Mail:** yeni teklifte müşteriye otomatik “Talebiniz alındı…” ve size “Yeni teklif geldi” maili (Genel ayarlar'dan açılıp kapatılır). Şablonlar TR/EN panelden düzenlenir; test gönderimi ve mail kayıtları vardır.
- **Projeler:** ekle / düzenle / sil / gizle, görsel yükleme, teknoloji etiketleri, demo ve GitHub linki, **sürükle-bırak veya okla sıralama**, tıklama sayısı. Sitede anında yansır.
- **Site içeriği:** tüm başlık/açıklama metinleri TR ve EN ayrı sekmelerde; **Hizmetler** ve **SSS** ekle/sil/sırala; iletişim ve sosyal linkler, footer, logo, profil fotoğrafı **Genel ayarlar**'da.
- **SEO:** sayfa bazında title, description, keywords, OG görseli, canonical (TR/EN), Google önizlemesi ve karakter sayacı. Ana sayfa sitede doğrudan kullanılır; yeni sayfalar için `seo_for('anahtar')`.
- **Kullanıcılar:** Süper Admin ve Editör rolleri; şifre değiştirme, 2 adımlı doğrulama (TOTP – Google/Microsoft Authenticator), giriş/işlem/mail kayıtları, kilit açma.
- **İstatistik:** günlük tekil ziyaretçi, form gönderimi, ziyaretçi→teklif oranı, en çok tıklanan projeler, cihaz/tarayıcı/işletim sistemi/kaynak/dil. KVKK uyumlu: ham IP saklanmaz, botlar ve “Do Not Track” sayılmaz.
- **Yedekleme:** tek tıkla SQL yedeği (.sql.gz), indirme, geri yükleme (önce otomatik güvenlik yedeği alınır, “GERİ YÜKLE” yazarak onaylanır), dosyadan geri yükleme.
- **Bildirimler:** yeni teklif, okunmamış mesaj, hatırlatma ve sistem uyarıları.

### Eklediğim ek profesyonel özellikler
2FA (TOTP) · CSV dışa aktarma · toplu işlemler · teklif kopyalama · otomatik günlük yedek + eski kayıt temizliği (cron) · hatırlatma bildirimleri · IP beyaz listesi · yönetici arayüzünde koyu tema · SMTP şifresinin AES-256-GCM ile şifrelenmesi · Google önizlemeli SEO editörü · site, veritabanı kapalıyken bile varsayılan içerikle ayakta kalır.

## 5. Mail (SMTP) ayarı
Panel → **Genel ayarlar → Mail (SMTP)**. Gmail: sunucu `smtp.gmail.com`, port `587`, STARTTLS, kullanıcı = Gmail adresiniz, şifre = Google hesabından alınan **Uygulama şifresi**. Alan adınızın kendi mail sunucusu (örn. `mail.alanadiniz.com`, 465/SSL) daha iyi teslimat sağlar. Kaydedip “SMTP'yi test et”e basın. SMTP boşsa PHP `mail()` denenir (spam riski yüksektir).

## 6. Güvenlik özeti
Hazırlanmış PDO sorguları (SQL injection) · tüm çıktılar kaçışlı + sıkı CSP (XSS) · her POST'ta CSRF token, çıkış sadece POST · `password_hash` (bcrypt/otomatik yeniden hash) + şifre politikası · IP başına 5 hatalı denemede 15 dk kilit (+ hesap bazlı dağıtık saldırı eşiği), tüm girişler kayıtlı · oturum: HttpOnly, SameSite=Strict, Secure (HTTPS'de), kimlik yenileme, boşta/mutlak süre, tarayıcı parmak izi · yükleme: uzantı beyaz listesi + gerçek MIME kontrolü + rastgele ad + görsellerin yeniden işlenmesi + `uploads/` içinde kod çalıştırma kapalı + müşteri dosyaları web dışı ve yetkili indirme · public form: honeypot, IP hız sınırı, Origin kontrolü, tekrar kayıt engeli · CSV formül enjeksiyonu koruması · mail başlık enjeksiyonu koruması · `javascript:` gibi URL'ler reddedilir.

**Canlıya almadan önce yapın:**
1. `install.php` silinmiş olmalı (sihirbaz silmeyi dener).
2. Siteyi **HTTPS** ile yayınlayın; `.env` içinde `APP_URL=https://…`.
3. Admin klasörünü yeniden adlandırın (örn. `yonetim-x7k2`) ve `.env` → `ADMIN_DIR=yonetim-x7k2` yapın; mümkünse `ADMIN_ALLOWED_IPS=` ile IP kısıtlayın.
4. `APP_DEBUG=false` (kurulum böyle bırakır). Cloudflare/proxy arkasındaysanız `TRUSTED_PROXY=true`.
5. Panelde **2FA'yı** açın, SMTP'yi girin, ilk yedeği alın.
6. `.env` dosyasının tarayıcıdan açılamadığını deneyin (`https://alanadiniz.com/.env` → 403/404 olmalı).

### Nginx
Apache `.htaccess` dosyaları Nginx'te çalışmaz; şu kuralları ekleyin:
```nginx
location ~ ^/(app|storage|database|cron)/ { deny all; }
location ~ /\.(env|git) { deny all; }
location ^~ /cron/daily.php { allow all; try_files $uri =404; fastcgi_pass unix:/run/php/php8.2-fpm.sock; include fastcgi_params; fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name; }
location ^~ /uploads/ { location ~ \.(php|phtml|phar)$ { deny all; } }
location = /index.html { return 301 /index.php; }
```

## 7. Cron (önerilir)
Günlük otomatik yedek (son 14 kalır), hatırlatma bildirimleri, eski log temizliği:
```
0 3 * * *  php /home/KULLANICI/public_html/cron/daily.php
```
CLI yoksa web cron: `https://alanadiniz.com/cron/daily.php?token=<.env içindeki CRON_TOKEN>`

## 8. Notlar
- **Yedek kapsamı:** veritabanı. `uploads/` ve `storage/leadfiles/` klasörlerini hosting yedeğinizle birlikte saklayın.
- **Siteyi özelleştirme:** `index.php` sizin orijinal HTML/CSS/JS'inizin aynısıdır; yalnızca metin, proje, hizmet, SSS ve iletişim verileri veritabanından gelir. `assets/css/style.css` değiştirilmedi.
- **2FA kurulumu:** QR yerine gizli anahtar gösterilir (uygulamada “anahtar girerek ekle”). Cihazınızı kaybederseniz başka bir Süper Admin Kullanıcılar sayfasından 2FA'yı sıfırlayabilir; tek Süper Admin sizseniz `users.totp_secret` alanını veritabanından `NULL` yapın.
- **PDF fontu:** Liberation Sans (SIL OFL 1.1) `app/fonts/` içinde paketlidir; Türkçe karakterleri destekler. Fontta ₺ glifi olmadığı için PDF'te “TL” yazılır.
- **Şifre sıfırlama:** panelde “şifremi unuttum” yoktur (yönetici hesabı için bilinçli). Başka bir Süper Admin Kullanıcılar sayfasından şifreyi sıfırlar; tek hesap sizseniz phpMyAdmin'de `users.password_hash` alanına PHP ile üretilmiş `password_hash()` değeri yazın.

## Genel sayfa – Tailwind CSS

Genel site (`index.php`) Tailwind CSS v4 ile yazılmıştır; derlenmiş stil dosyası `assets/css/tailwind.css` olarak gelir, **sunucuda Node/npm gerekmez**.
Sayfadaki sınıfları değiştirirseniz (geliştirme makinenizde): `npm i tailwindcss` ardından `node tools/build-tailwind.mjs`.
Renkler `tools/tailwind-input.css` içindeki `--c-*` değişkenlerinden değiştirilir (açık/koyu tema).

## Teklif ekranı: müşteri seçimi, hizmet kataloğu

- **Hizmet kataloğu** (CRM menüsü): teklifte kullanılan hizmetler ve birim fiyatları. Sürükle-bırak veya ok düğmeleriyle sıralanır, pasife alınabilir. Kurulumla gelen 4 kalem **örnek fiyatlıdır**, kendi fiyatlarınızla değiştirin. (“Hizmetler” menüsü ise sitede görünen hizmet kartlarıdır.)
- **Teklif oluştur**: “Gelen tekliflerden müşteri seç” listesi veritabanındaki talepleri getirir; seçince ad, firma, e-posta, telefon ve dil otomatik dolar ve teklif o müşteriye bağlanır. “Hizmet kataloğundan ekle” listesi seçilen hizmeti ve fiyatını satıra yazar (fiyat sonradan değiştirilebilir).
- Eski kurulumu yükseltiyorsanız tablo, kataloğa ilk girişte otomatik oluşur (`catalog_services`).

## Giriş: "Beni hatırla" ve sadeleştirilmiş panel

- Giriş ekranındaki **Beni hatırla** kutusu işaretlenirse tarayıcıya 30 günlük, HttpOnly + SameSite=Strict bir çerez verilir. Veritabanında yalnızca jetonun hash'i tutulur; jeton her kullanımda yenilenir, tarayıcı (User-Agent) uyuşmazsa, süre dolarsa veya kullanıcı pasife alınırsa geçersiz olur. Çıkış yapınca ve şifre değişince silinir. Ortak bilgisayarlarda işaretlemeyin.
- Menüde sık kullanılanlar (Ana sayfa, Gelen talepler, Tekliflerim, Hizmet ve fiyatlar, Projeler) açık; “Web sitesi” ve “Ayarlar ve sistem” grupları katlanır. Müşteri sayfasında ikincil bölümler (mail, hatırlatma, dosyalar, geçmiş…) tıklayınca açılır.
