<?php
/**
 * Kuberam Infotech - Employee Leave Allocation & Balance Controller
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . "/../view/includes/security.php");
require_once(__DIR__ . "/../model/LeaveAllocationModel.php");
require_once(__DIR__ . "/../model/LeaveCreditModel.php");

// Authorization guard
if (!hasPermission('leave.allocate') && !hasPermission('leave.balance.manage')) {
    http_response_code(403);
    die("Access Denied: You do not have permission to manage leave allocations.");
}

$action = $_REQUEST['action'] ?? '';
$userCode = $_SESSION['officeUserCode'] ?? 'SYSTEM';
$objAlloc = new LeaveAllocationModel();
$objCredit = new LeaveCreditModel();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    if ($action === 'set_allocation') {
        $target = trim($_POST['target_type'] ?? 'specific_employee');
        $empCode = trim($_POST['employee_code'] ?? '');
        $typeId = intval($_POST['leave_type_id'] ?? 0);
        $days = floatval($_POST['allocated_days'] ?? 0);
        $year = intval($_POST['leave_year'] ?? date('Y'));

        if ($typeId <= 0 || $days < 0) {
            $_SESSION['appError'] = "Invalid leave type or allocation days.";
            header("Location: ../view/ManageCredits.php");
            exit();
        }

        $objType = new LeaveTypeModel();
        $ltInfo = $objType->getLeaveTypeById($typeId);
        $leaveName = $ltInfo ? $ltInfo['leave_name'] : 'Leave';
        $fmtDays = function_exists('formatLeaveDays') ? formatLeaveDays($days) : (string)$days;

        if ($target === 'all_employees') {
            $conn = $objAlloc->getConnection();
            $res = mysqli_query($conn, "SELECT `eEmployeeCodeNumber` FROM `employeeinfo` WHERE `eEmployeeVerification` = 1");
            $count = 0;
            if ($res) {
                while ($r = mysqli_fetch_assoc($res)) {
                    $cCode = $r['eEmployeeCodeNumber'];
                    $objAlloc->setAllocation($cCode, $typeId, $days, $year, $userCode);
                    $count++;
                }
            }
            $_SESSION['appSuccess'] = "Successfully allocated $fmtDays Days of $leaveName to all $count active employees.";
            header("Location: ../view/ManageCredits.php");
            exit();
        } else {
            if (empty($empCode)) {
                $_SESSION['appError'] = "Please select an employee for specific allocation.";
                header("Location: ../view/ManageCredits.php");
                exit();
            }
            $objAlloc->setAllocation($empCode, $typeId, $days, $year, $userCode);
            $_SESSION['appSuccess'] = "Successfully allocated $fmtDays Days of $leaveName to employee $empCode.";
            header("Location: ../view/ManageCredits.php?emp=" . urlencode($empCode));
            exit();
        }
    }

    if ($action === 'adjust_balance') {
        $empCode = trim($_POST['employee_code'] ?? '');
        $typeId = intval($_POST['leave_type_id'] ?? 0);
        $days = floatval($_POST['adjustment_days'] ?? 0);
        $reason = trim($_POST['reason'] ?? 'Manual Administrative Adjustment');

        if (empty($empCode) || $typeId <= 0 || $days == 0) {
            $_SESSION['appError'] = "Please specify a valid non-zero adjustment value.";
            header("Location: ../view/ManageCredits.php?emp=" . urlencode($empCode));
            exit();
        }

        $res = $objCredit->addCreditByAdmin($empCode, $typeId, $days, $reason, $userCode);
        if ($res) {
            $_SESSION['appSuccess'] = "Leave balance adjusted by $days days.";
        } else {
            $_SESSION['appError'] = "Failed to adjust leave balance.";
        }
        header("Location: ../view/ManageCredits.php?emp=" . urlencode($empCode));
        exit();
    }

    if ($action === 'run_monthly_accruals') {
        $count = $objCredit->processMonthlyLeaveAccruals();
        if ($count > 0) {
            $_SESSION['appSuccess'] = "Monthly Accrual Sweep Completed: Successfully credited $count automated monthly leave records (1.0 Day Sick Leave & 1.0 Day Annual Leave).";
        } else {
            $_SESSION['appSuccess'] = "Monthly Accrual Sweep Completed: All active employees have already received their automated monthly leave credits for " . date('F Y') . ".";
        }
        header("Location: ../view/ManageCredits.php");
        exit();
    }
}

header("Location: ../view/ManageCredits.php");
exit();
