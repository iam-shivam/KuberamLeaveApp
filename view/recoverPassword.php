<?php session_start(); ?>
<?php
$assetPath = "../assets/";
$pageTitle = "Kuberam Infotech | Password Recovery";
include("includes/header.php");
?>

<div class="auth-page position-relative">
    <div class="position-absolute top-0 end-0 p-4">
        <button id="theme-toggle-btn" onclick="toggleAppTheme()"
            class="btn btn-light border-0 rounded-circle shadow-sm d-flex align-items-center justify-content-center p-2"
            style="width: 44px; height: 44px;" title="Switch Theme">
            <i class="bi bi-moon-stars-fill text-body-secondary fs-5"></i>
        </button>
    </div>

    <div class="auth-card text-center">
        <!-- Company Logo Branding -->
        <div class="mb-4">
            <img src="../assets/images/KeberamInfotechLogo.png" alt="Kuberam Infotech" class="auth-logo mb-3"
                style="max-height: 52px; object-fit: contain;">
            <h4 class="font-heading fw-bold mb-1">Recover Password</h4>
            <p class="text-muted small mb-0">Enter your registered office email address to receive your password</p>
        </div>

        <?php
        if (isset($_SESSION['msg'])) {
            if ($_SESSION['msg'] == 1) {
                ?>
                <div class="alert alert-success d-flex align-items-center gap-2 text-start py-2.5 px-3 mb-4 border-0 rounded-3"
                    role="alert">
                    <i class="bi bi-check-circle-fill fs-5 flex-shrink-0 text-success"></i>
                    <div>
                        <strong>Email Sent!</strong> Your password has been dispatched to your mailbox.
                        <a href="../index.php" class="alert-link">Back to Sign In</a>
                    </div>
                </div>
                <?php
            } elseif ($_SESSION['msg'] == 2) {
                ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 text-start py-2.5 px-3 mb-4 border-0 rounded-3"
                    role="alert">
                    <i class="bi bi-exclamation-triangle-fill fs-5 flex-shrink-0 text-danger"></i>
                    <div>
                        <strong>Email Dispatch Failed!</strong> The system found your account, but failed to send the email due
                        to a mail server configuration error. Please contact your portal administrator to check SMTP
                        credentials.
                    </div>
                </div>
                <?php
            } elseif ($_SESSION['msg'] == 3) {
                ?>
                <div class="alert alert-warning d-flex align-items-center gap-2 text-start py-2.5 px-3 mb-4 border-0 rounded-3"
                    role="alert">
                    <i class="bi bi-info-circle-fill fs-5 flex-shrink-0 text-warning"></i>
                    <div>
                        <strong>Notifications Disabled!</strong> Portal email notifications are currently disabled. Please
                        contact your portal administrator to enable them in settings.
                    </div>
                </div>
                <?php
            } else {
                ?>
                <div class="alert alert-warning d-flex align-items-center gap-2 text-start py-2.5 px-3 mb-4 border-0 rounded-3"
                    role="alert">
                    <i class="bi bi-info-circle-fill fs-5 flex-shrink-0 text-warning"></i>
                    <div>
                        Searching user account, please wait or <a href="../index.php" class="alert-link">Return to Login</a>
                    </div>
                </div>
                <?php
            }
            unset($_SESSION['msg']);
        }
        ?>

        <form role="form" action="../controller/vendorSwiftMailerController.php" method="post" class="text-start">
            <div class="mb-4">
                <label for="form-email" class="form-label font-heading fw-semibold">Office Email Address</label>
                <div class="input-icon-wrapper">
                    <i class="bi bi-envelope-at-fill input-icon"></i>
                    <input type="email" name="officeUserEmail"
                        placeholder="Enter your office email (e.g. name@kuberaminfotech.com)"
                        class="form-control form-control-modern ps-5 py-2.5" id="form-email" required>
                </div>
            </div>

            <button type="submit" name="btnRecover"
                class="btn btn-primary-kuberam w-100 py-3 font-heading fw-semibold d-flex align-items-center justify-content-center gap-2 shadow-sm mb-3"
                style="font-size: 1rem;">
                <i class="bi bi-send-fill"></i> Recover Password
            </button>

            <a href="../index.php" class="btn btn-light w-100 py-2.5 fw-semibold border text-muted">
                <i class="bi bi-arrow-left me-1"></i> Back to Sign In
            </a>
        </form>

        <div class="mt-4 pt-3 border-top border-secondary border-opacity-10 text-center">
            <small class="text-muted">© <?php echo date('Y'); ?> Kuberam Infotech. All rights reserved.</small>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>