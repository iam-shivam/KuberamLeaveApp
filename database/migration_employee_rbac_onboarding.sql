-- ==========================================================================
-- Kuberam Infotech - Employee Management & RBAC Upgrade Database Migration
-- Target: Hostinger / Local MySQL (Safe, Non-Destructive Script)
-- ==========================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Roles Table
CREATE TABLE IF NOT EXISTS `roles` (
  `role_id` INT(11) NOT NULL AUTO_INCREMENT,
  `role_name` VARCHAR(50) NOT NULL,
  `role_key` VARCHAR(50) NOT NULL UNIQUE,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

INSERT INTO `roles` (`role_id`, `role_name`, `role_key`, `description`) VALUES
(1, 'Super Admin', 'SUPER_ADMIN', 'Full system access and administrator management'),
(2, 'Admin / HR Manager', 'ADMIN', 'Assigned HR management and leave operational permissions'),
(3, 'Employee', 'EMPLOYEE', 'Standard employee portal access for own profile, leaves, and documents')
ON DUPLICATE KEY UPDATE `role_name` = VALUES(`role_name`), `description` = VALUES(`description`);

-- 2. Permissions Table
CREATE TABLE IF NOT EXISTS `permissions` (
  `permission_id` INT(11) NOT NULL AUTO_INCREMENT,
  `permission_key` VARCHAR(100) NOT NULL UNIQUE,
  `permission_name` VARCHAR(100) NOT NULL,
  `permission_group` VARCHAR(50) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

INSERT INTO `permissions` (`permission_id`, `permission_key`, `permission_name`, `permission_group`, `description`) VALUES
(1, 'dashboard.view', 'View Dashboard', 'Dashboard', 'Access the portal dashboard overview'),
(2, 'employee.view', 'View Employee Directory', 'Employees', 'View employee profiles and list directory'),
(3, 'employee.create', 'Create Employee', 'Employees', 'Add new employees to the organization'),
(4, 'employee.edit', 'Edit Employee Profile', 'Employees', 'Modify employee profile details'),
(5, 'employee.delete', 'Disable Employee', 'Employees', 'Deactivate or disable employee accounts'),
(6, 'leave.view', 'View Leave Applications', 'Leave Management', 'View leave requests and applications'),
(7, 'leave.create', 'Apply Leave', 'Leave Management', 'Submit leave applications'),
(8, 'leave.approve', 'Approve / Reject Leave', 'Leave Management', 'Final approval or rejection of leave applications'),
(9, 'leave.allocate', 'Allocate Leave Credits', 'Leave Management', 'Grant custom or annual leave credits to employees'),
(10, 'holiday.view', 'View Holidays', 'Holidays', 'View company holiday calendar'),
(11, 'holiday.manage', 'Manage System Holidays', 'Holidays', 'Create, edit, and toggle company annual holidays'),
(12, 'document.view', 'View Employee Documents', 'Documents', 'Access submitted employee documents'),
(13, 'document.upload', 'Upload Document', 'Documents', 'Upload onboarding and personal documents'),
(14, 'document.verify', 'Verify / Reject Documents', 'Documents', 'Verify or reject uploaded employee documents'),
(15, 'document.download', 'Download Documents', 'Documents', 'Download authorized sensitive documents'),
(16, 'bank.view', 'View Bank Details', 'Bank Details', 'View authorized employee bank details'),
(17, 'bank.edit', 'Edit Bank Details', 'Bank Details', 'Submit or update bank account details'),
(18, 'report.view', 'View Audit Reports', 'Reports', 'Access audit ledger and system reports'),
(19, 'role.manage', 'Manage Roles & Admins', 'Administration', 'Create Admins and configure role permissions'),
(20, 'audit.view', 'View Audit Logs', 'Administration', 'Inspect system audit and activity logs'),
(21, 'system.settings', 'Manage System Settings', 'Administration', 'Configure core system preferences and SMTP settings')
ON DUPLICATE KEY UPDATE `permission_name` = VALUES(`permission_name`), `permission_group` = VALUES(`permission_group`), `description` = VALUES(`description`);

-- 3. Role Permissions Table
CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id` INT(11) NOT NULL,
  `permission_id` INT(11) NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`permission_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Seed default permissions for SUPER_ADMIN (All permissions 1 to 21)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7), (1, 8), (1, 9), (1, 10),
(1, 11), (1, 12), (1, 13), (1, 14), (1, 15), (1, 16), (1, 17), (1, 18), (1, 19), (1, 20), (1, 21);

-- Seed default permissions for ADMIN (HR Manager)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(2, 1), (2, 2), (2, 3), (2, 4), (2, 6), (2, 7), (2, 8), (2, 9), (2, 10), (2, 11),
(2, 12), (2, 14), (2, 15), (2, 16), (2, 18);

-- Seed default permissions for EMPLOYEE
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(3, 1), (3, 6), (3, 7), (3, 10), (3, 13), (3, 17);

-- 4. User Permissions Overrides Table
CREATE TABLE IF NOT EXISTS `user_permissions` (
  `employee_code` VARCHAR(45) NOT NULL,
  `permission_id` INT(11) NOT NULL,
  `is_granted` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`employee_code`, `permission_id`),
  FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`permission_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 5. Employee Bank Details Table
CREATE TABLE IF NOT EXISTS `employee_bank_details` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `employee_code` VARCHAR(45) NOT NULL UNIQUE,
  `account_holder_name` VARCHAR(100) NOT NULL,
  `bank_name` VARCHAR(100) NOT NULL,
  `account_number` VARCHAR(50) NOT NULL,
  `ifsc_code` VARCHAR(20) NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bank_emp` (`employee_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 6. Employee Documents Table (Aadhaar Card ONLY requirement)
CREATE TABLE IF NOT EXISTS `employee_documents` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `employee_code` VARCHAR(45) NOT NULL,
  `document_type` ENUM('AADHAAR', 'BANK_PROOF') NOT NULL DEFAULT 'AADHAAR',
  `file_path` VARCHAR(255) NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `file_size` INT(11) NOT NULL DEFAULT 0,
  `mime_type` VARCHAR(50) NOT NULL,
  `status` ENUM('PENDING', 'VERIFIED', 'REJECTED') NOT NULL DEFAULT 'PENDING',
  `rejection_reason` VARCHAR(255) DEFAULT NULL,
  `verified_by` VARCHAR(45) DEFAULT NULL,
  `verified_at` DATETIME DEFAULT NULL,
  `uploaded_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_doc_emp` (`employee_code`),
  KEY `idx_doc_type` (`document_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 7. Audit Logs Table
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_code` VARCHAR(45) DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_user` (`user_code`),
  KEY `idx_audit_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 8. Enhance company_holidays Table
-- Add missing columns safely if not present
SET @dbname = DATABASE();
SET @tablename = "company_holidays";
SET @columnname = "start_date";

SELECT COUNT(*) INTO @exists
FROM information_schema.columns
WHERE table_schema = @dbname AND table_name = @tablename AND column_name = @columnname;

SET @query = IF(@exists = 0,
    "ALTER TABLE `company_holidays` 
     ADD COLUMN `start_date` DATE DEFAULT NULL AFTER `holiday_name`,
     ADD COLUMN `end_date` DATE DEFAULT NULL AFTER `start_date`,
     ADD COLUMN `is_active` TINYINT(1) DEFAULT 1 AFTER `description`,
     ADD COLUMN `created_by` VARCHAR(45) DEFAULT NULL AFTER `is_active`,
     ADD COLUMN `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP AFTER `created_by`,
     ADD COLUMN `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`",
    "SELECT 1");

PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Populate start_date / end_date for existing holiday_date records if NULL
UPDATE `company_holidays` SET `start_date` = `holiday_date` WHERE `start_date` IS NULL;
UPDATE `company_holidays` SET `end_date` = `holiday_date` WHERE `end_date` IS NULL;

-- 9. Enhance employeeinfo Table for Onboarding & Role ID
SET @tablename = "employeeinfo";
SET @columnname = "onboarding_status";

SELECT COUNT(*) INTO @exists
FROM information_schema.columns
WHERE table_schema = @dbname AND table_name = @tablename AND column_name = @columnname;

SET @query = IF(@exists = 0,
    "ALTER TABLE `employeeinfo` 
     ADD COLUMN `onboarding_status` ENUM('INCOMPLETE', 'IN_PROGRESS', 'COMPLETED') DEFAULT 'COMPLETED' AFTER `eEmpType`,
     ADD COLUMN `role_id` INT(11) DEFAULT 3 AFTER `onboarding_status`",
    "SELECT 1");

PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Update existing Super Admin and Admin records role_id & onboarding_status
UPDATE `employeeinfo` SET `role_id` = 1, `onboarding_status` = 'COMPLETED' WHERE `eEmpType` = 1 AND `eEmployeeCodeNumber` = 'BOE0001';
UPDATE `employeeinfo` SET `role_id` = 2, `onboarding_status` = 'COMPLETED' WHERE `eEmpType` = 1 AND `eEmployeeCodeNumber` = 'BOE0002';
UPDATE `employeeinfo` SET `role_id` = 3 WHERE `role_id` IS NULL OR `role_id` = 0;

-- 10. Additional Leave Types in leavedetails
INSERT IGNORE INTO `leavedetails` (`lId`, `lType`, `lTotalDays`, `lEmployeeCodeNumberWhoAddLeave`) VALUES
(3, 'Personal Leave', 5, 'BOE0001'),
(4, 'Special Leave', 3, 'BOE0001'),
(5, 'Compensatory Leave', 5, 'BOE0001');

SET FOREIGN_KEY_CHECKS = 1;
