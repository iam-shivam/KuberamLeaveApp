-- Atomic leave submission idempotency key.
-- Safe to rerun: both the nullable column and unique index are added only when absent.

SET @submission_key_column_exists = (
    SELECT COUNT(*)
    FROM `information_schema`.`columns`
    WHERE `table_schema` = DATABASE()
      AND `table_name` = 'employeeleaveapplicationdetails'
      AND `column_name` = 'lSubmissionKey'
);
SET @submission_key_column_sql = IF(
    @submission_key_column_exists = 0,
    'ALTER TABLE `employeeleaveapplicationdetails` ADD COLUMN `lSubmissionKey` CHAR(64) NULL AFTER `lDocumentPath`',
    'SELECT 1'
);
PREPARE submission_key_column_statement FROM @submission_key_column_sql;
EXECUTE submission_key_column_statement;
DEALLOCATE PREPARE submission_key_column_statement;

SET @submission_key_index_exists = (
    SELECT COUNT(*)
    FROM `information_schema`.`statistics`
    WHERE `table_schema` = DATABASE()
      AND `table_name` = 'employeeleaveapplicationdetails'
      AND `index_name` = 'uq_leave_submission_key'
);
SET @submission_key_index_sql = IF(
    @submission_key_index_exists = 0,
    'ALTER TABLE `employeeleaveapplicationdetails` ADD UNIQUE KEY `uq_leave_submission_key` (`lEmployeeCodeNumberWhoApply`, `lSubmissionKey`)',
    'SELECT 1'
);
PREPARE submission_key_index_statement FROM @submission_key_index_sql;
EXECUTE submission_key_index_statement;
DEALLOCATE PREPARE submission_key_index_statement;
