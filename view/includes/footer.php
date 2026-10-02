<?php
if (!isset($assetPath)) {
    $assetPath = file_exists('assets/css/modern-app.css') ? 'assets/' : '../assets/';
}
?>
<!-- Enterprise Global Footer -->
<footer class="py-3 px-4 mt-auto border-top text-center text-muted small bg-body-tertiary">
    <div class="container-fluid d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2">
        <div>
            © <?php echo date('Y'); ?> <strong>Kuberam Infotech</strong>. All rights reserved.
        </div>
        <!-- <div>
                <span class="badge bg-primary text-white rounded-pill px-2.5 py-1">Enterprise Edition v2.0</span>
            </div> -->
    </div>

<?php if (!empty($_SESSION['isLogin']) && intval($_SESSION['isLogin']) === 1): ?>
<!-- Global Search Modal -->
<div class="modal fade" id="globalSearchModal" tabindex="-1" aria-labelledby="globalSearchModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 pb-0 pt-3 px-3">
                <h2 class="visually-hidden" id="globalSearchModalLabel">Quick navigation</h2>
                <div class="input-group input-group-lg border rounded-3 overflow-hidden">
                    <span class="input-group-text bg-body-tertiary border-0 text-muted">
                        <i class="bi bi-search fs-5"></i>
                    </span>
                    <label class="visually-hidden" for="globalSearchInput">Search available pages</label>
                    <input type="text" id="globalSearchInput" class="form-control border-0 shadow-none fs-6"
                        placeholder="Search available pages...">
                </div>
            </div>
            <div class="modal-body p-3" style="max-height: 360px; overflow-y: auto;">
                <div class="text-muted small mb-2 fw-semibold px-2">QUICK NAVIGATION</div>
                <div class="list-group list-group-flush rounded-3" id="globalSearchResults">
                    <a href="LeaveApplication.php"
                        class="list-group-item list-group-item-action d-flex align-items-center justify-content-between p-2.5">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-calendar-range text-primary fs-5"></i>
                            <div>
                                <div class="fw-semibold">Leave Portal & Calendar</div>
                                <small class="text-muted">Apply leave, check balance, view team calendar</small>
                            </div>
                        </div>
                        <span class="badge bg-light text-muted border">Portal</span>
                    </a>
                    <?php if (function_exists('hasPermission') && hasPermission('employee.view')): ?>
                    <a href="ListEmployee.php"
                        class="list-group-item list-group-item-action d-flex align-items-center justify-content-between p-2.5">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-people text-success fs-5"></i>
                            <div>
                                <div class="fw-semibold">Employee Directory</div>
                                <small class="text-muted">Search staff members and roles</small>
                            </div>
                        </div>
                        <span class="badge bg-light text-muted border">Staff</span>
                    </a>
                    <?php endif; ?>
                    <?php if (function_exists('hasPermission') && (hasPermission('leave.recommend') || hasPermission('leave.approve'))): ?>
                    <a href="Applications.php"
                        class="list-group-item list-group-item-action d-flex align-items-center justify-content-between p-2.5">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-file-earmark-check text-warning fs-5"></i>
                            <div>
                                <div class="fw-semibold">Leave Approvals Queue</div>
                                <small class="text-muted">Review pending recommendation requests</small>
                            </div>
                        </div>
                        <span class="badge bg-light text-muted border">Approvals</span>
                    </a>
                    <?php endif; ?>
                    <a href="UserProfile.php"
                        class="list-group-item list-group-item-action d-flex align-items-center justify-content-between p-2.5">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-person-circle text-primary fs-5"></i>
                            <div>
                                <div class="fw-semibold">My Profile</div>
                                <small class="text-muted">Review your contact and account details</small>
                            </div>
                        </div>
                        <span class="badge bg-light text-muted border">Profile</span>
                    </a>
                </div>
            </div>
            <div
                class="modal-footer border-top p-2 px-3 bg-body-tertiary d-flex justify-content-between small text-muted">
                <div>Press <kbd class="bg-body text-muted border px-1 rounded">Esc</kbd> to close</div>
                <div><strong>Kuberam Infotech</strong> Enterprise Engine</div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Global Reusable Confirmation Modal (Replaces browser localhost confirm popups) -->
<div class="modal fade" id="globalConfirmModal" tabindex="-1" aria-labelledby="globalConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 rounded-4 shadow-lg text-center p-3">
            <div class="modal-body p-3">
                <div class="mb-3 text-warning">
                    <i class="bi bi-exclamation-circle-fill display-4"></i>
                </div>
                <h5 class="fw-bold mb-2 font-heading" id="globalConfirmTitle">Confirm Action</h5>
                <p class="text-muted small mb-4" id="globalConfirmMessage">Are you sure you want to perform this action?</p>
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-light rounded-3 px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary rounded-3 px-4 fw-semibold" id="globalConfirmOkBtn">Confirm</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JS Scripts -->
<script src="<?php echo $assetPath; ?>js/bootstrap5.bundle.min.js"></script>
<script src="<?php echo $assetPath; ?>js/app-ui.js"></script>

