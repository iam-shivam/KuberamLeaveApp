-- ==========================================================================
-- Kuberam Infotech - Leave Cancellation & Document Upload Migration
-- Safe, Non-Destructive, Idempotent Migration Script
-- ==========================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Add Cancellation and Supporting Document Columns to employeeleaveapplicationdetails
SET @dbname = DATABASE();
SET @tablename = 'employeeleaveapplicationdetails';

-- Check & Add lDocumentPath
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename AND COLUMN_NAME = 'lDocumentPath') > 0,
  "SELECT 1",
  "ALTER TABLE `employeeleaveapplicationdetails` ADD COLUMN `lDocumentPath` VARCHAR(255) DEFAULT NULL;"
));
PREPARE addDocumentPath FROM @preparedStatement;
EXECUTE addDocumentPath;
DEALLOCATE PREPARE addDocumentPath;

-- Check & Add lCancelledBy
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename AND COLUMN_NAME = 'lCancelledBy') > 0,
  "SELECT 1",
  "ALTER TABLE `employeeleaveapplicationdetails` ADD COLUMN `lCancelledBy` VARCHAR(45) DEFAULT NULL;"
));
PREPARE addCancelledBy FROM @preparedStatement;
EXECUTE addCancelledBy;
DEALLOCATE PREPARE addCancelledBy;

-- Check & Add lCancelDate
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename AND COLUMN_NAME = 'lCancelDate') > 0,
  "SELECT 1",
  "ALTER TABLE `employeeleaveapplicationdetails` ADD COLUMN `lCancelDate` DATETIME DEFAULT NULL;"
));
PREPARE addCancelDate FROM @preparedStatement;
EXECUTE addCancelDate;
DEALLOCATE PREPARE addCancelDate;

-- Check & Add lCancelReason
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename AND COLUMN_NAME = 'lCancelReason') > 0,
  "SELECT 1",
  "ALTER TABLE `employeeleaveapplicationdetails` ADD COLUMN `lCancelReason` VARCHAR(255) DEFAULT NULL;"
));
PREPARE addCancelReason FROM @preparedStatement;
EXECUTE addCancelReason;
DEALLOCATE PREPARE addCancelReason;

SET FOREIGN_KEY_CHECKS = 1;
