<?php
error_reporting(0);
ini_set('display_errors', '0');
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . "/../model/DbOperationModel.php");
require_once(__DIR__ . "/../model/LeaveCreditModel.php");

if (!isset($_SESSION['officeUserName'])) {
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

$empCode = isset($_GET['empCode']) ? trim($_GET['empCode']) : '';

if (empty($empCode)) {
    echo json_encode(['success' => false, 'message' => 'Employee code is required.']);
    exit();
}

$db = new DbOperation();
$conn = $db->getConnection();

$sql = "SELECT emp.eId, emp.eEmployeeCodeNumber, emp.eFirstName, emp.eLastName, 
               emp.eEmailAddress, emp.ePhoneNumberPersonal, emp.ePhoneNumberOffice, 
               emp.eEmployeeVerification, emp.onboarding_status, emp.eEmpType,
               IFNULL(dpt.dptName, 'Management / Unassigned') AS dptName, 
               IFNULL(desi.desiDesignationName, 'Administrator / Executive') AS desiDesignationName
        FROM employeeinfo emp 
        LEFT JOIN employeedepartment dpt ON emp.eDptId = dpt.dptId 
        LEFT JOIN employeedesignation desi ON emp.eDesignationId = desi.desiId 
        WHERE emp.eEmployeeCodeNumber = ? LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $empCode);
$stmt->execute();
$res = $stmt->get_result();

if (!$res || $res->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Employee not found.']);
    exit();
}

$emp = $res->fetch_assoc();

$objCred = new LeaveCreditModel();
$rawBalances = $objCred->getAllEmployeeBalances($empCode);

$formattedBalances = [];
foreach ($rawBalances as $b) {
    $formattedBalances[] = [
        'leave_name' => $b['leave_name'] ?? 'Leave',
        'leave_code' => $b['leave_code'] ?? 'LV',
        'total_credited' => floatval($b['total_credited']),
        'used_days' => floatval($b['used_days']),
        'available_balance' => floatval($b['available_balance'])
    ];
}

$userRoleId = $_SESSION['role_id'] ?? ($_SESSION['empType'] ?? 3);
$isSuperAdmin = ($userRoleId == 1);
$isAdmin = ($userRoleId == 2 || $isSuperAdmin);

$data = [
    'success' => true,
    'employee' => [
        'eId' => intval($emp['eId']),
        'eEmployeeCodeNumber' => $emp['eEmployeeCodeNumber'],
        'fullName' => trim($emp['eFirstName'] . ' ' . ($emp['eLastName'] ?? '')),
        'dptName' => $emp['dptName'],
        'desiDesignationName' => $emp['desiDesignationName'],
        'email' => $emp['eEmailAddress'] ?? 'N/A',
        'phone' => !empty($emp['ePhoneNumberPersonal']) ? $emp['ePhoneNumberPersonal'] : ($emp['ePhoneNumberOffice'] ?? 'N/A'),
        'eEmployeeVerification' => intval($emp['eEmployeeVerification']),
        'onboarding_status' => $emp['onboarding_status'] ?? 'INCOMPLETE',
        'eEmpType' => intval($emp['eEmpType'])
    ],
    'balances' => $formattedBalances,
    'canViewDocs' => $isAdmin
];

ob_clean();
header('Content-Type: application/json');
echo json_encode($data);
exit();
