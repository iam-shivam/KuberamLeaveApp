-- ==========================================================================
-- Kuberam Infotech Leave Management System - Database Migration
-- Configures Sick & Annual Leave, Leave Credits, Ledger, Notifications,
-- System Settings, and Company Holidays
-- ==========================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. System Settings Table
CREATE TABLE IF NOT EXISTS `system_settings` (
  `setting_id` INT(11) NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` VARCHAR(255) NOT NULL,
  `setting_description` VARCHAR(255) DEFAULT NULL,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_description`) VALUES
('sick_leave_monthly_credit', '1.00', 'Automatic monthly Sick Leave credit per employee'),
('sick_leave_max_balance', '12.00', 'Maximum balance cap for Sick Leave accumulation'),
('annual_leave_carry_forward_type', 'LIMITED', 'Carry forward policy: LIMITED, UNLIMITED, or EXPIRE'),
('annual_leave_carry_forward_max', '10.00', 'Maximum Annual Leave carry forward days per year'),
('exclude_holidays_from_leave_days', '1', 'Exclude company holidays from chargeable leave days (1=Yes, 0=No)'),
('email_notifications_enabled', '1', 'Enable email notifications for leave events (1=Yes, 0=No)'),
('company_name', 'Kuberam Infotech', 'Company Name for portal branding'),
('smtp_host', 'smtp.gmail.com', 'SMTP Host Name'),
('smtp_port', '465', 'SMTP Port Number'),
('smtp_encryption', 'ssl', 'SMTP Encryption type (ssl, tls, or none)'),
('smtp_username', 'kuberaminfotech@gmail.com', 'SMTP Username/Email'),
('smtp_password', 'njgy uxtd cmpe okxk', 'SMTP Password / App Password'),
('from_email', 'kuberaminfotech@gmail.com', 'Sender Email Address'),
('from_name', 'Kuberam Infotech HR Portal', 'Sender Display Name')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- 2. Update Leave Details Table (Only Sick Leave = 1 & Annual Leave = 2)
DELETE FROM `leavedetails`;
INSERT INTO `leavedetails` (`lId`, `lType`, `lTotalDays`, `lEmployeeCodeNumberWhoAddLeave`) VALUES
(1, 'Sick Leave', 12, 'BOE0001'),
(2, 'Annual Leave', 15, 'BOE0001');

-- 3. Leave Credits Balance Table
CREATE TABLE IF NOT EXISTS `leave_credits` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `employee_code` VARCHAR(45) NOT NULL,
  `leave_type_id` TINYINT(4) NOT NULL,
  `total_credited` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `used_days` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `current_balance` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `last_updated` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `emp_type_unique` (`employee_code`, `leave_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 4. Immutable Leave Balance Ledger
CREATE TABLE IF NOT EXISTS `leave_ledger` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `employee_code` VARCHAR(45) NOT NULL,
  `leave_type_id` TINYINT(4) NOT NULL,
  `transaction_type` ENUM('CREDIT', 'DEBIT', 'RESERVE', 'UNRESERVE', 'CARRY_FORWARD', 'EXPIRE') NOT NULL,
  `days` DECIMAL(5,2) NOT NULL,
  `balance_after` DECIMAL(5,2) NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `created_by` VARCHAR(45) NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_emp_ledger` (`employee_code`),
  KEY `idx_type_ledger` (`leave_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 5. Monthly Sick Leave Allocations Log (Prevents duplicate monthly credits)
CREATE TABLE IF NOT EXISTS `sick_leave_allocations` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `employee_code` VARCHAR(45) NOT NULL,
  `year_month` VARCHAR(7) NOT NULL,
  `allocated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `emp_month_unique` (`employee_code`, `year_month`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 6. System Notifications Table
CREATE TABLE IF NOT EXISTS `system_notifications` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `recipient_code` VARCHAR(45) NOT NULL,
  `event_type` ENUM('LEAVE_SUBMITTED', 'LEAVE_APPROVED', 'LEAVE_REJECTED', 'CREDIT_ADDED') NOT NULL,
  `leave_application_id` INT(11) DEFAULT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_recipient` (`recipient_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 7. Company Holidays Table
CREATE TABLE IF NOT EXISTS `company_holidays` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `holiday_name` VARCHAR(150) NOT NULL,
  `holiday_date` DATE NOT NULL UNIQUE,
  `description` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

INSERT INTO `company_holidays` (`holiday_name`, `holiday_date`, `description`) VALUES
('New Year\'s Day', '2026-01-01', 'Official Company Holiday'),
('Republic Day', '2026-01-26', 'National Holiday'),
('Labor Day', '2026-05-01', 'Official Holiday'),
('Independence Day', '2026-08-15', 'National Holiday'),
('Gandhi Jayanti', '2026-10-02', 'National Holiday'),
('Diwali / Festival of Lights', '2026-11-08', 'Official Company Holiday'),
('Christmas Day', '2026-12-25', 'Official Company Holiday')
ON DUPLICATE KEY UPDATE `holiday_name` = VALUES(`holiday_name`);

-- Initialize leave_credits for all active employees if missing
INSERT INTO `leave_credits` (`employee_code`, `leave_type_id`, `total_credited`, `used_days`, `current_balance`)
SELECT `eEmployeeCodeNumber`, 1, 1.00, 0.00, 1.00 FROM `employeeinfo`
ON DUPLICATE KEY UPDATE `current_balance` = `total_credited` - `used_days`;

INSERT INTO `leave_credits` (`employee_code`, `leave_type_id`, `total_credited`, `used_days`, `current_balance`)
SELECT `eEmployeeCodeNumber`, 2, 10.00, 0.00, 10.00 FROM `employeeinfo`
ON DUPLICATE KEY UPDATE `current_balance` = `total_credited` - `used_days`;

SET FOREIGN_KEY_CHECKS = 1;
