-- ============================================================
-- Announcements Feature — Migration
-- Run this against your existing student_portal database
-- ============================================================

USE student_portal;

-- ---------------------------------------------------------------
-- announcements table
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS announcements (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id    INT UNSIGNED NOT NULL,
  title       VARCHAR(255) NOT NULL,
  body        TEXT         NOT NULL,
  priority    ENUM('Normal','Important','Urgent') DEFAULT 'Normal',
  target      ENUM('all','specific') DEFAULT 'all',
  expiry_date DATE DEFAULT NULL,
  created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_admin    (admin_id),
  INDEX idx_created  (created_at),
  INDEX idx_expiry   (expiry_date)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- MIGRATION: add expiry_date to an existing announcements table
-- Run this if your announcements table already exists without it
-- ---------------------------------------------------------------
-- ALTER TABLE announcements ADD COLUMN expiry_date DATE DEFAULT NULL AFTER target, ADD INDEX idx_expiry (expiry_date);

-- ---------------------------------------------------------------
-- announcement_recipients — used only when target='specific'
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS announcement_recipients (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  announcement_id INT UNSIGNED NOT NULL,
  student_id      INT UNSIGNED NOT NULL,
  UNIQUE KEY uq_ann_student (announcement_id, student_id),
  INDEX idx_student (student_id)
) ENGINE=InnoDB;
