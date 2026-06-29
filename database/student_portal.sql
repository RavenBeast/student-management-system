-- ============================================================
-- Student Management System — Database Schema
-- Database: student_portal
-- ============================================================

CREATE DATABASE IF NOT EXISTS student_portal
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE student_portal;

-- ---------------------------------------------------------------
-- 1. admins
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username   VARCHAR(100) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,        -- bcrypt hash
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Default admin: username=admin  password=admin123
INSERT INTO admins (username, password) VALUES
('admin', '$2y$10$N.zmdr9k7uOCQb376NoUnuTJ8iAt6Z5EHsM8lE9lBOsl7iAt6Xkqm');

-- ---------------------------------------------------------------
-- 2. students
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS students (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name        VARCHAR(150) NOT NULL,
  username         VARCHAR(100) NOT NULL UNIQUE,
  email            VARCHAR(150) NOT NULL UNIQUE,
  password         VARCHAR(255) NOT NULL,      -- bcrypt hash
  phone            VARCHAR(20)  DEFAULT '',
  gender           ENUM('Male','Female','Other') NOT NULL,
  course           VARCHAR(150) NOT NULL,
  dob              DATE         DEFAULT NULL,
  profile_image    VARCHAR(200) DEFAULT '',
  address          TEXT         DEFAULT NULL,
  status           ENUM('Active','Inactive') DEFAULT 'Active',
  created_at       DATETIME     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Default student: username=demostudent  email=student@example.com  password=student123
INSERT INTO students
  (full_name, username, email, password, phone, gender, course, dob, address, status)
VALUES
(
  'Demo Student',
  'demostudent',
  'student@example.com',
  '$2y$10$TKh8H1.PfuA2Ki9CgIUWEu0JkE.UrMnDBfm3eEwNI5nFaxPvgLlO6',
  '9876543210',
  'Male',
  'B.Tech Computer Science',
  '2002-06-15',
  '123 Main Street, Thiruvananthapuram, Kerala',
  'Active'
);

-- ---------------------------------------------------------------
-- 3. auth_tokens  (token-based authentication)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS auth_tokens (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  user_type  ENUM('admin','student') NOT NULL,
  token      VARCHAR(64)  NOT NULL UNIQUE,
  expires_at DATETIME     NOT NULL,
  created_at DATETIME     DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_token (token),
  INDEX idx_user  (user_id, user_type)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- MIGRATION: Add username column to existing databases
-- Run this if your database already exists (skip on fresh install)
-- ---------------------------------------------------------------
-- ALTER TABLE students ADD COLUMN username VARCHAR(100) UNIQUE AFTER full_name;
-- UPDATE admins SET password = '$2y$10$N.zmdr9k7uOCQb376NoUnuTJ8iAt6Z5EHsM8lE9lBOsl7iAt6Xkqm' WHERE username = 'admin';
-- ALTER TABLE students DROP COLUMN security_question, DROP COLUMN security_answer; -- password reset now uses email OTP
