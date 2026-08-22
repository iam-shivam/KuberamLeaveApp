<?php
/**
 * Kuberam Infotech - Centralized Leave Type Controller
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . "/../view/includes/security.php");
require_once(__DIR__ . "/../model/LeaveTypeModel.php");

// Server-side authorization check (Super Admin Only)
$empType = isset($_SESSION['empType']) ? intval($_SESSION['empType']) : 3;
$roleId = isset($_SESSION['role_id']) ? intval($_SESSION['role_id']) : $empType;
$isSuperAdmin = ($roleId === 1 || $empType === 1);

if (!$isSuperAdmin) {
    http_response_code(403);
    die("Access Denied: Only Super Admin can configure leave types and applicability rules.");
}

$action = $_REQUEST['action'] ?? '';
$objType = new LeaveTypeModel();
$userCode = $_SESSION['officeUserCode'] ?? 'SYSTEM';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    if ($action === 'create_type') {
        $code = strtoupper(trim($_POST['leave_code'] ?? ''));
        $name = trim($_POST['leave_name'] ?? '');

        if (empty($code) || empty($name)) {
            $_SESSION['appError'] = "Leave Code and Leave Name are required fields.";
            header("Location: ../view/ManageLeaveTypes.php");
            exit();
        }

        // Check duplicate code
        if ($objType->getLeaveTypeByCode($code)) {
            $_SESSION['appError'] = "Leave Code '$code' already exists.";
            header("Location: ../view/ManageLeaveTypes.php");
            exit();
        }

        $res = $objType->createLeaveType($_POST, $userCode);
        if ($res) {
            $_SESSION['appSuccess'] = "Leave Type '$name' ($code) created successfully.";
        } else {
            $_SESSION['appError'] = "Failed to create Leave Type.";
        }
        header("Location: ../view/ManageLeaveTypes.php");
        exit();
    }

    if ($action === 'update_type') {
        $id = intval($_POST['id'] ?? 0);
        $name = trim($_POST['leave_name'] ?? '');

        if ($id <= 0 || empty($name)) {
            $_SESSION['appError'] = "Invalid Leave Type data.";
            header("Location: ../view/ManageLeaveTypes.php");
            exit();
        }

        $res = $objType->updateLeaveType($id, $_POST, $userCode);
        if ($res) {
            $_SESSION['appSuccess'] = "Leave Type updated successfully.";
        } else {
            $_SESSION['appError'] = "Failed to update Leave Type.";
        }
        header("Location: ../view/ManageLeaveTypes.php");
        exit();
    }

    if ($action === 'save_applicability') {
        $id = intval($_POST['leave_type_id'] ?? 0);
        $applAll = isset($_POST['applicable_all']) ? 1 : 0;
        $depts = $_POST['departments'] ?? [];
        $designations = $_POST['designations'] ?? [];
        $employees = $_POST['employees'] ?? [];

        if ($id <= 0) {
            $_SESSION['appError'] = "Invalid Leave Type ID.";
            header("Location: ../view/ManageLeaveTypes.php");
            exit();
        }

        // Update applicable_all flag
        $lt = $objType->getLeaveTypeById($id);
        if ($lt) {
            $lt['applicable_all'] = $applAll;
            $objType->updateLeaveType($id, $lt, $userCode);
        }

        $objType->setLeaveTypeApplicability($id, $depts, $designations, $employees);
        $_SESSION['appSuccess'] = "Applicability rules saved successfully.";
        header("Location: ../view/ManageLeaveTypes.php");
        exit();
    }
}

if ($action === 'toggle_status') {
    verifyCsrfToken();
    $id = intval($_GET['id'] ?? 0);
    $lt = $objType->getLeaveTypeById($id);
    if ($lt) {
        $newStatus = $lt['is_active'] ? 0 : 1;
        $lt['is_active'] = $newStatus;
        $objType->updateLeaveType($id, $lt, $userCode);
        $_SESSION['appSuccess'] = "Leave Type status updated to " . ($newStatus ? 'Active' : 'Inactive') . ".";
    }
    header("Location: ../view/ManageLeaveTypes.php");
    exit();
}

header("Location: ../view/ManageLeaveTypes.php");
exit();
