-- Financial Statements Module (Profit & Loss, Balance Sheet, Cash Flow)
CREATE TABLE IF NOT EXISTS `financial_statements` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(191) NOT NULL,
  `period_from` DATE NOT NULL,
  `period_to` DATE NOT NULL,
  `as_of_date` DATE NOT NULL,
  `opening_cash` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `tax_rate` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `currency` VARCHAR(10) NOT NULL DEFAULT 'Rs',
  `notes` TEXT NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_fs_dates` (`period_from`, `period_to`, `as_of_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `financial_statement_items` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `statement_id` INT UNSIGNED NULL,
  `statement_type` ENUM('pnl','balance_sheet','cash_flow') NOT NULL,
  `category` VARCHAR(64) NOT NULL,
  `account_code` VARCHAR(20) NULL,
  `name` VARCHAR(191) NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `item_date` DATE NOT NULL,
  `is_outflow` TINYINT(1) NOT NULL DEFAULT 0,
  `notes` TEXT NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_fsi_stmt` (`statement_id`, `statement_type`),
  INDEX `idx_fsi_date` (`item_date`),
  CONSTRAINT `fk_fsi_statement` FOREIGN KEY (`statement_id`) REFERENCES `financial_statements`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
