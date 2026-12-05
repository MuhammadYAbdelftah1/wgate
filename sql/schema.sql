-- WGATE Zagazig Real Estate Portal
-- MySQL 8 / MariaDB (Hostinger) — utf8mb4
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  phone VARCHAR(30) DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','owner','marketer','office','seeker','developer') NOT NULL DEFAULT 'seeker',
  company_name VARCHAR(160) DEFAULT NULL,
  status ENUM('active','pending','suspended') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS districts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name_ar VARCHAR(120) NOT NULL,
  name_en VARCHAR(120) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS areas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  district_id INT UNSIGNED DEFAULT NULL,
  name_ar VARCHAR(160) NOT NULL,
  name_en VARCHAR(160) NOT NULL,
  kind ENUM('official','market','street','landmark') NOT NULL DEFAULT 'official',
  parent_area_id INT UNSIGNED DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  FOREIGN KEY (district_id) REFERENCES districts(id) ON DELETE SET NULL,
  FOREIGN KEY (parent_area_id) REFERENCES areas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS property_types (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name_ar VARCHAR(80) NOT NULL,
  name_en VARCHAR(80) NOT NULL,
  slug VARCHAR(80) NOT NULL UNIQUE,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS properties (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_code VARCHAR(32) NOT NULL UNIQUE,
  owner_user_id INT UNSIGNED DEFAULT NULL,
  area_id INT UNSIGNED DEFAULT NULL,
  property_type_id INT UNSIGNED NOT NULL,
  title_ar VARCHAR(200) NOT NULL,
  title_en VARCHAR(200) DEFAULT NULL,
  description_ar TEXT,
  description_en TEXT,
  address_ar VARCHAR(255) DEFAULT NULL,
  address_en VARCHAR(255) DEFAULT NULL,
  lat DECIMAL(10,7) DEFAULT NULL,
  lng DECIMAL(10,7) DEFAULT NULL,
  area_sqm DECIMAL(10,2) DEFAULT NULL,
  rooms TINYINT UNSIGNED DEFAULT NULL,
  bathrooms TINYINT UNSIGNED DEFAULT NULL,
  floor_no SMALLINT DEFAULT NULL,
  has_elevator TINYINT(1) DEFAULT 0,
  finishing ENUM('none','semi','full','lux','unknown') DEFAULT 'unknown',
  building_year SMALLINT DEFAULT NULL,
  status ENUM('active','merged','archived') NOT NULL DEFAULT 'active',
  merged_into_id INT UNSIGNED DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_user_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (area_id) REFERENCES areas(id) ON DELETE SET NULL,
  FOREIGN KEY (property_type_id) REFERENCES property_types(id),
  FOREIGN KEY (merged_into_id) REFERENCES properties(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS listings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  listing_code VARCHAR(32) NOT NULL UNIQUE,
  property_id INT UNSIGNED NOT NULL,
  publisher_user_id INT UNSIGNED NOT NULL,
  deal_type ENUM('sale','rent') NOT NULL,
  price DECIMAL(14,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'EGP',
  rent_period ENUM('month','year','none') DEFAULT 'none',
  title_ar VARCHAR(200) NOT NULL,
  title_en VARCHAR(200) DEFAULT NULL,
  description_ar TEXT,
  description_en TEXT,
  status ENUM('draft','pending','published','paused','expired','sold','rented','rejected') NOT NULL DEFAULT 'pending',
  reject_reason VARCHAR(255) DEFAULT NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  featured_until DATETIME DEFAULT NULL,
  views_count INT UNSIGNED NOT NULL DEFAULT 0,
  contact_phone VARCHAR(30) DEFAULT NULL,
  contact_whatsapp VARCHAR(30) DEFAULT NULL,
  published_at DATETIME DEFAULT NULL,
  expires_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
  FOREIGN KEY (publisher_user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_listings_status (status),
  INDEX idx_listings_deal (deal_type),
  INDEX idx_listings_price (price)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS listing_media (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  listing_id INT UNSIGNED NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  media_type ENUM('image','video') NOT NULL DEFAULT 'image',
  sort_order INT NOT NULL DEFAULT 0,
  is_cover TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- unit_media is created at runtime by ensure_unit_media_table() once units exists.

CREATE TABLE IF NOT EXISTS price_history (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  property_id INT UNSIGNED NOT NULL,
  listing_id INT UNSIGNED DEFAULT NULL,
  price DECIMAL(14,2) NOT NULL,
  deal_type ENUM('sale','rent') NOT NULL,
  recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  note VARCHAR(255) DEFAULT NULL,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
  FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS listing_status_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  listing_id INT UNSIGNED NOT NULL,
  old_status VARCHAR(40) DEFAULT NULL,
  new_status VARCHAR(40) NOT NULL,
  changed_by INT UNSIGNED DEFAULT NULL,
  note VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
  FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS favorites (
  user_id INT UNSIGNED NOT NULL,
  listing_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, listing_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  listing_id INT UNSIGNED DEFAULT NULL,
  property_id INT UNSIGNED DEFAULT NULL,
  reporter_user_id INT UNSIGNED DEFAULT NULL,
  report_type ENUM('duplicate','wrong_data','spam','other') NOT NULL DEFAULT 'other',
  message TEXT,
  status ENUM('open','reviewing','resolved','dismissed') NOT NULL DEFAULT 'open',
  admin_note VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE SET NULL,
  FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE SET NULL,
  FOREIGN KEY (reporter_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS banners (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title_ar VARCHAR(160) NOT NULL,
  title_en VARCHAR(160) DEFAULT NULL,
  image_path VARCHAR(255) NOT NULL,
  link_url VARCHAR(255) DEFAULT NULL,
  placement VARCHAR(60) NOT NULL DEFAULT 'homepage',
    user_id INT UNSIGNED DEFAULT NULL,
  package VARCHAR(40) DEFAULT NULL,
  price_monthly DECIMAL(10,2) NOT NULL DEFAULT 0,
  status ENUM('pending','approved','rejected','paused') NOT NULL DEFAULT 'pending',
  starts_at DATETIME DEFAULT NULL,
  ends_at DATETIME DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS projects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  developer_user_id INT UNSIGNED NOT NULL,
  name_ar VARCHAR(200) NOT NULL,
  name_en VARCHAR(200) DEFAULT NULL,
  description_ar TEXT,
  description_en TEXT,
  city_ar VARCHAR(120) DEFAULT 'الزقازيق',
  city_en VARCHAR(120) DEFAULT 'Zagazig',
  cover_image VARCHAR(255) DEFAULT NULL,
  status ENUM('draft','pending','published','archived') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (developer_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_settings (
  setting_key VARCHAR(80) PRIMARY KEY,
  setting_value TEXT,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Default admin (password: Admin@123 — change after first login)
INSERT INTO users (name, email, phone, password_hash, role, status) VALUES
('مدير المنصة', 'admin@wgate.eg', '01000000000', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active')
ON DUPLICATE KEY UPDATE email=email;
-- Note: hash above is Laravel's "password" demo hash. Installer will reset properly.

INSERT INTO property_types (name_ar, name_en, slug, sort_order) VALUES
('شقة', 'Apartment', 'apartment', 1),
('فيلا', 'Villa', 'villa', 2),
('دوبلكس', 'Duplex', 'duplex', 3),
('محل', 'Shop', 'shop', 4),
('أرض', 'Land', 'land', 5),
('عمارة', 'Building', 'building', 6),
('مكتب', 'Office', 'office', 7),
('شاليه', 'Summer House', 'chalet', 8);

INSERT INTO districts (name_ar, name_en, sort_order) VALUES
('حي أول', 'First District', 1),
('حي ثان', 'Second District', 2);
