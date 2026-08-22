<?php
/**
 * Kuberam Infotech - Secure Leave Supporting Document Viewer
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . "/../view/includes/security.php");
require_once(__DIR__ . "/../model/LeaveApplicationModel.php");

checkAuthenticated();

$appId = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($appId <= 0) {
    http_response_code(400);
    die("Invalid leave document request.");
}

$objLeaveApp = new LeaveApplication();
$res = $objLeaveApp->empLastApplicationInfo($appId);

if (!$res || mysqli_num_rows($res) === 0) {
    http_response_code(404);
    die("Leave application document not found.");
}

$appRow = mysqli_fetch_assoc($res);
$applicantCode = $appRow['lEmployeeCodeNumberWhoApply'];

// Enforce ownership check or Admin/Super Admin permission
if (!hasPermission('leave.view') && !isSuperAdmin()) {
    checkOwnership($applicantCode);
}

$relativePath = $appRow['lDocumentPath']; // e.g. uploads/leave_documents/leave_doc_...pdf
if (empty($relativePath)) {
    http_response_code(404);
    die("No supporting document uploaded for this application.");
}

$absolutePath = realpath(__DIR__ . "/../" . $relativePath);
$baseUploadDir = realpath(__DIR__ . "/../uploads");

// Path traversal guard
if (!$absolutePath || strpos($absolutePath, $baseUploadDir) !== 0 || !file_exists($absolutePath)) {
    http_response_code(404);
    die("Supporting document file does not exist on storage server.");
}

// Log audit event
logAuditEvent('VIEW_LEAVE_DOCUMENT', "Accessed supporting document for Leave Application Ref #$appId ($applicantCode).");

// Clear output buffers
if (ob_get_level()) {
    ob_end_clean();
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $absolutePath) ?: 'application/octet-stream';
finfo_close($finfo);

$fileName = basename($absolutePath);

header("Content-Type: " . $mime);
header("Content-Disposition: inline; filename=\"" . rawurlencode($fileName) . "\"");
header("Content-Length: " . filesize($absolutePath));
header("Cache-Control: private, max-age=3600, must-revalidate");
header("X-Content-Type-Options: nosniff");

readfile($absolutePath);
exit();
