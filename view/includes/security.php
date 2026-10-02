<?php
/**
 * Kuberam Infotech - Enterprise Security, RBAC Guard & Session Protection
 * Provides CSRF protection, RBAC permission authorization, secure session timeout management, and audit logging.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// HTTP Security Headers
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: SAMEORIGIN");
header("Referrer-Policy: strict-origin-when-cross-origin");

function checkAuthenticated() {
    if (!isset($_SESSION['officeUserName']) || !isset($_SESSION['isLogin']) || $_SESSION['isLogin'] != 1) {
        $redirect = file_exists('index.php') ? 'index.php' : '../index.php';
        header("Location: " . $redirect);
        exit();
    }

    // 1-Hour Inactivity Session Protection (3600 Seconds)
    $maxInactivity = 3600;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $maxInactivity) {
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['session_timeout'] = 1;
        $redirect = file_exists('index.php') ? 'index.php?msg=timeout' : '../index.php?msg=timeout';
        header("Location: " . $redirect);
        exit();
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Granular Permission Check Helper
 */
function hasPermission($permissionKey) {
    if (!isset($_SESSION['officeUserCode'])) {
        return false;
    }
    $empCode = $_SESSION['officeUserCode'];

    require_once(__DIR__ . "/../../model/RbacModel.php");
    $rbac = new RbacModel();
    return $rbac->hasPermission($empCode, $permissionKey);
}

function isSupervisorUser($employeeCode = null) {
    $actorEmployeeCode = $employeeCode === null
        ? (isset($_SESSION['officeUserCode']) ? (string) $_SESSION['officeUserCode'] : '')
        : (string) $employeeCode;
    if ($actorEmployeeCode === '') {
        return false;
    }

    require_once(__DIR__ . "/../../model/RbacModel.php");
    $rbac = new RbacModel();
    return $rbac->isSupervisor($actorEmployeeCode);
}

function canAccessEmployeeInScope($targetEmployeeCode, $requiredPermission, $allowSelf = true) {
    $actorEmployeeCode = isset($_SESSION['officeUserCode']) ? (string) $_SESSION['officeUserCode'] : '';
    if ($actorEmployeeCode === '') {
        return false;
    }

    require_once(__DIR__ . "/../../model/RbacModel.php");
    $rbac = new RbacModel();
    return $rbac->canAccessEmployeeInScope(
        $actorEmployeeCode,
        (string) $targetEmployeeCode,
        (string) $requiredPermission,
        (bool) $allowSelf
    );
}

function checkEmployeeScope($targetEmployeeCode, $requiredPermission, $allowSelf = true) {
    checkAuthenticated();
    if (!canAccessEmployeeInScope($targetEmployeeCode, $requiredPermission, $allowSelf)) {
        http_response_code(403);
        die("Security Error: Access Denied. You are not authorized to access this employee record.");
    }
}

function isSuperAdmin() {
    $roleId = isset($_SESSION['role_id']) ? intval($_SESSION['role_id']) : (isset($_SESSION['empType']) ? intval($_SESSION['empType']) : 3);
    return $roleId === 1 || (isset($_SESSION['empType']) && intval($_SESSION['empType']) === 1);
}

/**
 * Enforce Permission Guard (Returns 403 HTTP response if unauthorized)
 */
function checkPermission($permissionKey) {
    checkAuthenticated();
    if (!hasPermission($permissionKey)) {
        http_response_code(403);
        die("Security Error: Access Denied. You do not have permission ('" . htmlspecialchars($permissionKey) . "') to perform this operation.");
    }
}

function checkRoles($allowedRoles) {
    checkAuthenticated();
    $role = isset($_SESSION['empType']) ? intval($_SESSION['empType']) : 3;
    if (!in_array($role, $allowedRoles)) {
        http_response_code(403);
        die("Security Error: Unauthorized role access.");
    }
}

function checkOwnership($resourceEmployeeCode, $allowSupervisorScope = false) {
    checkAuthenticated();
    $actingEmployeeCode = isset($_SESSION['officeUserCode']) ? (string) $_SESSION['officeUserCode'] : '';
    $ownerEmployeeCode = (string) $resourceEmployeeCode;

    if ($actingEmployeeCode !== '' && hash_equals($actingEmployeeCode, $ownerEmployeeCode)) {
        return;
    }

    if (hasPermission('document.view') && hasPermission('document.download')) {
        if (!isSupervisorUser()) {
            return;
        }

        if ($allowSupervisorScope && canAccessEmployeeInScope($ownerEmployeeCode, 'document.view', false)) {
            return;
        }
    }

    http_response_code(403);
    die("Security Error: Access Denied. You are not authorized to access this document.");
}

if (!function_exists('logAuditEvent')) {
    function logAuditEvent($action, $description) {
        $empCode = $_SESSION['officeUserCode'] ?? 'SYSTEM';
        if (file_exists(__DIR__ . '/../../model/RbacModel.php')) {
            require_once(__DIR__ . '/../../model/RbacModel.php');
        }
        if (class_exists('RbacModel')) {
            try {
                $rbac = new RbacModel();
                $rbac->logAudit($empCode, $action, $description);
            } catch (Exception $e) {}
        }
    }
}

