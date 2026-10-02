<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$source = file_get_contents(dirname(__DIR__) . '/controller/GetEmployeeDetailsController.php');
$passed = 0;
$failed = 0;

function checkEmployeeDetailsAuthorization($description, $condition)
{
    global $passed, $failed;

    if ($condition) {
        $passed++;
        echo "[PASS] {$description}\n";
        return;
    }

    $failed++;
    echo "[FAIL] {$description}\n";
}

$authenticationPosition = strpos($source, "empty(\$_SESSION['isLogin'])");
$modelPosition = strpos($source, "require_once(__DIR__ . '/../model/DbOperationModel.php')");

checkEmployeeDetailsAuthorization('Authentication is checked before database models load', $authenticationPosition !== false && $modelPosition !== false && $authenticationPosition < $modelPosition);
checkEmployeeDetailsAuthorization('Unauthenticated requests receive HTTP 401', strpos($source, 'employeeDetailsResponse(401') !== false);
checkEmployeeDetailsAuthorization('Target ownership uses the authenticated employee code', strpos($source, "\$_SESSION['officeUserCode']") !== false && strpos($source, 'hash_equals($actingEmployeeCode, $empCode)') !== false);
checkEmployeeDetailsAuthorization('Cross-employee access selects an explicit permission', strpos($source, "'employee.view'") !== false && strpos($source, "'leave.recommend'") !== false);
checkEmployeeDetailsAuthorization('Cross-employee access uses centralized employee scope', strpos($source, 'canAccessEmployeeInScope($empCode, $requiredPermission, false)') !== false);
checkEmployeeDetailsAuthorization('Denied cross-employee requests receive HTTP 403', strpos($source, 'employeeDetailsResponse(403') !== false);
checkEmployeeDetailsAuthorization('Role IDs do not broadly bypass record authorization', strpos($source, '$isAdmin') === false && strpos($source, 'role_id') === false);
checkEmployeeDetailsAuthorization('Employee lookup remains parameterized', strpos($source, 'WHERE emp.eEmployeeCodeNumber = ?') !== false && strpos($source, "bind_param('s', \$empCode)") !== false);
checkEmployeeDetailsAuthorization('Responses containing PII are marked no-store', strpos($source, "header('Cache-Control: no-store')") !== false);
checkEmployeeDetailsAuthorization('Supervisor contact data and private-document links are redacted', strpos($source, "'Not available'") !== false && strpos($source, '$canViewDocs = !$isSupervisorActor') !== false);

echo "RESULT: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
