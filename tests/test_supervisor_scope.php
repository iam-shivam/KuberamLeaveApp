<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
$migration = file_get_contents($root . '/database/migration_reporting_manager_scope.sql');
$rbac = file_get_contents($root . '/model/RbacModel.php');
$employee = file_get_contents($root . '/model/EmployeeModel.php');
$leaveModel = file_get_contents($root . '/model/LeaveApplicationModel.php');
$leaveController = file_get_contents($root . '/controller/LeaveApplicationController.php');
$applications = file_get_contents($root . '/view/Applications.php');
$printView = file_get_contents($root . '/view/printApplicationForUser.php');
$passed = 0;
$failed = 0;

function checkSupervisorScope($description, $condition)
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

checkSupervisorScope('Migration adds one nullable reporting-manager self-reference', strpos($migration, '`reporting_manager_employee_code` VARCHAR(100) NULL') !== false);
checkSupervisorScope('Migration adds an indexed self foreign key without cascading employee deletion', strpos($migration, 'idx_employee_reporting_manager') !== false && strpos($migration, 'REFERENCES `employeeinfo` (`eEmployeeCodeNumber`) ON DELETE SET NULL') !== false);
checkSupervisorScope('Migration prevents self-manager assignments', strpos($migration, 'chk_employee_reporting_manager_not_self') !== false && strpos($migration, '`reporting_manager_employee_code` <> `eEmployeeCodeNumber`') !== false);
checkSupervisorScope('Migration is protected by information-schema existence checks', substr_count($migration, 'information_schema.') >= 3 && strpos($migration, 'PREPARE migration_stmt') !== false);
checkSupervisorScope('Migration configures a dedicated recommendation permission', strpos($migration, "'leave.recommend'") !== false && strpos($migration, "'SUPERVISOR'") !== false);

checkSupervisorScope('RBAC exposes one authoritative supervisor access method', strpos($rbac, 'function canSupervisorAccessEmployee(') !== false);
checkSupervisorScope('Supervisor scope requires an active actor and target', substr_count($rbac, '`eEmployeeVerification` = 1') >= 2);
checkSupervisorScope('Supervisor scope uses the explicit manager relationship', strpos($rbac, 'target.`reporting_manager_employee_code` = actor.`eEmployeeCodeNumber`') !== false);
checkSupervisorScope('Supervisor scope does not infer access from department', strpos($rbac, 'eDptId') === false && stripos($rbac, 'department') === false);
checkSupervisorScope('Generic scoped access routes supervisor checks through the authoritative method', strpos($rbac, 'return $this->canSupervisorAccessEmployee(') !== false);

checkSupervisorScope('Assignment writes require employee.edit', strpos($employee, "hasPermission(\$actingEmployeeCode, 'employee.edit')") !== false);
checkSupervisorScope('Assignment writes reject self and inactive managers', strpos($employee, "'self_manager'") !== false && strpos($employee, "'manager_inactive'") !== false);
checkSupervisorScope('Assignment changes use the existing audit infrastructure', strpos($employee, "'REPORTING_MANAGER_CHANGED'") !== false);

checkSupervisorScope('Recommendation queue obtains scope from RBAC', strpos($leaveModel, 'getScopedEmployeeCodes(') !== false && strpos($leaveModel, "'leave.recommend'") !== false);
checkSupervisorScope('Recommendation submission requires permission and employee scope', strpos($leaveController, "checkPermission('leave.recommend')") !== false && strpos($leaveController, "canAccessEmployeeInScope(\$applicantCode, 'leave.recommend', false)") !== false);
checkSupervisorScope('Queue passes the authenticated actor into its query', strpos($applications, 'getLeaveForRecomandation($actingEmployeeCode)') !== false);
checkSupervisorScope('Print view validates the requested record and centralized scope', strpos($printView, 'FILTER_VALIDATE_INT') !== false && strpos($printView, 'canAccessEmployeeInScope($applicationOwnerCode, $requiredPermission, false)') !== false);

echo "RESULT: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
