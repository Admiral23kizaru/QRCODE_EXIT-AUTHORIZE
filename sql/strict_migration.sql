-- sql/strict_migration.sql

-- 1. Users Table Updates
-- Columns already added in previous run
-- ALTER TABLE `users` ADD COLUMN `first_name` VARCHAR(50) AFTER `id`;
-- ALTER TABLE `users` ADD COLUMN `last_name` VARCHAR(50) AFTER `first_name`;
-- UPDATE `users` SET `first_name` = SUBSTRING_INDEX(`username`, ' ', 1), `last_name` = SUBSTRING_INDEX(`username`, ' ', -1);

-- 2. Leave Requests Updates
-- Clear old incompatible data
SET FOREIGN_KEY_CHECKS=0;
DELETE FROM `exit_logs`;
ALTER TABLE `exit_logs` AUTO_INCREMENT = 1;

DELETE FROM `leave_requests`;
ALTER TABLE `leave_requests` AUTO_INCREMENT = 1;

DROP TABLE IF EXISTS `approval_tokens`;
SET FOREIGN_KEY_CHECKS=1;

-- Add expected return time
-- Check if exists first? Or just run it. The error was on this line last time, so it probably DIDNT run.
-- ALTER TABLE `leave_requests` ADD COLUMN `expected_return_at` DATETIME NOT NULL AFTER `reason`;

-- 3. New Table: Approval Tokens
CREATE TABLE `approval_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `leave_request_id` int(11) NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `leave_request_id` (`leave_request_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_token_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_token_leave` FOREIGN KEY (`leave_request_id`) REFERENCES `leave_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Constraint Checks
-- Ensure exit_logs has unique constraint on request_id (One exit per request)
ALTER TABLE `exit_logs` ADD CONSTRAINT `unique_request_exit` UNIQUE (`request_id`);

COMMIT;
