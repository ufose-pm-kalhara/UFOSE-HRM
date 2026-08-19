-- ============================================================
-- Employee Shift & User Management Platform — Database Schema
-- MySQL 8+ / InnoDB / utf8mb4
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `ufose_hrm` 
  DEFAULT CHARACTER SET utf8mb4 
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `ufose_hrm`;

-- -----------------------------------------------------------
-- 1. SYSTEM SETTINGS (key-value config store)
-- -----------------------------------------------------------
CREATE TABLE `system_settings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT NULL,
  `description` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- 2. GROUPS / DEPARTMENTS / TEAMS
-- -----------------------------------------------------------
CREATE TABLE `groups` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_groups_name` (`name`)
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- 3. USERS
-- -----------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(191) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NULL,          -- NULL until invite accepted
  `role` ENUM('admin','hr','employee') NOT NULL DEFAULT 'employee',
  `status` ENUM('active','suspended','pending_invite') NOT NULL DEFAULT 'pending_invite',
  `phone` VARCHAR(30) NULL,
  `address` TEXT NULL,
  `emergency_contact` VARCHAR(255) NULL,
  `avatar_path` VARCHAR(255) NULL,
  `position` VARCHAR(100) NULL,
  `date_of_birth` DATE NULL,
  `hire_date` DATE NULL,
  `invite_token` VARCHAR(64) NULL UNIQUE,     -- for email invitation flow
  `invite_token_expires` TIMESTAMP NULL,
  `reset_token` VARCHAR(64) NULL UNIQUE,
  `reset_token_expires` TIMESTAMP NULL,
  `created_by` INT UNSIGNED NULL,
  `invited_at` TIMESTAMP NULL,
  `activated_at` TIMESTAMP NULL,
  `last_login_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_role` (`role`),
  INDEX `idx_users_status` (`status`),
  INDEX `idx_users_email` (`email`),
  CONSTRAINT `fk_users_created_by` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Add FK from groups.created_by -> users.id after users table exists
ALTER TABLE `groups` ADD CONSTRAINT `fk_groups_created_by` 
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL;

