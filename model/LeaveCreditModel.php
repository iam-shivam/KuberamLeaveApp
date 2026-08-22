<?php
/**
 * Kuberam Infotech - Centralized Leave Credit & Balance Ledger Model
 */

include_once("DbOperationModel.php");
include_once("SystemSettingModel.php");
include_once("NotificationModel.php");
include_once("LeaveTypeModel.php");
include_once("LeavePolicyModel.php");

class LeaveCreditModel extends DbOperation
{
    /**
     * Get complete 4-metric balance summary for an employee and leave type:
     * - total_credited
     * - used_days
     * - current_balance = total_credited - used_days
     * - reserved_balance = sum of pending/recommended application days
     * - available_balance = current_balance - reserved_balance
     */
    public function getBalanceSummary($empCode, $leaveTypeId)
    {
        $conn = $this->getConnection();

        $safeEmp = mysqli_real_escape_string($conn, $empCode);
        $typeId = intval($leaveTypeId);

        // Determine default annual allocation from LeaveType or Policy
        $defaultAlloc = 0.00;
        $objPolicy = new LeavePolicyModel();
        $policy = $objPolicy->getPolicyForLeaveType($typeId);
        if ($policy && isset($policy['annual_allocation'])) {
            $defaultAlloc = floatval($policy['annual_allocation']);
        } else {
            $objType = new LeaveTypeModel();
            $lt = $objType->getLeaveTypeById($typeId);
            if ($lt) {
                $defaultAlloc = floatval($lt['max_annual_allocation']);
            } else {
                $defaultAlloc = ($typeId == 1) ? 12.00 : (($typeId == 2) ? 15.00 : (($typeId == 3) ? 18.00 : 5.00));
            }
        }

        // Fetch or create base credit record
        $sql = "SELECT `total_credited`, `used_days`, `current_balance` FROM `leave_credits` 
                WHERE `employee_code` = '$safeEmp' AND `leave_type_id` = $typeId";
        $res = mysqli_query($conn, $sql);

        $totalCredited = $defaultAlloc;
        $usedDays = 0.00;
        $currentBalance = $totalCredited;

        if ($res && ($row = mysqli_fetch_assoc($res))) {
            $totalCredited = floatval($row['total_credited']);
            $usedDays = floatval($row['used_days']);
            $currentBalance = floatval($row['current_balance']);
        } else {
            // Auto-initialize row safely
            $initSql = "INSERT IGNORE INTO `leave_credits` (`employee_code`, `leave_type_id`, `total_credited`, `used_days`, `current_balance`) 
                        VALUES ('$safeEmp', $typeId, $totalCredited, 0.00, $totalCredited)";
            mysqli_query($conn, $initSql);
        }

        // Calculate Reserved Balance (pending requests awaiting final decision: lIsApproved = 0 or NULL)
        $resSql = "SELECT SUM(`lTotalLeaveDays`) AS `reserved` FROM `employeeleaveapplicationdetails` 
                   WHERE `lEmployeeCodeNumberWhoApply` = '$safeEmp' 
                   AND `lLeaveId` = $typeId 
                   AND (`lIsApproved` = 0 OR `lIsApproved` IS NULL) 
                   AND (`lIsRecomanded` IS NULL OR `lIsRecomanded` != -1)";
        $resQuery = mysqli_query($conn, $resSql);
        $reservedBalance = 0.00;
        if ($resQuery && ($rRow = mysqli_fetch_assoc($resQuery))) {
            $reservedBalance = floatval($rRow['reserved'] ?? 0.00);
        }

        $availableBalance = max(0.00, $currentBalance - $reservedBalance);

        return [
            'total_credited' => $totalCredited,
            'used_days' => $usedDays,
            'current_balance' => $currentBalance,
            'reserved_balance' => $reservedBalance,
            'available_balance' => $availableBalance
        ];
    }

    /**
     * Check if an employee has an existing overlapping leave request
     */
    public function checkOverlappingLeave($empCode, $fromDateStr, $toDateStr, $excludeAppId = 0)
    {
        $conn = $this->getConnection();

        $safeEmp = mysqli_real_escape_string($conn, $empCode);
        $safeFrom = mysqli_real_escape_string($conn, $fromDateStr);
        $safeTo = mysqli_real_escape_string($conn, $toDateStr);
        $exId = intval($excludeAppId);

        $sql = "SELECT `lId`, `lLeaveFromDate`, `lLeaveToDate`, `lIsApproved` 
                FROM `employeeleaveapplicationdetails` 
                WHERE `lEmployeeCodeNumberWhoApply` = '$safeEmp' 
                AND `lId` != $exId 
                AND (`lIsApproved` = 0 OR `lIsApproved` = 1 OR `lIsApproved` IS NULL) 
                AND (`lIsRecomanded` IS NULL OR `lIsRecomanded` != -1) 
                AND ('$safeFrom' <= `lLeaveToDate` AND '$safeTo' >= `lLeaveFromDate`)";
        
        $res = mysqli_query($conn, $sql);
        $conflict = false;
        if ($res && mysqli_num_rows($res) > 0) {
            $conflict = mysqli_fetch_assoc($res);
        }

        return $conflict;
    }

