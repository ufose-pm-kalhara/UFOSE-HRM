-- ============================================================
-- UFOSE HRM — Calendar Upgrade Schema (Google Calendar Suite)
-- Import this file directly in phpMyAdmin on your `ufose_hrm` database.
-- Compatible with MySQL 8+ and MariaDB 10+. Safe to re-run.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------
-- 1. EXTEND `calendar_events` WITHOUT BREAKING EXISTING DATA
-- -----------------------------------------------------------
ALTER TABLE `calendar_events`
  MODIFY COLUMN `event_type` VARCHAR(50) NOT NULL DEFAULT 'custom';

-- Helper macro via prepared statements (works identically in MySQL & MariaDB phpMyAdmin)
SET @db := DATABASE();

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'calendar_events' AND COLUMN_NAME = 'category') = 0,
  "ALTER TABLE `calendar_events` ADD COLUMN `category` VARCHAR(60) NOT NULL DEFAULT 'general' AFTER `event_type`",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'calendar_events' AND COLUMN_NAME = 'priority') = 0,
  "ALTER TABLE `calendar_events` ADD COLUMN `priority` ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium' AFTER `category`",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'calendar_events' AND COLUMN_NAME = 'status') = 0,
  "ALTER TABLE `calendar_events` ADD COLUMN `status` ENUM('scheduled','tentative','cancelled','completed') NOT NULL DEFAULT 'scheduled' AFTER `priority`",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'calendar_events' AND COLUMN_NAME = 'role_scope') = 0,
  "ALTER TABLE `calendar_events` ADD COLUMN `role_scope` ENUM('all','admin','hr','project_manager','accountant','employee') NOT NULL DEFAULT 'employee' AFTER `visibility`",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'calendar_events' AND COLUMN_NAME = 'location') = 0,
  "ALTER TABLE `calendar_events` ADD COLUMN `location` VARCHAR(255) NULL AFTER `color`",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'calendar_events' AND COLUMN_NAME = 'video_link') = 0,
  "ALTER TABLE `calendar_events` ADD COLUMN `video_link` VARCHAR(500) NULL AFTER `location`",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'calendar_events' AND COLUMN_NAME = 'notes') = 0,
  "ALTER TABLE `calendar_events` ADD COLUMN `notes` TEXT NULL AFTER `video_link`",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'calendar_events' AND COLUMN_NAME = 'timezone') = 0,
  "ALTER TABLE `calendar_events` ADD COLUMN `timezone` VARCHAR(64) NOT NULL DEFAULT 'UTC' AFTER `all_day`",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'calendar_events' AND COLUMN_NAME = 'recurrence_type') = 0,
  "ALTER TABLE `calendar_events` ADD COLUMN `recurrence_type` ENUM('none','daily','weekly','monthly','yearly','custom') NOT NULL DEFAULT 'none' AFTER `timezone`",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'calendar_events' AND COLUMN_NAME = 'recurrence_interval') = 0,
  "ALTER TABLE `calendar_events` ADD COLUMN `recurrence_interval` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `recurrence_type`",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'calendar_events' AND COLUMN_NAME = 'recurrence_days') = 0,
  "ALTER TABLE `calendar_events` ADD COLUMN `recurrence_days` VARCHAR(50) NULL AFTER `recurrence_interval`",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'calendar_events' AND COLUMN_NAME = 'recurrence_end_date') = 0,
  "ALTER TABLE `calendar_events` ADD COLUMN `recurrence_end_date` DATE NULL AFTER `recurrence_days`",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'calendar_events' AND COLUMN_NAME = 'recurrence_count') = 0,
  "ALTER TABLE `calendar_events` ADD COLUMN `recurrence_count` INT UNSIGNED NULL AFTER `recurrence_end_date`",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'calendar_events' AND COLUMN_NAME = 'parent_event_id') = 0,
  "ALTER TABLE `calendar_events` ADD COLUMN `parent_event_id` INT UNSIGNED NULL AFTER `recurrence_count`",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'calendar_events' AND COLUMN_NAME = 'project_id') = 0,
  "ALTER TABLE `calendar_events` ADD COLUMN `project_id` INT UNSIGNED NULL AFTER `group_id`",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'calendar_events' AND COLUMN_NAME = 'created_by_role') = 0,
  "ALTER TABLE `calendar_events` ADD COLUMN `created_by_role` VARCHAR(32) NULL AFTER `role_scope`",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Add helpful indexes if missing
SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'calendar_events' AND INDEX_NAME = 'idx_ce_role_cat') = 0,
  "ALTER TABLE `calendar_events` ADD INDEX `idx_ce_role_cat` (`role_scope`, `category`)",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'calendar_events' AND INDEX_NAME = 'idx_ce_status_rec') = 0,
  "ALTER TABLE `calendar_events` ADD INDEX `idx_ce_status_rec` (`status`, `recurrence_type`)",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------
