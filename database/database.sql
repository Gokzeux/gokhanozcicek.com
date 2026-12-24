-- ============================================================
-- Gökhan Özçiçek – Admin Panel veritabanı (şema + varsayılan veriler)
-- phpMyAdmin > İçe Aktar ile yükleyebilir veya install.php kullanabilirsiniz.
-- ============================================================
-- ============================================================
-- Admin panel şeması (MySQL 5.7+ / MariaDB 10.3+, utf8mb4)
-- ============================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'editor',
  active TINYINT(1) NOT NULL DEFAULT 1,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  totp_secret VARCHAR(255) NULL,
  last_login_at DATETIME NULL,
  last_login_ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(190) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL,
  success TINYINT(1) NOT NULL DEFAULT 0,
  user_agent VARCHAR(255) NULL,
  note VARCHAR(100) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_la_ip (ip, success, created_at),
  KEY ix_la_email (email, success, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
  skey VARCHAR(100) NOT NULL,
  svalue MEDIUMTEXT NULL,
  PRIMARY KEY (skey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS site_content (
  lang VARCHAR(2) NOT NULL,
  ckey VARCHAR(50) NOT NULL,
  cvalue TEXT NULL,
  PRIMARY KEY (lang, ckey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS content_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kind VARCHAR(20) NOT NULL,
  sort INT NOT NULL DEFAULT 0,
  title_tr VARCHAR(255) NOT NULL DEFAULT '',
  title_en VARCHAR(255) NOT NULL DEFAULT '',
  body_tr TEXT NULL,
  body_en TEXT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY ix_ci_kind (kind, sort)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS projects (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title_tr VARCHAR(255) NOT NULL,
  title_en VARCHAR(255) NOT NULL DEFAULT '',
  desc_tr TEXT NULL,
  desc_en TEXT NULL,
  tags VARCHAR(255) NOT NULL DEFAULT '',
  demo_url VARCHAR(500) NOT NULL DEFAULT '',
  github_url VARCHAR(500) NOT NULL DEFAULT '',
  image VARCHAR(255) NULL,
  sort INT NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_pr_sort (sort)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS seo_pages (
  page_key VARCHAR(50) NOT NULL,
  label VARCHAR(120) NOT NULL,
  title_tr VARCHAR(255) NULL,
  title_en VARCHAR(255) NULL,
  desc_tr VARCHAR(500) NULL,
  desc_en VARCHAR(500) NULL,
  keywords_tr VARCHAR(500) NULL,
  keywords_en VARCHAR(500) NULL,
  og_image VARCHAR(255) NULL,
  canonical VARCHAR(500) NULL,
  PRIMARY KEY (page_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS leads (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(40) NOT NULL DEFAULT '',
  company VARCHAR(150) NOT NULL DEFAULT '',
  project_type VARCHAR(50) NOT NULL DEFAULT '',
  budget VARCHAR(30) NOT NULL DEFAULT '',
  message TEXT NULL,
  lang VARCHAR(2) NOT NULL DEFAULT 'tr',
  ip VARCHAR(45) NOT NULL DEFAULT '',
  user_agent VARCHAR(255) NOT NULL DEFAULT '',
  device VARCHAR(20) NOT NULL DEFAULT '',
  source VARCHAR(30) NOT NULL DEFAULT 'direct',
  referrer VARCHAR(255) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'new',
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  reminder_at DATETIME NULL,
  reminder_done TINYINT(1) NOT NULL DEFAULT 0,
  tags VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_leads_status (status),
  KEY ix_leads_created (created_at),
  KEY ix_leads_reminder (reminder_at, reminder_done)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS lead_notes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  lead_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  note TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_ln_lead (lead_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS lead_files (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  lead_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  orig_name VARCHAR(255) NOT NULL,
  stored_name VARCHAR(120) NOT NULL,
  size INT UNSIGNED NOT NULL DEFAULT 0,
  kind VARCHAR(20) NOT NULL DEFAULT 'file',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_lf_lead (lead_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS quotes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  lead_id INT UNSIGNED NULL,
  number VARCHAR(30) NOT NULL,
  lang VARCHAR(2) NOT NULL DEFAULT 'tr',
  client_name VARCHAR(150) NOT NULL,
  client_company VARCHAR(150) NOT NULL DEFAULT '',
  client_email VARCHAR(190) NOT NULL DEFAULT '',
  client_phone VARCHAR(40) NOT NULL DEFAULT '',
  client_address VARCHAR(255) NOT NULL DEFAULT '',
  currency VARCHAR(3) NOT NULL DEFAULT 'TRY',
  discount_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
  tax_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
  valid_days INT NOT NULL DEFAULT 15,
  delivery_time VARCHAR(100) NOT NULL DEFAULT '',
  notes TEXT NULL,
  terms TEXT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'draft',
  sent_at DATETIME NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_quote_number (number),
  KEY ix_q_lead (lead_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS quote_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  quote_id INT UNSIGNED NOT NULL,
  sort INT NOT NULL DEFAULT 0,
  title VARCHAR(255) NOT NULL,
  detail TEXT NULL,
  qty DECIMAL(10,2) NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY ix_qi_quote (quote_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS catalog_services (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title_tr VARCHAR(255) NOT NULL,
  title_en VARCHAR(255) NOT NULL DEFAULT '',
  detail_tr VARCHAR(2000) NOT NULL DEFAULT '',
  detail_en VARCHAR(2000) NOT NULL DEFAULT '',
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  sort INT NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_cs_sort (sort)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mail_templates (
  tkey VARCHAR(50) NOT NULL,
  name VARCHAR(150) NOT NULL,
  subject_tr VARCHAR(255) NOT NULL,
  subject_en VARCHAR(255) NOT NULL,
  body_tr TEXT NOT NULL,
  body_en TEXT NOT NULL,
  PRIMARY KEY (tkey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mail_log (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  lead_id INT UNSIGNED NULL,
  to_email VARCHAR(190) NOT NULL,
  subject VARCHAR(255) NOT NULL,
  status VARCHAR(10) NOT NULL,
  error VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_ml_lead (lead_id),
  KEY ix_ml_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  type VARCHAR(20) NOT NULL,
  title VARCHAR(190) NOT NULL,
  link VARCHAR(255) NOT NULL DEFAULT '',
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_n_read (is_read, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS activity_log (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NULL,
  lead_id INT UNSIGNED NULL,
  action VARCHAR(50) NOT NULL,
  detail VARCHAR(500) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_al_created (created_at),
  KEY ix_al_lead (lead_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS visits (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kind VARCHAR(10) NOT NULL DEFAULT 'page',
  project_id INT UNSIGNED NULL,
  visitor_hash CHAR(40) NOT NULL,
  day DATE NOT NULL,
  device VARCHAR(20) NOT NULL DEFAULT '',
  browser VARCHAR(30) NOT NULL DEFAULT '',
  os VARCHAR(30) NOT NULL DEFAULT '',
  source VARCHAR(30) NOT NULL DEFAULT 'direct',
  lang VARCHAR(2) NOT NULL DEFAULT 'tr',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_v_day (kind, day),
  KEY ix_v_project (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS=1;

INSERT INTO `settings` (`skey`,`svalue`) VALUES ('site_name','Gökhan Özçiçek');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('tagline','Web sitesi, e-ticaret ve özel yazılım geliştirme');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('phone','+905449621223');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('email','gokhanozcicek.dev@gmail.com');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('whatsapp','905449621223');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('github','https://github.com/gokzeus');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('linkedin','');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('instagram','');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('twitter','');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('youtube','');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('address','');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('tax_info','');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('footer_tr','');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('footer_en','');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('notify_email','gokhanozcicek.dev@gmail.com');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('mail_from','');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('mail_from_name','Gökhan Özçiçek');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('smtp_host','');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('smtp_port','587');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('smtp_secure','tls');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('smtp_user','');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('smtp_pass','');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('default_lang','tr');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('logo','');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('profile_photo','');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('respect_dnt','1');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('areas_served','TR,DE');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('wa_template_tr','Merhaba {name}, web sitesi teklif talebiniz hakkında dönüş yapıyorum.');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('wa_template_en','Hello {name}, I am getting back to you about your website quote request.');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('quote_currency','TRY');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('quote_tax','20');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('quote_valid_days','15');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('quote_terms_tr','Ödeme planı: %50 işe başlarken, %50 teslimde.\nTeklif, geçerlilik süresi içinde onaylanmalıdır.\nKapsam dışı talepler ayrıca fiyatlandırılır.');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('quote_terms_en','Payment: 50% upfront, 50% on delivery.\nThe quote must be accepted within its validity period.\nOut-of-scope requests are priced separately.');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('auto_reply_enabled','1');
INSERT INTO `settings` (`skey`,`svalue`) VALUES ('admin_notify_enabled','1');
INSERT INTO `content_items` (`kind`,`sort`,`title_tr`,`title_en`,`body_tr`,`body_en`,`active`) VALUES ('service',1,'Kurumsal web sitesi','Company website','Firmanızı güvenle tanıtan, Google\'da bulunabilen, telefonda sorunsuz açılan site.','A site that presents your business with confidence, ranks in Google and works on every phone.',1);
INSERT INTO `content_items` (`kind`,`sort`,`title_tr`,`title_en`,`body_tr`,`body_en`,`active`) VALUES ('service',2,'E-ticaret','E-commerce','Shopware, Symfony ve PHP ile ürün, ödeme ve sipariş yönetimi olan mağaza.','A shop with products, payments and order management, built with Shopware, Symfony and PHP.',1);
INSERT INTO `content_items` (`kind`,`sort`,`title_tr`,`title_en`,`body_tr`,`body_en`,`active`) VALUES ('service',3,'Yönetim paneli ve özel yazılım','Admin panels and custom software','CRM, teklif hazırlama gibi işinize özel araçlar.','Tools built around your work, like CRM and quote creation.',1);
INSERT INTO `content_items` (`kind`,`sort`,`title_tr`,`title_en`,`body_tr`,`body_en`,`active`) VALUES ('service',4,'WordPress ve Joomla','WordPress and Joomla','Mevcut siteniz için yeni tasarım, düzeltme, hız ve güvenlik iyileştirmesi.','Redesign, fixes, speed and security improvements for your existing site.',1);
INSERT INTO `content_items` (`kind`,`sort`,`title_tr`,`title_en`,`body_tr`,`body_en`,`active`) VALUES ('faq',1,'Fiyat nasıl belirleniyor?','How is the price decided?','Kapsama bağlı. İhtiyacınızı dinledikten sonra net ve yazılı bir teklif veririm.','It depends on scope. After hearing what you need I send a clear, written quote.',1);
INSERT INTO `content_items` (`kind`,`sort`,`title_tr`,`title_en`,`body_tr`,`body_en`,`active`) VALUES ('faq',2,'Ne kadar sürer?','How long does it take?','Projeye göre değişir. Takvim de teklifte yazılı olarak yer alır.','It depends on the project. The schedule is part of the written quote.',1);
INSERT INTO `content_items` (`kind`,`sort`,`title_tr`,`title_en`,`body_tr`,`body_en`,`active`) VALUES ('faq',3,'Siteyi sonradan kendim güncelleyebilir miyim?','Can I update the site myself later?','Evet. Yönetim paneliyle metin, görsel ve ürünleri kendiniz değiştirirsiniz; kullanımını da anlatırım.','Yes. With the admin panel you change text, images and products yourself, and I show you how.',1);
INSERT INTO `content_items` (`kind`,`sort`,`title_tr`,`title_en`,`body_tr`,`body_en`,`active`) VALUES ('faq',4,'Alan adı ve hosting konusunda yardım eder misiniz?','Do you help with domain and hosting?','Evet, kurulum ve yayına alma dahil. Mevcut hosting\'iniz varsa onu da kullanabiliriz.','Yes, including setup and going live. If you already have hosting we can use it.',1);
INSERT INTO `content_items` (`kind`,`sort`,`title_tr`,`title_en`,`body_tr`,`body_en`,`active`) VALUES ('faq',5,'Teslimden sonra destek var mı?','Is there support after delivery?','Evet. Hata düzeltme ve güncellemeler için yanınızdayım.','Yes. I\'m available for bug fixes and updates.',1);
INSERT INTO `catalog_services` (`title_tr`,`title_en`,`detail_tr`,`detail_en`,`price`,`sort`,`active`,`created_at`) VALUES ('Kurumsal web sitesi','Corporate website','Tasarım, geliştirme, mobil uyum, SEO altyapısı','Design, development, responsive layout, SEO setup',25000,1,1,'2026-12-23 12:18:08');
INSERT INTO `catalog_services` (`title_tr`,`title_en`,`detail_tr`,`detail_en`,`price`,`sort`,`active`,`created_at`) VALUES ('E-ticaret sitesi','E-commerce website','Ürün, sipariş ve ödeme yönetimi olan mağaza','Store with product, order and payment management',60000,2,1,'2026-12-23 12:18:08');
INSERT INTO `catalog_services` (`title_tr`,`title_en`,`detail_tr`,`detail_en`,`price`,`sort`,`active`,`created_at`) VALUES ('Yönetim paneli / özel yazılım','Admin panel / custom software','CRM, teklif ve rapor gibi işinize özel araçlar','Custom tools such as CRM, quotes and reports',45000,3,1,'2026-12-23 12:18:08');
INSERT INTO `catalog_services` (`title_tr`,`title_en`,`detail_tr`,`detail_en`,`price`,`sort`,`active`,`created_at`) VALUES ('Aylık bakım ve destek','Monthly maintenance & support','Güncelleme, yedekleme, küçük değişiklikler','Updates, backups and minor changes',3000,4,1,'2026-12-23 12:18:08');
INSERT INTO `projects` (`title_tr`,`title_en`,`desc_tr`,`desc_en`,`tags`,`demo_url`,`github_url`,`image`,`sort`,`active`,`created_at`) VALUES ('CRM Sistemi','CRM System','Müşteri takibi yapan, teklif hazırlayıp PDF olarak çıktı alabilen, firmaya özel CRM.','A custom CRM that tracks customers and creates quotes exportable as PDF.','PHP, MySQL, PDF','projeler/crm/','',NULL,1,1,'2026-12-23 12:18:08');
INSERT INTO `projects` (`title_tr`,`title_en`,`desc_tr`,`desc_en`,`tags`,`demo_url`,`github_url`,`image`,`sort`,`active`,`created_at`) VALUES ('Muhtar ve Belediye Başkanı Adayları','Mukhtar and Mayor Candidates','Adayların kayıt olup kendi ilanını yayınladığı platform. Türkiye\'nin tüm il, ilçe ve mahalleleri sorgulanabilir.','A platform where candidates register and publish their listing. All provinces, districts and neighborhoods are searchable.','PHP, AJAX, Bootstrap','projeler/aday-platformu/','',NULL,2,1,'2026-12-23 12:18:08');
INSERT INTO `projects` (`title_tr`,`title_en`,`desc_tr`,`desc_en`,`tags`,`demo_url`,`github_url`,`image`,`sort`,`active`,`created_at`) VALUES ('Yapay Zekâ Fuarı Siteleri','AI Fair Websites','Türkiye\'nin ilk yapay zekâ fuarının iki sitesi. Tüm içerik ve ayarlar admin panelinden yönetilir.','Two websites for Turkey\'s first AI fair. All content and settings are managed from the admin panel.','PHP, Admin Panel','projeler/yapay-zeka-fuari/','',NULL,3,1,'2026-12-23 12:18:08');
INSERT INTO `projects` (`title_tr`,`title_en`,`desc_tr`,`desc_en`,`tags`,`demo_url`,`github_url`,`image`,`sort`,`active`,`created_at`) VALUES ('Diep Digital','Diep Digital','Laravel ile yazdığım yönetim paneli: ön yüz ve arka yüz.','An admin panel built with Laravel, front and back end.','Laravel, MySQL, Admin Panel','projeler/diep-digital/','',NULL,4,1,'2026-12-23 12:18:08');
INSERT INTO `seo_pages` (`page_key`,`label`,`title_tr`,`title_en`,`desc_tr`,`desc_en`,`keywords_tr`,`keywords_en`,`og_image`,`canonical`) VALUES ('home','Ana sayfa','Gökhan Özçiçek – Web Sitesi, E-Ticaret ve Özel Yazılım Geliştirme','Gökhan Özçiçek – Web Development, E-Commerce and Custom Software','Kurumsal web sitesi, e-ticaret ve yönetim paneli geliştirme. PHP, Laravel, Symfony, Shopware. Ücretsiz teklif için yazın.','Company websites, e-commerce and admin panel development. PHP, Laravel, Symfony, Shopware. Write for a free quote.','web sitesi, e-ticaret, php, laravel, shopware, özel yazılım, yönetim paneli','web development, e-commerce, php, laravel, shopware, custom software, admin panel','assets/images/profil.avif','');
INSERT INTO `seo_pages` (`page_key`,`label`,`title_tr`,`title_en`,`desc_tr`,`desc_en`,`keywords_tr`,`keywords_en`,`og_image`,`canonical`) VALUES ('career','Kariyer sayfası (kariyer.html)','','','','','','','','');
INSERT INTO `mail_templates` (`tkey`,`name`,`subject_tr`,`subject_en`,`body_tr`,`body_en`) VALUES ('lead_customer','Müşteriye otomatik yanıt (talep alındı)','Talebiniz alındı – {site_name}','We received your request – {site_name}','Merhaba {name},\n\nTalebiniz alındı, en kısa sürede dönüş yapılacaktır.\n\nGönderdiğiniz bilgiler:\nProje türü: {project_type}\nMesajınız: {message}\n\nAcil durumlarda WhatsApp\'tan da yazabilirsiniz.\n\nSaygılarımla,\n{site_name}','Hello {name},\n\nWe have received your request and will get back to you as soon as possible.\n\nYour details:\nProject type: {project_type}\nYour message: {message}\n\nFor urgent matters you can also write on WhatsApp.\n\nBest regards,\n{site_name}');
INSERT INTO `mail_templates` (`tkey`,`name`,`subject_tr`,`subject_en`,`body_tr`,`body_en`) VALUES ('lead_admin','Yöneticiye bildirim (yeni teklif geldi)','Yeni teklif geldi: {name}','Yeni teklif geldi: {name}','Yeni teklif geldi.\n\nAd soyad: {name}\nE-posta: {email}\nTelefon: {phone}\nFirma: {company}\nProje türü: {project_type}\nBütçe: {budget}\nTarih: {date}\n\nMesaj:\n{message}\n\nPanelde aç: {lead_url}','Yeni teklif geldi.\n\nAd soyad: {name}\nE-posta: {email}\nTelefon: {phone}\nFirma: {company}\nProje türü: {project_type}\nBütçe: {budget}\nTarih: {date}\n\nMesaj:\n{message}\n\nPanelde aç: {lead_url}');
INSERT INTO `mail_templates` (`tkey`,`name`,`subject_tr`,`subject_en`,`body_tr`,`body_en`) VALUES ('quote_send','Teklif gönderimi (PDF ekli)','Teklifiniz hazır: {quote_number} – {site_name}','Your quote is ready: {quote_number} – {site_name}','Merhaba {name},\n\nTalebiniz doğrultusunda hazırladığım teklif ektedir ({quote_number}).\nSorularınız için bu e-postayı yanıtlayabilir veya WhatsApp\'tan yazabilirsiniz.\n\nSaygılarımla,\n{site_name}','Hello {name},\n\nPlease find the quote ({quote_number}) attached.\nFeel free to reply to this email or write on WhatsApp with any questions.\n\nBest regards,\n{site_name}');
INSERT INTO `mail_templates` (`tkey`,`name`,`subject_tr`,`subject_en`,`body_tr`,`body_en`) VALUES ('followup','Takip maili (hatırlatma)','Teklifiniz hakkında – {site_name}','Following up on your request – {site_name}','Merhaba {name},\n\nGeçen sefer paylaştığım teklif/görüşme hakkında dönüşünüzü bekliyorum. Aklınıza takılan bir nokta varsa memnuniyetle yardımcı olurum.\n\nSaygılarımla,\n{site_name}','Hello {name},\n\nI wanted to follow up on our last conversation / quote. Happy to help with any questions.\n\nBest regards,\n{site_name}');
INSERT INTO `users` (`name`,`email`,`password_hash`,`role`,`active`,`must_change_password`,`totp_secret`,`last_login_at`,`last_login_ip`,`created_at`) VALUES ('Gökhan Özçiçek','admin@gokhanozcicek.com','$2y$10$6L62gn/2Zbll4LJOV91QZ.HIT5Ppr5T7WTTGGciAozQ67Qcu.K9mO','super_admin',1,1,NULL,NULL,NULL,'2026-12-23 12:18:08');
INSERT INTO `notifications` (`type`,`title`,`link`,`is_read`,`created_at`) VALUES ('system','Hoş geldiniz! Güvenlik için varsayılan şifreyi değiştirin ve SMTP ayarlarını girin.','?p=settings',0,'2026-12-23 12:18:08');