-- -----------------------------------------------------------
-- 4. GROUP MEMBERS (pivot — multi-group membership)
-- -----------------------------------------------------------
CREATE TABLE `group_members` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `group_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `joined_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_group_user` (`group_id`, `user_id`),
  INDEX `idx_gm_user` (`user_id`),
  CONSTRAINT `fk_gm_group` FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gm_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- 5. ROLES ASSIGNMENT LOG (audit for HR assignment — Admin only)
-- -----------------------------------------------------------
CREATE TABLE `roles_assignment_log` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `target_user_id` INT UNSIGNED NOT NULL,
  `assigned_by_admin_id` INT UNSIGNED NOT NULL,
  `action` ENUM('assigned_hr','revoked_hr') NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_ral_target` (`target_user_id`),
  CONSTRAINT `fk_ral_target` FOREIGN KEY (`target_user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ral_admin` FOREIGN KEY (`assigned_by_admin_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- 6. SHIFT TYPES
-- -----------------------------------------------------------
CREATE TABLE `shift_types` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `grace_minutes` INT UNSIGNED DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- 7. SHIFT SCHEDULES (pre-assigned rosters)
-- -----------------------------------------------------------
CREATE TABLE `shift_schedules` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `shift_type_id` INT UNSIGNED NOT NULL,
  `scheduled_date` DATE NOT NULL,
  `status` ENUM('scheduled','completed','missed','swapped') DEFAULT 'scheduled',
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_ss_user_date` (`user_id`, `scheduled_date`),
  INDEX `idx_ss_date` (`scheduled_date`),
  CONSTRAINT `fk_ss_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ss_shift_type` FOREIGN KEY (`shift_type_id`) REFERENCES `shift_types`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ss_created_by` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- 8. ATTENDANCE (clock in/out records)
-- -----------------------------------------------------------
CREATE TABLE `attendance` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `shift_schedule_id` INT UNSIGNED NULL,
  `clock_in_at` TIMESTAMP NULL,
  `clock_out_at` TIMESTAMP NULL,
  `clock_in_ip` VARCHAR(45) NULL,
  `clock_out_ip` VARCHAR(45) NULL,
  `clock_in_lat` DECIMAL(10,7) NULL,
  `clock_in_lng` DECIMAL(10,7) NULL,
  `break_start_at` TIMESTAMP NULL,
  `break_end_at` TIMESTAMP NULL,
  `break_minutes` INT UNSIGNED DEFAULT 0,
  `total_hours` DECIMAL(5,2) NULL,
  `overtime_hours` DECIMAL(5,2) DEFAULT 0.00,
  `status` ENUM('clocked_in','on_break','clocked_out') DEFAULT 'clocked_in',
  `attendance_status` ENUM('on_time','late','absent','early_leave','half_day') NULL,
  `notes` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_att_user` (`user_id`),
  INDEX `idx_att_date` (`clock_in_at`),
  INDEX `idx_att_status` (`attendance_status`),
  CONSTRAINT `fk_att_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_att_schedule` FOREIGN KEY (`shift_schedule_id`) REFERENCES `shift_schedules`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- 9. LEAVE TYPES & BALANCES
-- -----------------------------------------------------------
CREATE TABLE `leave_balances` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `leave_type` ENUM('sick','casual','annual','unpaid') NOT NULL,
  `year` YEAR NOT NULL,
  `total_days` DECIMAL(4,1) NOT NULL DEFAULT 0,
  `used_days` DECIMAL(4,1) NOT NULL DEFAULT 0,
  `remaining_days` DECIMAL(4,1) GENERATED ALWAYS AS (`total_days` - `used_days`) STORED,
  UNIQUE KEY `uk_leave_balance` (`user_id`, `leave_type`, `year`),
  CONSTRAINT `fk_lb_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- 10. LEAVE REQUESTS
-- -----------------------------------------------------------
CREATE TABLE `leave_requests` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `leave_type` ENUM('sick','casual','annual','unpaid') NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `total_days` DECIMAL(4,1) NOT NULL DEFAULT 1,
  `reason` TEXT NULL,
  `status` ENUM('pending','approved','rejected','cancelled') DEFAULT 'pending',
  `reviewed_by` INT UNSIGNED NULL,
  `review_notes` TEXT NULL,
  `reviewed_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_lr_user` (`user_id`),
  INDEX `idx_lr_status` (`status`),
  INDEX `idx_lr_dates` (`start_date`, `end_date`),
  CONSTRAINT `fk_lr_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lr_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- 11. NOTICES
-- -----------------------------------------------------------
CREATE TABLE `notices` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `body` TEXT NOT NULL,
  `scope` ENUM('company','group') NOT NULL DEFAULT 'company',
  `group_id` INT UNSIGNED NULL,
  `priority` ENUM('normal','important','urgent') DEFAULT 'normal',
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_notices_scope` (`scope`, `group_id`),
  CONSTRAINT `fk_notices_group` FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_notices_creator` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `notice_reads` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `notice_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `read_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_notice_read` (`notice_id`, `user_id`),
  CONSTRAINT `fk_nr_notice` FOREIGN KEY (`notice_id`) REFERENCES `notices`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_nr_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- 12. CALENDAR EVENTS
-- -----------------------------------------------------------
CREATE TABLE `calendar_events` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT NULL,
  `event_type` ENUM('shift','meeting','leave','holiday','deadline','custom') NOT NULL DEFAULT 'custom',
  `start_datetime` DATETIME NOT NULL,
  `end_datetime` DATETIME NULL,
  `all_day` TINYINT(1) DEFAULT 0,
  `color` VARCHAR(7) NULL,                    -- hex color for FullCalendar
  `owner_id` INT UNSIGNED NULL,
  `group_id` INT UNSIGNED NULL,
  `visibility` ENUM('self','group','company') DEFAULT 'self',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_ce_owner` (`owner_id`),
  INDEX `idx_ce_dates` (`start_datetime`, `end_datetime`),
  INDEX `idx_ce_type` (`event_type`),
  CONSTRAINT `fk_ce_owner` FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ce_group` FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- 13. MEETINGS
-- -----------------------------------------------------------
CREATE TABLE `meetings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT NULL,
  `room_slug` VARCHAR(100) NOT NULL UNIQUE,
  `scheduled_by` INT UNSIGNED NOT NULL,
  `start_datetime` DATETIME NOT NULL,
  `end_datetime` DATETIME NULL,
  `status` ENUM('scheduled','live','ended','cancelled') DEFAULT 'scheduled',
  `max_participants` INT UNSIGNED DEFAULT 50,
  `jitsi_room_url` VARCHAR(500) NULL,
  `recording_url` VARCHAR(500) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_meetings_status` (`status`),
  INDEX `idx_meetings_date` (`start_datetime`),
  CONSTRAINT `fk_meetings_scheduler` FOREIGN KEY (`scheduled_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `meeting_participants` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `meeting_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `invited_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `rsvp_status` ENUM('pending','accepted','declined') DEFAULT 'pending',
  `joined_at` TIMESTAMP NULL,
  `left_at` TIMESTAMP NULL,
  UNIQUE KEY `uk_meeting_participant` (`meeting_id`, `user_id`),
  INDEX `idx_mp_user` (`user_id`),
  CONSTRAINT `fk_mp_meeting` FOREIGN KEY (`meeting_id`) REFERENCES `meetings`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mp_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- 14. TASKS (Admin task management)
-- -----------------------------------------------------------
CREATE TABLE `tasks` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT NULL,
  `assigned_to_user_id` INT UNSIGNED NULL,
  `assigned_to_group_id` INT UNSIGNED NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `priority` ENUM('low','medium','high','urgent') DEFAULT 'medium',
  `due_date` DATE NULL,
  `status` ENUM('todo','in_progress','done','overdue') DEFAULT 'todo',
  `completed_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_tasks_assignee` (`assigned_to_user_id`),
  INDEX `idx_tasks_group` (`assigned_to_group_id`),
  INDEX `idx_tasks_status` (`status`),
  INDEX `idx_tasks_due` (`due_date`),
  CONSTRAINT `fk_tasks_user` FOREIGN KEY (`assigned_to_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tasks_group` FOREIGN KEY (`assigned_to_group_id`) REFERENCES `groups`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tasks_creator` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- 15. NOTIFICATIONS
-- -----------------------------------------------------------
CREATE TABLE `notifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `type` VARCHAR(50) NOT NULL,                -- e.g. 'leave_approved', 'meeting_invite', 'notice_posted'
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `link` VARCHAR(500) NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `read_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_notif_user_read` (`user_id`, `is_read`),
  INDEX `idx_notif_created` (`created_at`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- 16. AUDIT LOG (system-wide)
-- -----------------------------------------------------------
CREATE TABLE `audit_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `actor_id` INT UNSIGNED NULL,
  `action` VARCHAR(100) NOT NULL,             -- e.g. 'user.created', 'user.suspended', 'hr.assigned'
  `target_type` VARCHAR(50) NULL,             -- e.g. 'user', 'group', 'leave_request'
  `target_id` INT UNSIGNED NULL,
  `before_value` JSON NULL,
  `after_value` JSON NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` VARCHAR(500) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_audit_actor` (`actor_id`),
  INDEX `idx_audit_action` (`action`),
  INDEX `idx_audit_target` (`target_type`, `target_id`),
  INDEX `idx_audit_date` (`created_at`),
  CONSTRAINT `fk_audit_actor` FOREIGN KEY (`actor_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- 17. HOLIDAYS (company-wide)
-- -----------------------------------------------------------
CREATE TABLE `holidays` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `date` DATE NOT NULL,
  `is_recurring` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_holidays_date` (`date`)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

ALTER TABLE `groups` ADD COLUMN IF NOT EXISTS `manager_id` INT UNSIGNED NULL;
ALTER TABLE `projects` ADD COLUMN IF NOT EXISTS `group_id` INT UNSIGNED NULL;

CREATE TABLE IF NOT EXISTS `project_phases` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `project_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(191) NOT NULL,
  `description` TEXT NULL,
  `status` ENUM('planning','in_progress','completed','on_hold') NOT NULL DEFAULT 'planning',
  `start_date` DATE NULL,
  `end_date` DATE NULL,
  `order_index` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_pp_project` (`project_id`),
  CONSTRAINT `fk_pp_project` FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------------
-- 18. GROUP MESSAGES (Conversations & Replies)
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `group_messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `group_id` INT UNSIGNED NOT NULL,
  `sender_id` INT UNSIGNED NOT NULL,
  `receiver_id` INT UNSIGNED NULL, -- NULL if broadcasted/shared with the whole group
  `parent_id` INT UNSIGNED NULL, -- For threading (replies)
  `body` TEXT NOT NULL,
  `is_public_room` TINYINT(1) DEFAULT 0, -- 1: everyone can see, 0: direct message or private reply
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_gmsg_group` FOREIGN KEY (`group_id`) REFERENCES `groups`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gmsg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gmsg_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_gmsg_parent` FOREIGN KEY (`parent_id`) REFERENCES `group_messages`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;
