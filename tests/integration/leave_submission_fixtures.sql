INSERT INTO `leavedetails` (`lId`, `lType`, `lTotalDays`, `lEmployeeCodeNumberWhoAddLeave`) VALUES
(40, 'Submission Normal', 10, 'SA-TEST-001'),
(41, 'Submission Last Balance', 10, 'SA-TEST-001'),
(42, 'Submission Duplicate', 10, 'SA-TEST-001'),
(43, 'Submission Exact Overlap', 10, 'SA-TEST-001'),
(44, 'Submission Partial Overlap', 10, 'SA-TEST-001'),
(45, 'Submission Containment', 10, 'SA-TEST-001'),
(46, 'Submission Cross Type A', 10, 'SA-TEST-001'),
(47, 'Submission Cross Type B', 10, 'SA-TEST-001'),
(48, 'Submission Non Overlap', 10, 'SA-TEST-001'),
(49, 'Submission Insert Failure', 10, 'SA-TEST-001'),
(50, 'Submission Attachment Fail', 10, 'SA-TEST-001'),
(51, 'Submission History Fail', 10, 'SA-TEST-001'),
(52, 'Submission Notify Fail', 10, 'SA-TEST-001'),
(53, 'Submission Approval Race', 10, 'SA-TEST-001'),
(54, 'Submission Cancel Race', 10, 'SA-TEST-001'),
(55, 'Submission Inactive Type', 10, 'SA-TEST-001'),
(56, 'Submission Delivery Failure', 10, 'SA-TEST-001');

