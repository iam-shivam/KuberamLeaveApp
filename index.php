<?php session_start(); ?>
<?php
$assetPath = "assets/";
$pageTitle = "Kuberam Infotech | Employee Portal Login";
include("view/includes/header.php");
?>

<div class="auth-wrapper min-vh-100 d-flex flex-column justify-content-between position-relative">
    <!-- Top Bar with Theme Toggle -->
    <div class="position-absolute top-0 end-0 p-3 p-md-4" style="z-index: 100;">
        <button id="theme-toggle-btn" type="button" onclick="toggleAppTheme()"
            class="btn border rounded-circle shadow-sm d-flex align-items-center justify-content-center p-2"
            style="width: 42px; height: 42px;" title="Switch Theme" aria-label="Switch Theme">
            <i class="bi bi-moon-stars-fill fs-5"></i>
        </button>
    </div>

    <div class="container-fluid flex-grow-1 d-flex align-items-center justify-content-center p-0">
        <div class="row g-0 w-100 min-vh-100">

            <!-- LEFT PANEL: Minimal & Professional Enterprise Brand Panel (Desktop) -->
            <div class="col-lg-5 col-xl-5 d-none d-lg-flex flex-column justify-content-between p-5 auth-left-panel">

                <!-- Center Brand Content Block -->
                <div class="d-flex flex-column align-items-center auth-left-panel-content"
                    style="max-width: 520px;">
                    <img src="assets/images/KeberamInfotechLogo.png" alt="Kuberam Infotech" class="mb-4 d-block"
                        style="width: 165px; max-width: 100%; height: auto; object-fit: contain;">
                                        <h3 class="auth-left-title font-heading fw-bold mb-2 text-center">Employee &amp; Leave Management System</h3>
                    <p class="auth-left-desc font-sans mt-2 mb-0 text-center">
                        Welcome to the Kuberam Infotech Portal. Access real-time leave metrics, automated accrual ledgers, identity verification, and administrative approvals in one secure platform.
                    </p>

                </div>

                <!-- Footer Copyright -->
                <div class="pt-3 auth-left-footer">
                    © 2026 Kuberam Infotech. All rights reserved.
                </div>
            </div>

            <!-- RIGHT PANEL: Clean & Minimal Login Form -->
            <div
                class="col-12 col-lg-7 col-xl-7 d-flex flex-column justify-content-center align-items-center p-4 p-md-5 auth-right-panel">
                <div class="auth-form-container">

                    <!-- Mobile Brand Header (Visible on Mobile/Tablet) -->
                    <div class="text-center mb-4 d-lg-none">
                        <img src="assets/images/KeberamInfotechLogo.png" alt="Kuberam Infotech" class="mb-2"
                            style="width: 155px; max-width: 100%; height: auto; object-fit: contain;">
                        <h6 class="font-heading fw-bold text-muted mb-0">Employee & Leave Management System</h6>
                    </div>

                    <!-- Welcome Heading -->
                    <div class="mb-4">
                        <h3 class="auth-form-title font-heading fw-bold mb-1">Welcome Back</h3>
                        <p class="auth-form-subtitle small mb-0">Sign in to your account to access the employee portal
                        </p>
                    </div>

                    <?php if (isset($_SESSION["LoginError"]) && $_SESSION["LoginError"] == 1): ?>
                        <div id="login-error-alert"
                            class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 text-start py-2.5 px-3 mb-4 border-0 rounded-3 shadow-sm"
                            role="alert">
                            <i class="bi bi-exclamation-triangle-fill fs-5 flex-shrink-0"></i>
                            <div class="small flex-grow-1">
                                <strong>Invalid Credentials!</strong> Please check your office code and password.
                            </div>
                            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"
                                aria-label="Close"></button>
                        </div>
                        <?php unset($_SESSION["LoginError"]); ?>
                    <?php endif; ?>

                    <form role="form" action="controller/LoginController.php" method="post" class="text-start">
                        <?php if (function_exists('renderCsrfField'))
                            renderCsrfField(); ?>

                        <!-- Office Code / Email Input -->
                        <div class="mb-3.5">
                            <label for="form-username" class="form-label font-heading fw-semibold">Office Code or
                                Email</label>
                            <div class="input-icon-wrapper">
                                <i class="bi bi-person-vcard-fill input-icon"></i>
                                <input type="text" name="officeUserCode"
                                    placeholder="Enter your office code or email address"
                                    class="form-control form-control-modern ps-5 py-2.5" id="form-username" required
                                    autocomplete="username">
                            </div>
                        </div>

                        <!-- Password Input with Single Eye Toggle -->
                        <div class="mb-4">
                            <label for="form-password" class="form-label font-heading fw-semibold">Password</label>
                            <div class="input-icon-wrapper">
                                <i class="bi bi-shield-lock-fill input-icon"></i>
                                <input type="password" name="officeUserPass" placeholder="Enter your password"
                                    class="form-control form-control-modern ps-5 pe-5 py-2.5" id="form-password"
                                    required autocomplete="current-password">
                                <button type="button"
                                    class="btn btn-link text-muted position-absolute end-0 top-50 translate-middle-y me-2 p-1 border-0 shadow-none password-toggle-btn"
                                    title="Show password" aria-label="Show password">
                                    <i class="bi bi-eye-fill"></i>
                                </button>
                            </div>
                            <!-- Forgot Password Link -->
                            <div class="text-end mt-2">
                                <a href="view/recoverPassword.php"
                                    class="text-decoration-none small fw-semibold auth-link">
                                    <i class="bi bi-key-fill me-1"></i>Forgot Password?
                                </a>
                            </div>
                        </div>

                        <!-- Sign In Button -->
                        <button type="submit" name="btnSubmit"
                            class="btn btn-primary-kuberam w-100 py-3 font-heading fw-bold d-flex align-items-center justify-content-center gap-2 shadow-sm mb-3"
                            style="font-size: 1rem; min-height: 48px;">
                            <span>Sign In</span>
                            <i class="bi bi-arrow-right-circle-fill fs-5"></i>
                        </button>
                    </form>

                    <!-- Footer -->
                    <div class="mt-4 pt-3 border-top border-secondary border-opacity-10 text-center">
                        <small class="text-muted d-block mb-1">Powered by <strong>Kuberam Infotech</strong></small>
                        <small class="text-muted" style="font-size: 0.75rem;">© <?php echo date('Y'); ?> Kuberam
                            Infotech. All rights reserved.</small>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Auto-dismiss login error alert after 5 seconds
        const loginAlert = document.getElementById('login-error-alert');
        if (loginAlert) {
            setTimeout(function () {
                if (window.bootstrap && bootstrap.Alert) {
                    const alertInstance = bootstrap.Alert.getOrCreateInstance(loginAlert);
                    alertInstance.close();
                } else {
                    loginAlert.style.transition = 'opacity 0.5s ease';
                    loginAlert.style.opacity = '0';
                    setTimeout(function () { loginAlert.remove(); }, 500);
                }
            }, 5000);
        }
    });
</script>

<?php include("view/includes/footer.php"); ?>