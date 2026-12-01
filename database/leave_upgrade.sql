-- ============================================================
-- UFOSE HRM — Employment Type, Specific Leave Period & Medical Leave Upgrade
-- Run these statements directly in the phpMyAdmin SQL tab on `ufose_hrm`.
-- ============================================================

-- 1. Add Permanent vs Temporary classification to employees
ALTER TABLE `users`
  ADD COLUMN `employment_type` ENUM('permanent','temporary') NOT NULL DEFAULT 'permanent' AFTER `position`;

-- 2. Rename 'sick' -> 'medical' in `leave_balances` and add period/override tracking
ALTER TABLE `leave_balances`
  MODIFY COLUMN `leave_type` ENUM('sick','medical','casual','annual','special','unpaid') NOT NULL;

UPDATE `leave_balances` SET `leave_type` = 'medical' WHERE `leave_type` = 'sick';

ALTER TABLE `leave_balances`
  MODIFY COLUMN `leave_type` ENUM('medical','casual','annual','special','unpaid') NOT NULL;

ALTER TABLE `leave_balances`
  ADD COLUMN `is_custom_override` TINYINT(1) NOT NULL DEFAULT 0 AFTER `used_days`,
  ADD COLUMN `period_start` DATE NULL AFTER `is_custom_override`,
  ADD COLUMN `period_end` DATE NULL AFTER `period_start`;

-- 3. Rename 'sick' -> 'medical' in `leave_requests`
ALTER TABLE `leave_requests`
  MODIFY COLUMN `leave_type` ENUM('sick','medical','casual','annual','special','unpaid') NOT NULL;

UPDATE `leave_requests` SET `leave_type` = 'medical' WHERE `leave_type` = 'sick';

ALTER TABLE `leave_requests`
  MODIFY COLUMN `leave_type` ENUM('medical','casual','annual','special','unpaid') NOT NULL;

-- 4. Rename 'sick' -> 'medical' in `hr_leave_allocations` and track general replacement
ALTER TABLE `hr_leave_allocations`
  MODIFY COLUMN `leave_type` ENUM('sick','medical','casual','annual','special','unpaid') NOT NULL;

UPDATE `hr_leave_allocations` SET `leave_type` = 'medical' WHERE `leave_type` = 'sick';

ALTER TABLE `hr_leave_allocations`
  MODIFY COLUMN `leave_type` ENUM('medical','casual','annual','special','unpaid') NOT NULL;

ALTER TABLE `hr_leave_allocations`
  ADD COLUMN `replace_general` TINYINT(1) NOT NULL DEFAULT 1 AFTER `valid_to`;
