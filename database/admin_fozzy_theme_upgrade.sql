-- Confidential Fozzy Chat Logs & System Theme Settings
CREATE TABLE IF NOT EXISTS `fozzy_chat_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NULL,
  `user_name` VARCHAR(120) NOT NULL,
  `user_role` VARCHAR(40) NOT NULL DEFAULT 'employee',
  `user_message` TEXT NOT NULL,
  `bot_reply` TEXT NOT NULL,
  `model_used` VARCHAR(80) NULL,
  `is_error` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_fcl_user` (`user_id`),
  INDEX `idx_fcl_created` (`created_at`),
  INDEX `idx_fcl_error` (`is_error`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
  ('fozzy_logs_password_hash', '$2y$10$HBh4kpa0m4ptowkB32YFq.SDRaZHE5Os.QQJ/Cc/uvxoVknxOj2Za', 'Bcrypt password hash guarding confidential Fozzy chat transcripts'),
  ('theme_christmas_snow', '0', 'System-wide falling snow animation toggle for Christmas'),
  ('theme_sound_effects', '0', 'System-wide festive Christmas & UI sound effects toggle');