<!-- Global Search Keyboard Shortcut Handler -->
<script>
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            var searchModalEl = document.getElementById('globalSearchModal');
            if (searchModalEl && window.bootstrap) {
                var modal = bootstrap.Modal.getInstance(searchModalEl) || new bootstrap.Modal(searchModalEl);
                modal.toggle();
            }
        }
    });

    // Simple search filter in modal
    var gSearchInput = document.getElementById('globalSearchInput');
    if (gSearchInput) {
        gSearchInput.addEventListener('input', function () {
            var q = this.value.toLowerCase().trim();
            var items = document.querySelectorAll('#globalSearchResults .list-group-item');
            items.forEach(function (item) {
                var text = item.textContent.toLowerCase();
                item.style.display = text.includes(q) ? '' : 'none';
            });
        });
    }
</script>

<!-- Toast Notifications Trigger for PHP Sessions -->
<?php if (isset($_SESSION['msg'])): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            <?php if ($_SESSION['msg'] == 1): ?>
                showToast('Action completed successfully!', 'success', 'Success');
            <?php else: ?>
                showToast('Operation failed or error occurred. Please try again.', 'error', 'Notice');
            <?php endif; ?>
        });
    </script>
    <?php unset($_SESSION['msg']); ?>
<?php endif; ?>

<?php if ((isset($_GET['msg']) && $_GET['msg'] === 'timeout') || isset($_SESSION['session_timeout'])): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.showToast) {
                showToast('You were inactive for too long. Please login again.', 'warning', 'Session Expired');
            }
        });
    </script>
    <?php unset($_SESSION['session_timeout']); ?>
<?php endif; ?>
<?php
$currentScript = basename($_SERVER['PHP_SELF']);
$roleId = isset($_SESSION['role_id']) ? intval($_SESSION['role_id']) : (isset($_SESSION['empType']) ? intval($_SESSION['empType']) : 3);
$isRegularEmployee = ($roleId != 1 && $roleId != 2);
$onboardingStatus = isset($_SESSION['onboarding_status']) ? $_SESSION['onboarding_status'] : 'COMPLETED';
$needsOnboarding = $isRegularEmployee && (
    $onboardingStatus === 'INCOMPLETE' ||
    $onboardingStatus === 'REJECTED' ||
    !empty($_SESSION['pendingIdentityDocs']) ||
    ($currentScript === 'Onboarding.php' && $onboardingStatus !== 'APPROVED' && $onboardingStatus !== 'COMPLETED' && $onboardingStatus !== 'PENDING_VERIFICATION')
);
$toastBlockedMsg = isset($_SESSION['onboarding_nav_blocked']) ? $_SESSION['onboarding_nav_blocked'] : '';
if (isset($_SESSION['onboarding_nav_blocked'])) {
    unset($_SESSION['onboarding_nav_blocked']);
}
?>
<?php if ($needsOnboarding): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Display server blocked navigation toast if redirected
            <?php if (!empty($toastBlockedMsg)): ?>
                if (window.showToast) {
                    showToast(<?php echo json_encode($toastBlockedMsg); ?>, 'danger', 'Action Required');
                }
            <?php elseif ($currentScript === 'Onboarding.php' && !isset($_SESSION['onboarding_welcome_notified'])): ?>
                <?php $_SESSION['onboarding_welcome_notified'] = true; ?>
                if (window.showToast) {
                    showToast('Please first complete your profile details and required documents before accessing other sections.', 'warning', 'Welcome to Onboarding');
                }
            <?php endif; ?>

            function highlightIncompleteFields() {
                var form = document.getElementById('onboardingForm');
                if (!form) return;
                var firstEmpty = form.querySelector('input:invalid, textarea:invalid, input[required]:placeholder-shown, textarea[required]:placeholder-shown');
                if (firstEmpty) {
                    firstEmpty.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstEmpty.classList.add('is-invalid');
                    firstEmpty.focus();
                    setTimeout(function () {
                        firstEmpty.classList.remove('is-invalid');
                    }, 3500);
                } else {
                    form.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }

            // Intercept navigation attempts before onboarding details are completed
            document.addEventListener('click', function (e) {
                var target = e.target;

                // 1. Allow interactions inside the onboarding form
                if (target.closest('#onboardingForm')) {
                    return;
                }

            // 2. Allow Sign Out
            if (target.closest('.logout-form')) {
                return;
            }

                // 3. Allow Theme Toggle
                if (target.closest('#theme-toggle-btn') || target.closest('[onclick*="toggleAppTheme"]')) {
                    return;
                }

                // 4. Allow Mobile Sidebar Toggle
                if (target.closest('#sidebar-toggle-btn') || target.closest('#mobile-sidebar-toggle')) {
                    return;
                }

                // 5. Allow Alert / Toast Dismissals
                if (target.closest('[data-bs-dismiss]') || target.closest('.btn-close')) {
                    return;
                }

                // 6. Allow Password Visibility Toggles
                if (target.closest('.password-toggle-btn')) {
                    return;
                }

                // Check if user clicked any link, button, tab, or navigation element
                var clickable = target.closest('a, button, [role="tab"], .nav-link, .dropdown-item, .list-group-item');
                if (clickable) {
                    var href = clickable.getAttribute('href');
                    // If clicking the current onboarding link
                    if (href === 'Onboarding.php' || href === 'view/Onboarding.php') {
                        return;
                    }

                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();

                    if (window.showToast) {
                        showToast('Please first complete your details or required documents before proceeding.', 'danger', 'Action Required');
                    } else {
                        alert('Please first complete your details or info before proceeding.');
                    }

                    highlightIncompleteFields();
                }
            }, true);
        });
    </script>
<?php endif; ?>
</body>

</html>
