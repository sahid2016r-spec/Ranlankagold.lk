CREATE DATABASE IF NOT EXISTS ranlanka_admin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ranlanka_admin;

CREATE TABLE IF NOT EXISTS site_settings (
  setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
  setting_value TEXT NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS gold_rates (
  karat INT NOT NULL PRIMARY KEY,
  buying_rate DECIMAL(12,2) NOT NULL,
  selling_rate DECIMAL(12,2) NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS deals (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  short_description TEXT NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  point_one VARCHAR(255) NOT NULL,
  point_two VARCHAR(255) NOT NULL,
  point_three VARCHAR(255) NOT NULL,
  whatsapp_message TEXT NOT NULL,
  end_at DATETIME DEFAULT NULL,
  publish_at DATETIME DEFAULT NULL,
  unpublish_at DATETIME DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS reviews (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  reviewer_name VARCHAR(150) NOT NULL,
  review_title VARCHAR(150) NOT NULL,
  review_text TEXT NOT NULL,
  rating TINYINT NOT NULL DEFAULT 5,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS contact_messages (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  phone VARCHAR(80) NOT NULL,
  email VARCHAR(150) NOT NULL,
  subject VARCHAR(255) NOT NULL,
  message TEXT NOT NULL,
  is_reviewed TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS admin_users (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO site_settings (setting_key, setting_value) VALUES
('business_name', 'RanLanka'),
('phone_primary', '+94114544644'),
('phone_secondary', '+94712714714'),
('whatsapp_number', '94114544644'),
('email', 'info@ranlanka.lk'),
('address', 'McLaren''s Building, 2nd Floor, Bauddhaloka Mawatha, Colombo 04, Sri Lanka'),
('office_hours', 'Contact the team to confirm branch or office visiting hours'),
('map_embed_html', ''),
('facebook_url', '#'),
('instagram_url', '#'),
('youtube_url', '#'),
('footer_text', 'Trusted gold buying and selling service in Sri Lanka with secure, transparent, and customer-friendly support.')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

INSERT INTO gold_rates (karat, buying_rate, selling_rate) VALUES
(18, 292500, 300000),
(21, 341250, 350000),
(22, 357500, 366667),
(24, 390000, 400000)
ON DUPLICATE KEY UPDATE buying_rate = VALUES(buying_rate), selling_rate = VALUES(selling_rate);

INSERT INTO deals (id, title, short_description, image_path, point_one, point_two, point_three, whatsapp_message, end_at, is_active, sort_order) VALUES
(1, '22KT Jewellery Flash Offer', 'Limited-time jewellery deal. Reserve now before the timer ends.', 'assets/images/about/about-home.jpg', 'Certified quality finish', 'Limited deal stock', 'Branch pickup support', 'Hi RanLanka, I am interested in your hot deal jewellery. Please share details.', '2026-05-01 23:59:59', 1, 1),
(2, '24KT Gold Coins - Premium Grade', 'Authentic gold coins at exclusive pricing. Invest now with confidence.', 'assets/images/about/about-home.jpg', '100% authentic certification', 'Instant valuation service', 'Free secure storage option', 'Hi RanLanka, I am interested in your hot deal gold coins. Please share details.', '2026-05-01 23:59:59', 1, 2),
(3, 'Luxury Watch Trade-In Special', 'Premium watches evaluated fairly. Trade in or sell with ease.', 'assets/images/about/about-home.jpg', 'Expert watch appraisal', 'Best market value guaranteed', 'Fast settlement process', 'Hi RanLanka, I am interested in your luxury watch deal. Please share details.', '2026-05-01 23:59:59', 1, 3)
ON DUPLICATE KEY UPDATE title = VALUES(title), short_description = VALUES(short_description), image_path = VALUES(image_path), point_one = VALUES(point_one), point_two = VALUES(point_two), point_three = VALUES(point_three), whatsapp_message = VALUES(whatsapp_message), end_at = VALUES(end_at), is_active = VALUES(is_active), sort_order = VALUES(sort_order);

INSERT INTO reviews (id, reviewer_name, review_title, review_text, rating, is_visible, sort_order) VALUES
(1, 'Customer 1', '★★★★★', 'Very professional service and fair gold price. Highly recommended.', 5, 1, 1),
(2, 'Customer 2', '★★★★★', 'Friendly team and quick payment process. Very clean service.', 5, 1, 2),
(3, 'Customer 3', '★★★★★', 'Transparent valuation and trusted support from start to finish.', 5, 1, 3)
ON DUPLICATE KEY UPDATE reviewer_name = VALUES(reviewer_name), review_title = VALUES(review_title), review_text = VALUES(review_text), rating = VALUES(rating), is_visible = VALUES(is_visible), sort_order = VALUES(sort_order);

-- Create an admin user with a unique password hash after import.

ALTER TABLE contact_messages
  ADD COLUMN IF NOT EXISTS is_archived TINYINT(1) NOT NULL DEFAULT 0 AFTER is_reviewed,
  ADD COLUMN IF NOT EXISTS admin_reply_note TEXT NULL AFTER is_archived,
  ADD COLUMN IF NOT EXISTS replied_at DATETIME NULL AFTER admin_reply_note,
  ADD INDEX IF NOT EXISTS idx_contact_created_at (created_at),
  ADD INDEX IF NOT EXISTS idx_contact_reviewed_archived (is_reviewed, is_archived);

ALTER TABLE admin_users
  ADD COLUMN IF NOT EXISTS role VARCHAR(40) NOT NULL DEFAULT 'admin' AFTER full_name,
  ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

CREATE TABLE IF NOT EXISTS admin_login_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL,
  ip_address VARCHAR(100) NOT NULL,
  was_success TINYINT(1) NOT NULL DEFAULT 0,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_admin_login_attempts_lookup (username, ip_address, attempted_at),
  INDEX idx_admin_login_attempts_time (attempted_at)
);

CREATE TABLE IF NOT EXISTS admin_audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  admin_user_id INT NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(100) NOT NULL DEFAULT '',
  entity_id INT NOT NULL DEFAULT 0,
  details TEXT NOT NULL,
  ip_address VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_audit_created_at (created_at),
  INDEX idx_audit_action (action),
  CONSTRAINT fk_audit_admin_user FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
);

INSERT INTO site_settings (setting_key, setting_value) VALUES
('meta_title', 'RanLanka | Trusted Gold Buyer in Sri Lanka'),
('meta_description', 'Sell your gold with confidence. Transparent valuation, instant payments, and trusted service across Sri Lanka.'),
('canonical_url', 'https://ranlankagold.lk'),
('robots_content', 'index,follow')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

UPDATE admin_users
SET role = 'admin'
WHERE role IS NULL OR role = '';

ALTER TABLE admin_users
  ADD COLUMN IF NOT EXISTS email VARCHAR(190) NULL AFTER username,
  ADD COLUMN IF NOT EXISTS permissions_json TEXT NULL AFTER role,
  ADD COLUMN IF NOT EXISTS password_updated_at DATETIME NULL AFTER updated_at;

ALTER TABLE deals
  ADD COLUMN IF NOT EXISTS publish_at DATETIME NULL AFTER end_at,
  ADD COLUMN IF NOT EXISTS unpublish_at DATETIME NULL AFTER publish_at,
  ADD INDEX IF NOT EXISTS idx_deals_publish_window (is_active, publish_at, unpublish_at);

ALTER TABLE contact_messages
  ADD COLUMN IF NOT EXISTS priority_level VARCHAR(20) NOT NULL DEFAULT 'normal' AFTER subject,
  ADD COLUMN IF NOT EXISTS workflow_stage VARCHAR(30) NOT NULL DEFAULT 'new' AFTER is_archived,
  ADD COLUMN IF NOT EXISTS assigned_to_admin_id INT NULL AFTER workflow_stage,
  ADD INDEX IF NOT EXISTS idx_contact_stage_priority (workflow_stage, priority_level),
  ADD CONSTRAINT fk_contact_assigned_admin FOREIGN KEY (assigned_to_admin_id) REFERENCES admin_users(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS admin_password_resets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  admin_user_id INT NOT NULL,
  reset_token VARCHAR(190) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  is_used TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_password_resets_lookup (admin_user_id, expires_at, is_used),
  CONSTRAINT fk_password_resets_admin FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS page_contents (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  page_slug VARCHAR(100) NOT NULL,
  content_key VARCHAR(120) NOT NULL,
  content_value LONGTEXT NOT NULL,
  updated_by_admin_id INT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_page_content (page_slug, content_key),
  CONSTRAINT fk_page_contents_admin FOREIGN KEY (updated_by_admin_id) REFERENCES admin_users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS notifications_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  channel VARCHAR(40) NOT NULL,
  recipient VARCHAR(255) NOT NULL,
  subject VARCHAR(255) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  send_status VARCHAR(40) NOT NULL DEFAULT 'queued',
  error_text TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at DATETIME NULL,
  INDEX idx_notifications_status (send_status, created_at)
);

CREATE TABLE IF NOT EXISTS customer_inquiries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  inquiry_code VARCHAR(24) NOT NULL UNIQUE,
  full_name VARCHAR(150) NOT NULL,
  phone VARCHAR(80) NOT NULL,
  email VARCHAR(150) NOT NULL,
  service_type VARCHAR(120) NOT NULL DEFAULT 'General Inquiry',
  branch_name VARCHAR(120) NOT NULL DEFAULT 'Not specified',
  item_summary VARCHAR(255) NOT NULL DEFAULT '',
  status_label VARCHAR(40) NOT NULL DEFAULT 'received',
  admin_note TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_customer_inquiries_phone (phone),
  INDEX idx_customer_inquiries_created (created_at)
);

CREATE TABLE IF NOT EXISTS branch_feedback_submissions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  branch_slug VARCHAR(120) NOT NULL,
  branch_name VARCHAR(150) NOT NULL,
  customer_name VARCHAR(150) NOT NULL,
  customer_phone VARCHAR(80) NOT NULL,
  rating TINYINT UNSIGNED NOT NULL DEFAULT 5,
  feedback_text TEXT NOT NULL,
  is_reviewed TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_branch_feedback_slug (branch_slug),
  INDEX idx_branch_feedback_created (created_at)
);

CREATE TABLE IF NOT EXISTS analytics_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  event_type VARCHAR(60) NOT NULL,
  page_slug VARCHAR(100) NOT NULL,
  event_meta VARCHAR(255) NOT NULL DEFAULT '',
  ip_address VARCHAR(100) NOT NULL,
  user_agent VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_analytics_event_day (event_type, created_at),
  INDEX idx_analytics_page (page_slug, created_at)
);

CREATE TABLE IF NOT EXISTS system_backups (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  file_name VARCHAR(191) NOT NULL UNIQUE,
  file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
  created_by_admin_id INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_backups_admin FOREIGN KEY (created_by_admin_id) REFERENCES admin_users(id) ON DELETE SET NULL
);

INSERT INTO site_settings (setting_key, setting_value) VALUES
('seo_about_title', 'About Us | RanLanka'),
('seo_about_description', 'Learn about RanLanka, our mission, and why customers trust our transparent gold services.'),
('seo_services_title', 'Our Services | RanLanka'),
('seo_services_description', 'Explore RanLanka services including gold buying, free testing, and quick secure payments.'),
('seo_faq_title', 'FAQ | RanLanka'),
('seo_faq_description', 'Frequently asked questions about gold valuation, payment, and customer support at RanLanka.'),
('seo_privacy_title', 'Privacy Policy | RanLanka'),
('seo_privacy_description', 'Read how RanLanka protects your personal data and privacy.'),
('seo_terms_title', 'Terms and Conditions | RanLanka'),
('seo_terms_description', 'Terms and conditions for using RanLanka services and website.'),
('smtp_from_email', 'no-reply@ranlanka.lk'),
('smtp_from_name', 'RanLanka Admin'),
('security_session_timeout_minutes', '45'),
('security_password_max_age_days', '90')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
