<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
$leaveModel = file_get_contents($root . '/model/LeaveApplicationModel.php');
$documentController = file_get_contents($root . '/controller/LeaveDocumentController.php');
$security = file_get_contents($root . '/view/includes/security.php');
$passed = 0;
$failed = 0;

function checkLeaveOwnership($description, $condition)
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

$employeeCondition = strpos($leaveModel, 'lEmployeeCodeNumberWhoApply` =');
$rejectedCondition = strpos($leaveModel, '(eld.`lIsApproved` = -1 OR eld.`lIsRecomanded` = -1)');
$whereAssembly = strpos($leaveModel, 'implode(" AND ", $conds)');

checkLeaveOwnership('Filtered history starts with an employee ownership condition', $employeeCondition !== false);
checkLeaveOwnership('Rejected states are grouped as one predicate', $rejectedCondition !== false);
checkLeaveOwnership('Ownership and status predicates are joined with AND', $whereAssembly !== false && $employeeCondition < $whereAssembly && $rejectedCondition < $whereAssembly);

$recordLoad = strpos($documentController, 'empLastApplicationInfo($appId)');
$ownershipCheck = strpos($documentController, 'checkOwnership($applicantCode, true)');
$fileResolution = strpos($documentController, 'realpath(');

checkLeaveOwnership('Leave documents load the owning application record', $recordLoad !== false);
checkLeaveOwnership('Leave document ownership is checked before file resolution', $ownershipCheck !== false && $fileResolution !== false && $recordLoad < $ownershipCheck && $ownershipCheck < $fileResolution);
checkLeaveOwnership('Leave document access does not use the broad leave.view permission', strpos($documentController, "hasPermission('leave.view')") === false);
checkLeaveOwnership('Ownership helper permits self access', strpos($security, 'hash_equals($actingEmployeeCode, $ownerEmployeeCode)') !== false);
checkLeaveOwnership('Cross-owner document access requires both document permissions', strpos($security, "hasPermission('document.view') && hasPermission('document.download')") !== false);
checkLeaveOwnership('Employee directory permission does not grant document access', strpos($security, "hasPermission('employee.view')") === false);
checkLeaveOwnership('Leave attachment access opts into direct-report scope', strpos($documentController, 'checkOwnership($applicantCode, true)') !== false);
checkLeaveOwnership('Private document access does not opt into supervisor scope', strpos(file_get_contents($root . '/controller/DocumentController.php'), 'checkOwnership($docOwnerCode, true)') === false);

echo "RESULT: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
