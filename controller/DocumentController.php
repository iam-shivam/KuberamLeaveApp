<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . "/../view/includes/security.php");
require_once(__DIR__ . "/../model/OnboardingModel.php");

checkAuthenticated();

$docId = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($docId <= 0) {
    http_response_code(400);
    die("Invalid document request.");
}

$connObj = new Connection();
$con = $connObj->dbConnection();

$stmt = $con->prepare("SELECT * FROM `employee_documents` WHERE `id` = ? LIMIT 1");
$stmt->bind_param("i", $docId);
$stmt->execute();
$res = $stmt->get_result();

if (!$res || $res->num_rows === 0) {
    http_response_code(404);
    die("Document not found.");
}

$docRow = $res->fetch_assoc();
$docOwnerCode = $docRow['employee_code'];

// Enforce ownership check or Admin document view permission
checkOwnership($docOwnerCode);

$relativePath = $docRow['file_path']; // e.g. uploads/aadhaar/aadhaar_...pdf
$absolutePath = realpath(__DIR__ . "/../" . $relativePath);

// Path traversal guard
$baseUploadDir = realpath(__DIR__ . "/../uploads");
if (!$absolutePath || strpos($absolutePath, $baseUploadDir) !== 0 || !file_exists($absolutePath)) {
    http_response_code(404);
    die("Document file does not exist on storage server.");
}

// Log audit event
logAuditEvent('VIEW_DOCUMENT', "Accessed document ID $docId ($docOwnerCode).");

// Clear output buffers
if (ob_get_level()) {
    ob_end_clean();
}

$mime = !empty($docRow['mime_type']) ? $docRow['mime_type'] : 'application/octet-stream';
$fileName = basename($docRow['file_name']);

header("Content-Type: " . $mime);
header("Content-Disposition: inline; filename=\"" . rawurlencode($fileName) . "\"");
header("Content-Length: " . filesize($absolutePath));
header("Cache-Control: private, max-age=3600, must-revalidate");
header("X-Content-Type-Options: nosniff");

readfile($absolutePath);
exit();
