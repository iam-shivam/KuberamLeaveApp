-- ============================================================================
-- Kuberam Infotech - Direct Reporting Manager / Supervisor Scope Migration
-- Forward-only, non-destructive, and safe to rerun.
-- ============================================================================

SET @schema_name = DATABASE();

INSERT INTO `roles` (`role_name`, `role_key`, `description`)
VALUES ('Recommending Officer', 'SUPERVISOR', 'Direct-report leave recommendation access only')
ON DUPLICATE KEY UPDATE
  `role_name` = VALUES(`role_name`),
  `description` = VALUES(`description`);

INSERT INTO `permissions` (`permission_key`, `permission_name`, `permission_group`, `description`)
VALUES ('leave.recommend', 'Recommend Leave Applications', 'Leave Management', 'Recommend leave applications within the configured employee scope')
ON DUPLICATE KEY UPDATE
  `permission_name` = VALUES(`permission_name`),
  `permission_group` = VALUES(`permission_group`),
  `description` = VALUES(`description`);

INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.`role_id`, p.`permission_id`
FROM `roles` r
CROSS JOIN `permissions` p
WHERE r.`role_key` IN ('SUPER_ADMIN', 'ADMIN', 'SUPERVISOR')
  AND p.`permission_key` = 'leave.recommend';

SELECT COUNT(*) INTO @column_exists
FROM information_schema.columns
WHERE table_schema = @schema_name
  AND table_name = 'employeeinfo'
  AND column_name = 'reporting_manager_employee_code';

SET @migration_sql = IF(
  @column_exists = 0,
  'ALTER TABLE `employeeinfo` ADD COLUMN `reporting_manager_employee_code` VARCHAR(100) NULL AFTER `role_id`',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SELECT COUNT(*) INTO @index_exists
FROM information_schema.statistics
WHERE table_schema = @schema_name
  AND table_name = 'employeeinfo'
  AND index_name = 'idx_employee_reporting_manager';

SET @migration_sql = IF(
  @index_exists = 0,
  'ALTER TABLE `employeeinfo` ADD INDEX `idx_employee_reporting_manager` (`reporting_manager_employee_code`)',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SELECT COUNT(*) INTO @foreign_key_exists
FROM information_schema.key_column_usage
WHERE table_schema = @schema_name
  AND table_name = 'employeeinfo'
  AND column_name = 'reporting_manager_employee_code'
  AND referenced_table_name = 'employeeinfo'
  AND referenced_column_name = 'eEmployeeCodeNumber';

SET @migration_sql = IF(
  @foreign_key_exists = 0,
  'ALTER TABLE `employeeinfo` ADD CONSTRAINT `fk_employee_reporting_manager` FOREIGN KEY (`reporting_manager_employee_code`) REFERENCES `employeeinfo` (`eEmployeeCodeNumber`) ON DELETE SET NULL ON UPDATE RESTRICT',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SELECT COUNT(*) INTO @check_exists
FROM information_schema.table_constraints
WHERE constraint_schema = @schema_name
  AND table_name = 'employeeinfo'
  AND constraint_name = 'chk_employee_reporting_manager_not_self'
  AND constraint_type = 'CHECK';

SET @migration_sql = IF(
  @check_exists = 0,
  'ALTER TABLE `employeeinfo` ADD CONSTRAINT `chk_employee_reporting_manager_not_self` CHECK (`reporting_manager_employee_code` IS NULL OR `reporting_manager_employee_code` <> `eEmployeeCodeNumber`)',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;
