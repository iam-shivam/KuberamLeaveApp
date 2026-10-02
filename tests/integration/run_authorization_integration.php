<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$projectRoot = dirname(__DIR__, 2);
$schemaFile = __DIR__ . '/authorization_schema.sql';
$fixturesFile = __DIR__ . '/authorization_fixtures.sql';
$reportingScopeFixturesFile = __DIR__ . '/authorization_reporting_scope_fixtures.sql';
$leaveAccountingFixturesFile = __DIR__ . '/leave_accounting_fixtures.sql';
$leaveSubmissionFixturesFile = __DIR__ . '/leave_submission_fixtures.sql';
$leaveDecisionWorkerFile = __DIR__ . '/leave_decision_worker.php';
$leaveSubmissionWorkerFile = __DIR__ . '/leave_submission_worker.php';
$reportingScopeMigrationFile = $projectRoot . '/database/migration_reporting_manager_scope.sql';
$leaveSubmissionMigrationFile = $projectRoot . '/database/migration_atomic_leave_submission.sql';
$baseUrl = rtrim((string) getenv('AUTHZ_TEST_BASE_URL'), '/');
$sessionPath = (string) getenv('AUTHZ_TEST_SESSION_PATH');
$appEnvironment = strtolower((string) getenv('APP_ENV'));
$dbHost = (string) getenv('DB_HOST');
$dbPort = filter_var(getenv('DB_PORT'), FILTER_VALIDATE_INT);
$dbName = (string) getenv('DB_NAME');
$dbUser = (string) getenv('DB_USER');
$dbPass = (string) getenv('DB_PASS');

if (!in_array($appEnvironment, ['test', 'testing'], true)) {
    fwrite(STDERR, "Refusing to run outside APP_ENV=test.\n");
    exit(2);
}

if ($dbHost !== '127.0.0.1' || $dbPort !== 43306) {
    fwrite(STDERR, "Refusing to run against a non-isolated database endpoint.\n");
    exit(2);
}

if ($dbName !== 'leaveapp_authz_test' || $dbUser !== 'leaveapp_test_runner' || $dbPass === '') {
    fwrite(STDERR, "Refusing to run against an unapproved database identity.\n");
    exit(2);
}

if (!preg_match('#^http://127\.0\.0\.1:\d+$#', $baseUrl)) {
    fwrite(STDERR, "Refusing to use a non-loopback HTTP target.\n");
    exit(2);
}

$runtimeRoot = realpath($projectRoot . '/.test-runtime');
$resolvedSessionPath = realpath($sessionPath);
if ($runtimeRoot === false || $resolvedSessionPath === false || strpos($resolvedSessionPath, $runtimeRoot . DIRECTORY_SEPARATOR) !== 0) {
    fwrite(STDERR, "Refusing to use a session path outside .test-runtime.\n");
    exit(2);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = new mysqli($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
$database->set_charset('utf8mb4');
$datadirResult = $database->query('SELECT @@datadir');
$datadirRow = $datadirResult->fetch_row();
$databaseDatadir = rtrim(str_replace('\\', '/', (string) ($datadirRow[0] ?? '')), '/');
if (strpos(basename($databaseDatadir), 'olma-authz-db-') !== 0) {
    fwrite(STDERR, "Refusing to reset a database without the disposable datadir marker.\n");
    exit(2);
}

session_save_path($sessionPath);
require_once($projectRoot . '/model/EmployeeModel.php');
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

function runSqlFile(mysqli $database, $path)
{
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('Unable to read SQL fixture file.');
    }

    $database->multi_query($sql);
    do {
        if ($result = $database->store_result()) {
            $result->free();
        }
    } while ($database->more_results() && $database->next_result());
}

function queryValue(mysqli $database, $sql)
{
    $result = $database->query($sql);
    $row = $result->fetch_row();
    return $row ? $row[0] : null;
}

function queryRow(mysqli $database, $sql)
{
    $result = $database->query($sql);
    $row = $result->fetch_assoc();
    return $row ?: null;
}

function writeRoleSession($sessionPath, array $identity)
{
    session_save_path($sessionPath);
    session_name('PHPSESSID');
    $sessionId = bin2hex(random_bytes(24));
    session_id($sessionId);
    session_start();
    $_SESSION = [
        'officeUserName' => $identity['code'],
        'officeUserCode' => $identity['code'],
        'isLogin' => 1,
        'empType' => $identity['emp_type'],
        'role_id' => $identity['role_id'],
        'onboarding_status' => 'COMPLETED',
        'requirePasswordChange' => 0,
        'last_activity' => time(),
        'LAST_ACTIVITY' => time(),
        'csrf_token' => bin2hex(random_bytes(32)),
    ];
    $csrfToken = $_SESSION['csrf_token'];
    session_write_close();

    return ['id' => $sessionId, 'csrf' => $csrfToken];
}

function httpRequest($baseUrl, $method, $path, $session = null, array $form = [])
{
    $curl = curl_init($baseUrl . $path);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
    ]);

    if ($session !== null) {
        curl_setopt($curl, CURLOPT_COOKIE, 'PHPSESSID=' . $session['id']);
    }

    if (strtoupper($method) === 'POST') {
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($form));
        curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    }

    $rawResponse = curl_exec($curl);
    if ($rawResponse === false) {
        $message = curl_error($curl);
        curl_close($curl);
        throw new RuntimeException('HTTP request failed: ' . $message);
    }

    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $headerSize = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    $headers = substr($rawResponse, 0, $headerSize);
    $body = substr($rawResponse, $headerSize);
    curl_close($curl);

    return ['status' => $status, 'headers' => $headers, 'body' => $body];
}

function startDecisionWorker($workerFile, $projectRoot, $operation, $applicationId, $actorCode, array $options = [])
{
    $command = [PHP_BINARY, $workerFile, $operation, (string) intval($applicationId), $actorCode];
    foreach ($options as $key => $value) {
        $command[] = '--' . $key . '=' . $value;
    }

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $process = proc_open($command, $descriptors, $pipes, $projectRoot);
    if (!is_resource($process)) {
        throw new RuntimeException('Unable to start the leave decision worker.');
    }

    fclose($pipes[0]);
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);
    return ['process' => $process, 'stdout' => $pipes[1], 'stderr' => $pipes[2]];
}

function startSubmissionWorker($workerFile, $projectRoot, $employeeCode, $submissionKey, array $draft, array $options = [])
{
    $encodedDraft = strtr(base64_encode(json_encode($draft, JSON_UNESCAPED_SLASHES)), '+/', '-_');
    $command = [PHP_BINARY, $workerFile, $employeeCode, $submissionKey, $encodedDraft];
    foreach ($options as $key => $value) {
        $command[] = '--' . $key . '=' . $value;
    }

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $process = proc_open($command, $descriptors, $pipes, $projectRoot);
    if (!is_resource($process)) {
        throw new RuntimeException('Unable to start the leave submission worker.');
    }

    fclose($pipes[0]);
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);
    return ['process' => $process, 'stdout' => $pipes[1], 'stderr' => $pipes[2]];
}

function decisionWorkerIsRunning(array $worker)
{
    $status = proc_get_status($worker['process']);
    return !empty($status['running']);
}

function finishDecisionWorker(array $worker, $timeoutSeconds = 20)
{
    $deadline = microtime(true) + $timeoutSeconds;
    $stdout = '';
    $stderr = '';
    $exitCode = null;

    while (true) {
        $stdout .= stream_get_contents($worker['stdout']);
        $stderr .= stream_get_contents($worker['stderr']);
        $status = proc_get_status($worker['process']);
        if (empty($status['running'])) {
            $exitCode = intval($status['exitcode']);
            break;
        }
        if (microtime(true) >= $deadline) {
            proc_terminate($worker['process']);
            $stderr .= 'Worker timeout.';
            $exitCode = 124;
            break;
        }
        usleep(20000);
    }

    $stdout .= stream_get_contents($worker['stdout']);
    $stderr .= stream_get_contents($worker['stderr']);
    fclose($worker['stdout']);
    fclose($worker['stderr']);
    $closeCode = proc_close($worker['process']);
    if ($exitCode === null || $exitCode < 0) {
        $exitCode = intval($closeCode);
    }

    $lines = preg_split('/\R/', trim($stdout));
    $lastLine = $lines ? end($lines) : '';
    $result = $lastLine !== '' ? json_decode($lastLine, true) : null;
    return [
        'exit_code' => $exitCode,
        'result' => is_array($result) ? $result : null,
        'stdout' => $stdout,
        'stderr' => $stderr,
    ];
}

function waitForDecisionMarker($markerPath, $timeoutSeconds = 10)
{
    $deadline = microtime(true) + $timeoutSeconds;
    while (!file_exists($markerPath)) {
        if (microtime(true) >= $deadline) {
            return false;
        }
        usleep(20000);
    }
    return true;
}

function runOverlappedDecisionWorkers(
    $workerFile,
    $projectRoot,
    $runtimePath,
    $name,
    array $firstSpec,
    array $secondSpec
) {
    $markerPath = $runtimePath . '/' . $name . '.locked';
    $releasePath = $runtimePath . '/' . $name . '.release';
    foreach ([$markerPath, $releasePath] as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }

    $firstOptions = $firstSpec['options'] ?? [];
    $firstOptions['pause-stage'] = $firstSpec['pause_stage'];
    $firstOptions['marker'] = $markerPath;
    $firstOptions['release'] = $releasePath;
    $firstWorker = startDecisionWorker(
        $workerFile,
        $projectRoot,
        $firstSpec['operation'],
        $firstSpec['application_id'],
        $firstSpec['actor'],
        $firstOptions
    );

    $markerObserved = waitForDecisionMarker($markerPath);
    $secondWorker = null;
    $overlapObserved = false;
    if ($markerObserved) {
        $secondWorker = startDecisionWorker(
            $workerFile,
            $projectRoot,
            $secondSpec['operation'],
            $secondSpec['application_id'],
            $secondSpec['actor'],
            $secondSpec['options'] ?? []
        );
        usleep(250000);
        $overlapObserved = decisionWorkerIsRunning($secondWorker);
    }

    file_put_contents($releasePath, 'release');
    $firstResult = finishDecisionWorker($firstWorker);
    $secondResult = $secondWorker === null ? null : finishDecisionWorker($secondWorker);

    foreach ([$markerPath, $releasePath] as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }

    return [
        'marker_observed' => $markerObserved,
        'overlap_observed' => $overlapObserved,
        'first' => $firstResult,
        'second' => $secondResult,
    ];
}

function runOverlappedSubmissionWorkers(
    $workerFile,
    $projectRoot,
    $runtimePath,
    $name,
    array $firstSpec,
    array $secondSpec
) {
    $markerPath = $runtimePath . '/' . $name . '.locked';
    $releasePath = $runtimePath . '/' . $name . '.release';
    foreach ([$markerPath, $releasePath] as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }

    $firstOptions = $firstSpec['options'] ?? [];
    $firstOptions['pause-stage'] = $firstSpec['pause_stage'];
    $firstOptions['marker'] = $markerPath;
    $firstOptions['release'] = $releasePath;
    $firstWorker = startSubmissionWorker(
        $workerFile,
        $projectRoot,
        $firstSpec['employee'],
        $firstSpec['submission_key'],
        $firstSpec['draft'],
        $firstOptions
    );

    $markerObserved = waitForDecisionMarker($markerPath);
    $secondWorker = null;
    $overlapObserved = false;
    if ($markerObserved) {
        $secondWorker = startSubmissionWorker(
            $workerFile,
            $projectRoot,
            $secondSpec['employee'],
            $secondSpec['submission_key'],
            $secondSpec['draft'],
            $secondSpec['options'] ?? []
        );
        usleep(250000);
        $overlapObserved = decisionWorkerIsRunning($secondWorker);
    }

    file_put_contents($releasePath, 'release');
    $firstResult = finishDecisionWorker($firstWorker);
    $secondResult = $secondWorker === null ? null : finishDecisionWorker($secondWorker);

    foreach ([$markerPath, $releasePath] as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }

    return [
        'marker_observed' => $markerObserved,
        'overlap_observed' => $overlapObserved,
        'first' => $firstResult,
        'second' => $secondResult,
    ];
}

function decisionEffectSnapshot(mysqli $database, $applicationId, $employeeCode, $leaveTypeId)
{
    $applicationId = intval($applicationId);
    $leaveTypeId = intval($leaveTypeId);
    $safeEmployee = $database->real_escape_string($employeeCode);
    $approvalReason = $database->real_escape_string('Leave Application Approved (Ref #' . $applicationId . ')');
    $cancellationReason = $database->real_escape_string('Approved Application Ref #' . $applicationId . ' Cancelled & Balance Restored');
    $approvalAuditPrefix = $database->real_escape_string('Application Ref #' . $applicationId . ' approved &');
    $cancellationAuditPrefix = $database->real_escape_string('Application Ref #' . $applicationId . ' cancelled &');
    $historyPrefix = $database->real_escape_string('Approved leave application #' . $applicationId . ' for employee ');

    return [
        'application' => queryRow($database, "SELECT * FROM `employeeleaveapplicationdetails` WHERE `lId` = {$applicationId} LIMIT 1"),
        'credit' => queryRow($database, "SELECT `total_credited`, `used_days`, `current_balance` FROM `leave_credits` WHERE `employee_code` = '{$safeEmployee}' AND `leave_type_id` = {$leaveTypeId} LIMIT 1"),
        'reserved' => floatval(queryValue($database, "SELECT COALESCE(SUM(`lTotalLeaveDays`), 0.00) FROM `employeeleaveapplicationdetails` WHERE `lEmployeeCodeNumberWhoApply` = '{$safeEmployee}' AND `lLeaveId` = {$leaveTypeId} AND (`lIsApproved` = 0 OR `lIsApproved` IS NULL) AND (`lIsRecomanded` IS NULL OR `lIsRecomanded` != -1)")),
        'approval_debits' => intval(queryValue($database, "SELECT COUNT(*) FROM `leave_ledger` WHERE `employee_code` = '{$safeEmployee}' AND `leave_type_id` = {$leaveTypeId} AND `transaction_type` = 'DEBIT' AND `reason` = '{$approvalReason}'")),
        'cancellation_credits' => intval(queryValue($database, "SELECT COUNT(*) FROM `leave_ledger` WHERE `employee_code` = '{$safeEmployee}' AND `leave_type_id` = {$leaveTypeId} AND `transaction_type` = 'CREDIT' AND `reason` = '{$cancellationReason}'")),
        'approval_balance_audits' => intval(queryValue($database, "SELECT COUNT(*) FROM `leave_balance_audit` WHERE `target_employee` = '{$safeEmployee}' AND `leave_type_id` = {$leaveTypeId} AND `action` = 'LEAVE_APPROVED_DEDUCTION' AND `details` LIKE '{$approvalAuditPrefix}%'")),
        'cancellation_balance_audits' => intval(queryValue($database, "SELECT COUNT(*) FROM `leave_balance_audit` WHERE `target_employee` = '{$safeEmployee}' AND `leave_type_id` = {$leaveTypeId} AND `action` = 'LEAVE_CANCELLED_RESTORE' AND `details` LIKE '{$cancellationAuditPrefix}%'")),
        'approval_history' => intval(queryValue($database, "SELECT COUNT(*) FROM `audit_logs` WHERE `action` = 'LEAVE_APPROVED' AND `description` LIKE '{$historyPrefix}%'")),
        'approval_notifications' => intval(queryValue($database, "SELECT COUNT(*) FROM `system_notifications` WHERE `recipient_code` = '{$safeEmployee}' AND `event_type` = 'LEAVE_APPROVED' AND `leave_application_id` = {$applicationId}")),
    ];
}

