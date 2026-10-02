-- READ-ONLY production schema preflight.
-- Run manually against the current database before scheduling deployment.
-- This script performs SELECT statements only and must not be converted into a migration.

SELECT DATABASE() AS database_name, VERSION() AS database_version;

SELECT DEFAULT_CHARACTER_SET_NAME AS database_character_set,
       DEFAULT_COLLATION_NAME AS database_collation
FROM information_schema.SCHEMATA
WHERE SCHEMA_NAME = DATABASE();

SELECT ENGINE, COUNT(*) AS table_count
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
GROUP BY ENGINE
ORDER BY ENGINE;

SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
      'employeeinfo',
      'employeeleaveapplicationdetails',
      'leave_types',
      'employee_leave_allocations',
      'leave_credits',
      'leave_ledger',
      'leave_balance_audit',
      'system_notifications',
      'employee_documents',
      'audit_logs'
  )
ORDER BY TABLE_NAME;

SELECT required_tables.table_name,
       CASE WHEN existing.TABLE_NAME IS NULL THEN 'MISSING' ELSE 'PRESENT' END AS status
FROM (
    SELECT 'employeeinfo' AS table_name UNION ALL
    SELECT 'employeeleaveapplicationdetails' UNION ALL
    SELECT 'leavedetails' UNION ALL
    SELECT 'leave_types' UNION ALL
    SELECT 'employee_leave_allocations' UNION ALL
    SELECT 'leave_credits' UNION ALL
    SELECT 'leave_ledger' UNION ALL
    SELECT 'leave_balance_audit' UNION ALL
    SELECT 'system_notifications' UNION ALL
    SELECT 'roles' UNION ALL
    SELECT 'permissions' UNION ALL
    SELECT 'role_permissions' UNION ALL
    SELECT 'user_permissions' UNION ALL
    SELECT 'employee_documents' UNION ALL
    SELECT 'employee_bank_details' UNION ALL
    SELECT 'company_holidays' UNION ALL
    SELECT 'system_settings' UNION ALL
    SELECT 'audit_logs'
) AS required_tables
LEFT JOIN information_schema.TABLES AS existing
  ON existing.TABLE_SCHEMA = DATABASE()
 AND existing.TABLE_NAME = required_tables.table_name
ORDER BY required_tables.table_name;

SELECT required_columns.table_name,
       required_columns.column_name,
       CASE WHEN existing.COLUMN_NAME IS NULL THEN 'MISSING' ELSE 'PRESENT' END AS status,
       existing.COLUMN_TYPE,
       existing.IS_NULLABLE
FROM (
    SELECT 'employeeleaveapplicationdetails' AS table_name, 'lSubmissionKey' AS column_name UNION ALL
    SELECT 'employeeleaveapplicationdetails', 'lDocumentPath' UNION ALL
    SELECT 'employeeleaveapplicationdetails', 'lCancelledBy' UNION ALL
    SELECT 'employeeleaveapplicationdetails', 'lCancelDate' UNION ALL
    SELECT 'employeeleaveapplicationdetails', 'lCancelReason' UNION ALL
    SELECT 'employeeleaveapplicationdetails', 'lIsApproved' UNION ALL
    SELECT 'employeeleaveapplicationdetails', 'lIsRecomanded' UNION ALL
    SELECT 'employeeinfo', 'reporting_manager_employee_code' UNION ALL
    SELECT 'employeeinfo', 'onboarding_status'
) AS required_columns
LEFT JOIN information_schema.COLUMNS AS existing
  ON existing.TABLE_SCHEMA = DATABASE()
 AND existing.TABLE_NAME = required_columns.table_name
 AND existing.COLUMN_NAME = required_columns.column_name
ORDER BY required_columns.table_name, required_columns.column_name;

SELECT TABLE_NAME,
       COLUMN_NAME,
       COLUMN_TYPE,
       IS_NULLABLE,
       COLUMN_DEFAULT,
       CHARACTER_SET_NAME,
       COLLATION_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND (
      (TABLE_NAME = 'employeeleaveapplicationdetails' AND COLUMN_NAME IN (
          'lSubmissionKey',
          'lDocumentPath',
          'lCancelledBy',
          'lCancelDate',
          'lCancelReason',
          'lIsApproved',
          'lIsRecomanded'
      ))
      OR (TABLE_NAME = 'employeeinfo' AND COLUMN_NAME IN (
          'reporting_manager_employee_code',
          'onboarding_status'
      ))
  )