    /**
     * Automatically allocate monthly Sick Leave (+1 credit) up to sick_leave_max_balance (default 12)
     */
    public function processMonthlySickLeaveAllocations()
    {
        $conn = $this->getConnection();

        $objSetting = new SystemSetting();
        $monthlyCredit = floatval($objSetting->getSetting('sick_leave_monthly_credit', '1.00'));
        $maxCap = floatval($objSetting->getSetting('sick_leave_max_balance', '12.00'));
        $currentMonth = date('Y-m');

        // Get all active employees
        $empSql = "SELECT `eEmployeeCodeNumber` FROM `employeeinfo` WHERE `eEmployeeVerification` = 1";
        $empRes = mysqli_query($conn, $empSql);

        if ($empRes) {
            while ($empRow = mysqli_fetch_assoc($empRes)) {
                $empCode = $empRow['eEmployeeCodeNumber'];

                // Check if already allocated for this YYYY-MM
                $chkSql = "SELECT `id` FROM `sick_leave_allocations` WHERE `employee_code` = '$empCode' AND `year_month` = '$currentMonth'";
                $chkRes = mysqli_query($conn, $chkSql);

                if ($chkRes && mysqli_num_rows($chkRes) == 0) {
                    // Get current sick leave balance
                    $balSql = "SELECT `total_credited`, `used_days`, `current_balance` FROM `leave_credits` WHERE `employee_code` = '$empCode' AND `leave_type_id` = 1";
                    $balRes = mysqli_query($conn, $balSql);

                    $currentTotal = 0.00;
                    $usedDays = 0.00;
                    if ($balRes && ($bRow = mysqli_fetch_assoc($balRes))) {
                        $currentTotal = floatval($bRow['total_credited']);
                        $usedDays = floatval($bRow['used_days']);
                    }

                    // Cap total credit at maxCap
                    $newTotal = min($maxCap, $currentTotal + $monthlyCredit);
                    $added = $newTotal - $currentTotal;

                    if ($added > 0) {
                        $newCurrent = $newTotal - $usedDays;
                        // Update credits
                        $upSql = "INSERT INTO `leave_credits` (`employee_code`, `leave_type_id`, `total_credited`, `used_days`, `current_balance`) 
                                  VALUES ('$empCode', 1, $newTotal, $usedDays, $newCurrent) 
                                  ON DUPLICATE KEY UPDATE `total_credited` = $newTotal, `current_balance` = $newCurrent";
                        mysqli_query($conn, $upSql);

                        // Log in immutable ledger
                        $ledgerSql = "INSERT INTO `leave_ledger` (`employee_code`, `leave_type_id`, `transaction_type`, `days`, `balance_after`, `reason`, `created_by`, `created_at`) 
                                      VALUES ('$empCode', 1, 'CREDIT', $added, $newCurrent, 'Automatic Monthly Sick Leave Allocation ($currentMonth)', 'SYSTEM', NOW())";
                        mysqli_query($conn, $ledgerSql);

                        // Structured audit log
                        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
                        $auditSql = "INSERT INTO `leave_balance_audit` (`action`, `created_by`, `target_employee`, `leave_type_id`, `previous_value`, `new_value`, `details`, `ip_address`)
                                     VALUES ('AUTOMATIC_SICK_ALLOCATION', 'SYSTEM', '$empCode', 1, $currentTotal, $newTotal, 'Automatic Monthly Sick Leave ($currentMonth)', '$ip')";
                        mysqli_query($conn, $auditSql);
                    }

                    // Mark allocation recorded
                    $allocSql = "INSERT IGNORE INTO `sick_leave_allocations` (`employee_code`, `year_month`, `allocated_at`) VALUES ('$empCode', '$currentMonth', NOW())";
                    mysqli_query($conn, $allocSql);
                }
            }
        }
    }