function sideEffectSnapshot(mysqli $database, $applicationId)
{
    $appId = intval($applicationId);
    $application = queryRow(
        $database,
        "SELECT * FROM `employeeleaveapplicationdetails` WHERE `lId` = {$appId} LIMIT 1"
    );
    $creditsResult = $database->query(
        "SELECT `employee_code`, `leave_type_id`, `total_credited`, `used_days`, `current_balance` FROM `leave_credits` ORDER BY `employee_code`, `leave_type_id`"
    );
    $credits = [];
    while ($credit = $creditsResult->fetch_assoc()) {
        $credits[] = $credit;
    }

    return [
        'application' => $application,
        'credits' => $credits,
        'ledger' => intval(queryValue($database, 'SELECT COUNT(*) FROM `leave_ledger`')),
        'balance_audit' => intval(queryValue($database, 'SELECT COUNT(*) FROM `leave_balance_audit`')),
        'notifications' => intval(queryValue($database, 'SELECT COUNT(*) FROM `system_notifications`')),
        'audit_logs' => intval(queryValue($database, 'SELECT COUNT(*) FROM `audit_logs`')),
    ];
}

function findFutureWeekday($startDate, $offset)
{
    $date = new DateTimeImmutable($startDate);
    if ($offset > 0) {
        $date = $date->modify('+' . intval($offset) . ' days');
    }
    while (intval($date->format('N')) >= 6) {
        $date = $date->modify('+1 day');
    }
    return $date->format('Y-m-d');
}

$passed = 0;
$failed = 0;
$matrix = [];
$blocked = [
    'Employee draft edit/delete are NOT RUN: the UI posts btnUserLeaveApplicationUpdate but the controller has no handler, and no employee draft delete route exists.',
    'Reporting-manager maintenance UI is NOT RUN: assignment remains an authorized HR/data-owner operation through the validated backend method or controlled migration process.',
];

function recordCheck($description, $condition, $detail = '')
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$description}\n";
        return;
    }

    $failed++;
    $suffix = $detail === '' ? '' : ' -- ' . $detail;
    echo "[FAIL] {$description}{$suffix}\n";
}

function addMatrixRow($role, $action, $expected, $actual)
{
    global $matrix;
    $matrix[] = [$role, $action, $expected, $actual];
}

runSqlFile($database, $schemaFile);
runSqlFile($database, $fixturesFile);
$submissionColumnCountBeforeMigration = intval(queryValue($database, "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'employeeleaveapplicationdetails' AND column_name = 'lSubmissionKey'"));
runSqlFile($database, $leaveSubmissionMigrationFile);
runSqlFile($database, $leaveSubmissionMigrationFile);
$employeeCountBeforeMigration = intval(queryValue($database, 'SELECT COUNT(*) FROM `employeeinfo`'));
runSqlFile($database, $reportingScopeMigrationFile);
$employeeCountAfterMigration = intval(queryValue($database, 'SELECT COUNT(*) FROM `employeeinfo`'));
runSqlFile($database, $reportingScopeMigrationFile);
runSqlFile($database, $reportingScopeFixturesFile);

$syntheticLoginPassword = 'Synthetic-Login-Only-2026!';
$syntheticLoginHash = password_hash($syntheticLoginPassword, PASSWORD_DEFAULT);
$loginFixtureStatement = $database->prepare("UPDATE `employeeinfo` SET `ePassword` = ?, `eLastLogin` = NOW() WHERE `eEmployeeCodeNumber` = 'EMP-U-TEST'");
$loginFixtureStatement->bind_param('s', $syntheticLoginHash);
$loginFixtureStatement->execute();
$loginFixtureStatement->close();

session_save_path($sessionPath);
session_name('PHPSESSID');
session_id(bin2hex(random_bytes(24)));
session_start();
require_once($projectRoot . '/model/LoginModel.php');
$syntheticLogin = new Login();
$syntheticLogin->dbUserQuery('EMP-U-TEST', $syntheticLoginPassword);
$syntheticLoginSession = [
    'id' => session_id(),
    'csrf' => (string) ($_SESSION['csrf_token'] ?? ''),
];
$syntheticLoginPassed = $syntheticLogin->officeUserIsFound == 1
    && ($_SESSION['officeUserCode'] ?? '') === 'EMP-U-TEST'
    && intval($_SESSION['isLogin'] ?? 0) === 1
    && $syntheticLoginSession['csrf'] !== '';
session_write_close();

$attachmentFiles = [
    $projectRoot . '/uploads/leave_documents/authz-employee-a.txt' => 'synthetic leave document employee A',
    $projectRoot . '/uploads/leave_documents/authz-employee-b.txt' => 'synthetic leave document employee B',
    $projectRoot . '/uploads/aadhaar/authz-employee-a.txt' => 'synthetic private document employee A',
    $projectRoot . '/uploads/aadhaar/authz-employee-b.txt' => 'synthetic private document employee B',
];

foreach ($attachmentFiles as $path => $content) {
    $directory = dirname($path);
    if (!is_dir($directory)) {
        mkdir($directory, 0755, true);
    }
    file_put_contents($path, $content);
}

register_shutdown_function(function () use ($attachmentFiles) {
    foreach (array_keys($attachmentFiles) as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }
});

$decisionRuntimePath = $projectRoot . '/.test-runtime/leave-decisions';
if (!is_dir($decisionRuntimePath) && !mkdir($decisionRuntimePath, 0755, true)) {
    throw new RuntimeException('Unable to create the leave decision synchronization directory.');
}
register_shutdown_function(function () use ($decisionRuntimePath) {
    foreach (glob($decisionRuntimePath . '/*') ?: [] as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }
    if (is_dir($decisionRuntimePath)) {
        rmdir($decisionRuntimePath);
    }
});

$sessions = [
    'super' => writeRoleSession($sessionPath, ['code' => 'SA-TEST-001', 'emp_type' => 1, 'role_id' => 1]),
    'hr' => writeRoleSession($sessionPath, ['code' => 'HR-TEST-001', 'emp_type' => 2, 'role_id' => 2]),
    'supervisor_a' => writeRoleSession($sessionPath, ['code' => 'SUP-TEST-001', 'emp_type' => 4, 'role_id' => 4]),
    'supervisor_b' => writeRoleSession($sessionPath, ['code' => 'SUP-B-TEST', 'emp_type' => 4, 'role_id' => 4]),
    'employee_a' => writeRoleSession($sessionPath, ['code' => 'EMP-A-TEST', 'emp_type' => 3, 'role_id' => 3]),
    'employee_b' => writeRoleSession($sessionPath, ['code' => 'EMP-B-TEST', 'emp_type' => 3, 'role_id' => 3]),
];

recordCheck('Synthetic employee login establishes the authenticated session safely', $syntheticLoginPassed);
$syntheticLogoutResponse = httpRequest($baseUrl, 'POST', '/controller/LogoutController.php', $syntheticLoginSession, [
    'csrf_token' => $syntheticLoginSession['csrf'],
]);
$syntheticPostLogoutResponse = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=EMP-U-TEST', $syntheticLoginSession);
recordCheck('Authenticated logout destroys the session and denies subsequent protected access', $syntheticLogoutResponse['status'] === 303 && $syntheticPostLogoutResponse['status'] === 401, 'HTTP ' . $syntheticLogoutResponse['status'] . '/' . $syntheticPostLogoutResponse['status']);

recordCheck('Existing synthetic employees survive the reporting-scope migration', $employeeCountBeforeMigration === 8 && $employeeCountAfterMigration === 8);
recordCheck('Fixture set contains only eight synthetic identities', intval(queryValue($database, 'SELECT COUNT(*) FROM `employeeinfo`')) === 8);
recordCheck('Fixture email addresses use the reserved invalid domain', intval(queryValue($database, "SELECT COUNT(*) FROM `employeeinfo` WHERE `eEmailAddress` NOT LIKE '%@example.invalid'")) === 0);
recordCheck('Reporting-manager column is nullable', queryValue($database, "SELECT `IS_NULLABLE` FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'employeeinfo' AND column_name = 'reporting_manager_employee_code'") === 'YES');
recordCheck('Reporting-manager index exists once after migration rerun', intval(queryValue($database, "SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'employeeinfo' AND index_name = 'idx_employee_reporting_manager'")) === 1);
recordCheck('Reporting-manager foreign key exists once after migration rerun', intval(queryValue($database, "SELECT COUNT(*) FROM information_schema.key_column_usage WHERE table_schema = DATABASE() AND table_name = 'employeeinfo' AND column_name = 'reporting_manager_employee_code' AND referenced_table_name = 'employeeinfo' AND referenced_column_name = 'eEmployeeCodeNumber'")) === 1);
recordCheck('Reporting-manager deletion rule preserves employees by clearing the assignment', queryValue($database, "SELECT `DELETE_RULE` FROM information_schema.referential_constraints WHERE constraint_schema = DATABASE() AND table_name = 'employeeinfo' AND constraint_name = 'fk_employee_reporting_manager'") === 'SET NULL');
recordCheck('Self-manager database constraint exists once after migration rerun', intval(queryValue($database, "SELECT COUNT(*) FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'employeeinfo' AND constraint_name = 'chk_employee_reporting_manager_not_self' AND constraint_type = 'CHECK'")) === 1);
recordCheck('Submission-key migration is rerunnable without duplicating the column', $submissionColumnCountBeforeMigration === 1 && intval(queryValue($database, "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'employeeleaveapplicationdetails' AND column_name = 'lSubmissionKey'")) === 1);
recordCheck('Submission-key unique index exists once after migration rerun', intval(queryValue($database, "SELECT COUNT(DISTINCT index_name) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'employeeleaveapplicationdetails' AND index_name = 'uq_leave_submission_key'")) === 1);
recordCheck('Recommendation permission is configured for super admin, HR, and supervisor roles', intval(queryValue($database, "SELECT COUNT(*) FROM role_permissions rp JOIN roles r ON r.role_id = rp.role_id JOIN permissions p ON p.permission_id = rp.permission_id WHERE r.role_key IN ('SUPER_ADMIN', 'ADMIN', 'SUPERVISOR') AND p.permission_key = 'leave.recommend'")) === 3);
recordCheck('Two A reports and one B report have explicit direct managers', intval(queryValue($database, "SELECT COUNT(*) FROM employeeinfo target JOIN employeeinfo manager ON manager.eEmployeeCodeNumber = target.reporting_manager_employee_code WHERE (manager.eEmployeeCodeNumber = 'SUP-TEST-001' AND target.eEmployeeCodeNumber IN ('EMP-A-TEST', 'EMP-A2-TEST')) OR (manager.eEmployeeCodeNumber = 'SUP-B-TEST' AND target.eEmployeeCodeNumber = 'EMP-B-TEST')")) === 3);
recordCheck('Unassigned employee has no reporting manager', queryValue($database, "SELECT reporting_manager_employee_code FROM employeeinfo WHERE eEmployeeCodeNumber = 'EMP-U-TEST'") === null);

$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=EMP-A-TEST');
recordCheck('Unauthenticated employee-details request returns 401', $response['status'] === 401, 'HTTP ' . $response['status']);

$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=EMP-A-TEST', $sessions['employee_a']);
$payload = json_decode($response['body'], true);
recordCheck('Employee A can access their own employee record', $response['status'] === 200 && ($payload['employee']['eEmployeeCodeNumber'] ?? '') === 'EMP-A-TEST', 'HTTP ' . $response['status']);
addMatrixRow('Employee A', 'Own profile API', 'ALLOW', $response['status']);

$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=EMP-B-TEST', $sessions['employee_a']);
recordCheck('Employee A cannot access Employee B private profile data', $response['status'] === 403 && strpos($response['body'], 'EMP-B-TEST') === false, 'HTTP ' . $response['status']);
addMatrixRow('Employee A', 'Employee B profile API', 'DENY', $response['status']);

$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=EMP-B-TEST', $sessions['employee_b']);
recordCheck('Employee B can access their own employee record', $response['status'] === 200, 'HTTP ' . $response['status']);
addMatrixRow('Employee B', 'Own profile API', 'ALLOW', $response['status']);

$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=EMP-A-TEST', $sessions['employee_b']);
recordCheck('Employee B cannot access Employee A private profile data', $response['status'] === 403, 'HTTP ' . $response['status']);
addMatrixRow('Employee B', 'Employee A profile API', 'DENY', $response['status']);

$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=EMP-B-TEST', $sessions['hr']);
recordCheck('HR can access an employee record with employee.view', $response['status'] === 200, 'HTTP ' . $response['status']);
addMatrixRow('HR / Admin', 'Employee profile API', 'ALLOW', $response['status']);

$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=EMP-B-TEST', $sessions['super']);
recordCheck('Super admin can access an employee record with configured permission', $response['status'] === 200, 'HTTP ' . $response['status']);
addMatrixRow('Super Admin', 'Employee profile API', 'ALLOW', $response['status']);

$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=EMP-A-TEST', $sessions['supervisor_a']);
$payload = json_decode($response['body'], true);
recordCheck('Supervisor A can access direct-report Employee A1 with contact details redacted', $response['status'] === 200 && ($payload['employee']['eEmployeeCodeNumber'] ?? '') === 'EMP-A-TEST' && ($payload['employee']['email'] ?? '') === 'Not available' && empty($payload['canViewDocs']), 'HTTP ' . $response['status']);
addMatrixRow('Supervisor A', 'Employee A1 profile API', 'ALLOW', $response['status']);

