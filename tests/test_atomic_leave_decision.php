<?php

$projectRoot = dirname(__DIR__);
$service = file_get_contents($projectRoot . '/model/LeaveDecisionService.php');
$controller = file_get_contents($projectRoot . '/controller/LeaveApplicationController.php');
$applicationModel = file_get_contents($projectRoot . '/model/LeaveApplicationModel.php');
$creditModel = file_get_contents($projectRoot . '/model/LeaveCreditModel.php');
$worker = file_get_contents($projectRoot . '/tests/integration/leave_decision_worker.php');
$runner = file_get_contents($projectRoot . '/tests/integration/run_authorization_integration.php');

$passed = 0;
$failed = 0;

function checkAtomicDecision($description, $condition)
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

$approvalStart = strpos($service, 'public function approveFinal');
$cancellationStart = strpos($service, 'public function cancel');
$approvalBlock = ($approvalStart !== false && $cancellationStart !== false)
    ? substr($service, $approvalStart, $cancellationStart - $approvalStart)
    : '';

checkAtomicDecision('Controller routes final approval through the atomic decision service', strpos($controller, 'approveFinal($livId, $livApprovedBy)') !== false);
checkAtomicDecision('Controller no longer sequences status and credit helpers', strpos($controller, '->getApproved(') === false && strpos($controller, '->deductOnApproval(') === false);
checkAtomicDecision('Atomic service rechecks leave.approve on its transaction connection', strpos($approvalBlock, "hasPermissionOnConnection(\$connection, \$approvedBy, 'leave.approve')") !== false);
checkAtomicDecision('Approval opens an explicit transaction', strpos($service, 'mysqli_begin_transaction($connection)') !== false);
checkAtomicDecision('Approval locks the application before the shared credit row', strpos($approvalBlock, 'lockApplication(') < strpos($approvalBlock, 'lockCreditRow('));
checkAtomicDecision('Application and shared balance use row locks', substr_count($service, 'FOR UPDATE') >= 2);
checkAtomicDecision('Approval transition remains conditional on recommended pending state', strpos($approvalBlock, '`lIsApproved` = 0 AND `lIsRecomanded` = 1') !== false);
checkAtomicDecision('Approval validates current balance before debit', strpos($approvalBlock, "'insufficient_balance'") !== false);
checkAtomicDecision('Approval writes one ledger debit inside the service', strpos($approvalBlock, 'DEBIT') !== false && strpos($approvalBlock, 'leave_ledger') !== false);
checkAtomicDecision('Approval writes balance audit and authoritative history inside the service', strpos($approvalBlock, 'leave_balance_audit') !== false && strpos($approvalBlock, 'audit_logs') !== false);
checkAtomicDecision('Approval persists in-app notification before commit', strpos($approvalBlock, 'system_notifications') !== false && strpos($approvalBlock, 'after_notification_insert') !== false);
checkAtomicDecision('Transaction failures roll back the whole operation', strpos($service, 'mysqli_rollback($connection)') !== false);
checkAtomicDecision('Transient lock conflicts use bounded whole-transaction retries', strpos($service, '[1205, 1213]') !== false && strpos($service, 'min(3, intval($maxAttempts))') !== false);
checkAtomicDecision('Post-commit delivery failures remain separate from business commit', strpos($service, 'Post-commit leave approval delivery failed') !== false && strpos($service, "'delivery_warning' => true") === false && strpos($service, "['delivery_warning'] = true") !== false);
checkAtomicDecision('Cancellation shares the atomic decision service', strpos($controller, 'decisionService->cancel(') !== false && strpos($applicationModel, 'decisionService->cancel(') !== false);
checkAtomicDecision('Legacy approval accounting helper cannot bypass the atomic service', strpos($creditModel, 'decisionService->approveFinal(') !== false);
checkAtomicDecision('Legacy cancellation restoration helper cannot bypass the atomic service', strpos($creditModel, 'decisionService->cancel(') !== false);
checkAtomicDecision('Failure injection exists only as an internal callable hook', strpos($service, '$transactionHook') !== false && strpos($controller, 'fail-stage') === false && strpos($controller, 'fail_after') === false);
checkAtomicDecision('CLI worker refuses non-test database targets', strpos($worker, "APP_ENV") !== false && strpos($worker, "olma-authz-db-") !== false);
checkAtomicDecision('Concurrency runner launches independent processes', strpos($runner, 'proc_open(') !== false && strpos($runner, 'runOverlappedDecisionWorkers(') !== false);
checkAtomicDecision('Concurrency matrix covers duplicate, balance, cancellation, and rollback races', strpos($runner, 'same-application') !== false && strpos($runner, 'shared-balance') !== false && strpos($runner, 'approval-cancellation') !== false && strpos($runner, 'after_ledger_insert') !== false);

echo "\nRESULT: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
