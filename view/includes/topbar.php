<?php
if (!isset($assetPath)) {
    $assetPath = file_exists('assets/css/modern-app.css') ? 'assets/' : '../assets/';
}
$userName = isset($_SESSION['officeUserName']) ? $_SESSION['officeUserName'] : 'User';
$userCode = isset($_SESSION['officeUserCode']) ? $_SESSION['officeUserCode'] : '';
$empType = isset($_SESSION['empType']) ? intval($_SESSION['empType']) : 3;

$roleLabel = ($empType == 1) ? 'Administrator' : (($empType == 2) ? 'Manager / HR' : 'Employee');

// Fetch Notifications if model available
$unreadCount = 0;
$notificationsRes = null;
if (class_exists('NotificationModel')) {
    try {
        $objNotif = new NotificationModel();
        $unreadCount = $objNotif->getUnreadCount($userCode, $empType);
        $notificationsRes = $objNotif->getRecentNotifications($userCode, $empType, 5);
    } catch (Exception $e) {
        // Fallback
    }
}
?>
<!-- Topbar Header -->
<header id="app-topbar">
    <div class="d-flex align-items-center gap-3">
        <button id="sidebar-toggle-btn"
            class="btn btn-sm btn-light border-0 d-none d-lg-inline-flex align-items-center justify-content-center p-2 rounded-circle"
            style="width: 40px; height: 40px; flex-shrink: 0;" title="Toggle Sidebar"
            aria-label="Toggle sidebar" aria-controls="app-sidebar" aria-expanded="true">
            <i class="bi bi-list fs-5"></i>
        </button>

        <button id="mobile-sidebar-toggle"
            class="btn btn-sm btn-light border-0 d-inline-flex d-lg-none align-items-center justify-content-center p-2 rounded-circle"
            style="width: 40px; height: 40px; flex-shrink: 0;" title="Open Navigation"
            aria-label="Open navigation" aria-controls="app-sidebar" aria-expanded="false">
            <i class="bi bi-list fs-5"></i>
        </button>

        <div class="d-flex align-items-center gap-2">
            <img src="<?php echo $assetPath; ?>images/KuberamInfotechIcon.png" alt="K"
                class="brand-logo-icon d-lg-none">
            <h5 class="m-0 font-heading fw-bold text-truncate" style="max-width: 260px; font-size: 1.1rem;">
                <?php echo isset($pageHeaderTitle) ? htmlspecialchars($pageHeaderTitle) : 'Kuberam Infotech Portal'; ?>
            </h5>
            <!-- <span class="badge bg-primary text-white rounded-pill px-2.5 py-1 small fw-semibold ms-1 d-none d-sm-inline-block">v2.0 Enterprise</span> -->
        </div>
    </div>

    <!-- Right Topbar Controls -->
    <div class="d-flex align-items-center gap-2 gap-sm-3">
        <!-- Quick Navigation Modal Trigger Button -->
        <button type="button" class="btn btn-light border border-secondary border-opacity-10 rounded-pill d-none d-md-flex align-items-center gap-2 px-3 py-1.5 text-muted small shadow-xs"
                data-bs-toggle="modal" data-bs-target="#globalSearchModal" title="Quick navigation (Ctrl+K)"
                aria-label="Open quick navigation">
            <i class="bi bi-search text-primary"></i>
            <span>Navigate</span>
            <kbd class="bg-body-tertiary text-muted border px-1.5 py-0.5 rounded text-uppercase" style="font-size: 0.65rem;">Ctrl K</kbd>
        </button>
        <!-- Notification Center Dropdown -->
        <div class="dropdown">
            <button
                class="btn btn-light border-0 rounded-circle position-relative d-flex align-items-center justify-content-center p-2"
                style="width: 40px; height: 40px;" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                title="Notification Center" aria-label="Open notifications">
                <i class="bi bi-bell-fill text-body-secondary fs-5"></i>
                <?php if ($unreadCount > 0): ?>
                    <span
                        class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light"
                        style="font-size: 0.65rem;">
                        <?php echo $unreadCount; ?>
                    </span>
                <?php endif; ?>
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 mt-2 p-0" style="width: 330px;">
                <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
                    <h6 class="m-0 font-heading fw-bold">Notification Center</h6>
                    <span class="badge bg-primary rounded-pill small"><?php echo $unreadCount; ?> New</span>
                </div>
                <div class="p-2" style="max-height: 300px; overflow-y: auto;">
                    <?php if ($notificationsRes && mysqli_num_rows($notificationsRes) > 0): ?>
                        <?php while ($nRow = mysqli_fetch_array($notificationsRes)): ?>
                            <div
                                class="p-2 mb-1 rounded-3 <?php echo ($nRow['is_read'] == 0) ? 'bg-primary-subtle' : 'bg-body-tertiary'; ?> border-bottom border-light">
                                <div class="fw-semibold small text-primary mb-0.5">
                                    <?php echo htmlspecialchars($nRow['title']); ?></div>
                                <div class="small text-body text-truncate"><?php echo htmlspecialchars($nRow['message']); ?>
                                </div>
                                <div class="text-muted" style="font-size: 0.7rem;">
                                    <?php echo date('M d, H:i', strtotime($nRow['created_at'])); ?></div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="p-3 text-center text-muted small">No notifications found</div>
                    <?php endif; ?>
                </div>
                <div class="p-2 border-top text-center bg-body-tertiary rounded-bottom-4">
                    <small class="text-muted">Kuberam Infotech Portal Alerts</small>
                </div>
            </div>
        </div>

        <!-- Theme Toggle Button -->
        <button id="theme-toggle-btn" type="button" onclick="toggleAppTheme()"
            class="btn btn-light border-0 rounded-circle d-flex align-items-center justify-content-center p-2"
            style="width: 40px; height: 40px;" title="Switch Theme" aria-label="Switch theme">
            <i class="bi bi-moon-stars-fill text-body-secondary fs-5"></i>
        </button>

        <!-- User Profile Dropdown -->
        <div class="dropdown">
            <button class="btn btn-light border-0 rounded-pill d-flex align-items-center gap-2 p-1 pe-3" type="button"
                data-bs-toggle="dropdown" aria-expanded="false" aria-label="Open user menu">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold"
                    style="width: 34px; height: 34px; font-size: 0.875rem;">
                    <?php echo strtoupper(substr($userName, 0, 1)); ?>
                </div>
                <div class="text-start d-none d-sm-block">
                    <div class="fw-semibold lh-1" style="font-size: 0.875rem;">
                        <?php echo htmlspecialchars($userName); ?></div>
                    <small class="text-muted" style="font-size: 0.725rem;"><?php echo $roleLabel; ?></small>
                </div>
                <i class="bi bi-chevron-down text-muted small ms-1"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2">
                <li class="px-3 py-2 border-bottom">
                    <div class="fw-bold"><?php echo htmlspecialchars($userName); ?></div>
                    <small class="text-muted"><?php echo htmlspecialchars($userCode); ?></small>
                </li>
                <li>
                    <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="UserProfile.php">
                        <i class="bi bi-person-circle text-primary"></i> My Profile
                    </a>
                </li>
                <li>
                    <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="LeaveApplication.php">
                        <i class="bi bi-calendar-event text-primary"></i> Apply Leave
                    </a>
                </li>
                <li>
                    <hr class="dropdown-divider">
                </li>
                <li>
                    <form action="../controller/LogoutController.php" method="POST" class="logout-form m-0">
                        <?php renderCsrfField(); ?>
                        <button type="submit" class="dropdown-item d-flex align-items-center gap-2 py-2 text-danger">
                            <i class="bi bi-box-arrow-right" aria-hidden="true"></i> Sign Out
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
