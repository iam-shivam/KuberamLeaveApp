UPDATE `employeeinfo` target
JOIN `employeeinfo` manager ON manager.`eEmployeeCodeNumber` = 'SUP-TEST-001'
SET target.`reporting_manager_employee_code` = manager.`eEmployeeCodeNumber`
WHERE target.`eEmployeeCodeNumber` IN ('EMP-A-TEST', 'EMP-A2-TEST');

UPDATE `employeeinfo` target
JOIN `employeeinfo` manager ON manager.`eEmployeeCodeNumber` = 'SUP-B-TEST'
SET target.`reporting_manager_employee_code` = manager.`eEmployeeCodeNumber`
WHERE target.`eEmployeeCodeNumber` = 'EMP-B-TEST';

UPDATE `employeeinfo`
SET `reporting_manager_employee_code` = NULL
WHERE `eEmployeeCodeNumber` IN ('SA-TEST-001', 'HR-TEST-001', 'SUP-TEST-001', 'SUP-B-TEST', 'EMP-U-TEST');
