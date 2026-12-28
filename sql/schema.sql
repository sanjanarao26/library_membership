-- ============================================================================
-- Granthalaya Central Library — Optional MySQL Schema
-- BCSL504 Web Technology Lab | Assignment 2 | Question 5: Library Membership
-- ============================================================================
-- Usage:
--   1. Import this file into MySQL / phpMyAdmin.
--   2. In includes/config.php, set DB_ENABLED to true and verify credentials.
--   3. If DB_ENABLED is false (default) or MySQL is unreachable, the app
--      automatically falls back to data/members.json so every page works.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS library_membership_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE library_membership_db;

CREATE TABLE IF NOT EXISTS library_members (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id         VARCHAR(32)  NOT NULL UNIQUE,
  full_name         VARCHAR(120) NOT NULL,
  email             VARCHAR(160) NOT NULL,
  phone             VARCHAR(20)  NOT NULL,
  password_hash     VARCHAR(255) NOT NULL,
  dob               DATE         NOT NULL,
  gender            ENUM('Female', 'Male', 'Non-binary', 'Prefer not to say') NOT NULL,
  membership_type   VARCHAR(32)  NOT NULL,
  membership_label  VARCHAR(64)  NOT NULL,
  sub_category      VARCHAR(100) NOT NULL,
  branch            VARCHAR(100) NOT NULL,
  duration_months   SMALLINT UNSIGNED NOT NULL,
  start_date        DATE         NOT NULL,
  expiry_date       DATE         NOT NULL,
  reminder_date     DATE         NOT NULL,
  days_valid        INT UNSIGNED NOT NULL,
  max_books         SMALLINT UNSIGNED NOT NULL,
  loan_days         SMALLINT UNSIGNED NOT NULL,
  addons_json       TEXT         NULL,
  address           TEXT         NOT NULL,
  base_fee          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  discount_amount   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  addons_fee        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  registration_fee  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  deposit_amount    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total_fee         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_email (email),
  INDEX idx_type (membership_type),
  INDEX idx_expiry (expiry_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
