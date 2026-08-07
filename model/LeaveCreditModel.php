<?php
include_once("DbOperationModel.php");
include_once("SystemSettingModel.php");
include_once("NotificationModel.php");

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
        $objConnection = new Connection();
        $objConnection->dbConnection();
        $con = $objConnection->con;

        $safeEmp = mysqli_real_escape_string($con, $empCode);
        $typeId = intval($leaveTypeId);

        // Fetch or create base credit record
        $sql = "SELECT `total_credited`, `used_days`, `current_balance` FROM `leave_credits` 
                WHERE `employee_code` = '$safeEmp' AND `leave_type_id` = $typeId";
        $res = mysqli_query($con, $sql);

        $totalCredited = ($typeId == 1) ? 1.00 : 10.00;
        $usedDays = 0.00;
        $currentBalance = $totalCredited;

        if ($res && ($row = mysqli_fetch_assoc($res))) {
            $totalCredited = floatval($row['total_credited']);
            $usedDays = floatval($row['used_days']);
            $currentBalance = floatval($row['current_balance']);
        } else {
            // Auto-initialize row
            $initSql = "INSERT IGNORE INTO `leave_credits` (`employee_code`, `leave_type_id`, `total_credited`, `used_days`, `current_balance`) 
                        VALUES ('$safeEmp', $typeId, $totalCredited, 0.00, $totalCredited)";
            mysqli_query($con, $initSql);
        }

        // Calculate Reserved Balance (pending requests awaiting final decision: lIsApproved = 0 or NULL)
        $resSql = "SELECT SUM(`lTotalLeaveDays`) AS `reserved` FROM `employeeleaveapplicationdetails` 
                   WHERE `lEmployeeCodeNumberWhoApply` = '$safeEmp' 
                   AND `lLeaveId` = $typeId 
                   AND (`lIsApproved` = 0 OR `lIsApproved` IS NULL) 
                   AND (`lIsRecomanded` IS NULL OR `lIsRecomanded` != -1)";
        $resQuery = mysqli_query($con, $resSql);
        $reservedBalance = 0.00;
        if ($resQuery && ($rRow = mysqli_fetch_assoc($resQuery))) {
            $reservedBalance = floatval($rRow['reserved'] ?? 0.00);
        }

        $availableBalance = max(0.00, $currentBalance - $reservedBalance);

        $objConnection->dbCloseConnection();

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
        $objConnection = new Connection();
        $objConnection->dbConnection();
        $con = $objConnection->con;

        $safeEmp = mysqli_real_escape_string($con, $empCode);
        $safeFrom = mysqli_real_escape_string($con, $fromDateStr);
        $safeTo = mysqli_real_escape_string($con, $toDateStr);
        $exId = intval($excludeAppId);

        $sql = "SELECT `lId`, `lLeaveFromDate`, `lLeaveToDate`, `lIsApproved` 
                FROM `employeeleaveapplicationdetails` 
                WHERE `lEmployeeCodeNumberWhoApply` = '$safeEmp' 
                AND `lId` != $exId 
                AND (`lIsApproved` = 0 OR `lIsApproved` = 1 OR `lIsApproved` IS NULL) 
                AND (`lIsRecomanded` IS NULL OR `lIsRecomanded` != -1) 
                AND ('$safeFrom' <= `lLeaveToDate` AND '$safeTo' >= `lLeaveFromDate`)";
        
        $res = mysqli_query($con, $sql);
        $conflict = false;
        if ($res && mysqli_num_rows($res) > 0) {
            $conflict = mysqli_fetch_assoc($res);
        }

        $objConnection->dbCloseConnection();
        return $conflict;
    }

    /**
     * Automatically allocate monthly Sick Leave (+1 credit) up to sick_leave_max_balance (default 12)
     */
    public function processMonthlySickLeaveAllocations()
    {
        $objConnection = new Connection();
        $objConnection->dbConnection();
        $con = $objConnection->con;

        $objSetting = new SystemSetting();
        $monthlyCredit = floatval($objSetting->getSetting('sick_leave_monthly_credit', '1.00'));
        $maxCap = floatval($objSetting->getSetting('sick_leave_max_balance', '12.00'));
        $currentMonth = date('Y-m');

        // Get all active employees
        $empSql = "SELECT `eEmployeeCodeNumber` FROM `employeeinfo` WHERE `eEmployeeVerification` = 1";
        $empRes = mysqli_query($con, $empSql);

        if ($empRes) {
            while ($empRow = mysqli_fetch_assoc($empRes)) {
                $empCode = $empRow['eEmployeeCodeNumber'];

                // Check if already allocated for this YYYY-MM
                $chkSql = "SELECT `id` FROM `sick_leave_allocations` WHERE `employee_code` = '$empCode' AND `year_month` = '$currentMonth'";
                $chkRes = mysqli_query($con, $chkSql);

                if ($chkRes && mysqli_num_rows($chkRes) == 0) {
                    // Get current sick leave balance
                    $balSql = "SELECT `total_credited`, `used_days`, `current_balance` FROM `leave_credits` WHERE `employee_code` = '$empCode' AND `leave_type_id` = 1";
                    $balRes = mysqli_query($con, $balSql);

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
                        mysqli_query($con, $upSql);

                        // Log in immutable ledger
                        $ledgerSql = "INSERT INTO `leave_ledger` (`employee_code`, `leave_type_id`, `transaction_type`, `days`, `balance_after`, `reason`, `created_by`, `created_at`) 
                                      VALUES ('$empCode', 1, 'CREDIT', $added, $newCurrent, 'Automatic Monthly Sick Leave Allocation ($currentMonth)', 'SYSTEM', NOW())";
                        mysqli_query($con, $ledgerSql);
                    }

                    // Mark allocation recorded
                    $allocSql = "INSERT IGNORE INTO `sick_leave_allocations` (`employee_code`, `year_month`, `allocated_at`) VALUES ('$empCode', '$currentMonth', NOW())";
                    mysqli_query($con, $allocSql);
                }
            }
        }

        $objConnection->dbCloseConnection();
    }

    /**
     * Add manual credit or adjustment by Admin
     */
    public function addCreditByAdmin($empCode, $leaveTypeId, $days, $reason, $createdBy)
    {
        $objConnection = new Connection();
        $objConnection->dbConnection();
        $con = $objConnection->con;

        $safeEmp = mysqli_real_escape_string($con, $empCode);
        $typeId = intval($leaveTypeId);
        $days = floatval($days);
        $safeReason = mysqli_real_escape_string($con, $reason);
        $safeCreator = mysqli_real_escape_string($con, $createdBy);

        $summary = $this->getBalanceSummary($empCode, $typeId);
        $newTotal = $summary['total_credited'] + $days;
        $newCurrent = $newTotal - $summary['used_days'];

        $upSql = "INSERT INTO `leave_credits` (`employee_code`, `leave_type_id`, `total_credited`, `used_days`, `current_balance`) 
                  VALUES ('$safeEmp', $typeId, $newTotal, {$summary['used_days']}, $newCurrent) 
                  ON DUPLICATE KEY UPDATE `total_credited` = $newTotal, `current_balance` = $newCurrent";
        $res = mysqli_query($con, $upSql);

        if ($res) {
            // Log in immutable ledger
            $txType = ($days >= 0) ? 'CREDIT' : 'DEBIT';
            $absDays = abs($days);
            $ledgerSql = "INSERT INTO `leave_ledger` (`employee_code`, `leave_type_id`, `transaction_type`, `days`, `balance_after`, `reason`, `created_by`, `created_at`) 
                          VALUES ('$safeEmp', $typeId, '$txType', $absDays, $newCurrent, '$safeReason', '$safeCreator', NOW())";
            mysqli_query($con, $ledgerSql);

            // Send notification to employee
            $objNotif = new NotificationModel();
            $leaveName = ($typeId == 1) ? 'Sick Leave' : 'Annual Leave';
            $objNotif->createNotification($safeEmp, 'CREDIT_ADDED', 0, "Leave Credit Adjusted", "Admin added $days days of $leaveName to your account. Reason: $safeReason");
        }

        $objConnection->dbCloseConnection();
        return $res;
    }

    /**
     * Deduct credits strictly upon final Admin Approval of leave application
     */
    public function deductOnApproval($empCode, $leaveTypeId, $days, $applicationId, $approvedBy)
    {
        $objConnection = new Connection();
        $objConnection->dbConnection();
        $con = $objConnection->con;

        $safeEmp = mysqli_real_escape_string($con, $empCode);
        $typeId = intval($leaveTypeId);
        $deductDays = floatval($days);
        $appId = intval($applicationId);
        $safeApprover = mysqli_real_escape_string($con, $approvedBy);

        $summary = $this->getBalanceSummary($empCode, $typeId);
        $newUsed = $summary['used_days'] + $deductDays;
        $newCurrent = max(0.00, $summary['total_credited'] - $newUsed);

        $upSql = "UPDATE `leave_credits` 
                  SET `used_days` = $newUsed, `current_balance` = $newCurrent 
                  WHERE `employee_code` = '$safeEmp' AND `leave_type_id` = $typeId";
        $res = mysqli_query($con, $upSql);

        if ($res) {
            // Log in immutable ledger
            $ledgerSql = "INSERT INTO `leave_ledger` (`employee_code`, `leave_type_id`, `transaction_type`, `days`, `balance_after`, `reason`, `created_by`, `created_at`) 
                          VALUES ('$safeEmp', $typeId, 'DEBIT', $deductDays, $newCurrent, 'Leave Application Approved (Ref #$appId)', '$safeApprover', NOW())";
            mysqli_query($con, $ledgerSql);
        }

        $objConnection->dbCloseConnection();
        return $res;
    }

    /**
     * Query immutable ledger transaction records with filters
     */
    public function getFilteredLedgerReports($empCode = null, $leaveTypeId = null, $fromDate = null, $toDate = null)
    {
        $objDbOperation = new DbOperation();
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
        $columnsName = "l.*, emp.eFirstName, emp.eLastName, t.lType";
        $tablesName = "`leave_ledger` l LEFT JOIN `employeeinfo` emp ON l.employee_code = emp.eEmployeeCodeNumber LEFT JOIN `leavedetails` t ON l.leave_type_id = t.lId";

        return $objDbOperation->dbSelect($columnsName, $tablesName, $conditionStr);
    }
}
?>
