INSERT INTO `leavedetails` (`lId`, `lType`, `lTotalDays`, `lEmployeeCodeNumberWhoAddLeave`) VALUES
(31, 'Atomic Normal Leave', 10, 'SA-TEST-001'),
(32, 'Atomic Repeat Leave', 10, 'SA-TEST-001'),
(33, 'Atomic Same Request Race', 10, 'SA-TEST-001'),
(34, 'Atomic Balance Race', 10, 'SA-TEST-001'),
(35, 'Atomic Approve Cancel', 10, 'SA-TEST-001'),
(36, 'Atomic State Failure', 10, 'SA-TEST-001'),
(37, 'Atomic Ledger Failure', 10, 'SA-TEST-001'),
(38, 'Atomic Balance Failure', 10, 'SA-TEST-001'),
(39, 'Atomic Delivery Failure', 10, 'SA-TEST-001');

INSERT INTO `leave_types`
(`id`, `leave_code`, `leave_name`, `description`, `max_annual_allocation`, `is_paid`, `is_active`, `requires_approval`, `requires_document`, `applicable_all`, `created_by`, `updated_by`) VALUES
(31, 'ATN', 'Atomic Normal Leave', 'Atomic approval normal path fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(32, 'ATR', 'Atomic Repeat Leave', 'Atomic repeat path fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(33, 'ATD', 'Atomic Same Request Race', 'Atomic duplicate concurrency fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(34, 'ATB', 'Atomic Balance Race', 'Atomic shared balance concurrency fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(35, 'ATC', 'Atomic Approval Cancellation Race', 'Atomic approval cancellation fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(36, 'AFS', 'Atomic State Failure', 'Atomic failure after state fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(37, 'AFL', 'Atomic Ledger Failure', 'Atomic failure after ledger fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(38, 'AFB', 'Atomic Balance Failure', 'Atomic failure after balance fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(39, 'ADF', 'Atomic Delivery Failure', 'Post-commit delivery failure fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001');

INSERT INTO `employee_leave_allocations` (`employee_code`, `leave_type_id`, `leave_year`, `allocated_days`, `created_by`) VALUES
('EMP-U-TEST', 31, 2026, 5.00, 'HR-TEST-001'),
('EMP-U-TEST', 32, 2026, 3.00, 'HR-TEST-001'),
('EMP-U-TEST', 33, 2026, 2.00, 'HR-TEST-001'),
('EMP-U-TEST', 34, 2026, 1.00, 'HR-TEST-001'),
('EMP-U-TEST', 35, 2026, 1.00, 'HR-TEST-001'),
('EMP-U-TEST', 36, 2026, 2.00, 'HR-TEST-001'),
('EMP-U-TEST', 37, 2026, 2.00, 'HR-TEST-001'),
('EMP-U-TEST', 38, 2026, 2.00, 'HR-TEST-001'),
('EMP-U-TEST', 39, 2026, 2.00, 'HR-TEST-001');

INSERT INTO `leave_credits` (`employee_code`, `leave_type_id`, `total_credited`, `used_days`, `current_balance`) VALUES
('EMP-U-TEST', 31, 5.00, 1.00, 4.00),
('EMP-U-TEST', 32, 3.00, 0.00, 3.00),
('EMP-U-TEST', 33, 2.00, 0.00, 2.00),
('EMP-U-TEST', 34, 1.00, 0.00, 1.00),
('EMP-U-TEST', 35, 1.00, 0.00, 1.00),
('EMP-U-TEST', 36, 2.00, 0.00, 2.00),
('EMP-U-TEST', 37, 2.00, 0.00, 2.00),
('EMP-U-TEST', 38, 2.00, 0.00, 2.00),
('EMP-U-TEST', 39, 2.00, 0.00, 2.00);

INSERT INTO `employeeleaveapplicationdetails`
(`lId`, `lEmployeeCodeNumberWhoApply`, `lApplyDate`, `lLeaveId`, `lEmployeeImargencyAddress`, `lLeaveFromDate`, `lLeaveToDate`, `lTotalLeaveDays`, `lTotalLeaveDaysRemain`, `lLeaveReason`, `lAlternativeEmployeeCardNumber`, `lIsApproved`, `lIsRecomanded`, `lWhoRecomand`) VALUES
(9001, 'EMP-U-TEST', '2026-10-01', 31, 'Synthetic Atomic Address', '2032-01-05', '2032-01-05', 1.00, 4.00, 'Atomic normal approval', 'EMP-A-TEST', 0, 1, 'SUP-TEST-001'),
(9002, 'EMP-U-TEST', '2026-10-01', 32, 'Synthetic Atomic Address', '2032-02-02', '2032-02-02', 1.00, 2.00, 'Atomic repeat approval', 'EMP-A-TEST', 0, 1, 'SUP-TEST-001'),
(9003, 'EMP-U-TEST', '2026-10-01', 33, 'Synthetic Atomic Address', '2032-03-01', '2032-03-01', 1.00, 1.00, 'Atomic concurrent duplicate approval', 'EMP-A-TEST', 0, 1, 'SUP-TEST-001'),
(9004, 'EMP-U-TEST', '2026-10-01', 34, 'Synthetic Atomic Address', '2032-04-05', '2032-04-05', 1.00, 0.00, 'Atomic balance race A', 'EMP-A-TEST', 0, 1, 'SUP-TEST-001'),
(9005, 'EMP-U-TEST', '2026-10-01', 34, 'Synthetic Atomic Address', '2032-04-06', '2032-04-06', 1.00, 0.00, 'Atomic balance race B', 'EMP-A-TEST', 0, 1, 'SUP-TEST-001'),
(9006, 'EMP-U-TEST', '2026-10-01', 35, 'Synthetic Atomic Address', '2032-05-03', '2032-05-03', 1.00, 0.00, 'Atomic approval cancellation race', 'EMP-A-TEST', 0, 1, 'SUP-TEST-001'),
(9010, 'EMP-U-TEST', '2026-10-01', 36, 'Synthetic Atomic Address', '2032-06-07', '2032-06-07', 1.00, 1.00, 'Atomic failure after state', 'EMP-A-TEST', 0, 1, 'SUP-TEST-001'),
(9011, 'EMP-U-TEST', '2026-10-01', 37, 'Synthetic Atomic Address', '2032-07-05', '2032-07-05', 1.00, 1.00, 'Atomic failure after ledger', 'EMP-A-TEST', 0, 1, 'SUP-TEST-001'),
(9012, 'EMP-U-TEST', '2026-10-01', 38, 'Synthetic Atomic Address', '2032-08-02', '2032-08-02', 1.00, 1.00, 'Atomic failure after balance', 'EMP-A-TEST', 0, 1, 'SUP-TEST-001'),
(9013, 'EMP-U-TEST', '2026-10-01', 39, 'Synthetic Atomic Address', '2032-09-06', '2032-09-06', 1.00, 1.00, 'Atomic post-commit delivery failure', 'EMP-A-TEST', 0, 1, 'SUP-TEST-001');
