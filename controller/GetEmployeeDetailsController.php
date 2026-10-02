<?php
error_reporting(0);
ini_set('display_errors', '0');
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/../view/includes/security.php');

function employeeDetailsResponse($statusCode, array $payload)
{
    if (ob_get_level()) {
        ob_clean();
    }

    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($payload);
    exit;
}

if (empty($_SESSION['isLogin']) || intval($_SESSION['isLogin']) !== 1 || empty($_SESSION['officeUserCode'])) {
    employeeDetailsResponse(401, ['success' => false, 'message' => 'Authentication required.']);
}

$empCode = isset($_GET['empCode']) ? trim($_GET['empCode']) : '';
if ($empCode === '' || strlen($empCode) > 64) {
    employeeDetailsResponse(400, ['success' => false, 'message' => 'A valid employee code is required.']);
}

$actingEmployeeCode = (string) $_SESSION['officeUserCode'];
$isSelf = hash_equals($actingEmployeeCode, $empCode);
$isSupervisorActor = isSupervisorUser($actingEmployeeCode);

try {
    $requiredPermission = $isSupervisorActor ? 'leave.recommend' : 'employee.view';
    if (!$isSelf && !canAccessEmployeeInScope($empCode, $requiredPermission, false)) {
        employeeDetailsResponse(403, ['success' => false, 'message' => 'Access denied.']);
    }

    require_once(__DIR__ . '/../model/DbOperationModel.php');
    require_once(__DIR__ . '/../model/LeaveCreditModel.php');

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
    $stmt->bind_param('s', $empCode);
    $stmt->execute();
    $res = $stmt->get_result();

    if (!$res || $res->num_rows === 0) {
        employeeDetailsResponse(404, ['success' => false, 'message' => 'Employee not found.']);
    }

    $emp = $res->fetch_assoc();
    $objCred = new LeaveCreditModel();
    $rawBalances = $objCred->getAllEmployeeBalances($empCode);

    $formattedBalances = [];
    foreach ($rawBalances as $balance) {
        $formattedBalances[] = [
            'leave_name' => $balance['leave_name'] ?? 'Leave',
            'leave_code' => $balance['leave_code'] ?? 'LV',
            'total_credited' => floatval($balance['total_credited']),
            'used_days' => floatval($balance['used_days']),
            'available_balance' => floatval($balance['available_balance']),
        ];
    }

    $canViewDocs = !$isSupervisorActor && hasPermission('document.view');
    employeeDetailsResponse(200, [
        'success' => true,
        'employee' => [
            'eId' => intval($emp['eId']),
            'eEmployeeCodeNumber' => $emp['eEmployeeCodeNumber'],
            'fullName' => trim($emp['eFirstName'] . ' ' . ($emp['eLastName'] ?? '')),
            'dptName' => $emp['dptName'],
            'desiDesignationName' => $emp['desiDesignationName'],
            'email' => $isSupervisorActor ? 'Not available' : ($emp['eEmailAddress'] ?? 'N/A'),
            'phone' => $isSupervisorActor ? 'Not available' : (!empty($emp['ePhoneNumberPersonal']) ? $emp['ePhoneNumberPersonal'] : ($emp['ePhoneNumberOffice'] ?? 'N/A')),
            'eEmployeeVerification' => intval($emp['eEmployeeVerification']),
            'onboarding_status' => $emp['onboarding_status'] ?? 'INCOMPLETE',
            'eEmpType' => intval($emp['eEmpType']),
        ],
        'balances' => $formattedBalances,
        'canViewDocs' => $canViewDocs,
    ]);
} catch (Throwable $e) {
    error_log('Employee details endpoint failed: ' . get_class($e));
    employeeDetailsResponse(503, ['success' => false, 'message' => 'Employee details are temporarily unavailable.']);
}
