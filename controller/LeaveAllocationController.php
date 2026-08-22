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
        $empCode = trim($_POST['employee_code'] ?? '');
        $typeId = intval($_POST['leave_type_id'] ?? 0);
        $days = floatval($_POST['allocated_days'] ?? 0);
        $year = intval($_POST['leave_year'] ?? date('Y'));

        if (empty($empCode) || $typeId <= 0 || $days < 0) {
            $_SESSION['appError'] = "Invalid allocation parameters.";
            header("Location: ../view/ManageCredits.php?emp=" . urlencode($empCode));
            exit();
        }

        $objAlloc->setAllocation($empCode, $typeId, $days, $year, $userCode);
        $_SESSION['appSuccess'] = "Leave allocation updated successfully.";
        header("Location: ../view/ManageCredits.php?emp=" . urlencode($empCode));
        exit();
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
}

header("Location: ../view/ManageCredits.php");
exit();
