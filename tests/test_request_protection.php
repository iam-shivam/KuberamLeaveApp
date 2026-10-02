<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
$security = file_get_contents($root . '/view/includes/security.php');
$logout = file_get_contents($root . '/controller/LogoutController.php');
$leaveTypeController = file_get_contents($root . '/controller/LeaveTypeController.php');
$leaveTypeView = file_get_contents($root . '/view/ManageLeaveTypes.php');
$topbar = file_get_contents($root . '/view/includes/topbar.php');
$sidebar = file_get_contents($root . '/view/includes/sidebar.php');
$statusView = file_get_contents($root . '/view/OnboardingStatus.php');
$passed = 0;
$failed = 0;

function checkRequestProtection($description, $condition)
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

checkRequestProtection('CSRF tokens use random_bytes without a weak fallback', strpos($security, 'random_bytes(32)') !== false && strpos($security, 'uniqid(') === false);
checkRequestProtection('CSRF verification fails closed whenever called', strpos($security, "REQUEST_METHOD'] === 'POST'") === false && strpos($security, 'hash_equals') !== false);
checkRequestProtection('Logout accepts POST only', strpos($logout, "REQUEST_METHOD'] !== 'POST'") !== false && strpos($logout, "header('Allow: POST')") !== false);
checkRequestProtection('Logout validates CSRF and destroys the session', strpos($logout, 'verifyCsrfToken();') !== false && strpos($logout, 'session_destroy();') !== false);
checkRequestProtection('Logout expires the session cookie', strpos($logout, 'setcookie(session_name()') !== false);
checkRequestProtection('Leave-type controller rejects non-POST requests before loading its model', strpos($leaveTypeController, "REQUEST_METHOD'] !== 'POST'") < strpos($leaveTypeController, 'LeaveTypeModel.php'));
checkRequestProtection('Leave-type toggle reads its identifier from POST', strpos($leaveTypeController, "\$_POST['id']") !== false && strpos($leaveTypeController, "\$_GET['id']") === false);
checkRequestProtection('Leave-type toggle UI submits a CSRF-protected form', strpos($leaveTypeView, 'action="../controller/LeaveTypeController.php?action=toggle_status" method="POST"') !== false && strpos($leaveTypeView, '<?php renderCsrfField(); ?>') !== false);

$logoutForms = $topbar . $sidebar . $statusView;
checkRequestProtection('All rendered logout controls are POST forms', substr_count($logoutForms, 'action="../controller/LogoutController.php" method="POST"') === 3);
checkRequestProtection('All rendered logout controls include CSRF fields', substr_count($logoutForms, '<?php renderCsrfField(); ?>') >= 3);
checkRequestProtection('No rendered logout control remains a direct link', strpos($logoutForms, 'href="../controller/LogoutController.php"') === false);

echo "RESULT: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
