-- ============================================================
--  RanLanka Advanced Features Migration
--  Run ONCE on the ranlanka_admin database.
-- ============================================================

USE ranlanka_admin;

-- ── Blog draft / approval workflow columns ──────────────────
ALTER TABLE blog_posts
  ADD COLUMN IF NOT EXISTS workflow_status VARCHAR(20) NOT NULL DEFAULT 'published' AFTER is_published,
  ADD COLUMN IF NOT EXISTS reviewer_note TEXT NULL AFTER workflow_status,
  ADD COLUMN IF NOT EXISTS submitted_for_review_at DATETIME NULL AFTER reviewer_note,
  ADD COLUMN IF NOT EXISTS reviewed_by_admin_id INT NULL AFTER submitted_for_review_at,
  ADD INDEX IF NOT EXISTS idx_blog_workflow (workflow_status);

-- ── Content change history ───────────────────────────────────
CREATE TABLE IF NOT EXISTS content_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  entity_type VARCHAR(60) NOT NULL,
  entity_id INT UNSIGNED NOT NULL DEFAULT 0,
  entity_label VARCHAR(255) NOT NULL DEFAULT '',
  changed_by_admin_id INT NULL,
  snapshot_json LONGTEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ch_admin FOREIGN KEY (changed_by_admin_id) REFERENCES admin_users(id) ON DELETE SET NULL,
  INDEX idx_ch_entity (entity_type, entity_id),
  INDEX idx_ch_created (created_at)
);

-- ── CMS page-level draft table ───────────────────────────────
CREATE TABLE IF NOT EXISTS cms_drafts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  page_slug VARCHAR(100) NOT NULL,
  draft_json LONGTEXT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'draft',
  reviewer_note TEXT NULL,
  submitted_by_admin_id INT NULL,
  reviewed_by_admin_id INT NULL,
  submitted_at DATETIME NULL,
  reviewed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cms_draft_page (page_slug),
  CONSTRAINT fk_cms_draft_submit FOREIGN KEY (submitted_by_admin_id) REFERENCES admin_users(id) ON DELETE SET NULL,
  CONSTRAINT fk_cms_draft_review FOREIGN KEY (reviewed_by_admin_id) REFERENCES admin_users(id) ON DELETE SET NULL
);

-- ── Webhook integrations ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS webhooks (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  event_type VARCHAR(60) NOT NULL,
  channel VARCHAR(40) NOT NULL DEFAULT 'http',
  url TEXT NOT NULL,
  secret_key VARCHAR(120) NULL,
  extra_json TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_triggered_at DATETIME NULL,
  last_status VARCHAR(40) NULL,
  last_error TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_wh_event (event_type, is_active)
);

-- ── Admin session tracking ───────────────────────────────────
CREATE TABLE IF NOT EXISTS admin_sessions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  admin_user_id INT NOT NULL,
  session_id_hash VARCHAR(128) NOT NULL,
  ip_address VARCHAR(100) NOT NULL,
  user_agent VARCHAR(255) NOT NULL DEFAULT '',
  last_activity TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_session_hash (session_id_hash),
  CONSTRAINT fk_admin_sessions_user FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE CASCADE,
  INDEX idx_admin_sessions_user (admin_user_id, is_active)
);

-- ── IP allowlist ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS ip_allowlist (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ip_pattern VARCHAR(60) NOT NULL,
  label VARCHAR(120) NOT NULL DEFAULT '',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ── Webhook delivery log ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS webhook_delivery_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  webhook_id INT UNSIGNED NOT NULL,
  event_type VARCHAR(60) NOT NULL,
  payload_json MEDIUMTEXT NOT NULL,
  response_code INT NULL,
  response_body TEXT NULL,
  send_status VARCHAR(20) NOT NULL DEFAULT 'sent',
  delivered_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_wdl_webhook (webhook_id, delivered_at),
  CONSTRAINT fk_wdl_webhook FOREIGN KEY (webhook_id) REFERENCES webhooks(id) ON DELETE CASCADE
);

-- ── 2FA OTP table ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS admin_2fa_tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  admin_user_id INT NOT NULL,
  otp_code VARCHAR(10) NOT NULL,
  expires_at DATETIME NOT NULL,
  is_used TINYINT(1) NOT NULL DEFAULT 0,
  ip_address VARCHAR(100) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_2fa_admin FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE CASCADE,
  INDEX idx_2fa_user_exp (admin_user_id, expires_at, is_used)
);

-- ── 2FA enabled flag per admin user ─────────────────────────
ALTER TABLE admin_users
  ADD COLUMN IF NOT EXISTS two_fa_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER permissions_json;
