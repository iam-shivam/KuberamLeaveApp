<?php
session_start();
$assetPath = "../assets/";
$pageTitle = "Kuberam Infotech | Force Password Change";
include("includes/header.php");

if (!isset($_SESSION['officeUserName'])) {
    header("Location: ../index.php");
    exit();
}
?>

<div class="auth-page position-relative">
    <!-- Theme Switcher Top Right -->
    <div class="position-absolute top-0 end-0 p-3 p-md-4" style="z-index: 100;">
        <button id="theme-toggle-btn" type="button" onclick="toggleAppTheme()"
            class="btn btn-light border rounded-circle shadow-sm d-flex align-items-center justify-content-center p-2"
            style="width: 44px; height: 44px;" title="Switch Theme">
            <i class="bi bi-moon-stars-fill text-body-secondary fs-5"></i>
        </button>
    </div>

    <div class="auth-card text-center" style="max-width: 480px;">
        <!-- Company Logo Branding -->
        <div class="mb-4">
            <img src="../assets/images/KeberamInfotechLogo.png" alt="Kuberam Infotech" class="auth-logo mb-3"
                style="max-height: 52px; object-fit: contain;">
            <h4 class="font-heading fw-bold mb-1">Set Account Password</h4>
            <p class="text-muted small">First Login Security Requirement</p>
        </div>

        <div class="alert alert-warning border-0 small rounded-3 text-start mb-4">
            <i class="bi bi-shield-lock-fill me-1"></i> You are logging in for the first time or using a temporary
            password. You must set a new password before accessing your dashboard.
        </div>

        <form role="form" action="../controller/UserController.php" method="post" id="changePassForm"
            class="text-start">
            <?php if (function_exists('renderCsrfField'))
                renderCsrfField(); ?>

            <div class="mb-3">
                <label for="newPassword" class="form-label">New Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-body-tertiary border-end-0 text-muted">
                        <i class="bi bi-key"></i>
                    </span>
                    <input type="password" name="newPassword" placeholder="Enter new password..."
                        class="form-control border-start-0 border-end-0 ps-0" id="newPassword" required minlength="6">
                    <button type="button" class="btn btn-outline-secondary border-start-0 password-toggle-btn"
                        title="Show password" aria-label="Show password">
                        <i class="bi bi-eye-fill"></i>
                    </button>
                </div>
                <div class="form-text text-muted small mt-1">Minimum 6 characters. Use a mix of letters & numbers.</div>
            </div>

            <div class="mb-4">
                <label for="confirmPassword" class="form-label">Confirm New Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-body-tertiary border-end-0 text-muted">
                        <i class="bi bi-key-fill"></i>
                    </span>
                    <input type="password" name="confirmPassword" placeholder="Re-enter new password..."
                        class="form-control border-start-0 border-end-0 ps-0" id="confirmPassword" required minlength="6">
                    <button type="button" class="btn btn-outline-secondary border-start-0 password-toggle-btn"
                        title="Show password" aria-label="Show password">
                        <i class="bi bi-eye-fill"></i>
                    </button>
                </div>
                <div id="passMatchErr" class="text-danger small mt-1 d-none"><i class="bi bi-x-circle me-1"></i>
                    Passwords do not match!</div>
            </div>

            <button type="submit" name="btnFirstPasswordChange" id="btnSubmitPass"
                class="btn btn-primary-kuberam w-100 py-2.5 font-heading fw-semibold shadow-sm">
                <i class="bi bi-shield-check me-1"></i> Save Password & Continue
            </button>
        </form>

        <div class="mt-4 pt-3 border-top border-secondary border-opacity-10 text-center">
            <small class="text-muted">© <?php echo date('Y'); ?> Kuberam Infotech. All rights reserved.</small>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var newPass = document.getElementById('newPassword');
        var confPass = document.getElementById('confirmPassword');
        var err = document.getElementById('passMatchErr');
        var btn = document.getElementById('btnSubmitPass');
        var form = document.getElementById('changePassForm');

        form.addEventListener('submit', function (e) {
            if (newPass.value !== confPass.value) {
                e.preventDefault();
                err.classList.remove('d-none');
                confPass.focus();
            } else {
                err.classList.add('d-none');
            }
        });

        confPass.addEventListener('input', function () {
            if (newPass.value !== confPass.value) {
                err.classList.remove('d-none');
            } else {
                err.classList.add('d-none');
            }
        });
    });
</script>

<?php include("includes/footer.php"); ?>