    /**
     * Add manual credit or adjustment by Admin
     */
    public function addCreditByAdmin($empCode, $leaveTypeId, $days, $reason, $createdBy)
    {
        $conn = $this->getConnection();

        $safeEmp = mysqli_real_escape_string($conn, $empCode);
        $typeId = intval($leaveTypeId);
        $days = floatval($days);
        $safeReason = mysqli_real_escape_string($conn, $reason);
        $safeCreator = mysqli_real_escape_string($conn, $createdBy);

        $summary = $this->getBalanceSummary($empCode, $typeId);
        $oldTotal = $summary['total_credited'];
        $newTotal = max(0.00, $oldTotal + $days);
        $newCurrent = max(0.00, $newTotal - $summary['used_days']);

        $upSql = "INSERT INTO `leave_credits` (`employee_code`, `leave_type_id`, `total_credited`, `used_days`, `current_balance`) 
                  VALUES ('$safeEmp', $typeId, $newTotal, {$summary['used_days']}, $newCurrent) 
                  ON DUPLICATE KEY UPDATE `total_credited` = $newTotal, `current_balance` = $newCurrent";
        $res = mysqli_query($conn, $upSql);

        if ($res) {
            // Log in immutable ledger
            $txType = ($days >= 0) ? 'CREDIT' : 'DEBIT';
            $absDays = abs($days);
            $ledgerSql = "INSERT INTO `leave_ledger` (`employee_code`, `leave_type_id`, `transaction_type`, `days`, `balance_after`, `reason`, `created_by`, `created_at`) 
                          VALUES ('$safeEmp', $typeId, '$txType', $absDays, $newCurrent, '$safeReason', '$safeCreator', NOW())";
            mysqli_query($conn, $ledgerSql);

            // Log in audit log
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $auditSql = "INSERT INTO `leave_balance_audit` (`action`, `created_by`, `target_employee`, `leave_type_id`, `previous_value`, `new_value`, `details`, `ip_address`)
                         VALUES ('MANUAL_BALANCE_ADJUSTMENT', '$safeCreator', '$safeEmp', $typeId, $oldTotal, $newTotal, '$safeReason', '$ip')";
            mysqli_query($conn, $auditSql);

            // Send notification to employee
            $objNotif = new NotificationModel();
            $objType = new LeaveTypeModel();
            $lt = $objType->getLeaveTypeById($typeId);
            $leaveName = $lt ? $lt['leave_name'] : (($typeId == 1) ? 'Sick Leave' : 'Leave');
            $objNotif->createNotification($safeEmp, 'CREDIT_ADDED', 0, "Leave Credit Adjusted", "Admin adjusted $leaveName balance by $days days. Reason: $safeReason");
        }

        return $res;
    }

    /**
     * Deduct credits strictly upon final Admin Approval of leave application using TRANSACTION SAFETY (Rule #36)
     */
    public function deductOnApproval($empCode, $leaveTypeId, $days, $applicationId, $approvedBy)
    {
        $conn = $this->getConnection();

        $safeEmp = mysqli_real_escape_string($conn, $empCode);
        $typeId = intval($leaveTypeId);
        $deductDays = floatval($days);
        $appId = intval($applicationId);
        $safeApprover = mysqli_real_escape_string($conn, $approvedBy);

        // Transaction safety
        mysqli_begin_transaction($conn);

        try {
            $summary = $this->getBalanceSummary($empCode, $typeId);
            $oldUsed = $summary['used_days'];
            $newUsed = $oldUsed + $deductDays;
            $newCurrent = max(0.00, $summary['total_credited'] - $newUsed);

            $upSql = "UPDATE `leave_credits` 
                      SET `used_days` = $newUsed, `current_balance` = $newCurrent 
                      WHERE `employee_code` = '$safeEmp' AND `leave_type_id` = $typeId";
            $res = mysqli_query($conn, $upSql);

            if (!$res) {
                throw new Exception("Failed to update leave_credits");
            }

            // Log in immutable ledger
            $ledgerSql = "INSERT INTO `leave_ledger` (`employee_code`, `leave_type_id`, `transaction_type`, `days`, `balance_after`, `reason`, `created_by`, `created_at`) 
                          VALUES ('$safeEmp', $typeId, 'DEBIT', $deductDays, $newCurrent, 'Leave Application Approved (Ref #$appId)', '$safeApprover', NOW())";
            if (!mysqli_query($conn, $ledgerSql)) {
                throw new Exception("Failed to insert into leave_ledger");
            }

            // Log in audit log
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $auditSql = "INSERT INTO `leave_balance_audit` (`action`, `created_by`, `target_employee`, `leave_type_id`, `previous_value`, `new_value`, `details`, `ip_address`)
                         VALUES ('LEAVE_APPROVED_DEDUCTION', '$safeApprover', '$safeEmp', $typeId, {$summary['current_balance']}, $newCurrent, 'Application Ref #$appId approved & $deductDays days deducted', '$ip')";
            if (!mysqli_query($conn, $auditSql)) {
                throw new Exception("Failed to insert into leave_balance_audit");
            }

            mysqli_commit($conn);
            return true;
        } catch (Exception $e) {
            mysqli_rollback($conn);
            return false;
        }
    }

