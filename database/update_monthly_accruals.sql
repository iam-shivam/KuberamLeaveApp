-- Kuberam Infotech - Monthly Leave Accrual Engine Schema Update

UPDATE `leave_types` 
SET `max_annual_allocation` = 12.00 
WHERE `leave_code` IN ('EL', 'AL', 'SL');

CREATE TABLE IF NOT EXISTS `monthly_leave_accruals` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `employee_code` VARCHAR(50) NOT NULL,
  `leave_type_id` INT(11) NOT NULL,
  `year_month` VARCHAR(7) NOT NULL,
  `days_credited` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
  `accrued_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_emp_type_ym` (`employee_code`, `leave_type_id`, `year_month`),
  KEY `idx_emp_code` (`employee_code`),
  KEY `idx_year_month` (`year_month`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
