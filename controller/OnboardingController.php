<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . "/../view/includes/security.php");
require_once(__DIR__ . "/../model/OnboardingModel.php");
require_once(__DIR__ . "/../model/EmployeeModel.php");
require_once(__DIR__ . "/../model/NotificationModel.php");
require_once(__DIR__ . "/../model/vendorSwiftMailerModel.php");

checkAuthenticated();
verifyCsrfToken();

$empCode = $_SESSION['officeUserCode'];
$onboardingModel = new OnboardingModel();
$notificationModel = new NotificationModel();

// Helper for file upload handling
function processOnboardingFileUpload($fileInputName, $docType, $empCode, $onboardingModel, $isMandatory = false) {
    if (isset($_FILES[$fileInputName]) && $_FILES[$fileInputName]['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES[$fileInputName];
        $maxSize = 5 * 1024 * 1024; // 5 MB

        if ($file['size'] > $maxSize) {
            $_SESSION['onboardingError'] = "File size for $docType exceeds maximum limit of 5MB.";
            header("Location: ../view/Onboarding.php");
            exit();
        }

        $allowedExts = ['pdf', 'jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExts)) {
            $_SESSION['onboardingError'] = "Invalid file format for $docType. Allowed formats are PDF, JPG, JPEG, and PNG.";
            header("Location: ../view/Onboarding.php");
            exit();
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png', 'image/pjpeg'];
        if (!in_array($mime, $allowedMimes)) {
            $_SESSION['onboardingError'] = "Security Warning: File content type validation failed for $docType.";
            header("Location: ../view/Onboarding.php");
            exit();
        }

        $subFolder = strtolower($docType);
        $secureDir = __DIR__ . "/../uploads/" . $subFolder . "/";
        if (!file_exists($secureDir)) {
            @mkdir($secureDir, 0755, true);
        }

        $randomName = $subFolder . "_" . bin2hex(random_bytes(16)) . "." . $ext;
        $targetPath = $secureDir . $randomName;

        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            $onboardingModel->saveDocument($empCode, $docType, "uploads/" . $subFolder . "/" . $randomName, $file['name'], $file['size'], $mime);
            return true;
        } else {
            $_SESSION['onboardingError'] = "Failed to store $docType document securely. Please try again.";
            header("Location: ../view/Onboarding.php");
            exit();
        }
    } elseif ($isMandatory) {
        $existingDocsRes = $onboardingModel->getEmployeeDocuments($empCode, $docType);
        if (!$existingDocsRes || mysqli_num_rows($existingDocsRes) === 0) {
            $_SESSION['onboardingError'] = "$docType document upload is mandatory for onboarding completion.";
            header("Location: ../view/Onboarding.php");
            exit();
        }
    }
    return false;
}

// 1. Submit Onboarding Form (btnSubmitOnboarding)
if (isset($_POST['btnSubmitOnboarding'])) {
    $phonePersonal = trim($_POST['ePhoneNumberPersonal'] ?? '');
    $presentAddress = trim($_POST['ePresentAddress'] ?? '');
    $permanentAddress = trim($_POST['eParmanentAddress'] ?? '');
    $accountHolder = trim($_POST['account_holder_name'] ?? '');
    $bankName = trim($_POST['bank_name'] ?? '');
    $accountNumber = trim($_POST['account_number'] ?? '');
    $ifscCode = trim($_POST['ifsc_code'] ?? '');

    // Validate Bank Details
    if (empty($accountHolder) || empty($bankName) || empty($accountNumber) || empty($ifscCode)) {
        $_SESSION['onboardingError'] = "Please provide complete bank account details.";
        header("Location: ../view/Onboarding.php");
        exit();
    }

    // Update Employee profile fields if present
    if (!empty($phonePersonal) || !empty($presentAddress) || !empty($permanentAddress)) {
        $empModel = new Employee();
        $upSql = "UPDATE `employeeinfo` SET `ePhoneNumberPersonal` = ?, `ePresentAddress` = ?, `eParmanentAddress` = ? WHERE `eEmployeeCodeNumber` = ?";
        $empModel->executePrepared($upSql, "ssss", [$phonePersonal, $presentAddress, $permanentAddress, $empCode]);
    }

    // Save Bank Details
    $onboardingModel->saveBankDetails($empCode, $accountHolder, $bankName, $accountNumber, $ifscCode);

    // Process Document Uploads (Aadhaar or Identity Proof both satisfy mandatory proof)
    $hasIdUpload = (isset($_FILES['identity_doc']) && $_FILES['identity_doc']['error'] === UPLOAD_ERR_OK);
    $hasAadhaarUpload = (isset($_FILES['aadhaar_file']) && $_FILES['aadhaar_file']['error'] === UPLOAD_ERR_OK);

    $existingIdDoc = $onboardingModel->getEmployeeDocuments($empCode, 'IDENTITY_PROOF');
    $existingAadhaar = $onboardingModel->getEmployeeDocuments($empCode, 'AADHAAR');
    $hasExistingId = ($existingIdDoc && mysqli_num_rows($existingIdDoc) > 0);
    $hasExistingAadhaar = ($existingAadhaar && mysqli_num_rows($existingAadhaar) > 0);

    if (!$hasIdUpload && !$hasAadhaarUpload && !$hasExistingId && !$hasExistingAadhaar) {
        $_SESSION['onboardingError'] = "Identity Proof document (Passport / PAN / Driving License / Voter ID / Aadhaar) is mandatory.";
        header("Location: ../view/Onboarding.php");
        exit();
    }

    if ($hasIdUpload) {
        processOnboardingFileUpload('identity_doc', 'IDENTITY_PROOF', $empCode, $onboardingModel, false);
    }
    if ($hasAadhaarUpload) {
        processOnboardingFileUpload('aadhaar_file', 'AADHAAR', $empCode, $onboardingModel, false);
    }
    processOnboardingFileUpload('address_doc', 'ADDRESS_PROOF', $empCode, $onboardingModel, false);
    processOnboardingFileUpload('profile_photo', 'PROFILE_PHOTO', $empCode, $onboardingModel, false);

    // Update Employee Onboarding Status to PENDING_VERIFICATION
    $onboardingModel->submitForVerification($empCode);
    $_SESSION['onboarding_status'] = 'PENDING_VERIFICATION';
    $_SESSION['pendingIdentityDocs'] = false;

    logAuditEvent('EMPLOYEE_ONBOARDING_SUBMITTED', "Employee $empCode submitted profile & documents for HR verification.");

    // Notify HR / Admin
    $empName = $_SESSION['user_full_name'] ?? $empCode;
    $notificationModel->createNotification('ADMIN', 'ONBOARDING_VERIFICATION_SUBMITTED', 0, 'Verification Pending', "Employee $empName ($empCode) has submitted profile & documents for verification.");

    try {
        $mailer = new Mailer();
        $hrEmail = defined('FROM_EMAIL') ? FROM_EMAIL : 'kuberaminfotech@gmail.com';
        $mailer->sendOnboardingNotificationEmail($hrEmail, $empName, $empCode);
    } catch (Exception $e) {}

    $_SESSION['appSuccess'] = "Your profile and documents have been submitted for HR verification.";
    header("Location: ../view/OnboardingStatus.php");
    exit();
}

// 2. Admin Approve Onboarding (btnApproveOnboarding)
if (isset($_POST['btnApproveOnboarding'])) {
    $roleId = isset($_SESSION['role_id']) ? intval($_SESSION['role_id']) : (isset($_SESSION['empType']) ? intval($_SESSION['empType']) : 3);
    if ($roleId != 1 && $roleId != 2 && !hasPermission('employee.edit')) {
        http_response_code(403);
        die("Security Error: Access Denied. Only HR/Admin can approve onboarding verification.");
    }

    $targetEmpCode = trim($_POST['target_employee_code'] ?? '');
    $verifierCode = $_SESSION['officeUserCode'];

    if (!empty($targetEmpCode)) {
        $onboardingModel->approveOnboarding($targetEmpCode, $verifierCode);
        logAuditEvent('ONBOARDING_APPROVED', "Approved onboarding verification for employee $targetEmpCode.");

        // Notify Employee
        $notificationModel->createNotification($targetEmpCode, 'ONBOARDING_APPROVED', 0, 'Profile Verification Approved', "Your profile and documents have been verified and approved by HR. You now have full portal access.");

        $_SESSION['verificationSuccess'] = "Employee $targetEmpCode profile & documents approved successfully.";
    }

    header("Location: ../view/VerificationQueue.php");
    exit();
}

// 3. Admin Reject Onboarding (btnRejectOnboarding)
if (isset($_POST['btnRejectOnboarding'])) {
    $roleId = isset($_SESSION['role_id']) ? intval($_SESSION['role_id']) : (isset($_SESSION['empType']) ? intval($_SESSION['empType']) : 3);
    if ($roleId != 1 && $roleId != 2 && !hasPermission('employee.edit')) {
        http_response_code(403);
        die("Security Error: Access Denied. Only HR/Admin can reject onboarding verification.");
    }

    $targetEmpCode = trim($_POST['target_employee_code'] ?? '');
    $rejectionReason = trim($_POST['rejection_reason'] ?? '');
    $verifierCode = $_SESSION['officeUserCode'];

    if (empty($rejectionReason)) {
        $_SESSION['verificationError'] = "Please provide a meaningful rejection reason.";
        header("Location: ../view/VerificationQueue.php?code=" . urlencode($targetEmpCode));
        exit();
    }

    if (!empty($targetEmpCode)) {
        $onboardingModel->rejectOnboarding($targetEmpCode, $verifierCode, $rejectionReason);
        logAuditEvent('ONBOARDING_REJECTED', "Rejected onboarding verification for employee $targetEmpCode. Reason: $rejectionReason");

        // Notify Employee
        $notificationModel->createNotification($targetEmpCode, 'ONBOARDING_REJECTED', 0, 'Profile Verification Rejected', "Your profile/document verification was rejected by HR. Reason: $rejectionReason. Please update details and resubmit.");

        $_SESSION['verificationSuccess'] = "Employee $targetEmpCode verification rejected with reason recorded.";
    }

    header("Location: ../view/VerificationQueue.php");
    exit();
}

// 4. Admin Verify or Reject Single Document (btnVerifyDocument / btnRejectDocument)
if (isset($_POST['btnVerifyDocument']) || isset($_POST['btnRejectDocument'])) {
    checkPermission('document.verify');

    $docId = intval($_POST['document_id'] ?? 0);
    $verifierCode = $_SESSION['officeUserCode'];

    if (isset($_POST['btnVerifyDocument'])) {
        $onboardingModel->updateDocumentStatus($docId, 'VERIFIED', $verifierCode);
        logAuditEvent('VERIFY_DOCUMENT', "Verified document ID $docId.");
        $_SESSION['docSuccess'] = "Document has been verified successfully.";
    } elseif (isset($_POST['btnRejectDocument'])) {
        $rejectionReason = trim($_POST['rejection_reason'] ?? 'Document not clear or invalid.');
        $onboardingModel->updateDocumentStatus($docId, 'REJECTED', $verifierCode, $rejectionReason);
        logAuditEvent('REJECT_DOCUMENT', "Rejected document ID $docId with remark: $rejectionReason.");
        $_SESSION['docSuccess'] = "Document marked as rejected with remarks.";
    }

    header("Location: ../view/EmployeeDocuments.php");
    exit();
}
?>