-- 2. EXTEND `holidays` FOR PUBLIC & COMPANY-WIDE HOLIDAYS
-- -----------------------------------------------------------
SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'holidays' AND COLUMN_NAME = 'holiday_type') = 0,
  "ALTER TABLE `holidays` ADD COLUMN `holiday_type` ENUM('public','company','observance') NOT NULL DEFAULT 'public' AFTER `name`",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'holidays' AND COLUMN_NAME = 'description') = 0,
  "ALTER TABLE `holidays` ADD COLUMN `description` TEXT NULL AFTER `holiday_type`",
  "SELECT 1"
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------
-- 3. EVENT PARTICIPANTS & RSVP
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `calendar_event_participants` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `event_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `participant_role` ENUM('organizer','attendee','optional') NOT NULL DEFAULT 'attendee',
  `rsvp_status` ENUM('pending','accepted','declined','maybe') NOT NULL DEFAULT 'pending',
  `response_note` VARCHAR(255) NULL,
  `responded_at` TIMESTAMP NULL,
  `notified_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_cep_event_user` (`event_id`, `user_id`),
  INDEX `idx_cep_user` (`user_id`),
  INDEX `idx_cep_rsvp` (`rsvp_status`),
  CONSTRAINT `fk_cep_event` FOREIGN KEY (`event_id`) REFERENCES `calendar_events`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cep_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- 4. EVENT ATTACHMENTS
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `calendar_event_attachments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `event_id` INT UNSIGNED NOT NULL,
  `uploaded_by` INT UNSIGNED NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `stored_name` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(500) NOT NULL,
  `mime_type` VARCHAR(120) NULL,
  `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_cea_event` (`event_id`),
  CONSTRAINT `fk_cea_event` FOREIGN KEY (`event_id`) REFERENCES `calendar_events`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cea_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- 5. CUSTOMIZABLE EVENT REMINDERS (15m, 1h, 1d, etc.)
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `calendar_event_reminders` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `event_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `minutes_before` INT UNSIGNED NOT NULL DEFAULT 15,
  `channel_in_app` TINYINT(1) NOT NULL DEFAULT 1,
  `channel_email` TINYINT(1) NOT NULL DEFAULT 1,
  `channel_push` TINYINT(1) NOT NULL DEFAULT 1,
  `sent_for_occurrence` DATETIME NULL,
  `last_sent_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_cer_event_user_min` (`event_id`, `user_id`, `minutes_before`),
  INDEX `idx_cer_user` (`user_id`),
  INDEX `idx_cer_minutes` (`minutes_before`),
  CONSTRAINT `fk_cer_event` FOREIGN KEY (`event_id`) REFERENCES `calendar_events`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cer_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- 6. ROLE-BASED CALENDAR PERMISSIONS (MANAGED BY ADMIN)
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `calendar_role_permissions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `role_key` ENUM('admin','hr','project_manager','accountant','employee') NOT NULL UNIQUE,
  `can_view_all` TINYINT(1) NOT NULL DEFAULT 0,
  `can_create_company` TINYINT(1) NOT NULL DEFAULT 0,
  `can_manage_holidays` TINYINT(1) NOT NULL DEFAULT 0,
  `can_manage_shifts` TINYINT(1) NOT NULL DEFAULT 0,
  `can_manage_leave` TINYINT(1) NOT NULL DEFAULT 0,
  `can_manage_projects` TINYINT(1) NOT NULL DEFAULT 0,
  `can_manage_payroll` TINYINT(1) NOT NULL DEFAULT 0,
  `can_manage_permissions` TINYINT(1) NOT NULL DEFAULT 0,
  `can_invite_anyone` TINYINT(1) NOT NULL DEFAULT 0,
  `allowed_categories` TEXT NULL,
  `updated_by` INT UNSIGNED NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `calendar_role_permissions`
  (`role_key`, `can_view_all`, `can_create_company`, `can_manage_holidays`, `can_manage_shifts`, `can_manage_leave`, `can_manage_projects`, `can_manage_payroll`, `can_manage_permissions`, `can_invite_anyone`, `allowed_categories`)
VALUES
  ('admin',           1, 1, 1, 1, 1, 1, 1, 1, 1, 'company,holiday,shift,attendance,interview,onboarding,leave,project,sprint,milestone,task,payroll,salary,payment,financial_report,audit,meeting,personal,custom'),
  ('hr',              1, 1, 1, 1, 1, 0, 0, 0, 1, 'company,holiday,shift,attendance,interview,onboarding,leave,meeting,personal,custom'),
  ('project_manager', 0, 0, 0, 0, 0, 1, 0, 0, 1, 'project,sprint,milestone,task,deadline,meeting,personal,custom'),
  ('accountant',      0, 0, 0, 0, 0, 0, 1, 0, 1, 'payroll,salary,payment,financial_report,audit,deadline,meeting,personal,custom'),
  ('employee',        0, 0, 0, 0, 0, 0, 0, 0, 0, 'personal,task,meeting,custom');

-- -----------------------------------------------------------
-- 7. USER CALENDAR PREFERENCES (TIMEZONE, PUSH & DEFAULTS)
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `calendar_user_preferences` (
  `user_id` INT UNSIGNED NOT NULL PRIMARY KEY,
  `timezone` VARCHAR(64) NOT NULL DEFAULT 'Asia/Colombo',
  `default_view` VARCHAR(32) NOT NULL DEFAULT 'timeline',
  `default_reminder_minutes` INT UNSIGNED NOT NULL DEFAULT 15,
  `email_notifications` TINYINT(1) NOT NULL DEFAULT 1,
  `push_notifications` TINYINT(1) NOT NULL DEFAULT 0,
  `in_app_notifications` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_cup_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