$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=EMP-A2-TEST', $sessions['supervisor_a']);
recordCheck('Supervisor A can access direct-report Employee A2', $response['status'] === 200, 'HTTP ' . $response['status']);

$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=EMP-B-TEST', $sessions['supervisor_a']);
recordCheck('Supervisor A cannot access unrelated Employee B1 despite the same department', $response['status'] === 403 && strpos($response['body'], 'EMP-B-TEST') === false, 'HTTP ' . $response['status']);
addMatrixRow('Supervisor A', 'Same-department Employee B1 profile API', 'DENY', $response['status']);

$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=EMP-U-TEST', $sessions['supervisor_a']);
recordCheck('Supervisor A cannot access an unassigned employee', $response['status'] === 403, 'HTTP ' . $response['status']);

$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=EMP-B-TEST', $sessions['supervisor_b']);
recordCheck('Supervisor B can access direct-report Employee B1', $response['status'] === 200, 'HTTP ' . $response['status']);
addMatrixRow('Supervisor B', 'Employee B1 profile API', 'ALLOW', $response['status']);

$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=EMP-A2-TEST', $sessions['supervisor_b']);
recordCheck('Supervisor B cannot access unrelated Employee A2 in the same department', $response['status'] === 403, 'HTTP ' . $response['status']);
addMatrixRow('Supervisor B', 'Same-department Employee A2 profile API', 'DENY', $response['status']);

$response = httpRequest($baseUrl, 'GET', '/view/Applications.php', $sessions['supervisor_a']);
recordCheck('Supervisor A recommendation queue contains only A1 and A2 direct reports', $response['status'] === 200 && strpos($response['body'], 'leaveAppModal_1011') !== false && strpos($response['body'], 'leaveAppModal_1201') !== false && strpos($response['body'], 'leaveAppModal_2011') === false && strpos($response['body'], 'leaveAppModal_3001') === false && strpos($response['body'], 'leaveAppModal_5001') === false, 'HTTP ' . $response['status']);
addMatrixRow('Supervisor A', 'Recommendation queue', 'A1/A2 ONLY', $response['status']);

$response = httpRequest($baseUrl, 'GET', '/view/Applications.php', $sessions['supervisor_b']);
recordCheck('Supervisor B recommendation queue contains only B1 direct reports', $response['status'] === 200 && strpos($response['body'], 'leaveAppModal_2011') !== false && strpos($response['body'], 'leaveAppModal_1011') === false && strpos($response['body'], 'leaveAppModal_1201') === false && strpos($response['body'], 'leaveAppModal_3001') === false, 'HTTP ' . $response['status']);
addMatrixRow('Supervisor B', 'Recommendation queue', 'B1 ONLY', $response['status']);

$response = httpRequest($baseUrl, 'GET', '/view/printApplicationForUser.php?id=1011', $sessions['supervisor_a']);
recordCheck('Supervisor A can open and print a direct-report leave detail', $response['status'] === 200 && strpos($response['body'], 'EmployeeA1') !== false, 'HTTP ' . $response['status']);
$response = httpRequest($baseUrl, 'GET', '/view/printApplicationForUser.php?id=2011', $sessions['supervisor_a']);
recordCheck('Supervisor A cannot print unrelated Employee B1 leave detail', $response['status'] === 403 && strpos($response['body'], 'EMP-B-TEST') === false, 'HTTP ' . $response['status']);
$response = httpRequest($baseUrl, 'GET', '/view/printApplicationForUser.php?id=2011', $sessions['supervisor_b']);
recordCheck('Supervisor B can open and print direct-report Employee B1 leave detail', $response['status'] === 200 && strpos($response['body'], 'EmployeeB1') !== false, 'HTTP ' . $response['status']);
$response = httpRequest($baseUrl, 'GET', '/view/printApplicationForUser.php?id=3001', $sessions['supervisor_b']);
recordCheck('Supervisor B cannot print an unassigned employee leave detail', $response['status'] === 403, 'HTTP ' . $response['status']);

$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php', $sessions['employee_a']);
recordCheck('Missing employee identifier returns 400', $response['status'] === 400, 'HTTP ' . $response['status']);
$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=' . str_repeat('X', 65), $sessions['employee_a']);
recordCheck('Oversized employee identifier returns 400', $response['status'] === 400, 'HTTP ' . $response['status']);
$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=12345', $sessions['employee_a']);
recordCheck('Manipulated numeric employee identifier reveals no record', $response['status'] === 403 || $response['status'] === 404, 'HTTP ' . $response['status']);
$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=' . rawurlencode("EMP-A-TEST' OR '1'='1"), $sessions['employee_a']);
recordCheck('Manipulated string employee identifier reveals no record', $response['status'] === 403 || $response['status'] === 404, 'HTTP ' . $response['status']);

$response = httpRequest($baseUrl, 'GET', '/view/UserProfile.php', $sessions['employee_a']);
recordCheck('Employee A can load their own profile page', $response['status'] === 200 && strpos($response['body'], 'Synthetic EmployeeA') !== false && strpos($response['body'], 'Synthetic EmployeeB') === false, 'HTTP ' . $response['status']);

$employeeAPhoneBefore = queryValue($database, "SELECT `ePhoneNumberPersonal` FROM `employeeinfo` WHERE `eEmployeeCodeNumber` = 'EMP-A-TEST'");
$employeeBPhoneBefore = queryValue($database, "SELECT `ePhoneNumberPersonal` FROM `employeeinfo` WHERE `eEmployeeCodeNumber` = 'EMP-B-TEST'");
$response = httpRequest($baseUrl, 'POST', '/controller/UserController.php', $sessions['employee_a'], [
    'csrf_token' => $sessions['employee_a']['csrf'],
    'btnUserInfoUpdate' => '1',
    'employee_code' => 'EMP-B-TEST',
    'userPersonalPhoneNumber' => '9000099999',
    'userPresentAddress' => 'Synthetic Updated Address A',
    'userPassword' => '',
]);
$employeeAPhoneAfter = queryValue($database, "SELECT `ePhoneNumberPersonal` FROM `employeeinfo` WHERE `eEmployeeCodeNumber` = 'EMP-A-TEST'");
$employeeBPhoneAfter = queryValue($database, "SELECT `ePhoneNumberPersonal` FROM `employeeinfo` WHERE `eEmployeeCodeNumber` = 'EMP-B-TEST'");
recordCheck('Profile update ignores a manipulated target employee identifier', $response['status'] === 302 && $employeeAPhoneAfter === '9000099999' && $employeeBPhoneAfter === $employeeBPhoneBefore && $employeeAPhoneBefore !== $employeeAPhoneAfter, 'HTTP ' . $response['status']);

$profileSnapshot = [$employeeAPhoneAfter, $employeeBPhoneAfter];
$response = httpRequest($baseUrl, 'POST', '/controller/UserController.php', $sessions['employee_a'], [
    'btnUserInfoUpdate' => '1',
    'userPersonalPhoneNumber' => '9000088888',
    'userPresentAddress' => 'CSRF should block this update',
]);
$profileAfterMissingCsrf = [
    queryValue($database, "SELECT `ePhoneNumberPersonal` FROM `employeeinfo` WHERE `eEmployeeCodeNumber` = 'EMP-A-TEST'"),
    queryValue($database, "SELECT `ePhoneNumberPersonal` FROM `employeeinfo` WHERE `eEmployeeCodeNumber` = 'EMP-B-TEST'"),
];
recordCheck('Missing CSRF blocks profile changes with no side effect', $response['status'] === 403 && $profileSnapshot === $profileAfterMissingCsrf, 'HTTP ' . $response['status']);

$response = httpRequest($baseUrl, 'GET', '/view/LeaveApplication.php?status=REJECTED', $sessions['employee_a']);
recordCheck('Employee A rejected history includes only Employee A request IDs', $response['status'] === 200 && strpos($response['body'], '#1004') !== false && strpos($response['body'], '#2003') === false, 'HTTP ' . $response['status']);
$response = httpRequest($baseUrl, 'GET', '/view/LeaveApplication.php?status=REJECTED', $sessions['employee_b']);
recordCheck('Employee B rejected history includes only Employee B request IDs', $response['status'] === 200 && strpos($response['body'], '#2003') !== false && strpos($response['body'], '#1004') === false, 'HTTP ' . $response['status']);

$auditBeforeDeniedDocument = intval(queryValue($database, 'SELECT COUNT(*) FROM `audit_logs`'));
$response = httpRequest($baseUrl, 'GET', '/controller/LeaveDocumentController.php?id=1005', $sessions['employee_a']);
recordCheck('Employee A can download their own leave attachment', $response['status'] === 200 && strpos($response['body'], 'employee A') !== false, 'HTTP ' . $response['status']);
$response = httpRequest($baseUrl, 'GET', '/controller/LeaveDocumentController.php?id=2005', $sessions['employee_a']);
recordCheck('Employee A cannot download Employee B leave attachment', $response['status'] === 403 || $response['status'] === 404, 'HTTP ' . $response['status']);
recordCheck('Denied leave attachment access creates no success audit entry', intval(queryValue($database, 'SELECT COUNT(*) FROM `audit_logs`')) === $auditBeforeDeniedDocument + 1);
addMatrixRow('Employee A', 'Employee B leave attachment', 'DENY', $response['status']);

$response = httpRequest($baseUrl, 'GET', '/controller/DocumentController.php?id=501', $sessions['employee_a']);
recordCheck('Employee A can download their own private employee document', $response['status'] === 200 && strpos($response['body'], 'employee A') !== false, 'HTTP ' . $response['status']);
$auditBeforePrivateDenial = intval(queryValue($database, 'SELECT COUNT(*) FROM `audit_logs`'));
$response = httpRequest($baseUrl, 'GET', '/controller/DocumentController.php?id=502', $sessions['employee_a']);
recordCheck('Employee A cannot download Employee B private employee document', $response['status'] === 403 || $response['status'] === 404, 'HTTP ' . $response['status']);
recordCheck('Denied private document access creates no success audit entry', intval(queryValue($database, 'SELECT COUNT(*) FROM `audit_logs`')) === $auditBeforePrivateDenial);
addMatrixRow('Employee A', 'Employee B private document', 'DENY', $response['status']);

$response = httpRequest($baseUrl, 'GET', '/controller/LeaveDocumentController.php?id=2005', $sessions['employee_b']);
recordCheck('Employee B can download their own leave attachment', $response['status'] === 200 && strpos($response['body'], 'employee B') !== false, 'HTTP ' . $response['status']);
$response = httpRequest($baseUrl, 'GET', '/controller/DocumentController.php?id=502', $sessions['employee_b']);
recordCheck('Employee B can download their own private employee document', $response['status'] === 200 && strpos($response['body'], 'employee B') !== false, 'HTTP ' . $response['status']);

$response = httpRequest($baseUrl, 'GET', '/controller/DocumentController.php?id=502', $sessions['hr']);
recordCheck('HR can access a private document with configured document permissions', $response['status'] === 200, 'HTTP ' . $response['status']);
addMatrixRow('HR / Admin', 'Employee private document', 'ALLOW', $response['status']);

$database->query("INSERT INTO `user_permissions` (`employee_code`, `permission_id`, `is_granted`) VALUES ('HR-TEST-001', 15, 0)");
$response = httpRequest($baseUrl, 'GET', '/controller/DocumentController.php?id=502', $sessions['hr']);
recordCheck('Explicit document.download denial overrides HR role access', $response['status'] === 403 || $response['status'] === 404, 'HTTP ' . $response['status']);
$database->query("DELETE FROM `user_permissions` WHERE `employee_code` = 'HR-TEST-001' AND `permission_id` = 15");

$response = httpRequest($baseUrl, 'GET', '/controller/DocumentController.php?id=502', $sessions['super']);
recordCheck('Super admin document access follows configured document permissions', $response['status'] === 200, 'HTTP ' . $response['status']);
addMatrixRow('Super Admin', 'Employee private document', 'ALLOW', $response['status']);

$database->query("INSERT INTO `user_permissions` (`employee_code`, `permission_id`, `is_granted`) VALUES ('SA-TEST-001', 15, 0)");
$response = httpRequest($baseUrl, 'GET', '/controller/DocumentController.php?id=502', $sessions['super']);
recordCheck('Explicit document.download denial also applies to super admin', $response['status'] === 403 || $response['status'] === 404, 'HTTP ' . $response['status']);
$database->query("DELETE FROM `user_permissions` WHERE `employee_code` = 'SA-TEST-001' AND `permission_id` = 15");

$response = httpRequest($baseUrl, 'GET', '/controller/LeaveDocumentController.php?id=1005', $sessions['supervisor_a']);
recordCheck('Supervisor A leave attachment access fails closed without document permissions', $response['status'] === 403 || $response['status'] === 404, 'HTTP ' . $response['status']);
$response = httpRequest($baseUrl, 'GET', '/controller/DocumentController.php?id=501', $sessions['supervisor_a']);
recordCheck('Supervisor A private employee document access remains denied', $response['status'] === 403 || $response['status'] === 404, 'HTTP ' . $response['status']);
addMatrixRow('Supervisor A', 'Employee private document', 'DENY', $response['status']);

$database->query("INSERT INTO `user_permissions` (`employee_code`, `permission_id`, `is_granted`) VALUES ('SUP-TEST-001', 12, 1), ('SUP-TEST-001', 15, 1), ('SUP-B-TEST', 12, 1), ('SUP-B-TEST', 15, 1)");
$response = httpRequest($baseUrl, 'GET', '/controller/LeaveDocumentController.php?id=1005', $sessions['supervisor_a']);
recordCheck('Supervisor A can access an explicitly permitted direct-report leave attachment', $response['status'] === 200 && strpos($response['body'], 'employee A') !== false, 'HTTP ' . $response['status']);
$auditBeforeSupervisorADenial = intval(queryValue($database, 'SELECT COUNT(*) FROM `audit_logs`'));
$response = httpRequest($baseUrl, 'GET', '/controller/LeaveDocumentController.php?id=2005', $sessions['supervisor_a']);
recordCheck('Supervisor A cannot use document permissions for unrelated Employee B1 attachment', $response['status'] === 403 || $response['status'] === 404, 'HTTP ' . $response['status']);
recordCheck('Denied Supervisor A attachment access creates no success audit entry', intval(queryValue($database, 'SELECT COUNT(*) FROM `audit_logs`')) === $auditBeforeSupervisorADenial);
$response = httpRequest($baseUrl, 'GET', '/controller/DocumentController.php?id=501', $sessions['supervisor_a']);
recordCheck('Supervisor A cannot use leave-document scope for private onboarding documents', $response['status'] === 403 || $response['status'] === 404, 'HTTP ' . $response['status']);

