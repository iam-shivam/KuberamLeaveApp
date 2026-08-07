<?php
include_once("../model/SystemSettingModel.php");

if (!isset($_SESSION['officeUserName'])) {
    header("Location: ../index.php");
    exit();
}

$empType = isset($_SESSION['empType']) ? intval($_SESSION['empType']) : 3;
if ($empType != 1) {
    header("Location: LeaveApplication.php");
    exit();
}

$pageTitle = "Kuberam Infotech | System Settings";
$pageHeaderTitle = "Leave Portal Settings";
$assetPath = "../assets/";
include("includes/header.php");

$objSetting = new SystemSetting();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnSaveSettings'])) {
    $objSetting->updateSetting('sick_leave_monthly_credit', $_POST['sick_leave_monthly_credit']);
    $objSetting->updateSetting('sick_leave_max_balance', $_POST['sick_leave_max_balance']);
    $objSetting->updateSetting('annual_leave_carry_forward_type', $_POST['annual_leave_carry_forward_type']);
    $objSetting->updateSetting('annual_leave_carry_forward_max', $_POST['annual_leave_carry_forward_max']);
    $objSetting->updateSetting('exclude_holidays_from_leave_days', isset($_POST['exclude_holidays_from_leave_days']) ? '1' : '0');
    $objSetting->updateSetting('email_notifications_enabled', isset($_POST['email_notifications_enabled']) ? '1' : '0');
    $_SESSION['settingsSuccess'] = "System settings updated successfully.";
}

$settings = $objSetting->getAllSettings();
?>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content">
            <div class="row justify-content-center">
                <div class="col-12 col-lg-8">
                    <div class="card-modern mb-4">
                        <div class="card-header-modern">
                            <h5 class="m-0 font-heading fw-bold">
                                <i class="bi bi-gear-fill text-primary me-2"></i>Global Portal Settings
                            </h5>
                            <small class="text-muted">Configure monthly allocation rates, accumulation caps, and policy rules</small>
                        </div>
                        <div class="card-body-modern">
                            <?php if (isset($_SESSION['settingsSuccess'])): ?>
                                <div class="alert alert-success border-0 rounded-3 p-3 mb-3 d-flex align-items-center gap-2">
                                    <i class="bi bi-check-circle-fill fs-5"></i>
                                    <div><?php echo htmlspecialchars($_SESSION['settingsSuccess']); unset($_SESSION['settingsSuccess']); ?></div>
                                </div>
                            <?php endif; ?>

                            <form action="SystemSettings.php" method="post">
                                <h6 class="font-heading fw-bold text-primary mb-3">Sick Leave Policy</h6>
                                
                                <div class="row g-3 mb-4">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label font-heading fw-semibold">Monthly Allocation Credit (Days)</label>
                                        <input type="number" step="0.25" min="0" name="sick_leave_monthly_credit" value="<?php echo htmlspecialchars($settings['sick_leave_monthly_credit'] ?? '1.00'); ?>" class="form-control" required>
                                        <small class="text-muted">Credit automatically awarded per employee per month</small>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label font-heading fw-semibold">Maximum Balance Cap (Days)</label>
                                        <input type="number" step="1" min="1" name="sick_leave_max_balance" value="<?php echo htmlspecialchars($settings['sick_leave_max_balance'] ?? '12.00'); ?>" class="form-control" required>
                                        <small class="text-muted">Maximum Sick Leave balance cap (default 12 days)</small>
                                    </div>
                                </div>

                                <hr class="my-4 border-secondary border-opacity-10">

                                <h6 class="font-heading fw-bold text-primary mb-3">Annual Leave Policy</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label font-heading fw-semibold">Carry Forward Policy</label>
                                        <select name="annual_leave_carry_forward_type" class="form-select">
                                            <option value="LIMITED" <?php echo (($settings['annual_leave_carry_forward_type'] ?? '') == 'LIMITED') ? 'selected' : ''; ?>>LIMITED (Cap max days)</option>
                                            <option value="UNLIMITED" <?php echo (($settings['annual_leave_carry_forward_type'] ?? '') == 'UNLIMITED') ? 'selected' : ''; ?>>UNLIMITED (No cap)</option>
                                            <option value="EXPIRE" <?php echo (($settings['annual_leave_carry_forward_type'] ?? '') == 'EXPIRE') ? 'selected' : ''; ?>>EXPIRE (Use or lose)</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label font-heading fw-semibold">Max Carry Forward Days</label>
                                        <input type="number" step="1" min="0" name="annual_leave_carry_forward_max" value="<?php echo htmlspecialchars($settings['annual_leave_carry_forward_max'] ?? '10.00'); ?>" class="form-control" required>
                                    </div>
                                </div>

                                <hr class="my-4 border-secondary border-opacity-10">

                                <h6 class="font-heading fw-bold text-primary mb-3">Calculation & Notifications</h6>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" role="switch" id="excludeHolidays" name="exclude_holidays_from_leave_days" <?php echo (($settings['exclude_holidays_from_leave_days'] ?? '1') == '1') ? 'checked' : ''; ?>>
                                    <label class="form-check-label fw-semibold" for="excludeHolidays">Exclude Company Holidays from chargeable leave days</label>
                                </div>

                                <div class="form-check form-switch mb-4">
                                    <input class="form-check-input" type="checkbox" role="switch" id="emailNotifications" name="email_notifications_enabled" <?php echo (($settings['email_notifications_enabled'] ?? '1') == '1') ? 'checked' : ''; ?>>
                                    <label class="form-check-label fw-semibold" for="emailNotifications">Enable Email Notifications for leave workflow events</label>
                                </div>

                                <button type="submit" name="btnSaveSettings" class="btn btn-primary-kuberam py-2.5 px-4 font-heading fw-semibold">
                                    <i class="bi bi-save me-1"></i> Save Configuration
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include("includes/footer.php"); ?>
