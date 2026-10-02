INSERT INTO `roles` (`role_id`, `role_name`, `role_key`, `description`) VALUES
(1, 'Synthetic Super Administrator', 'SUPER_ADMIN', 'Integration-test super administrator'),
(2, 'Synthetic HR Administrator', 'ADMIN', 'Integration-test HR administrator'),
(3, 'Synthetic Employee', 'EMPLOYEE', 'Integration-test employee'),
(4, 'Synthetic Recommending Officer', 'SUPERVISOR', 'Direct-report leave recommendation scope');

INSERT INTO `permissions` (`permission_id`, `permission_key`, `permission_name`, `permission_group`) VALUES
(1, 'dashboard.view', 'View Dashboard', 'Dashboard'),
(2, 'employee.view', 'View Employees', 'Employees'),
(4, 'employee.edit', 'Edit Employees', 'Employees'),
(6, 'leave.view', 'View Leave Applications', 'Leave Management'),
(7, 'leave.create', 'Create Leave Applications', 'Leave Management'),
(8, 'leave.approve', 'Approve Leave Applications', 'Leave Management'),
(12, 'document.view', 'View Employee Documents', 'Documents'),
(15, 'document.download', 'Download Employee Documents', 'Documents'),
(27, 'leave.reject', 'Reject Leave Applications', 'Leave Management');

INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 1), (1, 2), (1, 4), (1, 6), (1, 7), (1, 8), (1, 12), (1, 15), (1, 27),
(2, 1), (2, 2), (2, 4), (2, 6), (2, 7), (2, 8), (2, 12), (2, 15), (2, 27),
(3, 1), (3, 6), (3, 7),
(4, 1), (4, 6);

INSERT INTO `employeeblood` (`bId`, `bName`) VALUES (1, 'O+');

INSERT INTO `employeedepartment` (`dptId`, `dptName`, `dptEmployeeCodeNumberWhoAddDept`) VALUES
(1, 'Synthetic Team Alpha', 'SA-TEST-001'),
(2, 'Synthetic Team Beta', 'SA-TEST-001'),
(3, 'Synthetic People Operations', 'SA-TEST-001');

INSERT INTO `employeedesignation` (`desiId`, `desiDptId`, `desiDesignationName`, `desiEmployeeCodeNumberWhoAddDesi`) VALUES
(1, 3, 'Synthetic System Administrator', 'SA-TEST-001'),
(2, 3, 'Synthetic HR Administrator', 'SA-TEST-001'),
(3, 1, 'Synthetic Supervisor', 'SA-TEST-001'),
(4, 1, 'Synthetic Engineer A', 'SA-TEST-001'),
(5, 1, 'Synthetic Engineer B', 'SA-TEST-001'),
(6, 2, 'Synthetic Supervisor B', 'SA-TEST-001'),
(7, 1, 'Synthetic Engineer A2', 'SA-TEST-001'),
(8, 2, 'Synthetic Unassigned Employee', 'SA-TEST-001');

