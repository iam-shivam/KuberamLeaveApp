SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `monthly_leave_accruals`;
DROP TABLE IF EXISTS `leave_policies`;
DROP TABLE IF EXISTS `system_settings`;
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `employee_documents`;
DROP TABLE IF EXISTS `employee_bank_details`;
DROP TABLE IF EXISTS `company_holidays`;
DROP TABLE IF EXISTS `system_notifications`;
DROP TABLE IF EXISTS `leave_balance_audit`;
DROP TABLE IF EXISTS `leave_ledger`;
DROP TABLE IF EXISTS `employeeleaveapplicationdetails`;
DROP TABLE IF EXISTS `leave_credits`;
DROP TABLE IF EXISTS `employee_leave_allocations`;
DROP TABLE IF EXISTS `leave_type_employees`;
DROP TABLE IF EXISTS `leave_type_designations`;
DROP TABLE IF EXISTS `leave_type_departments`;
DROP TABLE IF EXISTS `leave_types`;
DROP TABLE IF EXISTS `leavedetails`;
DROP TABLE IF EXISTS `user_permissions`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `permissions`;
DROP TABLE IF EXISTS `roles`;
DROP TABLE IF EXISTS `employeedesignation`;
DROP TABLE IF EXISTS `employeedepartment`;
DROP TABLE IF EXISTS `employeeblood`;
DROP TABLE IF EXISTS `employeeinfo`;

