-- ==========================================================================
-- Kuberam Infotech Leave Management System - Complete Production SQL Dump
-- Includes all base tables, admin accounts (Vinay Patel & Jay Mehta),
-- leave types, system settings, leave credits, notifications & holidays.
-- Target: Hostinger / Production MySQL
-- ==========================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- 1. Table structure for `employeeblood`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `employeeblood` (
  `bId` INT(11) NOT NULL AUTO_INCREMENT,
  `bName` VARCHAR(15) DEFAULT NULL,
  PRIMARY KEY (`bId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 AUTO_INCREMENT=9;

INSERT IGNORE INTO `employeeblood` (`bId`, `bName`) VALUES
(1, 'AB+'), (2, 'AB-'), (3, 'A+'), (4, 'A-'),
(5, 'B+'), (6, 'B-'), (7, 'O+'), (8, 'O-');

-- --------------------------------------------------------
-- 2. Table structure for `employeedepartment`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `employeedepartment` (
  `dptId` INT(11) NOT NULL AUTO_INCREMENT,
  `dptName` VARCHAR(100) DEFAULT NULL,
  `dptEmployeeCodeNumberWhoAddDept` VARCHAR(45) DEFAULT NULL,
  PRIMARY KEY (`dptId`),
  KEY `employeedepartment_ibfk_1` (`dptEmployeeCodeNumberWhoAddDept`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 AUTO_INCREMENT=5;

INSERT IGNORE INTO `employeedepartment` (`dptId`, `dptName`, `dptEmployeeCodeNumberWhoAddDept`) VALUES
(1, 'Development', 'BOE0001'),
(2, 'Information Technology', 'BOE0001'),
(3, 'Human Resources', 'BOE0001'),
(4, 'Executive Board', 'BOE0001');

-- --------------------------------------------------------
-- 3. Table structure for `employeedesignation`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `employeedesignation` (
  `desiId` INT(11) NOT NULL AUTO_INCREMENT,
  `desiDptId` INT(11) DEFAULT NULL,
  `desiDesignationName` VARCHAR(100) DEFAULT NULL,
  `desiEmployeeCodeNumberWhoAddDesi` VARCHAR(45) DEFAULT NULL,
  PRIMARY KEY (`desiId`),
  KEY `desiDptId` (`desiDptId`),
  KEY `desiDesignationName` (`desiDesignationName`),
  KEY `employeedesignation_ibfk_1` (`desiEmployeeCodeNumberWhoAddDesi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 AUTO_INCREMENT=5;

INSERT IGNORE INTO `employeedesignation` (`desiId`, `desiDptId`, `desiDesignationName`, `desiEmployeeCodeNumberWhoAddDesi`) VALUES
(1, 1, 'Senior Developer', 'BOE0001'),
(2, 1, 'Software Engineer', 'BOE0001'),
(3, 2, 'System Administrator', 'BOE0001'),
(4, 3, 'HR Manager', 'BOE0001');

-- --------------------------------------------------------
-- 4. Table structure for `employeeinfo`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `employeeinfo` (
  `eId` INT(11) NOT NULL AUTO_INCREMENT,
  `eEmployeeCodeNumber` VARCHAR(100) DEFAULT NULL,
  `eFirstName` VARCHAR(45) DEFAULT NULL,
  `eLastName` VARCHAR(45) DEFAULT NULL,
  `eDateOfBirth` DATE DEFAULT NULL,
  `eBloodGroup` INT(11) DEFAULT NULL,
  `eGender` VARCHAR(10) DEFAULT NULL,
  `ePhoneNumberPersonal` VARCHAR(20) DEFAULT NULL,
  `ePhoneNumberOffice` VARCHAR(20) DEFAULT NULL,
  `eParmanentAddress` VARCHAR(255) DEFAULT NULL,
  `ePresentAddress` VARCHAR(255) DEFAULT NULL,
  `eDptId` INT(11) DEFAULT NULL,
  `eDesignationId` INT(11) DEFAULT NULL,
  `eEmailAddress` VARCHAR(100) DEFAULT NULL,
  `ePassword` VARCHAR(255) DEFAULT NULL,
  `eEmployeeCodeNumberWhoAddEmployee` VARCHAR(45) DEFAULT NULL,
  `eEmployeeVerification` INT(11) DEFAULT NULL,
  `eWhoVerifytheEmployee` VARCHAR(45) DEFAULT NULL,
  `eLastLogin` DATETIME DEFAULT NULL,
  `eEmpType` TINYINT(4) DEFAULT NULL,
  PRIMARY KEY (`eId`),
  UNIQUE KEY `eCodeNumber_UNIQUE` (`eEmployeeCodeNumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 AUTO_INCREMENT=3;

INSERT INTO `employeeinfo` (
  `eId`, `eEmployeeCodeNumber`, `eFirstName`, `eLastName`, `eDateOfBirth`, `eBloodGroup`, `eGender`,
  `ePhoneNumberPersonal`, `ePhoneNumberOffice`, `eParmanentAddress`, `ePresentAddress`, `eDptId`,
  `eDesignationId`, `eEmailAddress`, `ePassword`, `eEmployeeCodeNumberWhoAddEmployee`,
  `eEmployeeVerification`, `eWhoVerifytheEmployee`, `eLastLogin`, `eEmpType`
) VALUES 
(1, 'BOE0001', 'Vinay', 'Patel', '1995-01-01', 1, 'Male', '7359414155', '7359414155', 'Kuberam Infotech Headquarters', 'Kuberam Infotech Headquarters', 1, 1, 'vinaypatel.vp4141@gmail.com', '7359414155V&vinay', 'BOE0001', 1, 'BOE0001', NOW(), 1),
(2, 'BOE0002', 'Jay', 'Mehta', '1996-02-02', 1, 'Male', '8155943833', '8155943833', 'Kuberam Infotech Headquarters', 'Kuberam Infotech Headquarters', 1, 1, 'jmehta721@gmail.com', '8155943833J&jay', 'BOE0001', 1, 'BOE0001', NOW(), 1)
ON DUPLICATE KEY UPDATE `eEmailAddress` = VALUES(`eEmailAddress`), `ePassword` = VALUES(`ePassword`);

-- --------------------------------------------------------
-- 5. Table structure for `leavedetails`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `leavedetails` (
  `lId` TINYINT(4) NOT NULL AUTO_INCREMENT,
  `lType` VARCHAR(30) DEFAULT NULL,
  `lTotalDays` INT(11) DEFAULT NULL,
  `lEmployeeCodeNumberWhoAddLeave` VARCHAR(45) DEFAULT NULL,
  PRIMARY KEY (`lId`),
  KEY `lType` (`lType`),
  KEY `employeeleave_ibfk_1` (`lEmployeeCodeNumberWhoAddLeave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 AUTO_INCREMENT=3;

TRUNCATE TABLE `leavedetails`;
INSERT INTO `leavedetails` (`lId`, `lType`, `lTotalDays`, `lEmployeeCodeNumberWhoAddLeave`) VALUES
(1, 'Sick Leave', 12, 'BOE0001'),
(2, 'Annual Leave', 15, 'BOE0001');

-- --------------------------------------------------------
-- 6. Table structure for `employeeleaveapplicationdetails`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `employeeleaveapplicationdetails` (
  `lId` INT(11) NOT NULL AUTO_INCREMENT,
  `lEmployeeCodeNumberWhoApply` VARCHAR(45) DEFAULT NULL,
  `lApplyDate` DATE DEFAULT NULL,
  `lLeaveId` TINYINT(4) DEFAULT NULL,
  `lEmployeeImargencyAddress` VARCHAR(255) DEFAULT NULL,
  `lLeaveFromDate` DATE DEFAULT NULL,
  `lLeaveToDate` DATE DEFAULT NULL,
  `lTotalLeaveDays` INT(11) DEFAULT NULL,
  `lTotalLeaveDaysRemain` INT(11) DEFAULT NULL,
  `lLeaveReason` VARCHAR(255) DEFAULT NULL,
  `lAlternativeEmployeeCardNumber` VARCHAR(45) DEFAULT NULL,
  `lIsApproved` TINYINT(4) DEFAULT NULL,
  `lIsRecomanded` TINYINT(4) DEFAULT NULL,
  `lWhoRecomand` VARCHAR(100) DEFAULT NULL,
  `lWhoApproved` VARCHAR(100) DEFAULT NULL,
  `lWhoEdit` VARCHAR(100) DEFAULT NULL,
  PRIMARY KEY (`lId`),
  KEY `lEmployeeLeaveType_fk_lType` (`lLeaveId`),
  KEY `lEmployeeCodeNumberWhoApply` (`lEmployeeCodeNumberWhoApply`),
  KEY `lWhoRecomand` (`lWhoRecomand`),
  KEY `lWhoApproved` (`lWhoApproved`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 AUTO_INCREMENT=1;

-- --------------------------------------------------------
-- 7. Table structure for `system_settings`
-- --------------------------------------------------------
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
('company_name', 'Kuberam Infotech', 'Company Name for portal branding')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- --------------------------------------------------------
-- 8. Table structure for `leave_credits`
-- --------------------------------------------------------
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

INSERT INTO `leave_credits` (`employee_code`, `leave_type_id`, `total_credited`, `used_days`, `current_balance`) VALUES
('BOE0001', 1, 1.00, 0.00, 1.00),
('BOE0001', 2, 10.00, 0.00, 10.00),
('BOE0002', 1, 1.00, 0.00, 1.00),
('BOE0002', 2, 10.00, 0.00, 10.00)
ON DUPLICATE KEY UPDATE `current_balance` = `total_credited` - `used_days`;

-- --------------------------------------------------------
-- 9. Table structure for `leave_ledger`
-- --------------------------------------------------------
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

-- --------------------------------------------------------
-- 10. Table structure for `sick_leave_allocations`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sick_leave_allocations` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `employee_code` VARCHAR(45) NOT NULL,
  `year_month` VARCHAR(7) NOT NULL,
  `allocated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `emp_month_unique` (`employee_code`, `year_month`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------
-- 11. Table structure for `system_notifications`
-- --------------------------------------------------------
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

-- --------------------------------------------------------
-- 12. Table structure for `company_holidays`
-- --------------------------------------------------------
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

-- Foreign key constraints setup
ALTER TABLE `employeedepartment`
  ADD CONSTRAINT `employeedepartment_ibfk_1` FOREIGN KEY (`dptEmployeeCodeNumberWhoAddDept`) REFERENCES `employeeinfo` (`eEmployeeCodeNumber`) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `employeedesignation`
  ADD CONSTRAINT `desiDeptId_fk_dptId` FOREIGN KEY (`desiDptId`) REFERENCES `employeedepartment` (`dptId`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `employeedesignation_ibfk_1` FOREIGN KEY (`desiEmployeeCodeNumberWhoAddDesi`) REFERENCES `employeeinfo` (`eEmployeeCodeNumber`) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `employeeleaveapplicationdetails`
  ADD CONSTRAINT `employeeleaveapplicationdetails_ibfk_1` FOREIGN KEY (`lEmployeeCodeNumberWhoApply`) REFERENCES `employeeinfo` (`eEmployeeCodeNumber`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `employeeleaveapplicationdetails_ibfk_2` FOREIGN KEY (`lLeaveId`) REFERENCES `leavedetails` (`lId`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `leavedetails`
  ADD CONSTRAINT `leavedetails_ibfk_1` FOREIGN KEY (`lEmployeeCodeNumberWhoAddLeave`) REFERENCES `employeeinfo` (`eEmployeeCodeNumber`) ON DELETE SET NULL ON UPDATE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;
