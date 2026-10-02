<?php
include_once("../model/SystemSettingModel.php");
include_once("includes/security.php");

// Restrict access strictly to Administrator
checkRoles([1]);

$pageTitle = "Kuberam Infotech | System Settings";
$pageHeaderTitle = "Leave Portal Settings";
$assetPath = "../assets/";
include("includes/header.php");

$objSetting = new SystemSetting();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnSaveSettings'])) {
    verifyCsrfToken();
    $objSetting->updateSetting('sick_leave_monthly_credit', $_POST['sick_leave_monthly_credit']);
    $objSetting->updateSetting('sick_leave_max_balance', $_POST['sick_leave_max_balance']);
    $objSetting->updateSetting('annual_leave_carry_forward_type', $_POST['annual_leave_carry_forward_type']);
    $objSetting->updateSetting('annual_leave_carry_forward_max', $_POST['annual_leave_carry_forward_max']);
    $objSetting->updateSetting('exclude_holidays_from_leave_days', isset($_POST['exclude_holidays_from_leave_days']) ? '1' : '0');
    $objSetting->updateSetting('email_notifications_enabled', isset($_POST['email_notifications_enabled']) ? '1' : '0');

    if (isset($_POST['app_url'])) {
        $objSetting->updateSetting('app_url', rtrim($_POST['app_url'], '/'));
    }

    // Saturday holiday schedule — validate, deduplicate, sort, then store
    $rawWeeks = isset($_POST['saturday_holiday_weeks']) && is_array($_POST['saturday_holiday_weeks'])
        ? $_POST['saturday_holiday_weeks']
        : [];
    $validWeeks = [];
    foreach ($rawWeeks as $w) {
        $int = intval($w);
        if ($int >= 1 && $int <= 5) {
            $validWeeks[] = $int;
        }
    }
    $validWeeks = array_unique($validWeeks);
    sort($validWeeks);
    $objSetting->updateSetting('saturday_holiday_weeks', implode(',', $validWeeks));

    $objSetting->updateSetting('smtp_host', $_POST['smtp_host']);
    $objSetting->updateSetting('smtp_port', $_POST['smtp_port']);
    $objSetting->updateSetting('smtp_encryption', $_POST['smtp_encryption']);
    $objSetting->updateSetting('smtp_username', $_POST['smtp_username']);

    // Update password only if a new non-empty value was provided
    if (isset($_POST['smtp_password']) && $_POST['smtp_password'] !== '') {
        $objSetting->updateSetting('smtp_password', $_POST['smtp_password']);
    }

    $objSetting->updateSetting('from_email', $_POST['from_email']);
    $objSetting->updateSetting('from_name', $_POST['from_name']);
    $_SESSION['settingsSuccess'] = "System settings and SMTP configurations updated successfully.";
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
                                <?php if (function_exists('renderCsrfField')) renderCsrfField(); ?>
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

                                <hr class="my-4 border-secondary border-opacity-10">

                                <h6 class="font-heading fw-bold text-primary mb-3">Application Environment</h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-12">
                                        <label class="form-label font-heading fw-semibold">Application Base URL</label>
                                        <input type="url" name="app_url" value="<?php echo htmlspecialchars($settings['app_url'] ?? ''); ?>" class="form-control" placeholder="e.g. https://leave.kuberaminfotech.com">
                                        <small class="text-muted">Leave blank to auto-detect based on environment. Used for email links and redirects.</small>
                                    </div>
                                </div>

                                <hr class="my-4 border-secondary border-opacity-10">

                                <h6 class="font-heading fw-bold text-primary mb-3">Saturday Office Schedule</h6>
                                <p class="text-muted small mb-3">
                                    Select which Saturdays of each month are <strong>office holidays</strong> (non-chargeable).
                                    Unselected Saturdays are treated as normal working days (chargeable leave).
                                    Explicit dates added in the Holiday Calendar always override this schedule.
                                </p>
                                <?php
                                // Parse the stored setting; fall back to 2,4 (Indian Bank Schedule) for display
                                $storedRaw = $settings['saturday_holiday_weeks'] ?? null;
                                if ($storedRaw === null || $storedRaw === '') {
                                    // Default to 2nd and 4th Saturday as holidays
                                    $displayWeeks = [2, 4];
                                } else {
                                    $displayWeeks = array_filter(
                                        array_map('intval', explode(',', $storedRaw)),
                                        fn($v) => $v >= 1 && $v <= 5
                                    );
                                    if (empty($displayWeeks)) {
                                        $displayWeeks = [2, 4];
                                    }
                                }
                                $saturdayLabels = [
                                    1 => '1st Saturday',
                                    2 => '2nd Saturday',
                                    3 => '3rd Saturday',
                                    4 => '4th Saturday',
                                    5 => '5th Saturday',
                                ];
                                ?>
                                <div class="row g-2 mb-4">
                                    <?php foreach ($saturdayLabels as $weekNum => $label): ?>
                                    <div class="col-12 col-sm-6 col-md-4">
                                        <div class="form-check p-3 border rounded-3 bg-body-tertiary">
                                            <input class="form-check-input" type="checkbox"
                                                   name="saturday_holiday_weeks[]"
                                                   id="sat_week_<?php echo $weekNum; ?>"
                                                   value="<?php echo $weekNum; ?>"
                                                   <?php echo in_array($weekNum, $displayWeeks) ? 'checked' : ''; ?>>
                                            <label class="form-check-label fw-semibold" for="sat_week_<?php echo $weekNum; ?>">
                                                <?php echo $label; ?>
                                                <small class="d-block text-muted fw-normal" style="font-size:0.72rem;">
                                                    <?php echo in_array($weekNum, $displayWeeks) ? 'Office Holiday' : 'Working Day'; ?>
                                                </small>
                                            </label>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>

                                <hr class="my-4 border-secondary border-opacity-10">

                                <h6 class="font-heading fw-bold text-primary mb-3">SMTP Mail Server Settings</h6>
                                <p class="text-muted small mb-3">Configure SMTP credentials to enable welcome emails and password recovery.</p>

                                <div class="row g-3 mb-4">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label font-heading fw-semibold">SMTP Host</label>
                                        <input type="text" name="smtp_host" value="<?php echo htmlspecialchars($settings['smtp_host'] ?? 'smtp.gmail.com'); ?>" class="form-control" placeholder="e.g. smtp.gmail.com" required>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label class="form-label font-heading fw-semibold">SMTP Port</label>
                                        <input type="number" name="smtp_port" value="<?php echo htmlspecialchars($settings['smtp_port'] ?? '465'); ?>" class="form-control" placeholder="e.g. 465 or 587" required>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label class="form-label font-heading fw-semibold">Encryption</label>
                                        <select name="smtp_encryption" class="form-select">
                                            <option value="ssl" <?php echo (($settings['smtp_encryption'] ?? '') == 'ssl') ? 'selected' : ''; ?>>SSL</option>
                                            <option value="tls" <?php echo (($settings['smtp_encryption'] ?? '') == 'tls') ? 'selected' : ''; ?>>TLS</option>
                                            <option value="none" <?php echo (($settings['smtp_encryption'] ?? '') == 'none') ? 'selected' : ''; ?>>None</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label font-heading fw-semibold">SMTP Username</label>
                                        <input type="text" name="smtp_username" value="<?php echo htmlspecialchars($settings['smtp_username'] ?? 'kuberaminfotech@gmail.com'); ?>" class="form-control" placeholder="e.g. user@gmail.com" required>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="smtp_password" class="form-label font-heading fw-semibold">SMTP Password</label>
                                        <div class="input-group">
                                            <input type="password" name="smtp_password" id="smtp_password" value="" class="form-control" placeholder="<?php echo empty($settings['smtp_password']) ? 'Enter SMTP password or app password' : '••••••••'; ?>">
                                            <button type="button" class="btn btn-outline-secondary password-toggle-btn" title="Show password" aria-label="Show password">
                                                <i class="bi bi-eye-fill"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label font-heading fw-semibold">From Email Address</label>
                                        <input type="email" name="from_email" value="<?php echo htmlspecialchars($settings['from_email'] ?? 'kuberaminfotech@gmail.com'); ?>" class="form-control" placeholder="e.g. no-reply@company.com" required>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label font-heading fw-semibold">From Sender Name</label>
                                        <input type="text" name="from_name" value="<?php echo htmlspecialchars($settings['from_name'] ?? 'Kuberam Infotech HR Portal'); ?>" class="form-control" placeholder="e.g. Company HR" required>
                                    </div>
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
