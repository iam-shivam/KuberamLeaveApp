<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . "/../view/includes/security.php");
require_once(__DIR__ . "/../model/HolidayModel.php");

checkPermission('holiday.manage');
verifyCsrfToken();

$objHoliday = new HolidayModel();
$userCode = $_SESSION['officeUserCode'];

// 1. Add Holiday (btnAddHoliday)
if (isset($_POST['btnAddHoliday'])) {
    $name = trim($_POST['holiday_name'] ?? '');
    $startDate = trim($_POST['start_date'] ?? '');
    $endDate = trim($_POST['end_date'] ?? '');
    $desc = trim($_POST['description'] ?? '');

    if (empty($name) || empty($startDate)) {
        $_SESSION['holidayError'] = "Please provide both Holiday Name and Start Date.";
    } else {
        $result = $objHoliday->addHoliday($name, $startDate, $endDate, $desc, $userCode);
        if ($result) {
            logAuditEvent('CREATE_HOLIDAY', "Created company holiday '$name' ($startDate).");
            $_SESSION['holidaySuccess'] = "Company holiday '$name' added successfully.";
        } else {
            $_SESSION['holidayError'] = "A company holiday already exists on date $startDate or error occurred.";
        }
    }
    header("Location: ../view/HolidayCalendar.php");
    exit();
}

// 2. Edit Holiday (btnEditHoliday)
if (isset($_POST['btnEditHoliday'])) {
    $id = intval($_POST['holiday_id'] ?? 0);
    $name = trim($_POST['holiday_name'] ?? '');
    $startDate = trim($_POST['start_date'] ?? '');
    $endDate = trim($_POST['end_date'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $isActive = isset($_POST['is_active']) ? intval($_POST['is_active']) : 1;

    if ($id > 0 && !empty($name) && !empty($startDate)) {
        $objHoliday->updateHoliday($id, $name, $startDate, $endDate, $desc, $isActive);
        logAuditEvent('UPDATE_HOLIDAY', "Updated company holiday ID $id ('$name').");
        $_SESSION['holidaySuccess'] = "Company holiday updated successfully.";
    } else {
        $_SESSION['holidayError'] = "Invalid holiday details.";
    }
    header("Location: ../view/HolidayCalendar.php");
    exit();
}

// 3. Toggle Status (btnToggleStatus)
if (isset($_POST['btnToggleStatus'])) {
    $id = intval($_POST['holiday_id'] ?? 0);
    $isActive = intval($_POST['is_active'] ?? 1);

    if ($id > 0) {
        $objHoliday->toggleHolidayStatus($id, $isActive);
        $statusLabel = $isActive ? 'activated' : 'deactivated';
        logAuditEvent('TOGGLE_HOLIDAY_STATUS', "Holiday ID $id $statusLabel.");
        $_SESSION['holidaySuccess'] = "Holiday status $statusLabel successfully.";
    }
    header("Location: ../view/HolidayCalendar.php");
    exit();
}

// 4. Delete Holiday (btnDeleteHoliday)
if (isset($_POST['btnDeleteHoliday'])) {
    $id = intval($_POST['holiday_id'] ?? 0);

    if ($id > 0) {
        $objHoliday->deleteHoliday($id);
        logAuditEvent('DELETE_HOLIDAY', "Deleted company holiday ID $id.");
        $_SESSION['holidaySuccess'] = "Company holiday removed successfully.";
    }
    header("Location: ../view/HolidayCalendar.php");
    exit();
}
?>
