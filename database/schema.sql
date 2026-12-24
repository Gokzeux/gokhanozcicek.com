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
