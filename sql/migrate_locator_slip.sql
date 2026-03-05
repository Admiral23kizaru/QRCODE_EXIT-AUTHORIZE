-- Migration: Add Locator Slip Fields to leave_requests table
-- Run this migration to add all required fields for the Locator Slip system

ALTER TABLE `leave_requests`
ADD COLUMN `position` VARCHAR(100) NULL AFTER `user_id`,
ADD COLUMN `station` VARCHAR(100) NULL AFTER `position`,
ADD COLUMN `purpose` TEXT NULL AFTER `station`,
ADD COLUMN `official_type` VARCHAR(50) NULL AFTER `purpose`,
ADD COLUMN `date_time` DATETIME NULL AFTER `official_type`,
ADD COLUMN `time_out` TIME NULL AFTER `date_time`,
ADD COLUMN `expected_return` TIME NULL AFTER `time_out`,
ADD COLUMN `destination` VARCHAR(255) NULL AFTER `expected_return`,
ADD COLUMN `exit_used` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`,
ADD COLUMN `return_used` TINYINT(1) NOT NULL DEFAULT 0 AFTER `exit_used`,
ADD COLUMN `exit_time` DATETIME NULL AFTER `return_used`,
ADD COLUMN `return_time` DATETIME NULL AFTER `exit_time`,
ADD COLUMN `approval_token` VARCHAR(255) NULL AFTER `return_time`;

-- Update existing records to have default values (if any exist)
UPDATE `leave_requests` SET 
    `exit_used` = 0,
    `return_used` = 0
WHERE `exit_used` IS NULL OR `return_used` IS NULL;

-- Note: The 'reason' field will be kept for backward compatibility but 'purpose' is the new primary field
-- The 'expected_return_at' field will be kept, but we'll also use 'expected_return' time field
-- The 'official_type' field stores 'Official Business' or 'Official Time'

