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

        // Determine allocation from explicit employee_leave_allocations table (Default 0.00)
        $defaultAlloc = 0.00;
        $allocCheck = mysqli_query($conn, "SELECT `allocated_days` FROM `employee_leave_allocations` WHERE `employee_code` = '$safeEmp' AND `leave_type_id` = $typeId LIMIT 1");
        if ($allocCheck && ($aRow = mysqli_fetch_assoc($allocCheck))) {
            $defaultAlloc = floatval($aRow['allocated_days']);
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
     * Get all leave balances summary for an employee across active leave types
     */
    public function getAllEmployeeBalances($empCode)
    {
        $conn = $this->getConnection();
        $safeEmp = mysqli_real_escape_string($conn, $empCode);

        // Fetch active leave types
        $ltSql = "SELECT `id`, `leave_name`, `leave_code` FROM `leave_types` WHERE `is_active` = 1 ORDER BY `id` ASC";
        $ltRes = mysqli_query($conn, $ltSql);
        
        $results = [];
        if ($ltRes) {
            while ($lt = mysqli_fetch_assoc($ltRes)) {
                $typeId = intval($lt['id']);
                $summary = $this->getBalanceSummary($empCode, $typeId);
                $results[] = array_merge([
                    'leave_type_id' => $typeId,
                    'leave_name' => $lt['leave_name'],
                    'leave_code' => $lt['leave_code']
                ], $summary);
            }
        }
        return $results;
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
     * Process automated monthly leave accruals (+1 day Sick Leave and +1 day Annual/Earned Leave)
     * Automatically executes for all active verified employees for the current YYYY-MM
     */
    public function processMonthlyLeaveAccruals($targetYearMonth = null)
    {
        $conn = $this->getConnection();
        $currentMonth = $targetYearMonth ? $targetYearMonth : date('Y-m');

        // Fetch Leave Type IDs for Sick Leave (SL) and Annual/Earned Leave (EL/AL)
        $autoLeaveTypes = [];
        $ltSql = "SELECT `id`, `leave_code`, `leave_name`, `max_annual_allocation` FROM `leave_types` WHERE `leave_code` IN ('SL', 'EL', 'AL') AND `is_active` = 1";
        $ltRes = mysqli_query($conn, $ltSql);
        if ($ltRes) {
            while ($row = mysqli_fetch_assoc($ltRes)) {
                $autoLeaveTypes[] = $row;
            }
        }

        if (empty($autoLeaveTypes)) {
            return 0;
        }

        // Ensure tracking table exists
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS `monthly_leave_accruals` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `employee_code` VARCHAR(50) NOT NULL,
            `leave_type_id` INT(11) NOT NULL,
            `year_month` VARCHAR(7) NOT NULL,
            `days_credited` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
            `accrued_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_emp_type_ym` (`employee_code`, `leave_type_id`, `year_month`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8;");

        // Get all verified active employees
        $empSql = "SELECT `eEmployeeCodeNumber` FROM `employeeinfo` WHERE `eEmployeeVerification` = 1";
        $empRes = mysqli_query($conn, $empSql);

        $accruedCount = 0;

        if ($empRes) {
            while ($empRow = mysqli_fetch_assoc($empRes)) {
                $empCode = mysqli_real_escape_string($conn, $empRow['eEmployeeCodeNumber']);

                foreach ($autoLeaveTypes as $lType) {
                    $typeId = intval($lType['id']);
                    $typeName = htmlspecialchars($lType['leave_name']);
                    $maxAnnual = floatval($lType['max_annual_allocation'] > 0 ? $lType['max_annual_allocation'] : 12.00);

                    // Monthly increment rate: 1.0 Day
                    $monthlyRate = 1.00;

                    // Check if already accrued for this employee, leave_type, and year_month
                    $chkSql = "SELECT `id` FROM `monthly_leave_accruals` 
                               WHERE `employee_code` = '$empCode' AND `leave_type_id` = $typeId AND `year_month` = '$currentMonth'";
                    $chkRes = mysqli_query($conn, $chkSql);

                    if ($chkRes && mysqli_num_rows($chkRes) == 0) {
                        // 1. Get current balance summary
                        $summary = $this->getBalanceSummary($empCode, $typeId);
                        $oldCredited = $summary['total_credited'];
                        $usedDays = $summary['used_days'];

                        // Check if capped by max_annual_allocation
                        $newCredited = min($maxAnnual, $oldCredited + $monthlyRate);
                        $actualAdded = $newCredited - $oldCredited;

                        if ($actualAdded > 0) {
                            $newCurrent = max(0.00, $newCredited - $usedDays);

                            // Update employee_leave_allocations
                            $upAllocSql = "INSERT INTO `employee_leave_allocations` (`employee_code`, `leave_type_id`, `allocated_days`) 
                                           VALUES ('$empCode', $typeId, $newCredited) 
                                           ON DUPLICATE KEY UPDATE `allocated_days` = $newCredited";
                            mysqli_query($conn, $upAllocSql);

                            // Update leave_credits
                            $upCredSql = "INSERT INTO `leave_credits` (`employee_code`, `leave_type_id`, `total_credited`, `used_days`, `current_balance`) 
                                          VALUES ('$empCode', $typeId, $newCredited, $usedDays, $newCurrent) 
                                          ON DUPLICATE KEY UPDATE `total_credited` = $newCredited, `current_balance` = $newCurrent";
                            mysqli_query($conn, $upCredSql);

                            // Insert into leave_ledger
                            $reason = "Automated Monthly Accrual - $typeName ($currentMonth)";
                            $ledgerSql = "INSERT INTO `leave_ledger` (`employee_code`, `leave_type_id`, `transaction_type`, `days`, `balance_after`, `reason`, `created_by`, `created_at`) 
                                          VALUES ('$empCode', $typeId, 'CREDIT', $actualAdded, $newCurrent, '$reason', 'SYSTEM', NOW())";
                            mysqli_query($conn, $ledgerSql);

                            // Structured audit log
                            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
                            $auditSql = "INSERT INTO `leave_balance_audit` (`action`, `created_by`, `target_employee`, `leave_type_id`, `previous_value`, `new_value`, `details`, `ip_address`)
                                         VALUES ('AUTOMATIC_MONTHLY_ACCRUAL', 'SYSTEM', '$empCode', $typeId, $oldCredited, $newCredited, '$reason', '$ip')";
                            mysqli_query($conn, $auditSql);

                            $accruedCount++;
                        }

                        // Record in monthly_leave_accruals to prevent duplicate monthly credit
                        $recSql = "INSERT IGNORE INTO `monthly_leave_accruals` (`employee_code`, `leave_type_id`, `year_month`, `days_credited`, `accrued_at`) 
                                   VALUES ('$empCode', $typeId, '$currentMonth', $monthlyRate, NOW())";
                        mysqli_query($conn, $recSql);
                    }
                }
            }
        }

        return $accruedCount;
    }

    public function processMonthlySickLeaveAllocations()
    {
        return $this->processMonthlyLeaveAccruals();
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
