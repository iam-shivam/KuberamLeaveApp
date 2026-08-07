<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . "/../model/LeaveCreditModel.php");

if (!isset($_SESSION['officeUserName']) || ($_SESSION['empType'] != 1 && $_SESSION['empType'] != 2)) {
    header("Location: ../index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['btnAddCredit'])) {
        $empCode = isset($_POST['empCode']) ? trim($_POST['empCode']) : '';
        $leaveTypeId = isset($_POST['leaveTypeId']) ? intval($_POST['leaveTypeId']) : 0;
        $days = isset($_POST['days']) ? floatval($_POST['days']) : 0;
        $actionType = isset($_POST['actionType']) ? trim($_POST['actionType']) : 'ADD';
        $reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';
        $createdBy = isset($_SESSION['officeUserCode']) ? $_SESSION['officeUserCode'] : 'ADMIN';

        if ($actionType === 'DEDUCT') {
            $days = -abs($days);
        }

        if (!empty($empCode) && $leaveTypeId > 0 && abs($days) > 0 && !empty($reason)) {
            $objCredit = new LeaveCreditModel();
            $res = $objCredit->addCreditByAdmin($empCode, $leaveTypeId, $days, $reason, $createdBy);
            if ($res) {
                $_SESSION['creditSuccess'] = "Leave credit successfully updated for employee " . htmlspecialchars($empCode);
            } else {
                $_SESSION['creditError'] = "Failed to update leave credit. Please try again.";
            }
        } else {
            $_SESSION['creditError'] = "Please provide all required fields including employee, leave type, days, and remarks.";
        }

        header("Location: ../view/ManageCredits.php");
        exit();
    }
}

header("Location: ../view/LeaveApplication.php");
exit();
?>
