<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . "/../view/includes/security.php");
require_once(__DIR__ . "/../model/LeaveApplicationModel.php");
require_once(__DIR__ . "/../model/LeaveCreditModel.php");
require_once(__DIR__ . "/../model/HolidayModel.php");
require_once(__DIR__ . "/../model/NotificationModel.php");
require_once(__DIR__ . "/../model/LeaveTypeModel.php");
require_once(__DIR__ . "/../model/LeaveDecisionService.php");
require_once(__DIR__ . "/../model/LeaveSubmissionService.php");

checkAuthenticated();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    die('Method Not Allowed.');
}

verifyCsrfToken();

function leaveActionError($statusCode, $message)
{
    http_response_code($statusCode);
    header('Cache-Control: no-store');
    die($message);
}

function leaveActionId($fieldName)
{
    $rawValue = $_POST[$fieldName] ?? null;
    if (!is_string($rawValue) && !is_int($rawValue)) {
        leaveActionError(400, 'A valid leave application identifier is required.');
    }

    $validatedId = filter_var($rawValue, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    if ($validatedId === false) {
        leaveActionError(400, 'A valid leave application identifier is required.');
    }

    return intval($validatedId);
}

function clearLeaveApplicationDraft($removeDocument = false)
{
    $documentPath = $_SESSION['livDocumentPath'] ?? '';
    if ($removeDocument && $documentPath !== '') {
        $baseDirectory = realpath(__DIR__ . '/../uploads/leave_documents');
        $documentFile = realpath(__DIR__ . '/../' . $documentPath);
        if ($baseDirectory && $documentFile && strpos($documentFile, $baseDirectory . DIRECTORY_SEPARATOR) === 0 && is_file($documentFile)) {
            unlink($documentFile);
        }
    }

    foreach ([
        'livAltEmpCode', 'livEmplivType', 'livReason', 'livEmplivFrom', 'livEmplivTo',
        'livAddress', 'livDocumentPath', 'LeaveDays', 'checkLeave', 'leaveFormOld',
        'leaveSubmissionKey'
    ] as $sessionKey) {
        unset($_SESSION[$sessionKey]);
    }
}

function isValidLeaveDate($dateValue)
{
    $date = DateTime::createFromFormat('!Y-m-d', $dateValue);
    return $date && $date->format('Y-m-d') === $dateValue;
}

if (isset($_POST['btnDiscardLeaveDraft'])) {
    clearLeaveApplicationDraft(true);
    $_SESSION['appSuccess'] = 'Your draft leave application was discarded.';
    header("Location: ../view/LeaveApplication.php#apply-leave");
    exit();
}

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

    $_SESSION['leaveFormOld'] = [
        'livAltEmpCode' => $livAltEmpCode,
        'livEmplivType' => $livEmplivType,
        'livReason' => $livReason,
        'livEmplivFrom' => $livEmplivFrom,
        'livEmplivTo' => $livEmplivTo,
        'livAddress' => $livAddress
    ];

    // Validate dates
    if (!isValidLeaveDate($livEmplivFrom) || !isValidLeaveDate($livEmplivTo) || strtotime($livEmplivFrom) > strtotime($livEmplivTo)) {
        $_SESSION['appError'] = "Invalid leave date range selected. End date must be on or after start date.";
        header("Location: ../view/LeaveApplication.php#apply-leave");
        exit();
    }

    if ($livReason === '' || strlen($livReason) > 1000) {
        $_SESSION['appError'] = "Please provide a leave reason of no more than 1000 characters.";
        header("Location: ../view/LeaveApplication.php#apply-leave");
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

    $objType = new LeaveTypeModel();
    $allocatedTypes = $objType->getAllocatedLeaveTypesForEmployee($empCode);
    $allocatedTypeIds = array_map('intval', array_column($allocatedTypes, 'id'));
    if ($livEmplivType <= 0 || !in_array($livEmplivType, $allocatedTypeIds, true)) {
        $_SESSION['appError'] = "The selected leave type is not currently allocated to your account.";
        header("Location: ../view/LeaveApplication.php#apply-leave");
        exit();
    }

    $ltInfo = $objType->getLeaveTypeById($livEmplivType);
    $summary = $objCredit->getBalanceSummary($empCode, $livEmplivType);
    if ($netDays > $summary['available_balance']) {
        $leaveName = $ltInfo ? $ltInfo['leave_name'] : 'Leave';
        $_SESSION['appError'] = "Insufficient available balance! You requested $netDays days of $leaveName, but only have " . number_format($summary['available_balance'], 1) . " days available (Reserved: " . number_format($summary['reserved_balance'], 1) . " days).";
        header("Location: ../view/LeaveApplication.php#apply-leave");
        exit();
    }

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

    $_SESSION['livAltEmpCode'] = $livAltEmpCode;
    $_SESSION['livEmplivType'] = $livEmplivType;
    $_SESSION['livReason'] = $livReason;
    $_SESSION['livEmplivFrom'] = $livEmplivFrom;
    $_SESSION['livEmplivTo'] = $livEmplivTo;
    $_SESSION['livAddress'] = $livAddress;
    $_SESSION['livDocumentPath'] = $docPath;
    $_SESSION['LeaveDays'] = $netDays;
    $_SESSION['checkLeave'] = 1;
    $_SESSION['leaveSubmissionKey'] = bin2hex(random_bytes(32));
    unset($_SESSION['leaveFormOld']);

    header("Location: ../view/LeaveApplication.php#leave-review");
    exit();
}

// 2. Final Submission Step (btnFinalSubmit)
if (isset($_POST['btnFinalSubmit']))
{
    $postedSubmissionKey = isset($_POST['submission_key']) && is_string($_POST['submission_key'])
        ? strtolower(trim($_POST['submission_key']))
        : '';
    if (empty($_SESSION['checkLeave'])) {
        $lastSubmission = $_SESSION['lastLeaveSubmission'] ?? null;
        if ($postedSubmissionKey !== ''
            && is_array($lastSubmission)
            && isset($lastSubmission['key'], $lastSubmission['message'])
            && is_string($lastSubmission['key'])
            && hash_equals($lastSubmission['key'], $postedSubmissionKey)) {
            $_SESSION['appSuccess'] = (string) $lastSubmission['message'];
            header("Location: ../view/LeaveApplication.php");
            exit();
        }
        $_SESSION['appError'] = "Your leave draft has expired. Please review and submit the form again.";
        header("Location: ../view/LeaveApplication.php#apply-leave");
        exit();
    }

    $livEmpCode = $_SESSION['officeUserCode'];
    $livLeaveId = intval($_SESSION['livEmplivType'] ?? 0);
    $livEmpAddress = trim($_SESSION['livAddress'] ?? '');
    $livEmpFrom = trim($_SESSION['livEmplivFrom'] ?? '');
    $livEmpTo = trim($_SESSION['livEmplivTo'] ?? '');
    $livEmpReason = trim($_SESSION['livReason'] ?? '');
    $livAltEmpCode = trim($_SESSION['livAltEmpCode'] ?? '');
    $livDocPath = $_SESSION['livDocumentPath'] ?? null;
    $submissionKey = trim($_SESSION['leaveSubmissionKey'] ?? '');
    if ($postedSubmissionKey !== '' && !hash_equals($submissionKey, $postedSubmissionKey)) {
        $_SESSION['appError'] = "Your leave draft submission key is invalid. Please review the request again.";
        header("Location: ../view/LeaveApplication.php#leave-review");
        exit();
    }

    if ($livLeaveId <= 0 || !isValidLeaveDate($livEmpFrom) || !isValidLeaveDate($livEmpTo) || $livEmpReason === '' || strlen($livEmpReason) > 1000 || strtotime($livEmpFrom) > strtotime($livEmpTo) || !preg_match('/\A[a-f0-9]{64}\z/', $submissionKey)) {
        $_SESSION['appError'] = "Your leave draft is incomplete or invalid. Please discard it and submit a new request.";
        header("Location: ../view/LeaveApplication.php#leave-review");
        exit();
    }

    $objType = new LeaveTypeModel();
    $allocatedTypes = $objType->getAllocatedLeaveTypesForEmployee($livEmpCode);
    $allocatedTypeIds = array_map('intval', array_column($allocatedTypes, 'id'));
    $lt = $objType->getLeaveTypeById($livLeaveId);
    if (!$lt || !in_array($livLeaveId, $allocatedTypeIds, true)) {
        $_SESSION['appError'] = "This leave type is no longer available for your account. Please discard the draft and start again.";
        header("Location: ../view/LeaveApplication.php#leave-review");
        exit();
    }

    if (!empty($lt['requires_document'])) {
        $documentFile = $livDocPath ? realpath(__DIR__ . '/../' . $livDocPath) : false;
        $baseDirectory = realpath(__DIR__ . '/../uploads/leave_documents');
        if (!$documentFile || !$baseDirectory || strpos($documentFile, $baseDirectory . DIRECTORY_SEPARATOR) !== 0) {
            $_SESSION['appError'] = "The required supporting document is unavailable. Please discard the draft and attach it again.";
            header("Location: ../view/LeaveApplication.php#leave-review");
            exit();
        }
    }

    $submissionService = new LeaveSubmissionService();
    $submissionResult = $submissionService->submit($livEmpCode, $submissionKey, [
        'leave_type_id' => $livLeaveId,
        'address' => $livEmpAddress,
        'from_date' => $livEmpFrom,
        'to_date' => $livEmpTo,
        'reason' => $livEmpReason,
        'alternative_employee_code' => $livAltEmpCode,
        'document_path' => $livDocPath,
    ]);

    if (empty($submissionResult['success'])) {
        $_SESSION['appError'] = (string) $submissionResult['message'];
        header("Location: ../view/LeaveApplication.php#leave-review");
        exit();
    }

    $livTotalLeaveDays = $submissionResult['days'];
    $leaveName = $submissionResult['leave_name'];
    $successMessage = "Your leave application for $livTotalLeaveDays day(s) of $leaveName ($livEmpFrom to $livEmpTo) has been submitted successfully and is pending review.";
    $_SESSION['lastLeaveSubmission'] = [
        'key' => $submissionKey,
        'application_id' => intval($submissionResult['application_id']),
        'message' => $successMessage,
    ];
    clearLeaveApplicationDraft(false);
    $_SESSION['appSuccess'] = $successMessage;
    header("Location: ../view/LeaveApplication.php");
    exit();
}

// 3. Admin Final Approval (btnApproved)
if (isset($_POST['btnApproved']))
{
    checkPermission('leave.approve');

    $livId = leaveActionId('btnApproved');
    $livApprovedBy = $_SESSION['officeUserCode'];
    $decisionService = new LeaveDecisionService();
    $approvalResult = $decisionService->approveFinal($livId, $livApprovedBy);
    if (empty($approvalResult['success'])) {
        leaveActionError($approvalResult['http_status'], $approvalResult['message']);
    }

    $applicantCode = $approvalResult['employee_code'];
    $days = $approvalResult['days'];
    $leaveName = $approvalResult['leave_name'];
    $_SESSION['livApplicationId'] = $livId;
    $_SESSION['appSuccess'] = "Leave application #$livId for employee $applicantCode ($days day(s) of $leaveName) has been approved successfully.";
    header("Location: ../view/RecomandedApplications.php");
    exit();
}

// 4. Recommendation Step (btnRecomand)
if (isset($_POST['btnRecomand']))
{
    checkPermission('leave.recommend');

    $livId = leaveActionId('btnRecomand');
    $livRecomandBy = $_SESSION['officeUserCode'];

    $objLeaveApplication = new LeaveApplication();
    $appDetailsRaw = $objLeaveApplication->empLastApplicationInfo($livId);
    if (!$appDetailsRaw || !($appRow = mysqli_fetch_array($appDetailsRaw))) {
        leaveActionError(404, 'Leave application was not found.');
    }

    $applicantCode = (string) $appRow['lEmployeeCodeNumberWhoApply'];
    if (hash_equals((string) $livRecomandBy, $applicantCode)) {
        leaveActionError(403, 'You cannot recommend your own leave application.');
    }

    if (!canAccessEmployeeInScope($applicantCode, 'leave.recommend', false)) {
        leaveActionError(403, 'You cannot recommend leave for an employee outside your authorized scope.');
    }

    if (intval($appRow['lIsApproved']) !== 0 || intval($appRow['lIsRecomanded']) !== 0) {
        leaveActionError(409, 'The leave application is not awaiting recommendation.');
    }

    $objLeaveApplication->getRecomand($livId, $livRecomandBy);
    if (!$objLeaveApplication->CreatedOrNot) {
        leaveActionError(409, 'The leave application state changed before recommendation could complete.');
    }

    logAuditEvent('LEAVE_RECOMMENDED', "Recommended leave application #$livId for employee $applicantCode.");
    header("Location: ../view/Applications.php");
    exit();
}

// 5. Admin Rejection (btnNotApproved)
if (isset($_POST['btnNotApproved']))
{
    checkPermission('leave.reject');

    $livId = leaveActionId('btnNotApproved');
    $rejectedBy = $_SESSION['officeUserCode'];
    $objLeaveApplication = new LeaveApplication();
    $appDetailsRaw = $objLeaveApplication->empLastApplicationInfo($livId);
    if (!$appDetailsRaw || !($appRow = mysqli_fetch_array($appDetailsRaw))) {
        leaveActionError(404, 'Leave application was not found.');
    }

    $applicantCode = (string) $appRow['lEmployeeCodeNumberWhoApply'];
    if (hash_equals((string) $rejectedBy, $applicantCode)) {
        leaveActionError(403, 'You cannot reject your own leave application.');
    }

    if (intval($appRow['lIsApproved']) !== 0 || intval($appRow['lIsRecomanded']) !== 1) {
        leaveActionError(409, 'The leave application is not awaiting final decision.');
    }

    $leaveTypeId = intval($appRow['lLeaveId']);
    $days = floatval($appRow['lTotalLeaveDays']);
    $objLeaveApplication->notApproved($livId, $rejectedBy);
    if (!$objLeaveApplication->CreatedOrNot) {
        leaveActionError(409, 'The leave application state changed before rejection could complete.');
    }

    $objNotif = new NotificationModel();
    $objType = new LeaveTypeModel();
    $lt = $objType->getLeaveTypeById($leaveTypeId);
    $leaveName = $lt ? $lt['leave_name'] : 'Leave';
    $objNotif->createNotification(
        $applicantCode, 'LEAVE_REJECTED', $livId,
        "Leave Application Declined",
        "Your request for $days days of $leaveName (Ref #$livId) was declined. Reserved balance has been restored."
    );
    logAuditEvent('LEAVE_REJECTED', "Rejected leave application #$livId for employee $applicantCode ($days days).");
    $_SESSION['appSuccess'] = "Leave application #$livId has been declined.";
    header("Location: ../view/RecomandedApplications.php");
    exit();
}

// 6. Details View Triggers
if (isset($_POST['btnApplicationDetails']))
{
    checkPermission('leave.recommend');
    $applicantUserId = leaveActionId('btnApplicationDetails');
    $objLeaveApplication = new LeaveApplication();
    $applicantUserCode = $objLeaveApplication->getUserCodeName($applicantUserId);
    if ($applicantUserCode === '') {
        leaveActionError(404, 'Leave application was not found.');
    }
    if (!canAccessEmployeeInScope($applicantUserCode, 'leave.recommend', false)) {
        leaveActionError(403, 'You cannot view leave details outside your authorized scope.');
    }
    $_SESSION['livApplicationDetailsForOneUserId'] = $applicantUserId;
    $_SESSION['livApplicationDetailsForOneUserCode'] = $applicantUserCode;
    header("Location: ../view/Applications.php");
    exit();
}

if (isset($_POST['btnApplicationDetailsBeforeApprove']))
{
    checkPermission('leave.approve');
    $applicantUserId = leaveActionId('btnApplicationDetailsBeforeApprove');
    $objLeaveApplication = new LeaveApplication();
    $applicantUserCode = $objLeaveApplication->getUserCodeName($applicantUserId);
    if ($applicantUserCode === '') {
        leaveActionError(404, 'Leave application was not found.');
    }
    if (!canAccessEmployeeInScope($applicantUserCode, 'leave.approve', false)) {
        leaveActionError(403, 'You cannot view leave details outside your authorized scope.');
    }
    $_SESSION['livApplicationDetailsForOneUserId'] = $applicantUserId;
    $_SESSION['livApplicationDetailsForOneUserCode'] = $applicantUserCode;
    header("Location: ../view/RecomandedApplications.php");
    exit();
}

// 8. Transaction-Safe Leave Cancellation (btnCancelLeave)
if (isset($_POST['btnCancelLeave']))
{
    $leaveId = leaveActionId('btnCancelLeave');
    $userCode = $_SESSION['officeUserCode'];
    $reason = trim($_POST['cancel_reason'] ?? 'User Cancelled');
    $canCancelOthers = hasPermission('leave.approve') || isSuperAdmin();
    $decisionService = new LeaveDecisionService();
    $result = $decisionService->cancel($leaveId, $userCode, $reason, $canCancelOthers);

    if ($result['success']) {
        $_SESSION['appSuccess'] = $result['message'];
    } elseif (intval($result['http_status']) === 403) {
        leaveActionError(403, 'Forbidden: You are not authorized to cancel this leave application.');
    } elseif (intval($result['http_status']) >= 500) {
        leaveActionError($result['http_status'], $result['message']);
    } else {
        $_SESSION['appError'] = $result['message'];
    }

    header("Location: ../view/LeaveApplication.php");
    exit();
}

header("Location: ../view/LeaveApplication.php");
exit();
?>
