<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$passed = 0;
$failed = 0;

function checkConfiguration($description, $condition)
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

function runConfigurationProcess($code, array $environment)
{
    $pipes = [];
    $process = proc_open(
        [PHP_BINARY, '-n', '-r', $code],
        [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ],
        $pipes,
        dirname(__DIR__),
        $environment
    );

    if (!is_resource($process)) {
        return ['exit' => 255, 'stdout' => '', 'stderr' => 'Unable to start PHP subprocess.'];
    }

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    return [
        'exit' => proc_close($process),
        'stdout' => trim($stdout),
        'stderr' => trim($stderr),
    ];
}

$baseEnvironment = getenv();
foreach (['DB_HOST', 'DB_PORT', 'DB_USER', 'DB_PASS', 'DB_NAME'] as $name) {
    unset($baseEnvironment[$name]);
}

$databaseConfigPath = var_export(dirname(__DIR__) . '/config/database.php', true);
$missingResult = runConfigurationProcess(
    'try { require ' . $databaseConfigPath . '; exit(2); } catch (RuntimeException $e) { echo $e->getMessage(); exit(0); }',
    array_merge($baseEnvironment, ['APP_ENV' => 'production'])
);

checkConfiguration('Production refuses an incomplete database target', $missingResult['exit'] === 0);
checkConfiguration('Database failure message does not reveal connection values', $missingResult['stdout'] === 'Database configuration is incomplete.');

$testEnvironment = array_merge($baseEnvironment, [
    'APP_ENV' => 'test',
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3307',
    'DB_USER' => 'synthetic_test_user',
    'DB_PASS' => bin2hex(random_bytes(16)),
    'DB_NAME' => 'synthetic_leave_test',
]);
$configuredResult = runConfigurationProcess(
    'require ' . $databaseConfigPath . '; echo APP_ENV . ":" . DB_PORT . ":" . DB_NAME;',
    $testEnvironment
);

checkConfiguration('Explicit test database configuration loads', $configuredResult['exit'] === 0);
checkConfiguration('Explicit test target is preserved', $configuredResult['stdout'] === 'test:3307:synthetic_leave_test');

$productionEmptyPassword = $testEnvironment;
$productionEmptyPassword['APP_ENV'] = 'production';
$productionEmptyPassword['DB_PASS'] = '   ';
$emptyPasswordResult = runConfigurationProcess(
    'try { require ' . $databaseConfigPath . '; exit(2); } catch (RuntimeException $e) { echo $e->getMessage(); exit(0); }',
    $productionEmptyPassword
);
checkConfiguration('Production refuses an empty database password', $emptyPasswordResult['exit'] === 0);

$connectionSource = file_get_contents(dirname(__DIR__) . '/model/ConnectionModel.php');
$smtpSource = file_get_contents(dirname(__DIR__) . '/config/smtp_config.php');
checkConfiguration('Connection model has no database fallback definitions', strpos($connectionSource, "define('DB_") === false);
checkConfiguration(
    'SMTP credentials are sourced from environment configuration',
    strpos($smtpSource, "kuberamEnvironmentValue('SMTP_USERNAME')") !== false
        && strpos($smtpSource, "kuberamEnvironmentValue('SMTP_PASSWORD')") !== false
);

echo "RESULT: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
