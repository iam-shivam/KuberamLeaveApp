<?php

$projectRoot = dirname(__DIR__);
$service = file_get_contents($projectRoot . '/model/LeaveSubmissionService.php');
$controller = file_get_contents($projectRoot . '/controller/LeaveApplicationController.php');
$view = file_get_contents($projectRoot . '/view/LeaveApplication.php');
$migration = file_get_contents($projectRoot . '/database/migration_atomic_leave_submission.sql');
$worker = file_get_contents($projectRoot . '/tests/integration/leave_submission_worker.php');
$runner = file_get_contents($projectRoot . '/tests/integration/run_authorization_integration.php');

$passed = 0;
$failed = 0;

function checkAtomicSubmission($description, $condition)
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

checkAtomicSubmission('Controller routes final submission through the atomic service', strpos($controller, 'submissionService->submit(') !== false);
checkAtomicSubmission('Controller no longer inserts then discovers the latest application', strpos($controller, '->applyForLeave(') === false && strpos($controller, '->empLastApplicationId(') === false);
checkAtomicSubmission('Server generates a distinct business submission key for each reviewed draft', strpos($controller, "\$_SESSION['leaveSubmissionKey'] = bin2hex(random_bytes(32))") !== false);
checkAtomicSubmission('Browser retries carry a separate non-CSRF submission key', strpos($view, 'name="submission_key"') !== false && strpos($controller, "\$_SESSION['lastLeaveSubmission']") !== false);
checkAtomicSubmission('Submission key has a database uniqueness constraint', strpos($migration, 'uq_leave_submission_key') !== false && strpos($migration, 'UNIQUE KEY') !== false);
checkAtomicSubmission('Submission opens one explicit transaction', strpos($service, 'mysqli_begin_transaction($connection)') !== false);
checkAtomicSubmission('Submission uses fresh committed reads after waiting on the shared credit lock', strpos($service, 'SET TRANSACTION ISOLATION LEVEL READ COMMITTED') !== false);
checkAtomicSubmission('Submission locks employee before the shared credit row', strpos($service, 'lockEmployee(') < strpos($service, 'lockCreditRow('));
checkAtomicSubmission('Employee and credit resources use row locks', substr_count($service, 'FOR UPDATE') >= 2);
checkAtomicSubmission('Cross-type overlap is checked by employee rather than leave type', strpos($service, 'findOverlap($connection, $employeeCode, $fromDate, $toDate)') !== false);
checkAtomicSubmission('Reservation formula uses current balance minus pending and recommended days', strpos($service, 'getReservedBalance(') !== false && strpos($service, '$currentBalance - $reservedBefore') !== false);
checkAtomicSubmission('Authoritative chargeable days are recalculated in the transaction', strpos($service, 'calculateNetLeaveDays($connection, $fromDate, $toDate)') !== false);
checkAtomicSubmission('Application, history, and notification writes stay in the service', strpos($service, 'employeeleaveapplicationdetails') !== false && strpos($service, 'audit_logs') !== false && strpos($service, 'system_notifications') !== false);
checkAtomicSubmission('Transaction failures roll back all submission effects', strpos($service, 'mysqli_rollback($connection)') !== false);
checkAtomicSubmission('Transient lock conflicts use bounded transaction retries', strpos($service, '[1205, 1213]') !== false && strpos($service, 'min(3, intval($maxAttempts))') !== false);
checkAtomicSubmission('Failure injection is internal and absent from HTTP input', strpos($service, '$transactionHook') !== false && strpos($controller, 'fail-stage') === false);
checkAtomicSubmission('Submission worker refuses non-test database targets', strpos($worker, 'APP_ENV') !== false && strpos($worker, 'olma-authz-db-') !== false);
checkAtomicSubmission('Integration runner launches real submission workers', strpos($runner, 'startSubmissionWorker(') !== false && strpos($runner, 'runOverlappedSubmissionWorkers(') !== false);

echo "\nRESULT: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
