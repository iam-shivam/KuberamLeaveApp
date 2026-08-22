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
</footer>

<!-- Global Search Modal -->
<div class="modal fade" id="globalSearchModal" tabindex="-1" aria-labelledby="globalSearchModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 pb-0 pt-3 px-3">
                <div class="input-group input-group-lg border rounded-3 overflow-hidden">
                    <span class="input-group-text bg-body-tertiary border-0 text-muted">
                        <i class="bi bi-search fs-5"></i>
                    </span>
                    <input type="text" id="globalSearchInput" class="form-control border-0 shadow-none fs-6"
                        placeholder="Search employees, office codes, departments, designations...">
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
                    <a href="ListOfUserBlood.php"
                        class="list-group-item list-group-item-action d-flex align-items-center justify-content-between p-2.5">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-heart-pulse text-danger fs-5"></i>
                            <div>
                                <div class="fw-semibold">Blood Directory</div>
                                <small class="text-muted">Emergency phone numbers & blood types</small>
                            </div>
                        </div>
                        <span class="badge bg-light text-muted border">Emergency</span>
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
</body>

</html>