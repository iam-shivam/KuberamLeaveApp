<?php session_start(); ?>
<?php
$assetPath = "assets/";
$pageTitle = "Kuberam Infotech | Portal Login";
include("view/includes/header.php");
?>

<div class="auth-page position-relative">
    <!-- Theme Switcher Top Right -->
    <div class="position-absolute top-0 end-0 p-4">
        <button id="theme-toggle-btn" type="button" onclick="toggleAppTheme()"
            class="btn btn-outline-secondary border-secondary-subtle rounded-circle shadow-sm d-flex align-items-center justify-content-center p-2"
            style="width: 44px; height: 44px; z-index: 10;" title="Switch Theme">
            <i class="bi bi-moon-stars-fill text-body-secondary fs-5"></i>
        </button>
    </div>

    <div class="auth-card text-center">
        <!-- Company Logo Branding -->
        <div class="mb-4">
            <img src="assets/images/KeberamInfotechLogo.png" alt="Kuberam Infotech" class="auth-logo mb-3"
                style="max-height: 52px; object-fit: contain;">
            <h4 class="font-heading fw-bold mb-1">Leave Management System</h4>
            <!-- <p class="text-muted small mb-0">Enterprise Edition v2.0</p> -->
        </div>

        <?php if (isset($_SESSION["LoginError"]) && $_SESSION["LoginError"] == 1): ?>
            <div id="login-error-alert"
                class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 text-start py-2.5 px-3 mb-4 border-0 rounded-3 shadow-sm"
                role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5 flex-shrink-0"></i>
                <div class="small flex-grow-1">
                    <strong>Invalid Credentials!</strong> Please check your office code and password.
                </div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION["LoginError"]); ?>
        <?php endif; ?>

        <form role="form" action="controller/LoginController.php" method="post" class="text-start">
            <?php if (function_exists('renderCsrfField'))
                renderCsrfField(); ?>

            <!-- Office Code or Email Input Field -->
            <div class="mb-3.5">
                <label for="form-username" class="form-label font-heading fw-semibold">Office Code or Email</label>
                <div class="input-icon-wrapper">
                    <i class="bi bi-person-vcard-fill input-icon"></i>
                    <input type="text" name="officeUserCode" placeholder="Enter your office code or email address"
                        class="form-control form-control-modern ps-5 py-2.5" id="form-username" required
                        autocomplete="username">
                </div>
            </div>

            <!-- Password Input Field -->
            <div class="mb-4">
                <label for="form-password" class="form-label font-heading fw-semibold">Password</label>
                <div class="input-icon-wrapper">
                    <i class="bi bi-shield-lock-fill input-icon"></i>
                    <input type="password" name="officeUserPass" placeholder="Enter your password"
                        class="form-control form-control-modern ps-5 pe-5 py-2.5" id="form-password" required
                        autocomplete="current-password">
                    <button type="button"
                        class="btn btn-link text-muted position-absolute end-0 top-50 translate-middle-y me-2 p-1 border-0 shadow-none password-toggle-btn"
                        id="togglePasswordBtn" title="Toggle Password Visibility">
                        <i class="bi bi-eye-fill" id="togglePasswordIcon"></i>
                    </button>
                </div>
                <!-- Forgot Password Placed Directly After Password Field -->
                <div class="text-end mt-2">
                    <a href="view/recoverPassword.php"
                        class="text-decoration-none small text-primary fw-semibold auth-link">
                        <i class="bi bi-key-fill me-1"></i>Forgot Password?
                    </a>
                </div>
            </div>

            <!-- Sign In Submit Button -->
            <button type="submit" name="btnSubmit"
                class="btn btn-primary-kuberam w-100 py-3 font-heading fw-semibold d-flex align-items-center justify-content-center gap-2 shadow-sm mb-2"
                style="font-size: 1rem;">
                <span>Sign In to Portal</span>
                <i class="bi bi-arrow-right-circle-fill fs-5"></i>
            </button>
        </form>

        <div class="mt-4 pt-3 border-top border-secondary border-opacity-10 text-center">
            <small class="text-muted d-block mb-1">Powered by <strong>Kuberam Infotech</strong></small>
            <small class="text-muted" style="font-size: 0.75rem;">© <?php echo date('Y'); ?> Kuberam Infotech. All
                rights reserved.</small>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggleBtn = document.getElementById('togglePasswordBtn');
        const passwordInput = document.getElementById('form-password');
        const toggleIcon = document.getElementById('togglePasswordIcon');

        if (toggleBtn && passwordInput && toggleIcon) {
            toggleBtn.addEventListener('click', function () {
                const isPassword = passwordInput.getAttribute('type') === 'password';
                passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                toggleIcon.className = isPassword ? 'bi bi-eye-slash-fill' : 'bi bi-eye-fill';
            });
        }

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