$response = httpRequest($baseUrl, 'GET', '/controller/LeaveDocumentController.php?id=2005', $sessions['supervisor_b']);
recordCheck('Supervisor B can access an explicitly permitted direct-report leave attachment', $response['status'] === 200 && strpos($response['body'], 'employee B') !== false, 'HTTP ' . $response['status']);
$response = httpRequest($baseUrl, 'GET', '/controller/LeaveDocumentController.php?id=1005', $sessions['supervisor_b']);
recordCheck('Supervisor B cannot access unrelated Employee A1 attachment', $response['status'] === 403 || $response['status'] === 404, 'HTTP ' . $response['status']);
$response = httpRequest($baseUrl, 'GET', '/controller/DocumentController.php?id=502', $sessions['supervisor_b']);
recordCheck('Supervisor B private onboarding document access remains denied', $response['status'] === 403 || $response['status'] === 404, 'HTTP ' . $response['status']);
$database->query("DELETE FROM `user_permissions` WHERE `employee_code` IN ('SUP-TEST-001', 'SUP-B-TEST') AND `permission_id` IN (12, 15)");

$response = httpRequest($baseUrl, 'GET', '/controller/LeaveApplicationController.php?btnApproved=2002', $sessions['hr']);
recordCheck('GET cannot invoke a leave mutation', $response['status'] === 405, 'HTTP ' . $response['status']);

$beforeDeniedApproval = sideEffectSnapshot($database, 2002);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['hr'], ['btnApproved' => '2002']);
$afterDeniedApproval = sideEffectSnapshot($database, 2002);
recordCheck('Missing CSRF blocks final approval with no side effect', $response['status'] === 403 && $beforeDeniedApproval === $afterDeniedApproval, 'HTTP ' . $response['status']);

$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['hr'], [
    'csrf_token' => 'invalid-token',
    'btnApproved' => '2002',
]);
recordCheck('Invalid CSRF blocks final approval with no side effect', $response['status'] === 403 && $beforeDeniedApproval === sideEffectSnapshot($database, 2002), 'HTTP ' . $response['status']);

$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['employee_a'], [
    'csrf_token' => $sessions['employee_a']['csrf'],
    'btnApproved' => '2002',
]);
recordCheck('Employee cannot perform final HR approval', $response['status'] === 403 && $beforeDeniedApproval === sideEffectSnapshot($database, 2002), 'HTTP ' . $response['status']);
addMatrixRow('Employee A', 'Final approval', 'DENY', $response['status']);

$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['supervisor_a'], [
    'csrf_token' => $sessions['supervisor_a']['csrf'],
    'btnApproved' => '2002',
]);
recordCheck('Supervisor cannot perform final HR approval without permission', $response['status'] === 403 && $beforeDeniedApproval === sideEffectSnapshot($database, 2002), 'HTTP ' . $response['status']);
addMatrixRow('Supervisor', 'Final approval', 'DENY', $response['status']);

$beforeCrossCancel = sideEffectSnapshot($database, 2001);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['employee_a'], [
    'csrf_token' => $sessions['employee_a']['csrf'],
    'btnCancelLeave' => '2001',
    'cancel_reason' => 'Synthetic cross-owner cancellation attempt',
]);
recordCheck('Employee A cannot cancel Employee B request', $response['status'] === 403 && $beforeCrossCancel === sideEffectSnapshot($database, 2001), 'HTTP ' . $response['status']);
addMatrixRow('Employee A', 'Cancel Employee B leave', 'DENY', $response['status']);

$beforeOwnCancel = sideEffectSnapshot($database, 1001);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['employee_a'], [
    'csrf_token' => $sessions['employee_a']['csrf'],
    'btnCancelLeave' => '1001',
    'cancel_reason' => 'Synthetic Employee A cancellation',
]);
$afterOwnCancel = sideEffectSnapshot($database, 1001);
recordCheck('Employee A can cancel their own pending request', $response['status'] === 302 && intval($afterOwnCancel['application']['lIsApproved']) === -2 && $afterOwnCancel['balance_audit'] === $beforeOwnCancel['balance_audit'] + 1, 'HTTP ' . $response['status']);
addMatrixRow('Employee A', 'Cancel own pending leave', 'ALLOW', $response['status']);

$beforeEmployeeBCancel = sideEffectSnapshot($database, 2009);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['employee_b'], [
    'csrf_token' => $sessions['employee_b']['csrf'],
    'btnCancelLeave' => '2009',
    'cancel_reason' => 'Synthetic Employee B cancellation',
]);
$afterEmployeeBCancel = sideEffectSnapshot($database, 2009);
recordCheck('Employee B can cancel their own pending request', $response['status'] === 302 && intval($afterEmployeeBCancel['application']['lIsApproved']) === -2 && $afterEmployeeBCancel['balance_audit'] === $beforeEmployeeBCancel['balance_audit'] + 1, 'HTTP ' . $response['status']);
addMatrixRow('Employee B', 'Cancel own pending leave', 'ALLOW', $response['status']);

$employeeASubmitDate = findFutureWeekday('2032-01-05', 0);
$applicationCountBefore = intval(queryValue($database, 'SELECT COUNT(*) FROM `employeeleaveapplicationdetails`'));
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['employee_a'], [
    'csrf_token' => $sessions['employee_a']['csrf'],
    'btnSubmit' => '1',
    'livEmpCode' => 'EMP-B-TEST',
    'livAltEmpCode' => 'EMP-B-TEST',
    'livEmplivType' => '1',
    'livReason' => 'Synthetic Employee A direct submission',
    'livEmplivFrom' => $employeeASubmitDate,
    'livEmplivTo' => $employeeASubmitDate,
    'livAddress' => 'Synthetic Employee A temporary address',
    'livDocumentPath' => 'uploads/leave_documents/authz-employee-b.txt',
]);
recordCheck('Employee A can create a server-held draft for their own session', $response['status'] === 302 && intval(queryValue($database, 'SELECT COUNT(*) FROM `employeeleaveapplicationdetails`')) === $applicationCountBefore, 'HTTP ' . $response['status']);
$employeeAReviewResponse = httpRequest($baseUrl, 'GET', '/view/LeaveApplication.php', $sessions['employee_a']);
$employeeASubmissionKey = '';
if (preg_match('/name="submission_key" value="([a-f0-9]{64})"/', $employeeAReviewResponse['body'], $submissionKeyMatch)) {
    $employeeASubmissionKey = $submissionKeyMatch[1];
}
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['employee_a'], [
    'csrf_token' => $sessions['employee_a']['csrf'],
    'btnFinalSubmit' => '1',
    'submission_key' => $employeeASubmissionKey,
    'employee_code' => 'EMP-B-TEST',
    'livDocumentPath' => 'uploads/leave_documents/authz-employee-b.txt',
]);
$newEmployeeAApplication = queryRow($database, "SELECT * FROM `employeeleaveapplicationdetails` ORDER BY `lId` DESC LIMIT 1");
$employeeARetryResponse = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['employee_a'], [
    'csrf_token' => $sessions['employee_a']['csrf'],
    'btnFinalSubmit' => '1',
    'submission_key' => $employeeASubmissionKey,
]);
$employeeASubmitNotificationCount = intval(queryValue($database, 'SELECT COUNT(*) FROM `system_notifications` WHERE `leave_application_id` = ' . intval($newEmployeeAApplication['lId']) . " AND `event_type` = 'LEAVE_SUBMITTED'"));
recordCheck('Employee A submission is bound to Employee A and cannot attach Employee B path', $response['status'] === 302 && $employeeASubmissionKey !== '' && intval(queryValue($database, 'SELECT COUNT(*) FROM `employeeleaveapplicationdetails`')) === $applicationCountBefore + 1 && $newEmployeeAApplication['lEmployeeCodeNumberWhoApply'] === 'EMP-A-TEST' && empty($newEmployeeAApplication['lDocumentPath']), 'HTTP ' . $response['status']);
recordCheck('Browser retry with the consumed submission key returns success without duplicate state', $employeeARetryResponse['status'] === 302 && intval(queryValue($database, 'SELECT COUNT(*) FROM `employeeleaveapplicationdetails`')) === $applicationCountBefore + 1 && $employeeASubmitNotificationCount === 1, 'HTTP ' . $employeeARetryResponse['status']);
addMatrixRow('Employee A', 'Submit own leave', 'ALLOW', $response['status']);

$employeeBSubmitDate = findFutureWeekday('2032-02-02', 0);
$applicationCountBeforeB = intval(queryValue($database, 'SELECT COUNT(*) FROM `employeeleaveapplicationdetails`'));
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['employee_b'], [
    'csrf_token' => $sessions['employee_b']['csrf'],
    'btnSubmit' => '1',
    'livEmpCode' => 'EMP-A-TEST',
    'livAltEmpCode' => 'EMP-A-TEST',
    'livEmplivType' => '1',
    'livReason' => 'Synthetic Employee B direct submission',
    'livEmplivFrom' => $employeeBSubmitDate,
    'livEmplivTo' => $employeeBSubmitDate,
    'livAddress' => 'Synthetic Employee B temporary address',
]);
$draftStatusB = $response['status'];
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['employee_b'], [
    'csrf_token' => $sessions['employee_b']['csrf'],
    'btnFinalSubmit' => '1',
    'employee_code' => 'EMP-A-TEST',
]);
$newEmployeeBApplication = queryRow($database, "SELECT * FROM `employeeleaveapplicationdetails` ORDER BY `lId` DESC LIMIT 1");
recordCheck('Employee B submission is bound to Employee B', $draftStatusB === 302 && $response['status'] === 302 && intval(queryValue($database, 'SELECT COUNT(*) FROM `employeeleaveapplicationdetails`')) === $applicationCountBeforeB + 1 && $newEmployeeBApplication['lEmployeeCodeNumberWhoApply'] === 'EMP-B-TEST', 'HTTP ' . $response['status']);
addMatrixRow('Employee B', 'Submit own leave', 'ALLOW', $response['status']);

$beforeRecommendation = sideEffectSnapshot($database, 2006);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['hr'], [
    'csrf_token' => $sessions['hr']['csrf'],
    'btnRecomand' => '2006',
]);
$afterRecommendation = sideEffectSnapshot($database, 2006);
recordCheck('HR can recommend a pending request', $response['status'] === 302 && intval($afterRecommendation['application']['lIsRecomanded']) === 1 && $afterRecommendation['application']['lWhoRecomand'] === 'HR-TEST-001', 'HTTP ' . $response['status']);

$beforeInvalidRecommendation = sideEffectSnapshot($database, 2004);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['hr'], [
    'csrf_token' => $sessions['hr']['csrf'],
    'btnRecomand' => '2004',
]);
recordCheck('HR cannot recommend an already approved request', $response['status'] === 409 && $beforeInvalidRecommendation === sideEffectSnapshot($database, 2004), 'HTTP ' . $response['status']);

$beforeSelfRecommendation = sideEffectSnapshot($database, 4001);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['hr'], [
    'csrf_token' => $sessions['hr']['csrf'],
    'btnRecomand' => '4001',
]);
recordCheck('HR cannot recommend their own leave request', $response['status'] === 403 && $beforeSelfRecommendation === sideEffectSnapshot($database, 4001), 'HTTP ' . $response['status']);

$beforeSupervisorMissingCsrf = sideEffectSnapshot($database, 1011);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['supervisor_a'], [
    'btnRecomand' => '1011',
]);
recordCheck('Missing CSRF blocks Supervisor A recommendation with no side effect', $response['status'] === 403 && $beforeSupervisorMissingCsrf === sideEffectSnapshot($database, 1011), 'HTTP ' . $response['status']);

$beforeSupervisorACrossTeam = sideEffectSnapshot($database, 2011);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['supervisor_a'], [
    'csrf_token' => $sessions['supervisor_a']['csrf'],
    'btnRecomand' => '2011',
]);
recordCheck('Supervisor A crafted request ID cannot recommend unrelated Employee B1', $response['status'] === 403 && $beforeSupervisorACrossTeam === sideEffectSnapshot($database, 2011), 'HTTP ' . $response['status']);
addMatrixRow('Supervisor A', 'Recommend Employee B1 leave', 'DENY', $response['status']);

$beforeUnassignedRecommendation = sideEffectSnapshot($database, 3001);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['supervisor_a'], [
    'csrf_token' => $sessions['supervisor_a']['csrf'],
    'btnRecomand' => '3001',
]);
recordCheck('Supervisor A cannot recommend an unassigned employee request', $response['status'] === 403 && $beforeUnassignedRecommendation === sideEffectSnapshot($database, 3001), 'HTTP ' . $response['status']);

$beforeSupervisorSelfRecommendation = sideEffectSnapshot($database, 5001);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['supervisor_a'], [
    'csrf_token' => $sessions['supervisor_a']['csrf'],
    'btnRecomand' => '5001',
]);
recordCheck('Supervisor A cannot recommend their own leave request', $response['status'] === 403 && $beforeSupervisorSelfRecommendation === sideEffectSnapshot($database, 5001), 'HTTP ' . $response['status']);

$beforeSupervisorARecommendation = sideEffectSnapshot($database, 1011);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['supervisor_a'], [
    'csrf_token' => $sessions['supervisor_a']['csrf'],
    'btnRecomand' => '1011',
]);
$afterSupervisorARecommendation = sideEffectSnapshot($database, 1011);
$supervisorARecommendationEffects = intval($afterSupervisorARecommendation['application']['lIsRecomanded']) === 1
    && $afterSupervisorARecommendation['application']['lWhoRecomand'] === 'SUP-TEST-001'
    && $afterSupervisorARecommendation['credits'] === $beforeSupervisorARecommendation['credits']
    && $afterSupervisorARecommendation['ledger'] === $beforeSupervisorARecommendation['ledger']
    && $afterSupervisorARecommendation['balance_audit'] === $beforeSupervisorARecommendation['balance_audit']
    && $afterSupervisorARecommendation['notifications'] === $beforeSupervisorARecommendation['notifications']
    && $afterSupervisorARecommendation['audit_logs'] === $beforeSupervisorARecommendation['audit_logs'] + 1;
recordCheck('Supervisor A can recommend direct-report Employee A1 with only the intended audit/state effects', $response['status'] === 302 && $supervisorARecommendationEffects, 'HTTP ' . $response['status']);
addMatrixRow('Supervisor A', 'Recommend Employee A1 leave', 'ALLOW', $response['status']);

