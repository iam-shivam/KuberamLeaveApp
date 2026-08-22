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

    // Available Balance Validation
    $summary = $objCredit->getBalanceSummary($empCode, $livEmplivType);
    if ($netDays > $summary['available_balance']) {
        $leaveName = ($livEmplivType == 1) ? 'Sick Leave' : 'Annual Leave';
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
        $livIsApproved, $livIsRecomanded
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
            $leaveName = ($leaveTypeId == 1) ? 'Sick Leave' : (($leaveTypeId == 2) ? 'Annual Leave' : 'Personal Leave');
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
            $leaveName = ($leaveTypeId == 1) ? 'Sick Leave' : 'Annual Leave';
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

// 7. Employee Withdraw Pending Leave (btnWithdrawLeave)
if (isset($_POST['btnWithdrawLeave']))
{
    $leaveId   = intval($_POST['btnWithdrawLeave']);
    $empCode   = $_SESSION['officeUserCode']; // IDOR guard: always use session code

    $objLeaveApplication = new LeaveApplication();
    $objLeaveApplication->withdrawLeave($leaveId, $empCode);

    if ($objLeaveApplication->CreatedOrNot) {
        $_SESSION['appSuccess'] = "Your leave application has been withdrawn successfully.";
    } else {
        $_SESSION['appError'] = "Unable to withdraw this application. It may have already been recommended or approved, or it does not belong to your account.";
    }

    header("Location: ../view/LeaveApplication.php");
    exit();
}

header("Location: ../view/LeaveApplication.php");
exit();
?>