<?php
/**
 * Sabit listeler (durumlar, kaynaklar, roller) ve varsayılan mail şablonları.
 */

const LEAD_STATUSES = [
    'new'         => ['Yeni', '#2563eb'],
    'contacted'   => ['Görüşme yapıldı', '#7c3aed'],
    'quoted'      => ['Teklif gönderildi', '#d97706'],
    'approved'    => ['Onaylandı', '#059669'],
    'in_progress' => ['Yapım aşamasında', '#0891b2'],
    'completed'   => ['Tamamlandı', '#16a34a'],
    'lost'        => ['Olumsuz', '#dc2626'],
];

const LEAD_SOURCES = [
    'direct' => 'Direkt giriş', 'google' => 'Google', 'whatsapp' => 'WhatsApp', 'instagram' => 'Instagram',
    'linkedin' => 'LinkedIn', 'facebook' => 'Facebook', 'github' => 'GitHub', 'referral' => 'Tavsiye', 'other' => 'Diğer',
];

/** Form "proje türü" değerleri (index.php içindeki select ile aynı anahtarlar). */
const PROJECT_TYPES = [
    'corporate' => 'Kurumsal web sitesi', 'ecommerce' => 'E-ticaret', 'software' => 'Yönetim paneli / özel yazılım', 'other' => 'Diğer',
];

const BUDGETS = [
    '' => 'Belirtilmedi', '0-25k' => '25.000 ₺ altı', '25k-75k' => '25.000 – 75.000 ₺', '75k-150k' => '75.000 – 150.000 ₺', '150k+' => '150.000 ₺ üzeri',
];

const QUOTE_STATUSES = ['draft' => ['Taslak', '#64748b'], 'sent' => ['Gönderildi', '#d97706'], 'accepted' => ['Kabul edildi', '#16a34a'], 'rejected' => ['Reddedildi', '#dc2626']];

const ROLES = ['super_admin' => 'Süper Admin', 'editor' => 'Editör'];

/** Rol -> erişebildiği modüller. Süper admin her yere erişir. */
const ROLE_PERMS = [
    'super_admin' => ['*'],
    'editor' => ['dashboard', 'leads', 'quotes', 'projects', 'content', 'catalog', 'services', 'faq', 'seo', 'notifications', 'stats', 'profile'],
];

const ADMIN_PAGES = [
    // anahtar => [başlık, ikon (emoji değil, kısa SVG yolu panel.php'de), grup]
    'dashboard' => 'Ana sayfa', 'leads' => 'Gelen talepler', 'quotes' => 'Tekliflerim', 'catalog' => 'Hizmet ve fiyatlar', 'projects' => 'Projeler',
    'content' => 'Site yazıları', 'services' => 'Sitedeki hizmetler', 'faq' => 'Sık sorulanlar', 'seo' => 'Google (SEO)', 'stats' => 'Ziyaretçi istatistiği',
    'mail' => 'Mail ayarları', 'settings' => 'Genel ayarlar', 'users' => 'Kullanıcılar', 'backup' => 'Yedekleme',
    'logs' => 'Kayıtlar', 'notifications' => 'Bildirimler', 'profile' => 'Profilim',
];

/** Aktivite günlüğü işlem adları (panelde okunur etiketler). */
const ACTION_LABELS = [
    'lead_new' => 'Yeni teklif geldi', 'status' => 'Durum değişti', 'note' => 'Not eklendi', 'mail' => 'Mail gönderildi', 'file' => 'Dosya yüklendi',
    'file_del' => 'Dosya silindi', 'quote' => 'Teklif PDF hazırlandı', 'catalog' => 'Hizmet kataloğu', 'quote_sent' => 'Teklif gönderildi', 'reminder' => 'Hatırlatma ayarlandı',
    'lead_edit' => 'Müşteri bilgisi güncellendi', 'lead_del' => 'Müşteri silindi', 'login' => 'Giriş yapıldı', 'logout' => 'Çıkış yapıldı',
    'project' => 'Proje güncellendi', 'content' => 'İçerik güncellendi', 'settings' => 'Ayarlar güncellendi', 'user' => 'Kullanıcı işlemi',
    'backup' => 'Yedekleme', 'seo' => 'SEO güncellendi', 'password' => 'Şifre değişti', 'security' => 'Güvenlik işlemi',
];