$beforeSupervisorBCrossTeam = sideEffectSnapshot($database, 1201);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['supervisor_b'], [
    'csrf_token' => $sessions['supervisor_b']['csrf'],
    'btnRecomand' => '1201',
]);
recordCheck('Supervisor B cannot recommend unrelated Employee A2 before manager change', $response['status'] === 403 && $beforeSupervisorBCrossTeam === sideEffectSnapshot($database, 1201), 'HTTP ' . $response['status']);

$beforeSupervisorBRecommendation = sideEffectSnapshot($database, 2011);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['supervisor_b'], [
    'csrf_token' => $sessions['supervisor_b']['csrf'],
    'btnRecomand' => '2011',
]);
$afterSupervisorBRecommendation = sideEffectSnapshot($database, 2011);
recordCheck('Supervisor B can recommend direct-report Employee B1', $response['status'] === 302 && intval($afterSupervisorBRecommendation['application']['lIsRecomanded']) === 1 && $afterSupervisorBRecommendation['application']['lWhoRecomand'] === 'SUP-B-TEST' && $afterSupervisorBRecommendation['notifications'] === $beforeSupervisorBRecommendation['notifications'] && $afterSupervisorBRecommendation['ledger'] === $beforeSupervisorBRecommendation['ledger'], 'HTTP ' . $response['status']);
addMatrixRow('Supervisor B', 'Recommend Employee B1 leave', 'ALLOW', $response['status']);

$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['supervisor_a'], [
    'csrf_token' => $sessions['supervisor_a']['csrf'],
    'btnApplicationDetails' => '1201',
]);
recordCheck('Supervisor A can open the server-side detail/history path for Employee A2', $response['status'] === 302, 'HTTP ' . $response['status']);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['supervisor_a'], [
    'csrf_token' => $sessions['supervisor_a']['csrf'],
    'btnApplicationDetails' => '2011',
]);
recordCheck('Supervisor A crafted detail request cannot open Employee B1 history', $response['status'] === 403, 'HTTP ' . $response['status']);

$employeeA2Id = intval(queryValue($database, "SELECT `eId` FROM `employeeinfo` WHERE `eEmployeeCodeNumber` = 'EMP-A2-TEST'"));
$supervisorAId = intval(queryValue($database, "SELECT `eId` FROM `employeeinfo` WHERE `eEmployeeCodeNumber` = 'SUP-TEST-001'"));
$supervisorBId = intval(queryValue($database, "SELECT `eId` FROM `employeeinfo` WHERE `eEmployeeCodeNumber` = 'SUP-B-TEST'"));
$employeeModel = new Employee();

$assignmentBeforeRejectedWrites = queryValue($database, "SELECT `reporting_manager_employee_code` FROM `employeeinfo` WHERE `eId` = {$employeeA2Id}");
$unauthorizedAssignment = $employeeModel->updateReportingManager($employeeA2Id, $supervisorBId, 'SUP-TEST-001');
recordCheck('Supervisor cannot change reporting-manager assignments without employee.edit', empty($unauthorizedAssignment['success']) && ($unauthorizedAssignment['reason'] ?? '') === 'permission_denied' && queryValue($database, "SELECT `reporting_manager_employee_code` FROM `employeeinfo` WHERE `eId` = {$employeeA2Id}") === $assignmentBeforeRejectedWrites);

$selfAssignment = $employeeModel->updateReportingManager($employeeA2Id, $employeeA2Id, 'HR-TEST-001');
recordCheck('Validated assignment method rejects self-manager writes', empty($selfAssignment['success']) && ($selfAssignment['reason'] ?? '') === 'self_manager' && queryValue($database, "SELECT `reporting_manager_employee_code` FROM `employeeinfo` WHERE `eId` = {$employeeA2Id}") === $assignmentBeforeRejectedWrites);

$database->query("UPDATE `employeeinfo` SET `eEmployeeVerification` = 0 WHERE `eId` = {$supervisorBId}");
$inactiveManagerAssignment = $employeeModel->updateReportingManager($employeeA2Id, $supervisorBId, 'HR-TEST-001');
$database->query("UPDATE `employeeinfo` SET `eEmployeeVerification` = 1 WHERE `eId` = {$supervisorBId}");
recordCheck('Validated assignment method rejects an inactive reporting manager', empty($inactiveManagerAssignment['success']) && ($inactiveManagerAssignment['reason'] ?? '') === 'manager_inactive' && queryValue($database, "SELECT `reporting_manager_employee_code` FROM `employeeinfo` WHERE `eId` = {$employeeA2Id}") === $assignmentBeforeRejectedWrites);

$unassignedEmployeeId = intval(queryValue($database, "SELECT `eId` FROM `employeeinfo` WHERE `eEmployeeCodeNumber` = 'EMP-U-TEST'"));
$databaseInvalidManagerRejected = false;
try {
    $database->query("UPDATE `employeeinfo` SET `reporting_manager_employee_code` = 'MISSING-MANAGER-TEST' WHERE `eId` = {$unassignedEmployeeId}");
} catch (mysqli_sql_exception $e) {
    $databaseInvalidManagerRejected = true;
}
recordCheck('Reporting-manager foreign key rejects an invalid manager reference', $databaseInvalidManagerRejected && queryValue($database, "SELECT `reporting_manager_employee_code` FROM `employeeinfo` WHERE `eId` = {$unassignedEmployeeId}") === null);

$databaseSelfManagerRejected = false;
try {
    $database->query("UPDATE `employeeinfo` SET `reporting_manager_employee_code` = `eEmployeeCodeNumber` WHERE `eId` = {$unassignedEmployeeId}");
} catch (mysqli_sql_exception $e) {
    $databaseSelfManagerRejected = true;
}
recordCheck('Database check constraint rejects a direct self-manager write', $databaseSelfManagerRejected && queryValue($database, "SELECT `reporting_manager_employee_code` FROM `employeeinfo` WHERE `eId` = {$unassignedEmployeeId}") === null);

$historicalActorBeforeChange = queryValue($database, 'SELECT `lWhoRecomand` FROM `employeeleaveapplicationdetails` WHERE `lId` = 1202');
$assignmentAuditBefore = intval(queryValue($database, "SELECT COUNT(*) FROM `audit_logs` WHERE `action` = 'REPORTING_MANAGER_CHANGED'"));
$managerChange = $employeeModel->updateReportingManager($employeeA2Id, $supervisorBId, 'HR-TEST-001');
$assignmentAuditAfter = intval(queryValue($database, "SELECT COUNT(*) FROM `audit_logs` WHERE `action` = 'REPORTING_MANAGER_CHANGED'"));
$assignmentAuditRow = queryRow($database, "SELECT `user_code`, `description`, `created_at` FROM `audit_logs` WHERE `action` = 'REPORTING_MANAGER_CHANGED' ORDER BY `id` DESC LIMIT 1");
$assignmentAuditComplete = $assignmentAuditRow
    && $assignmentAuditRow['user_code'] === 'HR-TEST-001'
    && strpos($assignmentAuditRow['description'], "employee EMP-A2-TEST: {$supervisorAId} -> {$supervisorBId}") !== false
    && !empty($assignmentAuditRow['created_at']);
recordCheck('HR can change Employee A2 from Supervisor A to active Supervisor B with a complete audit record', !empty($managerChange['success']) && intval($managerChange['previous_manager_employee_id']) === $supervisorAId && intval($managerChange['new_manager_employee_id']) === $supervisorBId && $assignmentAuditAfter === $assignmentAuditBefore + 1 && $assignmentAuditComplete);
recordCheck('Manager change preserves the historical recommending actor', $historicalActorBeforeChange === 'SUP-TEST-001' && queryValue($database, 'SELECT `lWhoRecomand` FROM `employeeleaveapplicationdetails` WHERE `lId` = 1202') === 'SUP-TEST-001');

$database->query("INSERT INTO `employeeleaveapplicationdetails` (`lId`, `lEmployeeCodeNumberWhoApply`, `lApplyDate`, `lLeaveId`, `lEmployeeImargencyAddress`, `lLeaveFromDate`, `lLeaveToDate`, `lTotalLeaveDays`, `lTotalLeaveDaysRemain`, `lLeaveReason`, `lAlternativeEmployeeCardNumber`, `lIsApproved`, `lIsRecomanded`) VALUES (1203, 'EMP-A2-TEST', '2026-09-29', 1, 'Synthetic Address A2', '2031-12-01', '2031-12-01', 1.00, 99.00, 'Synthetic A2 post-manager-change request', 'EMP-A-TEST', 0, 0)");

$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=EMP-A2-TEST', $sessions['supervisor_a']);
recordCheck('Supervisor A loses current Employee A2 profile access after manager change', $response['status'] === 403, 'HTTP ' . $response['status']);
$response = httpRequest($baseUrl, 'GET', '/controller/GetEmployeeDetailsController.php?empCode=EMP-A2-TEST', $sessions['supervisor_b']);
recordCheck('Supervisor B gains current Employee A2 profile access after manager change', $response['status'] === 200, 'HTTP ' . $response['status']);

$response = httpRequest($baseUrl, 'GET', '/view/Applications.php', $sessions['supervisor_a']);
recordCheck('Supervisor A queue loses Employee A2 current and new requests after manager change', $response['status'] === 200 && strpos($response['body'], 'leaveAppModal_1201') === false && strpos($response['body'], 'leaveAppModal_1203') === false, 'HTTP ' . $response['status']);
$response = httpRequest($baseUrl, 'GET', '/view/Applications.php', $sessions['supervisor_b']);
recordCheck('Supervisor B queue gains Employee A2 current and new requests after manager change', $response['status'] === 200 && strpos($response['body'], 'leaveAppModal_1201') !== false && strpos($response['body'], 'leaveAppModal_1203') !== false, 'HTTP ' . $response['status']);

$beforeOldManagerAttempt = sideEffectSnapshot($database, 1201);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['supervisor_a'], [
    'csrf_token' => $sessions['supervisor_a']['csrf'],
    'btnRecomand' => '1201',
]);
recordCheck('Supervisor A cannot recommend Employee A2 after manager change', $response['status'] === 403 && $beforeOldManagerAttempt === sideEffectSnapshot($database, 1201), 'HTTP ' . $response['status']);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['supervisor_b'], [
    'csrf_token' => $sessions['supervisor_b']['csrf'],
    'btnRecomand' => '1201',
]);
$managerChangeRecommendation = queryRow($database, 'SELECT * FROM `employeeleaveapplicationdetails` WHERE `lId` = 1201');
recordCheck('Supervisor B can recommend Employee A2 after manager change', $response['status'] === 302 && intval($managerChangeRecommendation['lIsRecomanded']) === 1 && $managerChangeRecommendation['lWhoRecomand'] === 'SUP-B-TEST', 'HTTP ' . $response['status']);
addMatrixRow('Manager change', 'Employee A2 current scope', 'A DENY / B ALLOW', $response['status']);

$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['super'], [
    'csrf_token' => $sessions['super']['csrf'],
    'btnRecomand' => '2010',
]);
$superRecommended = queryRow($database, 'SELECT * FROM `employeeleaveapplicationdetails` WHERE `lId` = 2010');
recordCheck('Super admin can recommend with configured administrative capability', $response['status'] === 302 && intval($superRecommended['lIsRecomanded']) === 1 && $superRecommended['lWhoRecomand'] === 'SA-TEST-001', 'HTTP ' . $response['status']);
addMatrixRow('Super Admin', 'Recommend pending leave', 'ALLOW', $response['status']);

$beforeUnrecommendedApproval = sideEffectSnapshot($database, 2001);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['hr'], [
    'csrf_token' => $sessions['hr']['csrf'],
    'btnApproved' => '2001',
]);
recordCheck('HR cannot approve an unrecommended request', $response['status'] === 409 && $beforeUnrecommendedApproval === sideEffectSnapshot($database, 2001), 'HTTP ' . $response['status']);

$beforeSelfApproval = sideEffectSnapshot($database, 4002);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['hr'], [
    'csrf_token' => $sessions['hr']['csrf'],
    'btnApproved' => '4002',
]);
recordCheck('HR cannot approve their own leave request', $response['status'] === 403 && $beforeSelfApproval === sideEffectSnapshot($database, 4002), 'HTTP ' . $response['status']);

$beforeValidApproval = sideEffectSnapshot($database, 2002);
$otherApprovedBefore = queryRow($database, 'SELECT * FROM `employeeleaveapplicationdetails` WHERE `lId` = 2004');
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['hr'], [
    'csrf_token' => $sessions['hr']['csrf'],
    'btnApproved' => '2002',
]);
$afterValidApproval = sideEffectSnapshot($database, 2002);
$otherApprovedAfter = queryRow($database, 'SELECT * FROM `employeeleaveapplicationdetails` WHERE `lId` = 2004');
$employeeBCreditBefore = array_values(array_filter($beforeValidApproval['credits'], function ($row) {
    return $row['employee_code'] === 'EMP-B-TEST' && intval($row['leave_type_id']) === 1;
}))[0];
$employeeBCreditAfter = array_values(array_filter($afterValidApproval['credits'], function ($row) {
    return $row['employee_code'] === 'EMP-B-TEST' && intval($row['leave_type_id']) === 1;
}))[0];
$approvalSideEffectsCorrect = intval($afterValidApproval['application']['lIsApproved']) === 1
    && $afterValidApproval['application']['lWhoApproved'] === 'HR-TEST-001'
    && floatval($employeeBCreditAfter['used_days']) === floatval($employeeBCreditBefore['used_days']) + 1.0
    && floatval($employeeBCreditAfter['current_balance']) === floatval($employeeBCreditBefore['current_balance']) - 1.0
    && $afterValidApproval['ledger'] === $beforeValidApproval['ledger'] + 1
    && $afterValidApproval['balance_audit'] === $beforeValidApproval['balance_audit'] + 1
    && $afterValidApproval['notifications'] === $beforeValidApproval['notifications'] + 1
    && $afterValidApproval['audit_logs'] === $beforeValidApproval['audit_logs'] + 1
    && $otherApprovedBefore === $otherApprovedAfter;
recordCheck('HR approval changes only the intended request, balance, ledger, notification, and audit records', $response['status'] === 302 && $approvalSideEffectsCorrect, 'HTTP ' . $response['status']);
addMatrixRow('HR / Admin', 'Final approval of recommended leave', 'ALLOW', $response['status']);