ORDER BY TABLE_NAME, COLUMN_NAME;

SELECT INDEX_NAME, NON_UNIQUE, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS indexed_columns
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'employeeleaveapplicationdetails'
  AND INDEX_NAME IN (
      SELECT submission_indexes.INDEX_NAME
      FROM information_schema.STATISTICS AS submission_indexes
      WHERE submission_indexes.TABLE_SCHEMA = DATABASE()
        AND submission_indexes.TABLE_NAME = 'employeeleaveapplicationdetails'
        AND submission_indexes.COLUMN_NAME = 'lSubmissionKey'
  )
GROUP BY INDEX_NAME, NON_UNIQUE
ORDER BY INDEX_NAME;

SELECT INDEX_NAME, NON_UNIQUE, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS indexed_columns
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'employeeinfo'
  AND COLUMN_NAME = 'reporting_manager_employee_code'
GROUP BY INDEX_NAME, NON_UNIQUE
ORDER BY INDEX_NAME;

SELECT INDEX_NAME,
       NON_UNIQUE,
       GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS indexed_columns
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'leave_credits'
GROUP BY INDEX_NAME, NON_UNIQUE
ORDER BY INDEX_NAME;

SELECT rc.TABLE_NAME,
       rc.CONSTRAINT_NAME,
       rc.REFERENCED_TABLE_NAME,
       rc.UPDATE_RULE,
       rc.DELETE_RULE
FROM information_schema.REFERENTIAL_CONSTRAINTS AS rc
WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
  AND rc.TABLE_NAME IN (
      'employeeinfo',
      'employeeleaveapplicationdetails',
      'leave_credits',
      'leave_ledger',
      'leave_balance_audit',
      'system_notifications',
      'employee_documents'
  )
ORDER BY rc.TABLE_NAME, rc.CONSTRAINT_NAME;

SELECT tc.TABLE_NAME,
       tc.CONSTRAINT_NAME,
       cc.CHECK_CLAUSE
FROM information_schema.TABLE_CONSTRAINTS AS tc
INNER JOIN information_schema.CHECK_CONSTRAINTS AS cc
  ON cc.CONSTRAINT_SCHEMA = tc.CONSTRAINT_SCHEMA
 AND cc.CONSTRAINT_NAME = tc.CONSTRAINT_NAME
WHERE tc.CONSTRAINT_SCHEMA = DATABASE()
  AND tc.TABLE_NAME = 'employeeinfo'
  AND tc.CONSTRAINT_TYPE = 'CHECK'
ORDER BY tc.CONSTRAINT_NAME;

SELECT COUNT(*) AS assigned_reporting_manager_count,
       SUM(reporting_manager_employee_code IS NULL) AS unassigned_reporting_manager_count,
       SUM(reporting_manager_employee_code = eEmployeeCodeNumber) AS invalid_self_manager_count
FROM employeeinfo;

SELECT onboarding_status, COUNT(*) AS status_count
FROM employeeinfo
GROUP BY onboarding_status
ORDER BY onboarding_status;

SELECT p.permission_key,
       GROUP_CONCAT(DISTINCT r.role_key ORDER BY r.role_key) AS configured_role_keys
FROM permissions AS p
LEFT JOIN role_permissions AS rp ON rp.permission_id = p.permission_id
LEFT JOIN roles AS r ON r.role_id = rp.role_id
WHERE p.permission_key = 'leave.recommend'
GROUP BY p.permission_key;

SELECT TABLE_NAME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND ENGINE <> 'InnoDB'
ORDER BY TABLE_NAME;

SELECT COUNT(*) AS duplicate_employee_code_groups
FROM (
    SELECT 1
    FROM employeeinfo
    GROUP BY eEmployeeCodeNumber
    HAVING COUNT(*) > 1
) AS duplicate_groups;

SELECT TABLE_NAME AS migration_marker_table
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND (
      TABLE_NAME LIKE '%migration%'
      OR TABLE_NAME IN ('schema_version', 'schema_versions')
  )
ORDER BY TABLE_NAME;

-- TABLE_ROWS is an estimate for InnoDB and is intended only as a backup comparison aid.
SELECT TABLE_NAME AS entity, TABLE_ROWS AS estimated_row_count
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
      'employeeinfo',
      'employeeleaveapplicationdetails',
      'employee_documents',
      'audit_logs',
      'leave_ledger',
      'leave_balance_audit'
  )
ORDER BY TABLE_NAME;