/** Sunucu tarafında içerik başlıklarını gruplamak için (içerik yönetimi sayfası). */
const CONTENT_GROUPS = [
    'Menü ve butonlar' => ['n_s', 'n_w', 'n_p', 'n_f', 'n_c'],
    'Ana bölüm (hero)' => ['h1', 'lead', 'cta1', 'cta2', 't1', 't2', 't3'],
    'Hizmetler başlığı' => ['h_s', 'sub_s'],
    'Projeler başlığı' => ['h_w', 'sub_w', 'go'],
    'Neden ben?' => ['h_y', 'y1t', 'y1d', 'y2t', 'y2d', 'y3t', 'y3d', 'y4t', 'y4d'],
    'Çalışma süreci' => ['h_p', 'st1t', 'st1d', 'st2t', 'st2d', 'st3t', 'st3d', 'st4t', 'st4d'],
    'SSS başlığı' => ['h_f'],
    'İletişim formu' => ['h_c', 'c_t', 'f_n', 'f_e', 'f_p', 'f_t', 'o1', 'o2', 'o3', 'o4', 'f_m', 'send', 'ok', 'err'],
    'Alt bilgi' => ['to_c'],
];

/** Varsayılan mail şablonları. Yer tutucular: {name} {email} {phone} {company} {project_type} {budget} {message} {site_name} {lead_url} {date} {quote_number} */
function default_mail_templates(): array
{
    return [
        'lead_customer' => [
            'name' => 'Müşteriye otomatik yanıt (talep alındı)',
            'subject_tr' => 'Talebiniz alındı – {site_name}',
            'subject_en' => 'We received your request – {site_name}',
            'body_tr' => "Merhaba {name},\n\nTalebiniz alındı, en kısa sürede dönüş yapılacaktır.\n\nGönderdiğiniz bilgiler:\nProje türü: {project_type}\nMesajınız: {message}\n\nAcil durumlarda WhatsApp'tan da yazabilirsiniz.\n\nSaygılarımla,\n{site_name}",
            'body_en' => "Hello {name},\n\nWe have received your request and will get back to you as soon as possible.\n\nYour details:\nProject type: {project_type}\nYour message: {message}\n\nFor urgent matters you can also write on WhatsApp.\n\nBest regards,\n{site_name}",
        ],
        'lead_admin' => [
            'name' => 'Yöneticiye bildirim (yeni teklif geldi)',
            'subject_tr' => 'Yeni teklif geldi: {name}',
            'subject_en' => 'Yeni teklif geldi: {name}',
            'body_tr' => "Yeni teklif geldi.\n\nAd soyad: {name}\nE-posta: {email}\nTelefon: {phone}\nFirma: {company}\nProje türü: {project_type}\nBütçe: {budget}\nTarih: {date}\n\nMesaj:\n{message}\n\nPanelde aç: {lead_url}",
            'body_en' => "Yeni teklif geldi.\n\nAd soyad: {name}\nE-posta: {email}\nTelefon: {phone}\nFirma: {company}\nProje türü: {project_type}\nBütçe: {budget}\nTarih: {date}\n\nMesaj:\n{message}\n\nPanelde aç: {lead_url}",
        ],
        'quote_send' => [
            'name' => 'Teklif gönderimi (PDF ekli)',
            'subject_tr' => 'Teklifiniz hazır: {quote_number} – {site_name}',
            'subject_en' => 'Your quote is ready: {quote_number} – {site_name}',
            'body_tr' => "Merhaba {name},\n\nTalebiniz doğrultusunda hazırladığım teklif ektedir ({quote_number}).\nSorularınız için bu e-postayı yanıtlayabilir veya WhatsApp'tan yazabilirsiniz.\n\nSaygılarımla,\n{site_name}",
            'body_en' => "Hello {name},\n\nPlease find the quote ({quote_number}) attached.\nFeel free to reply to this email or write on WhatsApp with any questions.\n\nBest regards,\n{site_name}",
        ],
        'followup' => [
            'name' => 'Takip maili (hatırlatma)',
            'subject_tr' => 'Teklifiniz hakkında – {site_name}',
            'subject_en' => 'Following up on your request – {site_name}',
            'body_tr' => "Merhaba {name},\n\nGeçen sefer paylaştığım teklif/görüşme hakkında dönüşünüzü bekliyorum. Aklınıza takılan bir nokta varsa memnuniyetle yardımcı olurum.\n\nSaygılarımla,\n{site_name}",
            'body_en' => "Hello {name},\n\nI wanted to follow up on our last conversation / quote. Happy to help with any questions.\n\nBest regards,\n{site_name}",
        ],
    ];
}

/** Varsayılan WhatsApp mesajı. {name} yerine müşteri adı gelir. */
const DEFAULT_WA_TEMPLATE_TR = 'Merhaba {name}, web sitesi teklif talebiniz hakkında dönüş yapıyorum.';
const DEFAULT_WA_TEMPLATE_EN = 'Hello {name}, I am getting back to you about your website quote request.';

/** Yer tutucuları doldurur. Değerler düz metindir; HTML mail için ayrıca kaçışlanır. */
function render_template(string $tpl, array $vars): string
{
    $map = [];
    foreach ($vars as $k => $v) {
        $map['{' . $k . '}'] = (string) $v;
    }
    return strtr($tpl, $map);
}