$approvedSnapshot = sideEffectSnapshot($database, 2002);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['hr'], [
    'csrf_token' => $sessions['hr']['csrf'],
    'btnApproved' => '2002',
]);
recordCheck('Repeated approval is rejected without duplicate side effects', $response['status'] === 409 && $approvedSnapshot === sideEffectSnapshot($database, 2002), 'HTTP ' . $response['status']);

$beforeInvalidRejection = sideEffectSnapshot($database, 2004);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['hr'], [
    'csrf_token' => $sessions['hr']['csrf'],
    'btnNotApproved' => '2004',
]);
recordCheck('HR cannot reject an already approved request', $response['status'] === 409 && $beforeInvalidRejection === sideEffectSnapshot($database, 2004), 'HTTP ' . $response['status']);

$beforeValidRejection = sideEffectSnapshot($database, 2007);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['hr'], [
    'csrf_token' => $sessions['hr']['csrf'],
    'btnNotApproved' => '2007',
]);
$afterValidRejection = sideEffectSnapshot($database, 2007);
recordCheck('HR can reject a recommended request without deleting its history', $response['status'] === 302 && $afterValidRejection['application'] !== null && intval($afterValidRejection['application']['lIsApproved']) === -1 && intval($afterValidRejection['application']['lIsRecomanded']) === -1 && $afterValidRejection['notifications'] === $beforeValidRejection['notifications'] + 1 && $afterValidRejection['ledger'] === $beforeValidRejection['ledger'] && $afterValidRejection['credits'] === $beforeValidRejection['credits'], 'HTTP ' . $response['status']);
addMatrixRow('HR / Admin', 'Reject recommended leave', 'ALLOW', $response['status']);

$invalidIdSnapshot = sideEffectSnapshot($database, 2004);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['hr'], [
    'csrf_token' => $sessions['hr']['csrf'],
    'btnApproved' => 'not-a-number',
]);
recordCheck('Malformed leave request ID returns 400 with no side effect', $response['status'] === 400 && $invalidIdSnapshot === sideEffectSnapshot($database, 2004), 'HTTP ' . $response['status']);

$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['hr'], [
    'csrf_token' => $sessions['hr']['csrf'],
    'btnApproved' => '999999',
]);
recordCheck('Unknown leave request ID returns 404 with no side effect', $response['status'] === 404 && $invalidIdSnapshot === sideEffectSnapshot($database, 2004), 'HTTP ' . $response['status']);

runSqlFile($database, $leaveAccountingFixturesFile);

$normalBefore = decisionEffectSnapshot($database, 9001, 'EMP-U-TEST', 31);
$response = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['hr'], [
    'csrf_token' => $sessions['hr']['csrf'],
    'btnApproved' => '9001',
]);
$normalAfter = decisionEffectSnapshot($database, 9001, 'EMP-U-TEST', 31);
$normalApprovalPassed = $response['status'] === 302
    && intval($normalAfter['application']['lIsApproved']) === 1
    && $normalAfter['application']['lWhoApproved'] === 'HR-TEST-001'
    && abs(floatval($normalAfter['credit']['used_days']) - 2.0) < 0.009
    && abs(floatval($normalAfter['credit']['current_balance']) - 3.0) < 0.009
    && abs($normalAfter['reserved']) < 0.009
    && $normalAfter['approval_debits'] === $normalBefore['approval_debits'] + 1
    && $normalAfter['approval_balance_audits'] === $normalBefore['approval_balance_audits'] + 1
    && $normalAfter['approval_history'] === $normalBefore['approval_history'] + 1
    && $normalAfter['approval_notifications'] === $normalBefore['approval_notifications'] + 1;
recordCheck('Atomic normal approval converts one reservation into one debit and one final decision', $normalApprovalPassed, 'HTTP ' . $response['status']);

$repeatFirstResponse = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['hr'], [
    'csrf_token' => $sessions['hr']['csrf'],
    'btnApproved' => '9002',
]);
$repeatApprovedSnapshot = decisionEffectSnapshot($database, 9002, 'EMP-U-TEST', 32);
$repeatSecondResponse = httpRequest($baseUrl, 'POST', '/controller/LeaveApplicationController.php', $sessions['hr'], [
    'csrf_token' => $sessions['hr']['csrf'],
    'btnApproved' => '9002',
]);
$repeatFinalSnapshot = decisionEffectSnapshot($database, 9002, 'EMP-U-TEST', 32);
$repeatPassed = $repeatFirstResponse['status'] === 302
    && $repeatSecondResponse['status'] === 409
    && $repeatApprovedSnapshot === $repeatFinalSnapshot
    && $repeatFinalSnapshot['approval_debits'] === 1
    && $repeatFinalSnapshot['approval_balance_audits'] === 1
    && $repeatFinalSnapshot['approval_history'] === 1
    && $repeatFinalSnapshot['approval_notifications'] === 1;
recordCheck('Sequential double-submit creates exactly one accounting and notification effect', $repeatPassed, 'HTTP ' . $repeatFirstResponse['status'] . '/' . $repeatSecondResponse['status']);

$doubleApprovalRace = runOverlappedDecisionWorkers(
    $leaveDecisionWorkerFile,
    $projectRoot,
    $decisionRuntimePath,
    'same-application',
    [
        'operation' => 'approve',
        'application_id' => 9003,
        'actor' => 'HR-TEST-001',
        'pause_stage' => 'application_locked',
    ],
    [
        'operation' => 'approve',
        'application_id' => 9003,
        'actor' => 'SA-TEST-001',
    ]
);
$doubleApprovalSnapshot = decisionEffectSnapshot($database, 9003, 'EMP-U-TEST', 33);
$doubleResults = [
    $doubleApprovalRace['first']['result'] ?? null,
    $doubleApprovalRace['second']['result'] ?? null,
];
$doubleSuccessCount = count(array_filter($doubleResults, function ($result) {
    return is_array($result) && !empty($result['success']);
}));
$doubleConflictCount = count(array_filter($doubleResults, function ($result) {
    return is_array($result) && empty($result['success']) && ($result['code'] ?? '') === 'already_processed';
}));
$doubleApprovalPassed = $doubleApprovalRace['marker_observed']
    && $doubleApprovalRace['overlap_observed']
    && $doubleSuccessCount === 1
    && $doubleConflictCount === 1
    && intval($doubleApprovalSnapshot['application']['lIsApproved']) === 1
    && abs(floatval($doubleApprovalSnapshot['credit']['used_days']) - 1.0) < 0.009
    && abs(floatval($doubleApprovalSnapshot['credit']['current_balance']) - 1.0) < 0.009
    && $doubleApprovalSnapshot['approval_debits'] === 1
    && $doubleApprovalSnapshot['approval_balance_audits'] === 1
    && $doubleApprovalSnapshot['approval_history'] === 1
    && $doubleApprovalSnapshot['approval_notifications'] === 1;
recordCheck('Real concurrent approval of the same request yields one success and one conflict', $doubleApprovalPassed, json_encode($doubleResults));

$balanceRace = runOverlappedDecisionWorkers(
    $leaveDecisionWorkerFile,
    $projectRoot,
    $decisionRuntimePath,
    'shared-balance',
    [
        'operation' => 'approve',
        'application_id' => 9004,
        'actor' => 'HR-TEST-001',
        'pause_stage' => 'balance_locked',
    ],
    [
        'operation' => 'approve',
        'application_id' => 9005,
        'actor' => 'SA-TEST-001',
    ]
);
$balanceResults = [
    $balanceRace['first']['result'] ?? null,
    $balanceRace['second']['result'] ?? null,
];
$balanceSuccessCount = count(array_filter($balanceResults, function ($result) {
    return is_array($result) && !empty($result['success']);
}));
$balanceInsufficientCount = count(array_filter($balanceResults, function ($result) {
    return is_array($result) && empty($result['success']) && ($result['code'] ?? '') === 'insufficient_balance';
}));
$balanceCredit = queryRow($database, "SELECT `used_days`, `current_balance` FROM `leave_credits` WHERE `employee_code` = 'EMP-U-TEST' AND `leave_type_id` = 34");
$balanceApprovedCount = intval(queryValue($database, 'SELECT COUNT(*) FROM `employeeleaveapplicationdetails` WHERE `lId` IN (9004, 9005) AND `lIsApproved` = 1'));
$balanceRecommendedCount = intval(queryValue($database, 'SELECT COUNT(*) FROM `employeeleaveapplicationdetails` WHERE `lId` IN (9004, 9005) AND `lIsApproved` = 0 AND `lIsRecomanded` = 1'));
$balanceDebitCount = intval(queryValue($database, "SELECT COUNT(*) FROM `leave_ledger` WHERE `employee_code` = 'EMP-U-TEST' AND `leave_type_id` = 34 AND `transaction_type` = 'DEBIT'"));
$balanceNotificationCount = intval(queryValue($database, 'SELECT COUNT(*) FROM `system_notifications` WHERE `leave_application_id` IN (9004, 9005) AND `event_type` = \'LEAVE_APPROVED\''));
$balanceRacePassed = $balanceRace['marker_observed']
    && $balanceRace['overlap_observed']
    && $balanceSuccessCount === 1
    && $balanceInsufficientCount === 1
    && $balanceApprovedCount === 1
    && $balanceRecommendedCount === 1
    && abs(floatval($balanceCredit['used_days']) - 1.0) < 0.009
    && abs(floatval($balanceCredit['current_balance'])) < 0.009
    && $balanceDebitCount === 1
    && $balanceNotificationCount === 1;
recordCheck('Real competing approvals cannot overspend one shared balance unit', $balanceRacePassed, json_encode($balanceResults));

$approvalCancellationRace = runOverlappedDecisionWorkers(
    $leaveDecisionWorkerFile,
    $projectRoot,
    $decisionRuntimePath,
    'approval-cancellation',
    [
        'operation' => 'approve',
        'application_id' => 9006,
        'actor' => 'HR-TEST-001',
        'pause_stage' => 'balance_locked',
    ],
    [
        'operation' => 'cancel',
        'application_id' => 9006,
        'actor' => 'EMP-U-TEST',
        'options' => ['reason' => 'Concurrent employee cancellation'],
    ]
);
$approvalCancellationSnapshot = decisionEffectSnapshot($database, 9006, 'EMP-U-TEST', 35);
$raceApprovalResult = $approvalCancellationRace['first']['result'] ?? null;
$raceCancellationResult = $approvalCancellationRace['second']['result'] ?? null;
$approvalCancellationPassed = $approvalCancellationRace['marker_observed']
    && $approvalCancellationRace['overlap_observed']
    && !empty($raceApprovalResult['success'])
    && !empty($raceCancellationResult['success'])
    && !empty($raceCancellationResult['restored'])
    && intval($approvalCancellationSnapshot['application']['lIsApproved']) === -2
    && intval($approvalCancellationSnapshot['application']['lIsRecomanded']) === -2
    && abs(floatval($approvalCancellationSnapshot['credit']['used_days'])) < 0.009
    && abs(floatval($approvalCancellationSnapshot['credit']['current_balance']) - 1.0) < 0.009
    && $approvalCancellationSnapshot['approval_debits'] === 1
    && $approvalCancellationSnapshot['cancellation_credits'] === 1
    && $approvalCancellationSnapshot['approval_balance_audits'] === 1
    && $approvalCancellationSnapshot['cancellation_balance_audits'] === 1
    && $approvalCancellationSnapshot['approval_history'] === 1
    && $approvalCancellationSnapshot['approval_notifications'] === 1;
recordCheck('Real approval and cancellation race resolves as one legal approve-then-cancel sequence', $approvalCancellationPassed, json_encode([$raceApprovalResult, $raceCancellationResult]));

$serviceAuthorizationBefore = decisionEffectSnapshot($database, 9010, 'EMP-U-TEST', 36);
$serviceAuthorizationWorker = startDecisionWorker(
    $leaveDecisionWorkerFile,
    $projectRoot,
    'approve',
    9010,
    'SUP-TEST-001'
);
$serviceAuthorizationResult = finishDecisionWorker($serviceAuthorizationWorker);
$serviceAuthorizationAfter = decisionEffectSnapshot($database, 9010, 'EMP-U-TEST', 36);
$serviceAuthorizationPassed = empty($serviceAuthorizationResult['result']['success'])
    && ($serviceAuthorizationResult['result']['code'] ?? '') === 'forbidden'
    && $serviceAuthorizationBefore === $serviceAuthorizationAfter;
recordCheck('Atomic service rejects a direct caller without leave.approve and creates no effect', $serviceAuthorizationPassed, json_encode($serviceAuthorizationResult['result']));

$failureStages = [
    9010 => ['type' => 36, 'stage' => 'after_state_update'],
    9011 => ['type' => 37, 'stage' => 'after_ledger_insert'],
    9012 => ['type' => 38, 'stage' => 'after_balance_update'],
];
foreach ($failureStages as $failureApplicationId => $failureCase) {
    $failureBefore = decisionEffectSnapshot($database, $failureApplicationId, 'EMP-U-TEST', $failureCase['type']);
    $failureWorker = startDecisionWorker(
        $leaveDecisionWorkerFile,
        $projectRoot,
        'approve',
        $failureApplicationId,
        'HR-TEST-001',
        ['fail-stage' => $failureCase['stage']]
    );
    $failureResult = finishDecisionWorker($failureWorker);
    $failureAfter = decisionEffectSnapshot($database, $failureApplicationId, 'EMP-U-TEST', $failureCase['type']);
    $failurePassed = ($failureResult['result']['success'] ?? true) === false
        && ($failureResult['result']['code'] ?? '') === 'transaction_failed'
        && $failureBefore === $failureAfter;
    recordCheck('Injected failure at ' . $failureCase['stage'] . ' rolls back every approval effect', $failurePassed, json_encode($failureResult['result']));
}

$deliveryWorker = startDecisionWorker(
    $leaveDecisionWorkerFile,
    $projectRoot,
    'approve',
    9013,
    'HR-TEST-001',
    ['after-commit-fail' => '1']
);
$deliveryResult = finishDecisionWorker($deliveryWorker);
$deliveryCommittedSnapshot = decisionEffectSnapshot($database, 9013, 'EMP-U-TEST', 39);
$deliveryRepeatWorker = startDecisionWorker($leaveDecisionWorkerFile, $projectRoot, 'approve', 9013, 'HR-TEST-001');
$deliveryRepeatResult = finishDecisionWorker($deliveryRepeatWorker);
$deliveryFinalSnapshot = decisionEffectSnapshot($database, 9013, 'EMP-U-TEST', 39);
$deliveryFailurePassed = !empty($deliveryResult['result']['success'])
    && !empty($deliveryResult['result']['delivery_warning'])
    && empty($deliveryRepeatResult['result']['success'])
    && ($deliveryRepeatResult['result']['code'] ?? '') === 'already_processed'
    && $deliveryCommittedSnapshot === $deliveryFinalSnapshot
    && $deliveryFinalSnapshot['approval_debits'] === 1
    && $deliveryFinalSnapshot['approval_balance_audits'] === 1
    && $deliveryFinalSnapshot['approval_history'] === 1
    && $deliveryFinalSnapshot['approval_notifications'] === 1;