CREATE TABLE `roles` (
  `role_id` INT NOT NULL AUTO_INCREMENT,
  `role_name` VARCHAR(50) NOT NULL,
  `role_key` VARCHAR(50) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `uq_role_key` (`role_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `permissions` (
  `permission_id` INT NOT NULL AUTO_INCREMENT,
  `permission_key` VARCHAR(100) NOT NULL,
  `permission_name` VARCHAR(100) NOT NULL,
  `permission_group` VARCHAR(50) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`permission_id`),
  UNIQUE KEY `uq_permission_key` (`permission_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `role_permissions` (
  `role_id` INT NOT NULL,
  `permission_id` INT NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `user_permissions` (
  `employee_code` VARCHAR(45) NOT NULL,
  `permission_id` INT NOT NULL,
  `is_granted` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`employee_code`, `permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `employeeinfo` (
  `eId` INT NOT NULL AUTO_INCREMENT,
  `eEmployeeCodeNumber` VARCHAR(100) NOT NULL,
  `eFirstName` VARCHAR(45) NOT NULL,
  `eLastName` VARCHAR(45) DEFAULT NULL,
  `eDateOfBirth` DATE DEFAULT NULL,
  `eBloodGroup` INT DEFAULT NULL,
  `eGender` VARCHAR(20) DEFAULT NULL,
  `ePhoneNumberPersonal` VARCHAR(20) DEFAULT NULL,
  `ePhoneNumberOffice` VARCHAR(20) DEFAULT NULL,
  `eParmanentAddress` VARCHAR(255) DEFAULT NULL,
  `ePresentAddress` VARCHAR(255) DEFAULT NULL,
  `eDptId` INT DEFAULT NULL,
  `eDesignationId` INT DEFAULT NULL,
  `eEmailAddress` VARCHAR(100) DEFAULT NULL,
  `ePassword` VARCHAR(255) DEFAULT NULL,
  `eEmployeeCodeNumberWhoAddEmployee` VARCHAR(45) DEFAULT NULL,
  `eEmployeeVerification` INT DEFAULT 1,
  `eWhoVerifytheEmployee` VARCHAR(45) DEFAULT NULL,
  `eLastLogin` DATETIME DEFAULT NULL,
  `eEmpType` TINYINT DEFAULT 3,
  `onboarding_status` VARCHAR(32) NOT NULL DEFAULT 'COMPLETED',
  `role_id` INT NOT NULL DEFAULT 3,
  PRIMARY KEY (`eId`),
  UNIQUE KEY `uq_employee_code` (`eEmployeeCodeNumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `employeeblood` (
  `bId` INT NOT NULL AUTO_INCREMENT,
  `bName` VARCHAR(15) DEFAULT NULL,
  PRIMARY KEY (`bId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `employeedepartment` (
  `dptId` INT NOT NULL AUTO_INCREMENT,
  `dptName` VARCHAR(100) DEFAULT NULL,
  `dptEmployeeCodeNumberWhoAddDept` VARCHAR(45) DEFAULT NULL,
  PRIMARY KEY (`dptId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `employeedesignation` (
  `desiId` INT NOT NULL AUTO_INCREMENT,
  `desiDptId` INT DEFAULT NULL,
  `desiDesignationName` VARCHAR(100) DEFAULT NULL,
  `desiEmployeeCodeNumberWhoAddDesi` VARCHAR(45) DEFAULT NULL,
  PRIMARY KEY (`desiId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `leavedetails` (
  `lId` TINYINT NOT NULL AUTO_INCREMENT,
  `lType` VARCHAR(30) DEFAULT NULL,
  `lTotalDays` INT DEFAULT NULL,
  `lEmployeeCodeNumberWhoAddLeave` VARCHAR(45) DEFAULT NULL,
  PRIMARY KEY (`lId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `leave_types` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `leave_code` VARCHAR(20) NOT NULL,
  `leave_name` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `max_annual_allocation` DECIMAL(7,2) NOT NULL DEFAULT 0.00,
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
  UNIQUE KEY `uq_leave_code` (`leave_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `leave_type_departments` (
  `leave_type_id` INT NOT NULL,
  `department_id` INT NOT NULL,
  PRIMARY KEY (`leave_type_id`, `department_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `leave_type_designations` (
  `leave_type_id` INT NOT NULL,
  `designation_id` INT NOT NULL,
  PRIMARY KEY (`leave_type_id`, `designation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `leave_type_employees` (
  `leave_type_id` INT NOT NULL,
  `employee_code` VARCHAR(45) NOT NULL,
  PRIMARY KEY (`leave_type_id`, `employee_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `employee_leave_allocations` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `employee_code` VARCHAR(45) NOT NULL,
  `leave_type_id` INT NOT NULL,
  `leave_year` INT NOT NULL,
  `allocated_days` DECIMAL(7,2) NOT NULL DEFAULT 0.00,
  `created_by` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_employee_type_year` (`employee_code`, `leave_type_id`, `leave_year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `leave_credits` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `employee_code` VARCHAR(45) NOT NULL,
  `leave_type_id` INT NOT NULL,
  `total_credited` DECIMAL(7,2) NOT NULL DEFAULT 0.00,
  `used_days` DECIMAL(7,2) NOT NULL DEFAULT 0.00,
  `current_balance` DECIMAL(7,2) NOT NULL DEFAULT 0.00,
  `last_updated` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_employee_credit_type` (`employee_code`, `leave_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `employeeleaveapplicationdetails` (
  `lId` INT NOT NULL AUTO_INCREMENT,
  `lEmployeeCodeNumberWhoApply` VARCHAR(45) DEFAULT NULL,
  `lApplyDate` DATE DEFAULT NULL,
  `lLeaveId` INT DEFAULT NULL,
  `lEmployeeImargencyAddress` VARCHAR(255) DEFAULT NULL,
  `lLeaveFromDate` DATE DEFAULT NULL,
  `lLeaveToDate` DATE DEFAULT NULL,
  `lTotalLeaveDays` DECIMAL(7,2) DEFAULT NULL,
  `lTotalLeaveDaysRemain` DECIMAL(7,2) DEFAULT NULL,
  `lLeaveReason` VARCHAR(1000) DEFAULT NULL,
  `lAlternativeEmployeeCardNumber` VARCHAR(45) DEFAULT NULL,
  `lIsApproved` TINYINT DEFAULT 0,
  `lIsRecomanded` TINYINT DEFAULT 0,
  `lWhoRecomand` VARCHAR(100) DEFAULT NULL,
  `lWhoApproved` VARCHAR(100) DEFAULT NULL,
  `lWhoEdit` VARCHAR(100) DEFAULT NULL,
  `lDocumentPath` VARCHAR(255) DEFAULT NULL,
  `lSubmissionKey` CHAR(64) DEFAULT NULL,
  `lCancelledBy` VARCHAR(45) DEFAULT NULL,
  `lCancelDate` DATETIME DEFAULT NULL,
  `lCancelReason` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`lId`),
  UNIQUE KEY `uq_leave_submission_key` (`lEmployeeCodeNumberWhoApply`, `lSubmissionKey`),
  KEY `idx_application_employee` (`lEmployeeCodeNumberWhoApply`),
  KEY `idx_application_status` (`lIsApproved`, `lIsRecomanded`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `leave_ledger` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `employee_code` VARCHAR(45) NOT NULL,
  `leave_type_id` INT NOT NULL,
  `transaction_type` VARCHAR(30) NOT NULL,
  `days` DECIMAL(7,2) NOT NULL,
  `balance_after` DECIMAL(7,2) NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `created_by` VARCHAR(45) NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `leave_balance_audit` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `action` VARCHAR(50) NOT NULL,
  `created_by` VARCHAR(45) NOT NULL,
  `target_employee` VARCHAR(45) NOT NULL,
  `leave_type_id` INT DEFAULT NULL,
  `previous_value` DECIMAL(7,2) DEFAULT NULL,
  `new_value` DECIMAL(7,2) DEFAULT NULL,
  `details` VARCHAR(255) NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `system_notifications` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `recipient_code` VARCHAR(45) NOT NULL,
  `event_type` VARCHAR(50) NOT NULL,
  `leave_application_id` INT DEFAULT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `company_holidays` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `holiday_name` VARCHAR(150) NOT NULL,
  `holiday_date` DATE NOT NULL,
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_by` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_holiday_date` (`holiday_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `employee_documents` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `employee_code` VARCHAR(45) NOT NULL,
  `document_type` VARCHAR(30) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `file_size` INT NOT NULL DEFAULT 0,
  `mime_type` VARCHAR(50) NOT NULL,
  `status` VARCHAR(30) NOT NULL DEFAULT 'PENDING',
  `rejection_reason` VARCHAR(255) DEFAULT NULL,
  `verified_by` VARCHAR(45) DEFAULT NULL,
  `verified_at` DATETIME DEFAULT NULL,
  `uploaded_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `employee_bank_details` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `employee_code` VARCHAR(45) NOT NULL,
  `account_holder_name` VARCHAR(100) NOT NULL,
  `bank_name` VARCHAR(100) NOT NULL,
  `account_number` VARCHAR(50) NOT NULL,
  `ifsc_code` VARCHAR(20) NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bank_employee` (`employee_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `audit_logs` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_code` VARCHAR(45) DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `system_settings` (
  `setting_id` INT NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` VARCHAR(255) NOT NULL,
  `setting_description` VARCHAR(255) DEFAULT NULL,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_id`),
  UNIQUE KEY `uq_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `leave_policies` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `leave_type_id` INT NOT NULL,
  `leave_year` INT NOT NULL,
  `annual_allocation` DECIMAL(7,2) NOT NULL DEFAULT 0.00,
  `effective_date` DATE DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` VARCHAR(45) DEFAULT NULL,
  `updated_by` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_policy_type_year` (`leave_type_id`, `leave_year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `monthly_leave_accruals` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `employee_code` VARCHAR(45) NOT NULL,
  `leave_type_id` INT NOT NULL,
  `year_month` VARCHAR(7) NOT NULL,
  `days_credited` DECIMAL(7,2) NOT NULL DEFAULT 1.00,
  `accrued_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_monthly_accrual` (`employee_code`, `leave_type_id`, `year_month`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
