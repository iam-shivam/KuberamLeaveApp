<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$passed = 0;
$failed = 0;

function checkRecoveryContainment($description, $condition)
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

$root = dirname(__DIR__);
$controller = file_get_contents($root . '/controller/vendorSwiftMailerController.php');
$view = file_get_contents($root . '/view/recoverPassword.php');
$loginModel = file_get_contents($root . '/model/LoginModel.php');
$mailerModel = file_get_contents($root . '/model/vendorSwiftMailerModel.php');

checkRecoveryContainment('Recovery endpoint returns a service-unavailable response', strpos($controller, 'http_response_code(503)') !== false);
checkRecoveryContainment('Recovery endpoint does not query account data', strpos($controller, 'LoginModel') === false && strpos($controller, '$_POST') === false);
checkRecoveryContainment('Recovery endpoint response is account-neutral', strpos($controller, 'account assistance') !== false);
checkRecoveryContainment('Recovery page no longer submits an email address', stripos($view, '<form') === false && strpos($view, 'officeUserEmail') === false);
checkRecoveryContainment('Login no longer stores a password value in session', strpos($loginModel, "SESSION['officeUserPass']") === false);
checkRecoveryContainment('Stored-password recovery query was removed', strpos($loginModel, 'getPasswordByEmail') === false);
checkRecoveryContainment('Mailer cannot send a recovered stored password', strpos($mailerModel, 'function sendMessage') === false && stripos($mailerModel, 'recovered portal password') === false);
checkRecoveryContainment('Mail failure logs exclude password and recipient details', strpos($mailerModel, 'logEmailFallback') === false && strpos($mailerModel, 'Temp Password:') === false);

echo "RESULT: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