recordCheck('Post-commit delivery failure cannot roll back or duplicate approved accounting', $deliveryFailurePassed, json_encode([$deliveryResult['result'], $deliveryRepeatResult['result']]));

runSqlFile($database, $leaveSubmissionFixturesFile);

$makeSubmissionDraft = function ($leaveTypeId, $fromDate, $toDate, $reason, $documentPath = null) {
    return [
        'leave_type_id' => intval($leaveTypeId),
        'address' => 'Synthetic Submission Address',
        'from_date' => $fromDate,
        'to_date' => $toDate,
        'reason' => $reason,
        'alternative_employee_code' => 'EMP-A-TEST',
        'document_path' => $documentPath,
    ];
};
$submissionKey = function ($label) {
    return hash('sha256', 'atomic-submission-' . $label);
};
$submissionCounts = function ($leaveTypeId) use ($database) {
    $leaveTypeId = intval($leaveTypeId);
    return [
        'applications' => intval(queryValue($database, "SELECT COUNT(*) FROM `employeeleaveapplicationdetails` WHERE `lEmployeeCodeNumberWhoApply` = 'EMP-U-TEST' AND `lLeaveId` = {$leaveTypeId}")),
        'reserved' => floatval(queryValue($database, "SELECT COALESCE(SUM(`lTotalLeaveDays`), 0.00) FROM `employeeleaveapplicationdetails` WHERE `lEmployeeCodeNumberWhoApply` = 'EMP-U-TEST' AND `lLeaveId` = {$leaveTypeId} AND (`lIsApproved` = 0 OR `lIsApproved` IS NULL) AND (`lIsRecomanded` IS NULL OR `lIsRecomanded` != -1)")),
        'notifications' => intval(queryValue($database, "SELECT COUNT(*) FROM `system_notifications` n INNER JOIN `employeeleaveapplicationdetails` a ON a.`lId` = n.`leave_application_id` WHERE a.`lEmployeeCodeNumberWhoApply` = 'EMP-U-TEST' AND a.`lLeaveId` = {$leaveTypeId} AND n.`event_type` = 'LEAVE_SUBMITTED'")),
        'history' => intval(queryValue($database, "SELECT COUNT(*) FROM `audit_logs` WHERE `user_code` = 'EMP-U-TEST' AND `action` = 'LEAVE_SUBMITTED' AND `description` LIKE '%submitted leave application #%'") ),
    ];
};

$normalKey = $submissionKey('normal');
$normalWorker = startSubmissionWorker(
    $leaveSubmissionWorkerFile,
    $projectRoot,
    'EMP-U-TEST',
    $normalKey,
    $makeSubmissionDraft(40, '2033-01-03', '2033-01-03', 'Normal atomic submission')
);
$normalResult = finishDecisionWorker($normalWorker);
$normalApplication = queryRow($database, "SELECT * FROM `employeeleaveapplicationdetails` WHERE `lEmployeeCodeNumberWhoApply` = 'EMP-U-TEST' AND `lSubmissionKey` = '{$normalKey}'");
$normalCredit = queryRow($database, "SELECT `total_credited`, `used_days`, `current_balance` FROM `leave_credits` WHERE `employee_code` = 'EMP-U-TEST' AND `leave_type_id` = 40");
$normalNotificationCount = intval(queryValue($database, 'SELECT COUNT(*) FROM `system_notifications` WHERE `leave_application_id` = ' . intval($normalApplication['lId'] ?? 0) . " AND `event_type` = 'LEAVE_SUBMITTED'"));
$normalHistoryCount = intval(queryValue($database, "SELECT COUNT(*) FROM `audit_logs` WHERE `user_code` = 'EMP-U-TEST' AND `action` = 'LEAVE_SUBMITTED' AND `description` LIKE '%#" . intval($normalApplication['lId'] ?? 0) . " (%'"));
$normalSubmissionPassed = !empty($normalResult['result']['success'])
    && ($normalResult['result']['code'] ?? '') === 'submitted'
    && $normalApplication !== null
    && abs(floatval($normalApplication['lTotalLeaveDays']) - 1.0) < 0.009
    && abs(floatval($normalApplication['lTotalLeaveDaysRemain']) - 4.0) < 0.009
    && intval($normalApplication['lIsApproved']) === 0
    && intval($normalApplication['lIsRecomanded']) === 0
    && abs(floatval($normalCredit['total_credited']) - 5.0) < 0.009
    && abs(floatval($normalCredit['used_days'])) < 0.009
    && abs(floatval($normalCredit['current_balance']) - 5.0) < 0.009
    && $normalNotificationCount === 1
    && $normalHistoryCount === 1;
recordCheck('Atomic normal submission persists one reservation, history, and notification', $normalSubmissionPassed, json_encode($normalResult['result']));

$lastBalanceRace = runOverlappedSubmissionWorkers(
    $leaveSubmissionWorkerFile,
    $projectRoot,
    $decisionRuntimePath,
    'submission-last-balance',
    [
        'employee' => 'EMP-U-TEST',
        'submission_key' => $submissionKey('last-a'),
        'draft' => $makeSubmissionDraft(41, '2033-01-10', '2033-01-10', 'Last balance A'),
        'pause_stage' => 'employee_locked',
    ],
    [
        'employee' => 'EMP-U-TEST',
        'submission_key' => $submissionKey('last-b'),
        'draft' => $makeSubmissionDraft(41, '2033-01-17', '2033-01-17', 'Last balance B'),
    ]
);
$lastResults = [$lastBalanceRace['first']['result'] ?? null, $lastBalanceRace['second']['result'] ?? null];
$lastSuccesses = count(array_filter($lastResults, function ($result) {
    return is_array($result) && !empty($result['success']) && ($result['code'] ?? '') === 'submitted';
}));
$lastInsufficient = count(array_filter($lastResults, function ($result) {
    return is_array($result) && empty($result['success']) && ($result['code'] ?? '') === 'insufficient_balance';
}));
$lastCounts = $submissionCounts(41);
$lastBalancePassed = $lastBalanceRace['marker_observed']
    && $lastBalanceRace['overlap_observed']
    && $lastSuccesses === 1
    && $lastInsufficient === 1
    && $lastCounts['applications'] === 1
    && abs($lastCounts['reserved'] - 1.0) < 0.009
    && $lastCounts['notifications'] === 1;
recordCheck('Real concurrent submissions cannot reserve the same final balance unit', $lastBalancePassed, json_encode($lastResults));

$duplicateKey = $submissionKey('duplicate');
$duplicateDraft = $makeSubmissionDraft(42, '2033-01-24', '2033-01-24', 'Idempotent duplicate submission');
$duplicateRace = runOverlappedSubmissionWorkers(
    $leaveSubmissionWorkerFile,
    $projectRoot,
    $decisionRuntimePath,
    'submission-duplicate',
    [
        'employee' => 'EMP-U-TEST',
        'submission_key' => $duplicateKey,
        'draft' => $duplicateDraft,
        'pause_stage' => 'employee_locked',
    ],
    [
        'employee' => 'EMP-U-TEST',
        'submission_key' => $duplicateKey,
        'draft' => $duplicateDraft,
    ]
);
$duplicateResults = [$duplicateRace['first']['result'] ?? null, $duplicateRace['second']['result'] ?? null];
$duplicateSubmitted = count(array_filter($duplicateResults, function ($result) {
    return is_array($result) && !empty($result['success']) && ($result['code'] ?? '') === 'submitted';
}));
$duplicateRecognized = count(array_filter($duplicateResults, function ($result) {
    return is_array($result) && !empty($result['success']) && ($result['code'] ?? '') === 'already_submitted';
}));
$duplicateAppCount = intval(queryValue($database, "SELECT COUNT(*) FROM `employeeleaveapplicationdetails` WHERE `lEmployeeCodeNumberWhoApply` = 'EMP-U-TEST' AND `lSubmissionKey` = '{$duplicateKey}'"));
$duplicateAppId = intval(queryValue($database, "SELECT `lId` FROM `employeeleaveapplicationdetails` WHERE `lEmployeeCodeNumberWhoApply` = 'EMP-U-TEST' AND `lSubmissionKey` = '{$duplicateKey}' LIMIT 1"));
$duplicateNotificationCount = intval(queryValue($database, "SELECT COUNT(*) FROM `system_notifications` WHERE `leave_application_id` = {$duplicateAppId} AND `event_type` = 'LEAVE_SUBMITTED'"));
$duplicatePassed = $duplicateRace['marker_observed']
    && $duplicateRace['overlap_observed']
    && $duplicateSubmitted === 1
    && $duplicateRecognized === 1
    && $duplicateAppCount === 1
    && $duplicateNotificationCount === 1;
recordCheck('Concurrent retry with one submission key creates exactly one application', $duplicatePassed, json_encode($duplicateResults));

$overlapCases = [
    'exact' => [43, '2033-01-31', '2033-01-31', '2033-01-31', '2033-01-31'],
    'partial' => [44, '2033-02-07', '2033-02-08', '2033-02-08', '2033-02-09'],
    'containment' => [45, '2033-02-14', '2033-02-16', '2033-02-13', '2033-02-17'],
];
foreach ($overlapCases as $caseName => $case) {
    [$typeId, $firstFrom, $firstTo, $secondFrom, $secondTo] = $case;
    $race = runOverlappedSubmissionWorkers(
        $leaveSubmissionWorkerFile,
        $projectRoot,
        $decisionRuntimePath,
        'submission-overlap-' . $caseName,
        [
            'employee' => 'EMP-U-TEST',
            'submission_key' => $submissionKey($caseName . '-a'),
            'draft' => $makeSubmissionDraft($typeId, $firstFrom, $firstTo, ucfirst($caseName) . ' overlap A'),
            'pause_stage' => 'employee_locked',
        ],
        [
            'employee' => 'EMP-U-TEST',
            'submission_key' => $submissionKey($caseName . '-b'),
            'draft' => $makeSubmissionDraft($typeId, $secondFrom, $secondTo, ucfirst($caseName) . ' overlap B'),
        ]
    );
    $results = [$race['first']['result'] ?? null, $race['second']['result'] ?? null];
    $successCount = count(array_filter($results, function ($result) {
        return is_array($result) && !empty($result['success']);
    }));
    $conflictCount = count(array_filter($results, function ($result) {
        return is_array($result) && empty($result['success']) && ($result['code'] ?? '') === 'overlap_conflict';
    }));
    $counts = $submissionCounts($typeId);
    $passedOverlap = $race['marker_observed']
        && $race['overlap_observed']
        && $successCount === 1
        && $conflictCount === 1
        && $counts['applications'] === 1
        && $counts['notifications'] === 1;
    recordCheck('Real concurrent ' . $caseName . ' overlap permits at most one request', $passedOverlap, json_encode($results));
}

$crossTypeRace = runOverlappedSubmissionWorkers(
    $leaveSubmissionWorkerFile,
    $projectRoot,
    $decisionRuntimePath,
    'submission-cross-type',
    [
        'employee' => 'EMP-U-TEST',
        'submission_key' => $submissionKey('cross-a'),
        'draft' => $makeSubmissionDraft(46, '2033-02-21', '2033-02-21', 'Cross type overlap A'),
        'pause_stage' => 'employee_locked',
    ],
    [
        'employee' => 'EMP-U-TEST',
        'submission_key' => $submissionKey('cross-b'),
        'draft' => $makeSubmissionDraft(47, '2033-02-21', '2033-02-21', 'Cross type overlap B'),
    ]
);
$crossResults = [$crossTypeRace['first']['result'] ?? null, $crossTypeRace['second']['result'] ?? null];
$crossSuccesses = count(array_filter($crossResults, function ($result) {
    return is_array($result) && !empty($result['success']);
}));
$crossConflicts = count(array_filter($crossResults, function ($result) {
    return is_array($result) && empty($result['success']) && ($result['code'] ?? '') === 'overlap_conflict';
}));
$crossApplicationCount = intval(queryValue($database, "SELECT COUNT(*) FROM `employeeleaveapplicationdetails` WHERE `lEmployeeCodeNumberWhoApply` = 'EMP-U-TEST' AND `lLeaveId` IN (46, 47)"));
$crossTypePassed = $crossTypeRace['marker_observed']
    && $crossTypeRace['overlap_observed']
    && $crossSuccesses === 1
    && $crossConflicts === 1
    && $crossApplicationCount === 1;
recordCheck('Employee lock preserves cross-leave-type overlap policy under concurrency', $crossTypePassed, json_encode($crossResults));

$nonOverlapRace = runOverlappedSubmissionWorkers(
    $leaveSubmissionWorkerFile,
    $projectRoot,
    $decisionRuntimePath,
    'submission-non-overlap',
    [
        'employee' => 'EMP-U-TEST',
        'submission_key' => $submissionKey('non-overlap-a'),
        'draft' => $makeSubmissionDraft(48, '2033-02-28', '2033-02-28', 'Adjacent request A'),
        'pause_stage' => 'employee_locked',
    ],
    [
        'employee' => 'EMP-U-TEST',
        'submission_key' => $submissionKey('non-overlap-b'),
        'draft' => $makeSubmissionDraft(48, '2033-03-01', '2033-03-01', 'Adjacent request B'),
    ]
);
$nonOverlapResults = [$nonOverlapRace['first']['result'] ?? null, $nonOverlapRace['second']['result'] ?? null];
$nonOverlapSuccesses = count(array_filter($nonOverlapResults, function ($result) {
    return is_array($result) && !empty($result['success']) && ($result['code'] ?? '') === 'submitted';
}));
$nonOverlapCounts = $submissionCounts(48);
$nonOverlapPassed = $nonOverlapRace['marker_observed']
    && $nonOverlapRace['overlap_observed']
    && $nonOverlapSuccesses === 2
    && $nonOverlapCounts['applications'] === 2
    && abs($nonOverlapCounts['reserved'] - 2.0) < 0.009
    && $nonOverlapCounts['notifications'] === 2;
recordCheck('Concurrent adjacent non-overlapping requests both succeed when balance permits', $nonOverlapPassed, json_encode($nonOverlapResults));