    /**
     * Restore credits strictly upon cancellation of an APPROVED leave application
     */
    public function restoreOnCancellation($empCode, $leaveTypeId, $days, $applicationId, $cancelledBy)
    {
        $conn = $this->getConnection();

        $safeEmp = mysqli_real_escape_string($conn, $empCode);
        $typeId = intval($leaveTypeId);
        $restoreDays = floatval($days);
        $appId = intval($applicationId);
        $safeCanceller = mysqli_real_escape_string($conn, $cancelledBy);

        $summary = $this->getBalanceSummary($empCode, $typeId);
        $oldUsed = $summary['used_days'];
        $newUsed = max(0.00, $oldUsed - $restoreDays);
        $newCurrent = $summary['total_credited'] - $newUsed;

        $upSql = "UPDATE `leave_credits` 
                  SET `used_days` = $newUsed, `current_balance` = $newCurrent 
                  WHERE `employee_code` = '$safeEmp' AND `leave_type_id` = $typeId";
        $res = mysqli_query($conn, $upSql);

        if ($res) {
            // Log in immutable ledger
            $ledgerSql = "INSERT INTO `leave_ledger` (`employee_code`, `leave_type_id`, `transaction_type`, `days`, `balance_after`, `reason`, `created_by`, `created_at`) 
                          VALUES ('$safeEmp', $typeId, 'CREDIT', $restoreDays, $newCurrent, 'Approved Application Ref #$appId Cancelled & Balance Restored', '$safeCanceller', NOW())";
            mysqli_query($conn, $ledgerSql);

            // Log in audit log
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $auditSql = "INSERT INTO `leave_balance_audit` (`action`, `created_by`, `target_employee`, `leave_type_id`, `previous_value`, `new_value`, `details`, `ip_address`)
                         VALUES ('LEAVE_CANCELLED_RESTORE', '$safeCanceller', '$safeEmp', $typeId, {$summary['current_balance']}, $newCurrent, 'Approved Application Ref #$appId cancelled & $restoreDays days restored', '$ip')";
            mysqli_query($conn, $auditSql);
        }

        return $res;
    }

    /**
     * Query immutable ledger transaction records with filters
     */
    public function getFilteredLedgerReports($empCode = null, $leaveTypeId = null, $fromDate = null, $toDate = null)
    {
        $conds = ["1"];

        if (!empty($empCode)) {
            $conds[] = "l.employee_code = '" . addslashes($empCode) . "'";
        }
        if (!empty($leaveTypeId)) {
            $conds[] = "l.leave_type_id = " . intval($leaveTypeId);
        }
        if (!empty($fromDate)) {
            $conds[] = "DATE(l.created_at) >= '" . addslashes($fromDate) . "'";
        }
        if (!empty($toDate)) {
            $conds[] = "DATE(l.created_at) <= '" . addslashes($toDate) . "'";
        }

        $conditionStr = implode(" AND ", $conds) . " ORDER BY l.id DESC";
        $columnsName = "l.*, emp.eFirstName, emp.eLastName, COALESCE(lt.leave_name, t.lType) as `leave_name`, COALESCE(lt.leave_code, 'LV') as `leave_code`";
        $tablesName = "`leave_ledger` l 
                     LEFT JOIN `employeeinfo` emp ON l.employee_code = emp.eEmployeeCodeNumber 
                     LEFT JOIN `leave_types` lt ON l.leave_type_id = lt.id
                     LEFT JOIN `leavedetails` t ON l.leave_type_id = t.lId";

        return $this->dbSelect($columnsName, $tablesName, $conditionStr);
    }

    /**
     * Query detailed audit log entries
     */
    public function getAuditLogs($empCode = null, $action = null, $limit = 100)
    {
        $conds = ["1"];
        if (!empty($empCode)) {
            $conds[] = "(a.target_employee = '" . addslashes($empCode) . "' OR a.created_by = '" . addslashes($empCode) . "')";
        }
        if (!empty($action)) {
            $conds[] = "a.action = '" . addslashes($action) . "'";
        }
        $limitVal = intval($limit);
        $sql = "SELECT a.*, emp.eFirstName, emp.eLastName, lt.leave_name 
                FROM `leave_balance_audit` a 
                LEFT JOIN `employeeinfo` emp ON a.target_employee = emp.eEmployeeCodeNumber 
                LEFT JOIN `leave_types` lt ON a.leave_type_id = lt.id 
                WHERE " . implode(" AND ", $conds) . " 
                ORDER BY a.id DESC LIMIT $limitVal";
        return $this->executePrepared($sql);
    }
}