/**
 * Clean day formatting helper (e.g., 12.00 -> '12', 2.50 -> '2.5')
 */
if (!function_exists('formatLeaveDays')) {
    function formatLeaveDays($days) {
        $floatDays = floatval($days);
        if (floor($floatDays) == $floatDays) {
            return (string)intval($floatDays);
        }
        return (string)round($floatDays, 2);
    }
}

// Session Timeout Management (30 Minutes = 1800 Seconds)
$sessionTimeout = 1800;
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $sessionTimeout)) {
    session_unset();
    session_destroy();
    session_start();
    $_SESSION['LoginError'] = 1;
    header("Location: " . (file_exists('index.php') ? 'index.php' : '../index.php'));
    exit();
}
$_SESSION['LAST_ACTIVITY'] = time();

// First-Login Guard: Force Password Change
$currentScript = basename($_SERVER['PHP_SELF']);
if (isset($_SESSION['requirePasswordChange']) && $_SESSION['requirePasswordChange'] == 1) {
    $allowedPasswordChangeScripts = ['changePassword.php', 'UserController.php', 'LogoutController.php'];
    if (!in_array($currentScript, $allowedPasswordChangeScripts)) {
        $redirectUrl = file_exists('changePassword.php') ? 'changePassword.php' : (file_exists('view/changePassword.php') ? 'view/changePassword.php' : '../view/changePassword.php');
        header("Location: " . $redirectUrl);
        exit();
    }
}

// First-Login & Verification Workflow Guard for Authenticated Accounts
if (isset($_SESSION['isLogin']) && $_SESSION['isLogin'] == 1) {
    $roleId = isset($_SESSION['role_id']) ? intval($_SESSION['role_id']) : (isset($_SESSION['empType']) ? intval($_SESSION['empType']) : 3);
    // Super Admin (Role 1) & HR Admin (Role 2) are exempt from onboarding workflow restrictions
    if ($roleId != 1 && $roleId != 2) {
        $onboardingStatus = isset($_SESSION['onboarding_status']) ? $_SESSION['onboarding_status'] : 'COMPLETED';

        if ($onboardingStatus === 'INCOMPLETE' || $onboardingStatus === 'REJECTED') {
            $exemptScripts = ['Onboarding.php', 'OnboardingController.php', 'LogoutController.php', 'changePassword.php', 'UserController.php', 'DocumentController.php'];
            if (!in_array($currentScript, $exemptScripts)) {
                $_SESSION['onboarding_nav_blocked'] = "Please first complete your details or info before accessing other pages.";
                $onboardingUrl = file_exists('Onboarding.php') ? 'Onboarding.php' : (file_exists('view/Onboarding.php') ? 'view/Onboarding.php' : '../view/Onboarding.php');
                header("Location: " . $onboardingUrl);
                exit();
            }
        } elseif ($onboardingStatus === 'PENDING_VERIFICATION') {
            $exemptScripts = ['OnboardingStatus.php', 'OnboardingController.php', 'LogoutController.php', 'changePassword.php', 'UserController.php', 'DocumentController.php'];
            if (!in_array($currentScript, $exemptScripts)) {
                $statusUrl = file_exists('OnboardingStatus.php') ? 'OnboardingStatus.php' : (file_exists('view/OnboardingStatus.php') ? 'view/OnboardingStatus.php' : '../view/OnboardingStatus.php');
                header("Location: " . $statusUrl);
                exit();
            }
        } elseif ($onboardingStatus === 'APPROVED' || $onboardingStatus === 'COMPLETED') {
            if ($currentScript === 'OnboardingStatus.php') {
                $dashUrl = file_exists('LeaveApplication.php') ? 'LeaveApplication.php' : (file_exists('view/LeaveApplication.php') ? 'view/LeaveApplication.php' : '../view/LeaveApplication.php');
                header("Location: " . $dashUrl);
                exit();
            }
        }
    }
}

// CSRF Token Helpers
if (empty($_SESSION['csrf_token'])) {
    try {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } catch (Throwable $e) {
        error_log('Unable to initialize CSRF protection: ' . get_class($e));
        http_response_code(500);
        die('Security protection could not be initialized.');
    }
}

function getCsrfToken() {
    return isset($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : '';
}

function renderCsrfField() {
    $token = getCsrfToken();
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

function verifyCsrfToken() {
    $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (empty($token) || !hash_equals((string) $_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die('Security Error: Invalid CSRF token.');
    }
}

// Input Sanitization Helper
function sanitizeInput($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Password Hashing & Verification Helpers (Modern PHP password_hash / password_verify)
function kuberamHashPassword($plainPassword) {
    return password_hash($plainPassword, PASSWORD_DEFAULT);
}

function kuberamVerifyPassword($plainPassword, $hash) {
    if (password_get_info($hash)['algo'] !== null) {
        return password_verify($plainPassword, $hash);
    }
    return ($plainPassword === $hash);
}
?>
