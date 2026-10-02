<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$projectRoot = dirname(__DIR__, 2);
$appEnvironment = strtolower((string) getenv('APP_ENV'));
$dbHost = (string) getenv('DB_HOST');
$dbPort = filter_var(getenv('DB_PORT'), FILTER_VALIDATE_INT);
$dbName = (string) getenv('DB_NAME');
$dbUser = (string) getenv('DB_USER');
$dbPass = (string) getenv('DB_PASS');

if (!in_array($appEnvironment, ['test', 'testing'], true)
    || $dbHost !== '127.0.0.1'
    || $dbPort !== 43306
    || $dbName !== 'leaveapp_authz_test'
    || $dbUser !== 'leaveapp_test_runner'
    || $dbPass === '') {
    fwrite(STDERR, "Refusing to run the leave decision worker outside the isolated test database.\n");
    exit(2);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$guardConnection = new mysqli($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
$datadirResult = $guardConnection->query('SELECT @@datadir');
$datadirRow = $datadirResult->fetch_row();
$databaseDatadir = rtrim(str_replace('\\', '/', (string) ($datadirRow[0] ?? '')), '/');
$guardConnection->close();
if (strpos(basename($databaseDatadir), 'olma-authz-db-') !== 0) {
    fwrite(STDERR, "Refusing to use a database without the disposable datadir marker.\n");
    exit(2);
}

$operation = (string) ($argv[1] ?? '');
$applicationId = filter_var($argv[2] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$actorCode = trim((string) ($argv[3] ?? ''));
$options = [];
foreach (array_slice($argv, 4) as $argument) {
    if (strpos($argument, '--') !== 0 || strpos($argument, '=') === false) {
        continue;
    }
    [$key, $value] = explode('=', substr($argument, 2), 2);
    $options[$key] = $value;
}

if (!in_array($operation, ['approve', 'cancel'], true) || $applicationId === false || $actorCode === '') {
    fwrite(STDERR, "Invalid leave decision worker arguments.\n");
    exit(2);
}

$runtimeRoot = realpath($projectRoot . '/.test-runtime');
$assertRuntimePath = function ($path) use ($runtimeRoot) {
    if ($path === '') {
        return '';
    }
    $parent = realpath(dirname($path));
    if ($runtimeRoot === false || $parent === false || strpos($parent, $runtimeRoot . DIRECTORY_SEPARATOR) !== 0) {
        fwrite(STDERR, "Refusing to use a synchronization path outside .test-runtime.\n");
        exit(2);
    }
    return $path;
};

$pauseStage = (string) ($options['pause-stage'] ?? '');
$failureStage = (string) ($options['fail-stage'] ?? '');
$markerPath = $assertRuntimePath((string) ($options['marker'] ?? ''));
$releasePath = $assertRuntimePath((string) ($options['release'] ?? ''));
$afterCommitFailure = ($options['after-commit-fail'] ?? '0') === '1';
$canCancelOthers = ($options['can-cancel-others'] ?? '0') === '1';
$reason = (string) ($options['reason'] ?? 'Concurrent integration cancellation');

$transactionHook = function ($stage, array $context) use ($pauseStage, $failureStage, $markerPath, $releasePath) {
    if ($failureStage !== '' && hash_equals($failureStage, $stage)) {
        throw new RuntimeException('Injected integration failure at ' . $stage . '.');
    }
    if ($pauseStage === '' || !hash_equals($pauseStage, $stage)) {
        return;
    }
    if ($markerPath === '' || $releasePath === '') {
        throw new RuntimeException('The integration pause hook requires marker and release paths.');
    }

    file_put_contents($markerPath, json_encode(['stage' => $stage, 'context' => $context]));
    $deadline = microtime(true) + 15.0;
    while (!file_exists($releasePath)) {
        if (microtime(true) >= $deadline) {
            throw new RuntimeException('Timed out waiting for the integration release barrier.');
        }
        usleep(20000);
    }
};

$afterCommitHook = $afterCommitFailure
    ? function () {
        throw new RuntimeException('Injected post-commit delivery failure.');
    }
    : null;

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
require_once($projectRoot . '/model/LeaveDecisionService.php');
$service = new LeaveDecisionService($transactionHook, $afterCommitHook);
$result = $operation === 'approve'
    ? $service->approveFinal($applicationId, $actorCode)
    : $service->cancel($applicationId, $actorCode, $reason, $canCancelOthers);

echo json_encode($result, JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit(0);