INSERT INTO `leave_types`
(`id`, `leave_code`, `leave_name`, `description`, `max_annual_allocation`, `is_paid`, `is_active`, `requires_approval`, `requires_document`, `applicable_all`, `created_by`, `updated_by`) VALUES
(40, 'SNM', 'Submission Normal', 'Atomic submission normal fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(41, 'SLB', 'Submission Last Balance', 'Atomic submission final-unit fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(42, 'SDU', 'Submission Duplicate', 'Atomic submission idempotency fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(43, 'SEO', 'Submission Exact Overlap', 'Atomic submission exact-overlap fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(44, 'SPO', 'Submission Partial Overlap', 'Atomic submission partial-overlap fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(45, 'SCO', 'Submission Containment', 'Atomic submission containment fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(46, 'SXA', 'Submission Cross Type A', 'Atomic submission cross-type fixture A', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(47, 'SXB', 'Submission Cross Type B', 'Atomic submission cross-type fixture B', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(48, 'SNO', 'Submission Non Overlap', 'Atomic submission adjacent fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(49, 'SFI', 'Submission Insert Failure', 'Atomic submission insert rollback fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(50, 'SFA', 'Submission Attachment Failure', 'Atomic submission attachment rollback fixture', 10.00, 1, 1, 1, 1, 1, 'SA-TEST-001', 'SA-TEST-001'),
(51, 'SFH', 'Submission History Failure', 'Atomic submission history rollback fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(52, 'SFN', 'Submission Notification Failure', 'Atomic submission notification rollback fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(53, 'SAI', 'Submission Approval Interaction', 'Submission versus approval fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(54, 'SCI', 'Submission Cancellation Interaction', 'Submission versus cancellation fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(55, 'SIN', 'Submission Inactive Type', 'Inactive submission fixture', 10.00, 1, 0, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001'),
(56, 'SDF', 'Submission Delivery Failure', 'Submission post-commit delivery fixture', 10.00, 1, 1, 1, 0, 1, 'SA-TEST-001', 'SA-TEST-001');

INSERT INTO `employee_leave_allocations` (`employee_code`, `leave_type_id`, `leave_year`, `allocated_days`, `created_by`) VALUES
('EMP-U-TEST', 40, 2033, 5.00, 'HR-TEST-001'),
('EMP-U-TEST', 41, 2033, 1.00, 'HR-TEST-001'),
('EMP-U-TEST', 42, 2033, 2.00, 'HR-TEST-001'),
('EMP-U-TEST', 43, 2033, 5.00, 'HR-TEST-001'),
('EMP-U-TEST', 44, 2033, 5.00, 'HR-TEST-001'),
('EMP-U-TEST', 45, 2033, 5.00, 'HR-TEST-001'),
('EMP-U-TEST', 46, 2033, 5.00, 'HR-TEST-001'),
('EMP-U-TEST', 47, 2033, 5.00, 'HR-TEST-001'),
('EMP-U-TEST', 48, 2033, 2.00, 'HR-TEST-001'),
('EMP-U-TEST', 49, 2033, 2.00, 'HR-TEST-001'),
('EMP-U-TEST', 50, 2033, 2.00, 'HR-TEST-001'),
('EMP-U-TEST', 51, 2033, 2.00, 'HR-TEST-001'),
('EMP-U-TEST', 52, 2033, 2.00, 'HR-TEST-001'),
('EMP-U-TEST', 53, 2033, 2.00, 'HR-TEST-001'),
('EMP-U-TEST', 54, 2033, 1.00, 'HR-TEST-001'),
('EMP-U-TEST', 55, 2033, 2.00, 'HR-TEST-001'),
('EMP-U-TEST', 56, 2033, 2.00, 'HR-TEST-001');

INSERT INTO `leave_credits` (`employee_code`, `leave_type_id`, `total_credited`, `used_days`, `current_balance`) VALUES
('EMP-U-TEST', 40, 5.00, 0.00, 5.00),
('EMP-U-TEST', 41, 1.00, 0.00, 1.00),
('EMP-U-TEST', 42, 2.00, 0.00, 2.00),
('EMP-U-TEST', 43, 5.00, 0.00, 5.00),
('EMP-U-TEST', 44, 5.00, 0.00, 5.00),
('EMP-U-TEST', 45, 5.00, 0.00, 5.00),
('EMP-U-TEST', 46, 5.00, 0.00, 5.00),
('EMP-U-TEST', 47, 5.00, 0.00, 5.00),
('EMP-U-TEST', 48, 2.00, 0.00, 2.00),
('EMP-U-TEST', 49, 2.00, 0.00, 2.00),
('EMP-U-TEST', 50, 2.00, 0.00, 2.00),
('EMP-U-TEST', 51, 2.00, 0.00, 2.00),
('EMP-U-TEST', 52, 2.00, 0.00, 2.00),
('EMP-U-TEST', 53, 2.00, 0.00, 2.00),
('EMP-U-TEST', 54, 1.00, 1.00, 0.00),
('EMP-U-TEST', 55, 2.00, 0.00, 2.00),
('EMP-U-TEST', 56, 2.00, 0.00, 2.00);

INSERT INTO `employeeleaveapplicationdetails`
(`lId`, `lEmployeeCodeNumberWhoApply`, `lApplyDate`, `lLeaveId`, `lEmployeeImargencyAddress`, `lLeaveFromDate`, `lLeaveToDate`, `lTotalLeaveDays`, `lTotalLeaveDaysRemain`, `lLeaveReason`, `lAlternativeEmployeeCardNumber`, `lIsApproved`, `lIsRecomanded`, `lWhoRecomand`, `lWhoApproved`) VALUES
(9100, 'EMP-U-TEST', '2026-10-02', 53, 'Synthetic Submission Address', '2033-10-03', '2033-10-03', 1.00, 1.00, 'Submission approval interaction', 'EMP-A-TEST', 0, 1, 'SUP-TEST-001', NULL),
(9101, 'EMP-U-TEST', '2026-10-02', 54, 'Synthetic Submission Address', '2033-11-07', '2033-11-07', 1.00, 0.00, 'Submission cancellation interaction', 'EMP-A-TEST', 1, 1, 'SUP-TEST-001', 'HR-TEST-001');
