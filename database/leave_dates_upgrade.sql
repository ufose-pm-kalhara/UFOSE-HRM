-- ============================================================
-- UFOSE HRM — Per-Date Leave Selection & Rejection Upgrade
-- Paste & run this directly in the phpMyAdmin SQL tab on `ufose_hrm`.
-- ============================================================

CREATE TABLE IF NOT EXISTS `leave_request_dates` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `leave_request_id` INT UNSIGNED NOT NULL,
  `leave_date` DATE NOT NULL,
  `status` ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `review_note` VARCHAR(255) NULL,
  `reviewed_by` INT UNSIGNED NULL,
  `reviewed_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_lrd_req_date` (`leave_request_id`, `leave_date`),
  INDEX `idx_lrd_date` (`leave_date`),
  CONSTRAINT `fk_lrd_req` FOREIGN KEY (`leave_request_id`) REFERENCES `leave_requests`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
