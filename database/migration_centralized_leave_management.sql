-- ==========================================================================
-- Kuberam Infotech - Centralized Leave Management Architecture Migration
-- Safe, Non-Destructive, Idempotent Migration Script
-- Target: Local MySQL / Hostinger
-- ==========================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Centralized Leave Types Table
CREATE TABLE IF NOT EXISTS `leave_types` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `leave_code` VARCHAR(20) NOT NULL UNIQUE,
  `leave_name` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `max_annual_allocation` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `is_paid` TINYINT(1) NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `requires_approval` TINYINT(1) NOT NULL DEFAULT 1,
  `requires_document` TINYINT(1) NOT NULL DEFAULT 0,
  `applicable_all` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` VARCHAR(45) DEFAULT NULL,
  `updated_by` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_leave_code` (`leave_code`),
  KEY `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Seed Default Leave Types (Preserving 1=Sick, 2=Annual/Earned for backward compatibility with existing leave_credits)
INSERT INTO `leave_types` (`id`, `leave_code`, `leave_name`, `description`, `max_annual_allocation`, `is_paid`, `is_active`, `requires_approval`, `requires_document`, `applicable_all`) VALUES
(1, 'SL', 'Sick Leave', 'Medical & sickness leave', 12.00, 1, 1, 1, 0, 1),
(2, 'EL', 'Earned / Annual Leave', 'Privilege annual leave', 15.00, 1, 1, 1, 0, 1),
(3, 'CL', 'Casual Leave', 'Short notice personal casual leave', 18.00, 1, 1, 1, 0, 1),
(4, 'PL', 'Personal Leave', 'Personal leave for employee affairs', 5.00, 1, 1, 1, 0, 1),
(5, 'ML', 'Maternity Leave', 'Maternity leave for eligible female employees', 180.00, 1, 1, 1, 1, 0),
(6, 'PATL', 'Paternity Leave', 'Paternity leave for new fathers', 15.00, 1, 1, 1, 0, 0),
(7, 'COMP', 'Compensatory Leave', 'Compensatory leave for extra working days', 0.00, 1, 1, 1, 0, 1),
(8, 'SPL', 'Special Leave', 'Special category or emergency leave', 0.00, 1, 1, 1, 0, 1)
ON DUPLICATE KEY UPDATE `leave_name` = VALUES(`leave_name`), `description` = VALUES(`description`), `max_annual_allocation` = VALUES(`max_annual_allocation`);

-- 2. Normalized Applicability Mapping Tables (Rule #5)
CREATE TABLE IF NOT EXISTS `leave_type_departments` (
  `leave_type_id` INT(11) NOT NULL,
  `department_id` INT(11) NOT NULL,
  PRIMARY KEY (`leave_type_id`, `department_id`),
  FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `leave_type_designations` (
  `leave_type_id` INT(11) NOT NULL,
  `designation_id` INT(11) NOT NULL,
  PRIMARY KEY (`leave_type_id`, `designation_id`),
  FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS `leave_type_employees` (
  `leave_type_id` INT(11) NOT NULL,
  `employee_code` VARCHAR(45) NOT NULL,
  PRIMARY KEY (`leave_type_id`, `employee_code`),
  FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 3. Centralized Leave Policies Table
CREATE TABLE IF NOT EXISTS `leave_policies` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `leave_type_id` INT(11) NOT NULL,
  `leave_year` INT(4) NOT NULL,
  `annual_allocation` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `effective_date` DATE DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` VARCHAR(45) DEFAULT NULL,
  `updated_by` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `policy_type_year` (`leave_type_id`, `leave_year`),
  FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Seed Default 2026 Policies
INSERT INTO `leave_policies` (`leave_type_id`, `leave_year`, `annual_allocation`, `is_active`) VALUES
(1, 2026, 12.00, 1),
(2, 2026, 15.00, 1),
(3, 2026, 18.00, 1),
(4, 2026, 5.00, 1),
(5, 2026, 180.00, 1),
(6, 2026, 15.00, 1)
ON DUPLICATE KEY UPDATE `annual_allocation` = VALUES(`annual_allocation`);

-- 4. Employee-Wise Leave Allocations Table
CREATE TABLE IF NOT EXISTS `employee_leave_allocations` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `employee_code` VARCHAR(45) NOT NULL,
  `leave_type_id` INT(11) NOT NULL,
  `leave_year` INT(4) NOT NULL,
  `allocated_days` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `created_by` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `emp_type_year` (`employee_code`, `leave_type_id`, `leave_year`),
  FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 5. Leave Balance Audit Log Table
CREATE TABLE IF NOT EXISTS `leave_balance_audit` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `action` VARCHAR(50) NOT NULL,
  `created_by` VARCHAR(45) NOT NULL,
  `target_employee` VARCHAR(45) NOT NULL,
  `leave_type_id` INT(11) DEFAULT NULL,
  `previous_value` DECIMAL(5,2) DEFAULT NULL,
  `new_value` DECIMAL(5,2) DEFAULT NULL,
  `details` VARCHAR(255) NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_emp` (`target_employee`),
  KEY `idx_audit_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 6. Add RBAC Permissions for Centralized Leave & Audit
INSERT INTO `permissions` (`permission_id`, `permission_key`, `permission_name`, `permission_group`, `description`) VALUES
(22, 'leave.type.manage', 'Manage Leave Types', 'Leave Management', 'Create, edit, toggle, and configure centralized leave types'),
(23, 'leave.policy.manage', 'Manage Leave Policies', 'Leave Management', 'Configure organization annual leave policies and years'),
(24, 'leave.balance.manage', 'Manage Employee Allocations', 'Leave Management', 'Adjust and view employee leave allocations and balance history'),
(25, 'leave.audit.view', 'View Leave Audit Logs', 'Leave Management', 'Inspect detailed leave allocation and status audit history'),
(26, 'leave.edit', 'Edit Leave Application', 'Leave Management', 'Modify pending leave applications'),
(27, 'leave.reject', 'Reject Leave Application', 'Leave Management', 'Reject leave applications with comments')
ON DUPLICATE KEY UPDATE `permission_name` = VALUES(`permission_name`), `permission_group` = VALUES(`permission_group`), `description` = VALUES(`description`);

-- Assign permissions to SUPER_ADMIN (1)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 22), (1, 23), (1, 24), (1, 25), (1, 26), (1, 27);

-- Assign permissions to ADMIN (2)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(2, 22), (2, 24), (2, 25), (2, 26), (2, 27);

SET FOREIGN_KEY_CHECKS = 1;