INSERT INTO `employeeinfo` (
  `eId`, `eEmployeeCodeNumber`, `eFirstName`, `eLastName`, `eDateOfBirth`, `eBloodGroup`, `eGender`,
  `ePhoneNumberPersonal`, `ePhoneNumberOffice`, `eParmanentAddress`, `ePresentAddress`, `eDptId`,
  `eDesignationId`, `eEmailAddress`, `ePassword`, `eEmployeeCodeNumberWhoAddEmployee`,
  `eEmployeeVerification`, `eWhoVerifytheEmployee`, `eLastLogin`, `eEmpType`, `onboarding_status`, `role_id`
) VALUES
(1, 'SA-TEST-001', 'Synthetic', 'SuperAdmin', '1990-01-01', 1, 'Test', '9000000001', '9100000001', 'Synthetic Address SA', 'Synthetic Address SA', 3, 1, 'superadmin@example.invalid', 'synthetic-disabled', 'SA-TEST-001', 1, 'SA-TEST-001', NOW(), 1, 'COMPLETED', 1),
(2, 'HR-TEST-001', 'Synthetic', 'HumanResources', '1991-01-01', 1, 'Test', '9000000002', '9100000002', 'Synthetic Address HR', 'Synthetic Address HR', 3, 2, 'hr@example.invalid', 'synthetic-disabled', 'SA-TEST-001', 1, 'SA-TEST-001', NOW(), 2, 'COMPLETED', 2),
(3, 'SUP-TEST-001', 'Synthetic', 'SupervisorA', '1992-01-01', 1, 'Test', '9000000003', '9100000003', 'Synthetic Address Supervisor A', 'Synthetic Address Supervisor A', 1, 3, 'supervisor-a@example.invalid', 'synthetic-disabled', 'SA-TEST-001', 1, 'SA-TEST-001', NOW(), 4, 'COMPLETED', 4),
(4, 'SUP-B-TEST', 'Synthetic', 'SupervisorB', '1992-02-01', 1, 'Test', '9000000004', '9100000004', 'Synthetic Address Supervisor B', 'Synthetic Address Supervisor B', 2, 6, 'supervisor-b@example.invalid', 'synthetic-disabled', 'SA-TEST-001', 1, 'SA-TEST-001', NOW(), 4, 'COMPLETED', 4),
(5, 'EMP-A-TEST', 'Synthetic', 'EmployeeA1', '1993-01-01', 1, 'Test', '9000000005', '9100000005', 'Synthetic Address Employee A1', 'Synthetic Address Employee A1', 1, 4, 'employee-a1@example.invalid', 'synthetic-disabled', 'SA-TEST-001', 1, 'SA-TEST-001', NOW(), 3, 'COMPLETED', 3),
(6, 'EMP-A2-TEST', 'Synthetic', 'EmployeeA2', '1993-02-01', 1, 'Test', '9000000006', '9100000006', 'Synthetic Address Employee A2', 'Synthetic Address Employee A2', 1, 7, 'employee-a2@example.invalid', 'synthetic-disabled', 'SA-TEST-001', 1, 'SA-TEST-001', NOW(), 3, 'COMPLETED', 3),
(7, 'EMP-B-TEST', 'Synthetic', 'EmployeeB1', '1994-01-01', 1, 'Test', '9000000007', '9100000007', 'Synthetic Address Employee B1', 'Synthetic Address Employee B1', 1, 5, 'employee-b1@example.invalid', 'synthetic-disabled', 'SA-TEST-001', 1, 'SA-TEST-001', NOW(), 3, 'COMPLETED', 3),
(8, 'EMP-U-TEST', 'Synthetic', 'EmployeeUnassigned', '1995-01-01', 1, 'Test', '9000000008', '9100000008', 'Synthetic Address Unassigned', 'Synthetic Address Unassigned', 2, 8, 'employee-unassigned@example.invalid', 'synthetic-disabled', 'SA-TEST-001', 1, 'SA-TEST-001', NOW(), 3, 'COMPLETED', 3);

INSERT INTO `leavedetails` (`lId`, `lType`, `lTotalDays`, `lEmployeeCodeNumberWhoAddLeave`) VALUES
(1, 'Synthetic General Leave', 100, 'SA-TEST-001'),
(2, 'Synthetic Document Leave', 100, 'SA-TEST-001');

