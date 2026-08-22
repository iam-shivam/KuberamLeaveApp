<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . "/../view/includes/security.php");
require_once(__DIR__ . "/../model/LeaveApplicationModel.php");
require_once(__DIR__ . "/../model/LeaveCreditModel.php");
require_once(__DIR__ . "/../model/HolidayModel.php");
require_once(__DIR__ . "/../model/NotificationModel.php");

// Enforce base authentication and CSRF protection
checkAuthenticated();
verifyCsrfToken();

// 1. Initial Review Step (btnSubmit)
if (isset($_POST['btnSubmit']))
{
    $empType = isset($_SESSION['empType']) ? intval($_SESSION['empType']) : 3;
    $roleId = isset($_SESSION['role_id']) ? intval($_SESSION['role_id']) : $empType;
    if ($empType == 1 || $empType == 2 || $roleId == 1 || $roleId == 2) {
        $_SESSION['appError'] = "Super Admins and Admins do not apply for leave. Leave application is for employees only.";
        header("Location: ../view/LeaveApplication.php");
        exit();
    }

    $empCode = $_SESSION['officeUserCode']; // Secure IDOR: Force user code from session
    $livAltEmpCode = isset($_POST["livAltEmpCode"]) ? trim($_POST["livAltEmpCode"]) : '';
    $livEmplivType = isset($_POST["livEmplivType"]) ? intval($_POST["livEmplivType"]) : 0;
    $livReason = isset($_POST["livReason"]) ? trim($_POST["livReason"]) : '';
    $livEmplivFrom = isset($_POST["livEmplivFrom"]) ? trim($_POST["livEmplivFrom"]) : '';
    $livEmplivTo = isset($_POST["livEmplivTo"]) ? trim($_POST["livEmplivTo"]) : '';
    $livAddress = isset($_POST["livAddress"]) ? trim($_POST["livAddress"]) : '';

    // Validate dates
    if (empty($livEmplivFrom) || empty($livEmplivTo) || strtotime($livEmplivFrom) > strtotime($livEmplivTo)) {
        $_SESSION['appError'] = "Invalid leave date range selected. End date must be on or after start date.";
        header("Location: ../view/LeaveApplication.php");
        exit();
    }

    // Overlapping Date Range Check
    $objCredit = new LeaveCreditModel();
    $conflict = $objCredit->checkOverlappingLeave($empCode, $livEmplivFrom, $livEmplivTo);
    if ($conflict) {
        $_SESSION['appError'] = "Conflicting leave application exists for period " . htmlspecialchars($conflict['lLeaveFromDate']) . " to " . htmlspecialchars($conflict['lLeaveToDate']) . ". Please choose different dates.";
        header("Location: ../view/LeaveApplication.php");
        exit();
    }

    // Calculate Net Days excluding registered company holidays
    $objHoliday = new HolidayModel();
    $netDays = $objHoliday->calculateNetLeaveDays($livEmplivFrom, $livEmplivTo);

    if ($netDays <= 0) {
        $errorMessage = "The selected date range contains no chargeable working days. Please select a working day.";
        if ($livEmplivFrom === $livEmplivTo) {
            $reason = $objHoliday->getHolidayReason($livEmplivFrom);
            if ($reason === 'HOLIDAY_SATURDAY') {
                $errorMessage = "The selected Saturday is an office holiday and cannot be used for leave.";
            } else if ($reason === 'SUNDAY' || $reason === 'PUBLIC_HOLIDAY') {
                $errorMessage = "The selected date is an office holiday and cannot be used for leave.";
            }
        }
        $_SESSION['appError'] = $errorMessage;
        header("Location: ../view/LeaveApplication.php");
        exit();
    }

    // Check Leave Type Document Requirement
    $objType = new LeaveTypeModel();
    $ltInfo = $objType->getLeaveTypeById($livEmplivType);
    $docPath = null;

    if ($ltInfo && !empty($ltInfo['requires_document'])) {
        if (!isset($_FILES['leave_document']) || $_FILES['leave_document']['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['appError'] = "A supporting document is required for " . htmlspecialchars($ltInfo['leave_name']) . ". Please attach a valid file.";
            header("Location: ../view/LeaveApplication.php");
            exit();
        }

        $file = $_FILES['leave_document'];
        if ($file['size'] > 5 * 1024 * 1024) {
            $_SESSION['appError'] = "Uploaded document exceeds maximum allowed size of 5 MB.";
            header("Location: ../view/LeaveApplication.php");
            exit();
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'pdf'];
        if (!in_array($ext, $allowedExts)) {
            $_SESSION['appError'] = "Invalid file type. Only JPG, PNG, and PDF documents are accepted.";
            header("Location: ../view/LeaveApplication.php");
            exit();
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        $allowedMimes = ['image/jpeg', 'image/png', 'application/pdf'];
        if (!in_array($mime, $allowedMimes)) {
            $_SESSION['appError'] = "Security check failed: File content does not match allowed document types.";
            header("Location: ../view/LeaveApplication.php");
            exit();
        }

        $targetDir = __DIR__ . "/../uploads/leave_documents/";
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $randomName = "leave_doc_" . bin2hex(random_bytes(16)) . "." . $ext;
        $targetFile = $targetDir . $randomName;
        if (move_uploaded_file($file['tmp_name'], $targetFile)) {
            $docPath = "uploads/leave_documents/" . $randomName;
        } else {
            $_SESSION['appError'] = "Failed to store uploaded document.";
            header("Location: ../view/LeaveApplication.php");
            exit();
        }
    }

    // Available Balance Validation
    $summary = $objCredit->getBalanceSummary($empCode, $livEmplivType);
    if ($netDays > $summary['available_balance']) {
        $leaveName = $ltInfo ? $ltInfo['leave_name'] : 'Leave';
        $_SESSION['appError'] = "Insufficient available balance! You requested $netDays days of $leaveName, but only have " . number_format($summary['available_balance'], 1) . " days available (Reserved: " . number_format($summary['reserved_balance'], 1) . " days).";
        header("Location: ../view/LeaveApplication.php");
        exit();
    }

    // Store in session for final confirmation step
    $_SESSION['livAltEmpCode'] = $livAltEmpCode;
    $_SESSION['livEmplivType'] = $livEmplivType;
    $_SESSION['livReason'] = $livReason;
    $_SESSION['livEmplivFrom'] = $livEmplivFrom;
    $_SESSION['livEmplivTo'] = $livEmplivTo;
    $_SESSION['livAddress'] = $livAddress;
    $_SESSION['livDocumentPath'] = $docPath;
    $_SESSION['LeaveDays'] = $netDays;
    $_SESSION['checkLeave'] = 1;

    header("Location: ../view/LeaveApplication.php");
    exit();
}

// 2. Final Submission Step (btnFinalSubmit)
if (isset($_POST['btnFinalSubmit']))
{
    $livEmpCode = $_SESSION['officeUserCode']; // Secure IDOR: Force user code from session
    $livDate = date("Y-m-d");
    $livLeaveId = isset($_POST["livType"]) ? intval($_POST["livType"]) : 1;
    $livEmpAddress = isset($_POST["livEmpAddress"]) ? trim($_POST["livEmpAddress"]) : '';
    $livEmpFrom = isset($_POST["livEmpFrom"]) ? trim($_POST["livEmpFrom"]) : '';
    $livEmpTo = isset($_POST["livEmpTo"]) ? trim($_POST["livEmpTo"]) : '';
    $livEmpReason = isset($_POST["livEmpReason"]) ? trim($_POST["livEmpReason"]) : '';
    $livAltEmpCode = isset($_POST["livAltEmployeeCode"]) ? trim($_POST["livAltEmployeeCode"]) : '';
    $livDocPath = isset($_SESSION['livDocumentPath']) ? $_SESSION['livDocumentPath'] : null;

    // Re-verify overlapping dates & net days
    $objCredit = new LeaveCreditModel();
    $conflict = $objCredit->checkOverlappingLeave($livEmpCode, $livEmpFrom, $livEmpTo);
    if ($conflict) {
        $_SESSION['appError'] = "Conflicting leave application exists for selected period.";
        header("Location: ../view/LeaveApplication.php");
        exit();
    }

    $objHoliday = new HolidayModel();
    $netDays = $objHoliday->calculateNetLeaveDays($livEmpFrom, $livEmpTo);
    $summary = $objCredit->getBalanceSummary($livEmpCode, $livLeaveId);

    if ($netDays > $summary['available_balance']) {
        $_SESSION['appError'] = "Insufficient available leave balance.";
        header("Location: ../view/LeaveApplication.php");
        exit();
    }

    $livTotalLeaveDays = $netDays;
    $livTotalLeaveDaysRemain = max(0, intval($summary['available_balance'] - $netDays));
    $livIsApproved = 0;
    $livIsRecomanded = 0;

    $objLeaveApplication = new LeaveApplication();
    $objLeaveApplication->applyForLeave(
        $livEmpCode, $livDate, $livLeaveId, $livEmpAddress, $livEmpFrom, $livEmpTo,
        $livTotalLeaveDays, $livTotalLeaveDaysRemain, $livEmpReason, $livAltEmpCode,
        $livIsApproved, $livIsRecomanded, $livDocPath
    );

    if ($objLeaveApplication->CreatedOrNot) {
        $result = $objLeaveApplication->empLastApplicationId($livEmpCode);
        $newAppId = 0;
        if ($result && ($row = mysqli_fetch_array($result))) {
            $newAppId = intval($row['lID']);
            $_SESSION['livApplicationId'] = $newAppId;
        }

        // Notify Admin of new leave application submission
        $objNotif = new NotificationModel();
        $objType = new LeaveTypeModel();
        $lt = $objType->getLeaveTypeById($livLeaveId);
        $leaveName = $lt ? $lt['leave_name'] : 'Leave';
        $objNotif->createNotification(
            'ADMIN', 'LEAVE_SUBMITTED', $newAppId,
            "New Leave Request Submitted",
            "Employee $livEmpCode requested $livTotalLeaveDays days of $leaveName from $livEmpFrom to $livEmpTo."
        );

        unset($_SESSION['checkLeave']);
        unset($_SESSION['livApplicationId']);
        unset($_SESSION['livDocumentPath']);
        $_SESSION['appSuccess'] = "Your leave application for $livTotalLeaveDays day(s) of $leaveName ($livEmpFrom to $livEmpTo) has been submitted successfully and is pending review.";
        header("Location: ../view/LeaveApplication.php");
        exit();
    } else {
        $_SESSION['appError'] = "Failed to submit leave application. Please try again.";
        header("Location: ../view/LeaveApplication.php");
        exit();
    }
}

// 3. Admin Final Approval (btnApproved)
if (isset($_POST['btnApproved']))
{
    // RBAC check: permission guard
    checkPermission('leave.approve');

    $livId = intval($_POST['btnApproved']);
    $livApprovedBy = $_SESSION['officeUserCode'];

    $objLeaveApplication = new LeaveApplication();
    
    // Check current application status to prevent double-approval
    $appDetails = $objLeaveApplication->AppliedEmpInfo($livId);
    if ($appDetails && ($appRow = mysqli_fetch_array($appDetails))) {
        $_SESSION['appError'] = "This leave application is already approved.";
        header("Location: ../view/RecomandedApplications.php");
        exit();
    }
    
    // Load application details
    $appDetailsRaw = $objLeaveApplication->empLastApplicationInfo($livId);
    if ($appDetailsRaw && ($appRow = mysqli_fetch_array($appDetailsRaw))) {
        $applicantCode = $appRow['lEmployeeCodeNumberWhoApply'];
        $leaveTypeId = intval($appRow['lLeaveId']);
        $days = floatval($appRow['lTotalLeaveDays']);

        // Execute approval update
        $objLeaveApplication->getApproved($livId, $livApprovedBy);

        if ($objLeaveApplication->CreatedOrNot) {
            // Deduct credits strictly upon final approval using existing rules
            $objCredit = new LeaveCreditModel();
            $objCredit->deductOnApproval($applicantCode, $leaveTypeId, $days, $livId, $livApprovedBy);

            // Notify Employee
            $objNotif = new NotificationModel();
            $objType = new LeaveTypeModel();
            $lt = $objType->getLeaveTypeById($leaveTypeId);
            $leaveName = $lt ? $lt['leave_name'] : 'Leave';
            $objNotif->createNotification(
                $applicantCode, 'LEAVE_APPROVED', $livId,
                "Leave Application Approved",
                "Your request for $days days of $leaveName (Ref #$livId) has been approved."
            );

            logAuditEvent('LEAVE_APPROVED', "Approved leave application #$livId for employee $applicantCode ($days days).");
            $_SESSION['appSuccess'] = "Leave application #$livId for employee $applicantCode ($days day(s) of $leaveName) has been approved successfully.";
            header("Location: ../view/RecomandedApplications.php");
            exit();
        }
    }

    $_SESSION['appError'] = "Unable to approve leave application.";
    header("Location: ../view/RecomandedApplications.php");
    exit();
}

// 4. Recommendation Step (btnRecomand)
if (isset($_POST['btnRecomand']))
{
    // RBAC check: only Admin/Coordinator can recommend
    checkRoles([1, 2]);

    $livId = intval($_POST['btnRecomand']);
    $livRecomandBy = $_SESSION['officeUserCode'];

    $objLeaveApplication = new LeaveApplication();
    $objLeaveApplication->getRecomand($livId, $livRecomandBy);

    header("Location: ../view/Applications.php");
    exit();
}

// 5. Admin Rejection (btnNotApproved)
if (isset($_POST['btnNotApproved']))
{
    // RBAC check: only Admin can reject
    checkRoles([1]);

    $livId = intval($_POST['btnNotApproved']);
    $objLeaveApplication = new LeaveApplication();
    
    $appDetailsRaw = $objLeaveApplication->empLastApplicationInfo($livId);
    if ($appDetailsRaw && ($appRow = mysqli_fetch_array($appDetailsRaw))) {
        $applicantCode = $appRow['lEmployeeCodeNumberWhoApply'];
        $leaveTypeId = intval($appRow['lLeaveId']);
        $days = floatval($appRow['lTotalLeaveDays']);

        $objLeaveApplication->notApproved($livId);

        if ($objLeaveApplication->CreatedOrNot) {
            // Notify Employee
            $objNotif = new NotificationModel();
            $objType = new LeaveTypeModel();
            $lt = $objType->getLeaveTypeById($leaveTypeId);
            $leaveName = $lt ? $lt['leave_name'] : 'Leave';
            $objNotif->createNotification(
                $applicantCode, 'LEAVE_REJECTED', $livId,
                "Leave Application Declined",
                "Your request for $days days of $leaveName (Ref #$livId) was declined. Reserved balance has been restored."
            );

            header("Location: ../view/RecomandedApplications.php");
            exit();
        }
    }

    header("Location: ../view/RecomandedApplications.php");
    exit();
}

// 6. Details View Triggers
if (isset($_POST['btnApplicationDetails']))
{
    checkRoles([1, 2]);
    $_SESSION['livApplicationDetailsForOneUserId'] = $_POST['btnApplicationDetails'];
    $applicantUserId = $_SESSION['livApplicationDetailsForOneUserId'];
    $objLeaveApplication = new LeaveApplication();
    $_SESSION['livApplicationDetailsForOneUserCode'] = $objLeaveApplication->getUserCodeName($applicantUserId);
    header("Location: ../view/Applications.php");
    exit();
}

if (isset($_POST['btnApplicationDetailsBeforeApprove']))
{
    checkRoles([1, 2]);
    $_SESSION['livApplicationDetailsForOneUserId'] = $_POST['btnApplicationDetailsBeforeApprove'];
    $applicantUserId = $_SESSION['livApplicationDetailsForOneUserId'];
    $objLeaveApplication = new LeaveApplication();
    $_SESSION['livApplicationDetailsForOneUserCode'] = $objLeaveApplication->getUserCodeName($applicantUserId);
    header("Location: ../view/RecomandedApplications.php");
    exit();
}

// 8. Transaction-Safe Leave Cancellation (btnCancelLeave)
if (isset($_POST['btnCancelLeave']))
{
    verifyCsrfToken();
    $leaveId = intval($_POST['btnCancelLeave']);
    $userCode = $_SESSION['officeUserCode'];
    $reason = trim($_POST['cancel_reason'] ?? 'User Cancelled');

    $objLeaveApplication = new LeaveApplication();
    $appDetailsRaw = $objLeaveApplication->empLastApplicationInfo($leaveId);

    if (!$appDetailsRaw || !($appRow = mysqli_fetch_array($appDetailsRaw))) {
        $_SESSION['appError'] = "Leave application not found.";
        header("Location: ../view/LeaveApplication.php");
        exit();
    }

    $applicantCode = $appRow['lEmployeeCodeNumberWhoApply'];

    // Ownership or Permission Guard (Rule #4 IDOR Check)
    if ($applicantCode !== $userCode && !hasPermission('leave.approve') && !isSuperAdmin()) {
        http_response_code(403);
        die("Forbidden: You are not authorized to cancel this leave application.");
    }

    $result = $objLeaveApplication->cancelLeaveApplication($leaveId, $userCode, $reason);

    if ($result['success']) {
        $_SESSION['appSuccess'] = $result['message'];
    } else {
        $_SESSION['appError'] = $result['message'];
    }

    header("Location: ../view/LeaveApplication.php");
    exit();
}

header("Location: ../view/LeaveApplication.php");
exit();
?>