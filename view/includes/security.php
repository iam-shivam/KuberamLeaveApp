<?php
/**
 * Kuberam Infotech - Enterprise Security & Session Guard
 * Provides CSRF protection, secure session timeout management, and input sanitization helpers.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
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
if (isset($_SESSION['requirePasswordChange']) && $_SESSION['requirePasswordChange'] == 1 && $currentScript !== 'changePassword.php' && $currentScript !== 'LogoutController.php') {
    $redirectUrl = file_exists('view/changePassword.php') ? 'view/changePassword.php' : 'changePassword.php';
    header("Location: " . $redirectUrl);
    exit();
}

// CSRF Token Helpers
if (empty($_SESSION['csrf_token'])) {
    if (function_exists('random_bytes')) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        $_SESSION['csrf_token'] = md5(uniqid(rand(), true));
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
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (empty($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            die("Security Error: Invalid CSRF Token verification failed.");
        }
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
    if (password_get_info($hash)['algo'] !== 0) {
        return password_verify($plainPassword, $hash);
    }
    // Fallback for legacy plain text passwords stored in DB
    return ($plainPassword === $hash);
}
?>