$halfDayColumns = intval(queryValue($database, "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'employeeleaveapplicationdetails' AND column_name IN ('start_session', 'end_session', 'half_day', 'leave_session')"));
recordCheck('Half-day overlap is NOT APPLICABLE because no session or fractional request representation exists', $halfDayColumns === 0);

$invalidCases = [
    ['invalid-end-before-start', 'EMP-U-TEST', 40, '2033-03-08', '2033-03-07', null, 'invalid_dates'],
    ['invalid-date', 'EMP-U-TEST', 40, '2033-02-30', '2033-03-01', null, 'invalid_dates'],
    ['zero-day', 'EMP-U-TEST', 40, '2033-03-06', '2033-03-06', null, 'zero_chargeable_days'],
    ['exceeds-balance-and-annual-cap', 'EMP-U-TEST', 40, '2033-04-04', '2033-04-25', null, 'insufficient_balance'],
    ['attachment-required', 'EMP-U-TEST', 50, '2033-04-18', '2033-04-18', null, 'attachment_required'],
    ['inactive-type', 'EMP-U-TEST', 55, '2033-04-25', '2033-04-25', null, 'leave_type_unavailable'],
    ['ineligible-employee', 'SA-TEST-001', 40, '2033-05-02', '2033-05-02', null, 'ineligible_employee'],
];
$invalidPassed = true;
$invalidDetails = [];
foreach ($invalidCases as $invalidCase) {
    [$label, $employeeCode, $typeId, $fromDate, $toDate, $documentPath, $expectedCode] = $invalidCase;
    $worker = startSubmissionWorker(
        $leaveSubmissionWorkerFile,
        $projectRoot,
        $employeeCode,
        $submissionKey($label),
        $makeSubmissionDraft($typeId, $fromDate, $toDate, 'Invalid case ' . $label, $documentPath)
    );
    $workerResult = finishDecisionWorker($worker);
    $invalidDetails[$label] = $workerResult['result'];
    $invalidPassed = $invalidPassed
        && empty($workerResult['result']['success'])
        && ($workerResult['result']['code'] ?? '') === $expectedCode;
}
$invalidKeys = array_map(function ($invalidCase) use ($submissionKey) {
    return "'" . $submissionKey($invalidCase[0]) . "'";
}, $invalidCases);
$invalidApplicationCount = intval(queryValue($database, 'SELECT COUNT(*) FROM `employeeleaveapplicationdetails` WHERE `lSubmissionKey` IN (' . implode(',', $invalidKeys) . ')'));
recordCheck('Invalid, zero-day, excessive, attachment, inactive, and ineligible submissions leave no application', $invalidPassed && $invalidApplicationCount === 0, json_encode($invalidDetails));

$failureCases = [
    ['after-application', 49, '2033-03-07', null, 'after_application_insert'],
    ['after-attachment', 50, '2033-03-14', 'uploads/leave_documents/leave_doc_' . str_repeat('a', 32) . '.pdf', 'after_attachment_association'],
    ['after-history', 51, '2033-03-21', null, 'after_history_insert'],
    ['after-notification', 52, '2033-03-28', null, 'after_notification_insert'],
];
foreach ($failureCases as $failureCase) {
    [$label, $typeId, $date, $documentPath, $failureStage] = $failureCase;
    $key = $submissionKey($label);
    $beforeApplicationCount = intval(queryValue($database, "SELECT COUNT(*) FROM `employeeleaveapplicationdetails` WHERE `lSubmissionKey` = '{$key}'"));
    $beforeCredit = queryRow($database, "SELECT `total_credited`, `used_days`, `current_balance` FROM `leave_credits` WHERE `employee_code` = 'EMP-U-TEST' AND `leave_type_id` = {$typeId}");
    $beforeHistory = intval(queryValue($database, "SELECT COUNT(*) FROM `audit_logs` WHERE `action` = 'LEAVE_SUBMITTED'"));
    $beforeNotifications = intval(queryValue($database, "SELECT COUNT(*) FROM `system_notifications` WHERE `event_type` = 'LEAVE_SUBMITTED'"));
    $worker = startSubmissionWorker(
        $leaveSubmissionWorkerFile,
        $projectRoot,
        'EMP-U-TEST',
        $key,
        $makeSubmissionDraft($typeId, $date, $date, 'Rollback case ' . $label, $documentPath),
        ['fail-stage' => $failureStage]
    );
    $failureResult = finishDecisionWorker($worker);
    $afterApplicationCount = intval(queryValue($database, "SELECT COUNT(*) FROM `employeeleaveapplicationdetails` WHERE `lSubmissionKey` = '{$key}'"));
    $afterCredit = queryRow($database, "SELECT `total_credited`, `used_days`, `current_balance` FROM `leave_credits` WHERE `employee_code` = 'EMP-U-TEST' AND `leave_type_id` = {$typeId}");
    $afterHistory = intval(queryValue($database, "SELECT COUNT(*) FROM `audit_logs` WHERE `action` = 'LEAVE_SUBMITTED'"));
    $afterNotifications = intval(queryValue($database, "SELECT COUNT(*) FROM `system_notifications` WHERE `event_type` = 'LEAVE_SUBMITTED'"));
    $rollbackPassed = empty($failureResult['result']['success'])
        && ($failureResult['result']['code'] ?? '') === 'transaction_failed'
        && $beforeApplicationCount === 0
        && $afterApplicationCount === 0
        && $beforeCredit === $afterCredit
        && $beforeHistory === $afterHistory
        && $beforeNotifications === $afterNotifications;
    recordCheck('Injected submission failure at ' . $failureStage . ' rolls back every effect', $rollbackPassed, json_encode($failureResult['result']));
}

$submissionDeliveryKey = $submissionKey('delivery-failure');
$submissionDeliveryDraft = $makeSubmissionDraft(56, '2033-04-04', '2033-04-04', 'Submission delivery failure');
$submissionDeliveryWorker = startSubmissionWorker(
    $leaveSubmissionWorkerFile,
    $projectRoot,
    'EMP-U-TEST',
    $submissionDeliveryKey,
    $submissionDeliveryDraft,
    ['after-commit-fail' => '1']
);
$submissionDeliveryResult = finishDecisionWorker($submissionDeliveryWorker);
$submissionDeliveryRepeat = startSubmissionWorker(
    $leaveSubmissionWorkerFile,
    $projectRoot,
    'EMP-U-TEST',
    $submissionDeliveryKey,
    $submissionDeliveryDraft
);
$submissionDeliveryRepeatResult = finishDecisionWorker($submissionDeliveryRepeat);
$submissionDeliveryAppCount = intval(queryValue($database, "SELECT COUNT(*) FROM `employeeleaveapplicationdetails` WHERE `lSubmissionKey` = '{$submissionDeliveryKey}'"));
$submissionDeliveryAppId = intval(queryValue($database, "SELECT `lId` FROM `employeeleaveapplicationdetails` WHERE `lSubmissionKey` = '{$submissionDeliveryKey}' LIMIT 1"));
$submissionDeliveryNotifications = intval(queryValue($database, "SELECT COUNT(*) FROM `system_notifications` WHERE `leave_application_id` = {$submissionDeliveryAppId} AND `event_type` = 'LEAVE_SUBMITTED'"));
$submissionDeliveryPassed = !empty($submissionDeliveryResult['result']['success'])
    && !empty($submissionDeliveryResult['result']['delivery_warning'])
    && !empty($submissionDeliveryRepeatResult['result']['success'])
    && ($submissionDeliveryRepeatResult['result']['code'] ?? '') === 'already_submitted'
    && $submissionDeliveryAppCount === 1
    && $submissionDeliveryNotifications === 1;
recordCheck('Post-commit submission delivery failure cannot duplicate reservation or notification', $submissionDeliveryPassed, json_encode([$submissionDeliveryResult['result'], $submissionDeliveryRepeatResult['result']]));

$approvalSubmissionMarker = $decisionRuntimePath . '/submission-approval.locked';
$approvalSubmissionRelease = $decisionRuntimePath . '/submission-approval.release';
foreach ([$approvalSubmissionMarker, $approvalSubmissionRelease] as $path) {
    if (is_file($path)) {
        unlink($path);
    }
}
$interactionApprovalWorker = startDecisionWorker(
    $leaveDecisionWorkerFile,
    $projectRoot,
    'approve',
    9100,
    'HR-TEST-001',
    ['pause-stage' => 'balance_locked', 'marker' => $approvalSubmissionMarker, 'release' => $approvalSubmissionRelease]
);
$approvalMarkerObserved = waitForDecisionMarker($approvalSubmissionMarker);
$interactionSubmissionWorker = $approvalMarkerObserved
    ? startSubmissionWorker(
        $leaveSubmissionWorkerFile,
        $projectRoot,
        'EMP-U-TEST',
        $submissionKey('approval-interaction'),
        $makeSubmissionDraft(53, '2033-12-05', '2033-12-05', 'Concurrent with approval')
    )
    : null;
usleep(250000);
$approvalOverlapObserved = $interactionSubmissionWorker !== null && decisionWorkerIsRunning($interactionSubmissionWorker);
file_put_contents($approvalSubmissionRelease, 'release');
$interactionApprovalResult = finishDecisionWorker($interactionApprovalWorker);
$interactionSubmissionResult = $interactionSubmissionWorker === null ? null : finishDecisionWorker($interactionSubmissionWorker);
foreach ([$approvalSubmissionMarker, $approvalSubmissionRelease] as $path) {
    if (is_file($path)) {
        unlink($path);
    }
}
$approvalInteractionCredit = queryRow($database, "SELECT `used_days`, `current_balance` FROM `leave_credits` WHERE `employee_code` = 'EMP-U-TEST' AND `leave_type_id` = 53");
$approvalInteractionReserved = floatval(queryValue($database, "SELECT COALESCE(SUM(`lTotalLeaveDays`), 0.00) FROM `employeeleaveapplicationdetails` WHERE `lEmployeeCodeNumberWhoApply` = 'EMP-U-TEST' AND `lLeaveId` = 53 AND (`lIsApproved` = 0 OR `lIsApproved` IS NULL) AND (`lIsRecomanded` IS NULL OR `lIsRecomanded` != -1)"));
$approvalInteractionPassed = $approvalMarkerObserved
    && $approvalOverlapObserved
    && !empty($interactionApprovalResult['result']['success'])
    && !empty($interactionSubmissionResult['result']['success'])
    && intval(queryValue($database, 'SELECT `lIsApproved` FROM `employeeleaveapplicationdetails` WHERE `lId` = 9100')) === 1
    && abs(floatval($approvalInteractionCredit['used_days']) - 1.0) < 0.009
    && abs(floatval($approvalInteractionCredit['current_balance']) - 1.0) < 0.009
    && abs($approvalInteractionReserved - 1.0) < 0.009;
recordCheck('Submission versus approval serializes on the shared credit row without overspending', $approvalInteractionPassed, json_encode([$interactionApprovalResult['result'], $interactionSubmissionResult['result']]));

$cancellationSubmissionMarker = $decisionRuntimePath . '/submission-cancellation.locked';
$cancellationSubmissionRelease = $decisionRuntimePath . '/submission-cancellation.release';
foreach ([$cancellationSubmissionMarker, $cancellationSubmissionRelease] as $path) {
    if (is_file($path)) {
        unlink($path);
    }
}
$interactionCancellationWorker = startDecisionWorker(
    $leaveDecisionWorkerFile,
    $projectRoot,
    'cancel',
    9101,
    'EMP-U-TEST',
    ['pause-stage' => 'balance_locked', 'marker' => $cancellationSubmissionMarker, 'release' => $cancellationSubmissionRelease, 'reason' => 'Concurrent submission cancellation']
);
$cancellationMarkerObserved = waitForDecisionMarker($cancellationSubmissionMarker);
$cancellationSubmissionWorker = $cancellationMarkerObserved
    ? startSubmissionWorker(
        $leaveSubmissionWorkerFile,
        $projectRoot,
        'EMP-U-TEST',
        $submissionKey('cancellation-interaction'),
        $makeSubmissionDraft(54, '2033-12-12', '2033-12-12', 'Concurrent with cancellation')
    )
    : null;
usleep(250000);
$cancellationOverlapObserved = $cancellationSubmissionWorker !== null && decisionWorkerIsRunning($cancellationSubmissionWorker);
file_put_contents($cancellationSubmissionRelease, 'release');
$interactionCancellationResult = finishDecisionWorker($interactionCancellationWorker);
$cancellationSubmissionResult = $cancellationSubmissionWorker === null ? null : finishDecisionWorker($cancellationSubmissionWorker);
foreach ([$cancellationSubmissionMarker, $cancellationSubmissionRelease] as $path) {
    if (is_file($path)) {
        unlink($path);
    }
}
$cancellationInteractionCredit = queryRow($database, "SELECT `used_days`, `current_balance` FROM `leave_credits` WHERE `employee_code` = 'EMP-U-TEST' AND `leave_type_id` = 54");
$cancellationInteractionReserved = floatval(queryValue($database, "SELECT COALESCE(SUM(`lTotalLeaveDays`), 0.00) FROM `employeeleaveapplicationdetails` WHERE `lEmployeeCodeNumberWhoApply` = 'EMP-U-TEST' AND `lLeaveId` = 54 AND (`lIsApproved` = 0 OR `lIsApproved` IS NULL) AND (`lIsRecomanded` IS NULL OR `lIsRecomanded` != -1)"));
$cancellationInteractionPassed = $cancellationMarkerObserved
    && $cancellationOverlapObserved
    && !empty($interactionCancellationResult['result']['success'])
    && !empty($cancellationSubmissionResult['result']['success'])
    && intval(queryValue($database, 'SELECT `lIsApproved` FROM `employeeleaveapplicationdetails` WHERE `lId` = 9101')) === -2
    && abs(floatval($cancellationInteractionCredit['used_days'])) < 0.009
    && abs(floatval($cancellationInteractionCredit['current_balance']) - 1.0) < 0.009
    && abs($cancellationInteractionReserved - 1.0) < 0.009;
recordCheck('Submission versus cancellation consumes only committed restored balance', $cancellationInteractionPassed, json_encode([$interactionCancellationResult['result'], $cancellationSubmissionResult['result']]));

echo "\nROLE x ACTION MATRIX\n";
foreach ($matrix as $row) {
    echo implode(' | ', $row) . "\n";
}

echo "\nBLOCKED / NOT RUN\n";
foreach ($blocked as $item) {
    echo '- ' . $item . "\n";
}

echo "\nRESULT: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
