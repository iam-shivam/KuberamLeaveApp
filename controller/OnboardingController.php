<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . "/../view/includes/security.php");
require_once(__DIR__ . "/../model/OnboardingModel.php");
require_once(__DIR__ . "/../model/EmployeeModel.php");
require_once(__DIR__ . "/../model/vendorSwiftMailerModel.php");

checkAuthenticated();
verifyCsrfToken();

$empCode = $_SESSION['officeUserCode'];
$onboardingModel = new OnboardingModel();

// 1. Submit Onboarding Form (btnSubmitOnboarding)
if (isset($_POST['btnSubmitOnboarding'])) {
    $phonePersonal = trim($_POST['ePhoneNumberPersonal'] ?? '');
    $presentAddress = trim($_POST['ePresentAddress'] ?? '');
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

    // Save Bank Details
    $onboardingModel->saveBankDetails($empCode, $accountHolder, $bankName, $accountNumber, $ifscCode);

    // Process Aadhaar Upload if provided
    if (isset($_FILES['aadhaar_file']) && $_FILES['aadhaar_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['aadhaar_file'];
        $maxSize = 5 * 1024 * 1024; // 5 MB

        if ($file['size'] > $maxSize) {
            $_SESSION['onboardingError'] = "Aadhaar file size exceeds maximum limit of 5MB.";
            header("Location: ../view/Onboarding.php");
            exit();
        }

        $allowedExts = ['pdf', 'jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExts)) {
            $_SESSION['onboardingError'] = "Invalid file format. Allowed formats are PDF, JPG, JPEG, and PNG.";
            header("Location: ../view/Onboarding.php");
            exit();
        }

        // Server-side MIME validation
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png', 'image/pjpeg'];
        if (!in_array($mime, $allowedMimes)) {
            $_SESSION['onboardingError'] = "Security Warning: File content type validation failed.";
            header("Location: ../view/Onboarding.php");
            exit();
        }

        // Generate randomized secure filename
        $secureDir = __DIR__ . "/../uploads/aadhaar/";
        if (!file_exists($secureDir)) {
            @mkdir($secureDir, 0755, true);
        }

        $randomName = "aadhaar_" . bin2hex(random_bytes(16)) . "." . $ext;
        $targetPath = $secureDir . $randomName;

        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            $onboardingModel->saveDocument($empCode, 'AADHAAR', "uploads/aadhaar/" . $randomName, $file['name'], $file['size'], $mime);
        } else {
            $_SESSION['onboardingError'] = "Failed to store Aadhaar document securely. Please try again.";
            header("Location: ../view/Onboarding.php");
            exit();
        }
    } else {
        // Verify if employee already submitted Aadhaar
        $existingDocsRes = $onboardingModel->getEmployeeDocuments($empCode, 'AADHAAR');
        if (!$existingDocsRes || mysqli_num_rows($existingDocsRes) === 0) {
            $_SESSION['onboardingError'] = "Aadhaar Card document upload is mandatory for onboarding completion.";
            header("Location: ../view/Onboarding.php");
            exit();
        }
    }

    // Update Employee Onboarding Status to COMPLETED
    $onboardingModel->updateOnboardingStatus($empCode, 'COMPLETED');
    $_SESSION['onboarding_status'] = 'COMPLETED';

    logAuditEvent('EMPLOYEE_ONBOARDING_COMPLETED', "Employee $empCode successfully completed HR profile onboarding.");

    // Send Email Notification to HR / Configured Email
    try {
        $mailer = new Mailer();
        $hrEmail = defined('FROM_EMAIL') ? FROM_EMAIL : 'kuberaminfotech@gmail.com';
        $empName = isset($_SESSION['user_full_name']) ? $_SESSION['user_full_name'] : $empCode;
        $mailer->sendWelcomeEmail($hrEmail, $empName, $empCode, 'N/A (Onboarding Completed)');
    } catch (Exception $e) {
        // Email failure must not revert onboarding completion
    }

    $_SESSION['appSuccess'] = "Thank you! Your employee onboarding profile has been completed and submitted for HR review.";
    header("Location: ../view/LeaveApplication.php");
    exit();
}

// 2. Admin Verify or Reject Document (btnVerifyDocument / btnRejectDocument)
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