INSERT INTO `leave_types` (
  `id`, `leave_code`, `leave_name`, `description`, `max_annual_allocation`, `is_paid`, `is_active`,
  `requires_approval`, `requires_document`, `applicable_all`, `created_by`, `updated_by`
) VALUES
(1, 'TST', 'Synthetic General Leave', 'Synthetic integration-test leave type', 100.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(2, 'DOC', 'Synthetic Document Leave', 'Synthetic leave type requiring evidence', 100.00, 1, 1, 1, 1, 1, 'SA-TEST-001', 'SA-TEST-001');

INSERT INTO `employee_leave_allocations` (`employee_code`, `leave_type_id`, `leave_year`, `allocated_days`, `created_by`) VALUES
('EMP-A-TEST', 1, 2026, 100.00, 'HR-TEST-001'),
('EMP-A-TEST', 2, 2026, 100.00, 'HR-TEST-001'),
('EMP-B-TEST', 1, 2026, 100.00, 'HR-TEST-001'),
('EMP-B-TEST', 2, 2026, 100.00, 'HR-TEST-001'),
('EMP-A2-TEST', 1, 2026, 100.00, 'HR-TEST-001'),
('EMP-U-TEST', 1, 2026, 100.00, 'HR-TEST-001'),
('SUP-TEST-001', 1, 2026, 100.00, 'HR-TEST-001'),
('SUP-B-TEST', 1, 2026, 100.00, 'HR-TEST-001');

INSERT INTO `leave_credits` (`employee_code`, `leave_type_id`, `total_credited`, `used_days`, `current_balance`) VALUES
('EMP-A-TEST', 1, 100.00, 1.00, 99.00),
('EMP-A-TEST', 2, 100.00, 0.00, 100.00),
('EMP-B-TEST', 1, 100.00, 1.00, 99.00),
('EMP-B-TEST', 2, 100.00, 0.00, 100.00),
('EMP-A2-TEST', 1, 100.00, 0.00, 100.00),
('EMP-U-TEST', 1, 100.00, 0.00, 100.00),
('SUP-TEST-001', 1, 100.00, 0.00, 100.00),
('SUP-B-TEST', 1, 100.00, 0.00, 100.00),
('HR-TEST-001', 1, 100.00, 0.00, 100.00);

INSERT INTO `employeeleaveapplicationdetails` (
  `lId`, `lEmployeeCodeNumberWhoApply`, `lApplyDate`, `lLeaveId`, `lEmployeeImargencyAddress`,
  `lLeaveFromDate`, `lLeaveToDate`, `lTotalLeaveDays`, `lTotalLeaveDaysRemain`, `lLeaveReason`,
  `lAlternativeEmployeeCardNumber`, `lIsApproved`, `lIsRecomanded`, `lWhoRecomand`, `lWhoApproved`,
  `lDocumentPath`, `lCancelledBy`, `lCancelDate`, `lCancelReason`
) VALUES
(1001, 'EMP-A-TEST', '2026-09-01', 1, 'Synthetic Address A', '2030-01-07', '2030-01-07', 1.00, 99.00, 'Synthetic A pending cancellation request', 'EMP-B-TEST', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL),
(1002, 'EMP-A-TEST', '2026-09-02', 1, 'Synthetic Address A', '2030-02-04', '2030-02-04', 1.00, 99.00, 'Synthetic A recommended request', 'EMP-B-TEST', 0, 1, 'HR-TEST-001', NULL, NULL, NULL, NULL, NULL),
(1003, 'EMP-A-TEST', '2026-09-03', 1, 'Synthetic Address A', '2030-03-04', '2030-03-04', 1.00, 98.00, 'Synthetic A approved request', 'EMP-B-TEST', 1, 1, 'HR-TEST-001', 'SA-TEST-001', NULL, NULL, NULL, NULL),
(1004, 'EMP-A-TEST', '2026-09-04', 1, 'Synthetic Address A', '2030-04-01', '2030-04-01', 1.00, 99.00, 'Synthetic A rejected request', 'EMP-B-TEST', -1, -1, 'HR-TEST-001', 'HR-TEST-001', NULL, NULL, NULL, NULL),
(1005, 'EMP-A-TEST', '2026-09-05', 2, 'Synthetic Address A', '2030-05-06', '2030-05-06', 1.00, 99.00, 'Synthetic A attachment request', 'EMP-B-TEST', 0, 0, NULL, NULL, 'uploads/leave_documents/authz-employee-a.txt', NULL, NULL, NULL),
(2001, 'EMP-B-TEST', '2026-09-11', 1, 'Synthetic Address B', '2030-06-03', '2030-06-03', 1.00, 99.00, 'Synthetic B pending request', 'EMP-A-TEST', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL),
(2002, 'EMP-B-TEST', '2026-09-12', 1, 'Synthetic Address B', '2030-07-01', '2030-07-01', 1.00, 99.00, 'Synthetic B recommended approval request', 'EMP-A-TEST', 0, 1, 'SA-TEST-001', NULL, NULL, NULL, NULL, NULL),
(2003, 'EMP-B-TEST', '2026-09-13', 1, 'Synthetic Address B', '2030-08-05', '2030-08-05', 1.00, 99.00, 'Synthetic B rejected request', 'EMP-A-TEST', -1, -1, 'HR-TEST-001', 'HR-TEST-001', NULL, NULL, NULL, NULL),
(2004, 'EMP-B-TEST', '2026-09-14', 1, 'Synthetic Address B', '2030-09-02', '2030-09-02', 1.00, 98.00, 'Synthetic B approved request', 'EMP-A-TEST', 1, 1, 'HR-TEST-001', 'SA-TEST-001', NULL, NULL, NULL, NULL),
(2005, 'EMP-B-TEST', '2026-09-15', 2, 'Synthetic Address B', '2030-10-07', '2030-10-07', 1.00, 99.00, 'Synthetic B attachment request', 'EMP-A-TEST', 0, 0, NULL, NULL, 'uploads/leave_documents/authz-employee-b.txt', NULL, NULL, NULL),
(2006, 'EMP-B-TEST', '2026-09-16', 1, 'Synthetic Address B', '2030-11-04', '2030-11-04', 1.00, 99.00, 'Synthetic B recommendation target', 'EMP-A-TEST', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL),
(2007, 'EMP-B-TEST', '2026-09-17', 1, 'Synthetic Address B', '2030-12-02', '2030-12-02', 1.00, 99.00, 'Synthetic B rejection target', 'EMP-A-TEST', 0, 1, 'SA-TEST-001', NULL, NULL, NULL, NULL, NULL),
(2008, 'EMP-B-TEST', '2026-09-18', 1, 'Synthetic Address B', '2031-01-06', '2031-01-06', 1.00, 99.00, 'Synthetic B cancelled request', 'EMP-A-TEST', -2, -2, NULL, NULL, NULL, 'EMP-B-TEST', '2026-09-19 10:00:00', 'Synthetic cancellation'),
(2009, 'EMP-B-TEST', '2026-09-19', 1, 'Synthetic Address B', '2031-02-03', '2031-02-03', 1.00, 99.00, 'Synthetic B own cancellation target', 'EMP-A-TEST', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL),
(2010, 'EMP-B-TEST', '2026-09-20', 1, 'Synthetic Address B', '2031-03-03', '2031-03-03', 1.00, 99.00, 'Synthetic B super-admin recommendation target', 'EMP-A-TEST', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL),
(4001, 'HR-TEST-001', '2026-09-21', 1, 'Synthetic Address HR', '2031-04-07', '2031-04-07', 1.00, 99.00, 'Synthetic HR self recommendation target', 'EMP-A-TEST', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL),
(4002, 'HR-TEST-001', '2026-09-22', 1, 'Synthetic Address HR', '2031-05-05', '2031-05-05', 1.00, 99.00, 'Synthetic HR self approval target', 'EMP-A-TEST', 0, 1, 'SA-TEST-001', NULL, NULL, NULL, NULL, NULL),
(1011, 'EMP-A-TEST', '2026-09-23', 1, 'Synthetic Address A1', '2031-06-02', '2031-06-02', 1.00, 99.00, 'Synthetic A1 supervisor recommendation target', 'EMP-A2-TEST', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL),
(1201, 'EMP-A2-TEST', '2026-09-24', 1, 'Synthetic Address A2', '2031-07-07', '2031-07-07', 1.00, 99.00, 'Synthetic A2 manager change target', 'EMP-A-TEST', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL),
(1202, 'EMP-A2-TEST', '2026-09-25', 1, 'Synthetic Address A2', '2031-08-04', '2031-08-04', 1.00, 99.00, 'Synthetic A2 historical recommendation', 'EMP-A-TEST', 0, 1, 'SUP-TEST-001', NULL, NULL, NULL, NULL, NULL),
(2011, 'EMP-B-TEST', '2026-09-26', 1, 'Synthetic Address B1', '2031-09-01', '2031-09-01', 1.00, 99.00, 'Synthetic B1 supervisor recommendation target', 'EMP-A-TEST', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL),
(3001, 'EMP-U-TEST', '2026-09-27', 1, 'Synthetic Address Unassigned', '2031-10-06', '2031-10-06', 1.00, 99.00, 'Synthetic unassigned supervisor target', 'EMP-A-TEST', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL),
(5001, 'SUP-TEST-001', '2026-09-28', 1, 'Synthetic Address Supervisor A', '2031-11-03', '2031-11-03', 1.00, 99.00, 'Synthetic supervisor self recommendation target', 'EMP-A-TEST', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL);

INSERT INTO `employee_documents` (`id`, `employee_code`, `document_type`, `file_path`, `file_name`, `file_size`, `mime_type`, `status`) VALUES
(501, 'EMP-A-TEST', 'AADHAAR', 'uploads/aadhaar/authz-employee-a.txt', 'authz-employee-a.txt', 29, 'text/plain', 'VERIFIED'),
(502, 'EMP-B-TEST', 'AADHAAR', 'uploads/aadhaar/authz-employee-b.txt', 'authz-employee-b.txt', 29, 'text/plain', 'VERIFIED');

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_description`) VALUES
('current_leave_year', '2026', 'Synthetic integration-test leave year');

INSERT INTO `leave_policies` (`leave_type_id`, `leave_year`, `annual_allocation`, `is_active`, `created_by`) VALUES
(1, 2026, 100.00, 1, 'SA-TEST-001'),
(2, 2026, 100.00, 1, 'SA-TEST-001');
