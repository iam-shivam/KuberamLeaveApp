<?php
if (!isset($assetPath)) {
    $assetPath = file_exists('assets/css/modern-app.css') ? 'assets/' : '../assets/';
}
$currentScript = basename($_SERVER['PHP_SELF']);
$roleId = isset($_SESSION['role_id']) ? intval($_SESSION['role_id']) : (isset($_SESSION['empType']) ? intval($_SESSION['empType']) : 3);
$isSuperAdmin = ($roleId === 1 || (isset($_SESSION['empType']) && $_SESSION['empType'] == 1));
$actingEmployeeCode = isset($_SESSION['officeUserCode']) ? (string) $_SESSION['officeUserCode'] : '';

// Retrieve pending application counts if model is available
$recomCount = 0;
$finalCount = 0;
if (class_exists('LeaveApplication')) {
    try {
        $objLeaveApp = new LeaveApplication();
        $resRec = $objLeaveApp->getForRecomandationNumber($actingEmployeeCode);
        if ($resRec && $rowRec = mysqli_fetch_array($resRec)) {
            $recomCount = isset($rowRec['recommendation_count']) ? intval($rowRec['recommendation_count']) : 0;
        }
        $resFin = $objLeaveApp->getRecomandationNumber($actingEmployeeCode);
        if ($resFin && $rowFin = mysqli_fetch_array($resFin)) {
            $finalCount = isset($rowFin['recommendation_count']) ? intval($rowFin['recommendation_count']) : 0;
        }
    } catch (Exception $e) {
        // Fallback
    }
}
?>
<!-- App Sidebar -->
<aside id="app-sidebar" aria-label="Primary navigation">
    <div class="sidebar-header flex-column align-items-start gap-1">
        <a href="LeaveApplication.php" class="d-flex align-items-center text-decoration-none">
            <img src="<?php echo $assetPath; ?>images/KeberamInfotechLogo.png" alt="Kuberam Infotech"
                class="brand-logo-full sidebar-brand-text">
            <img src="<?php echo $assetPath; ?>images/KuberamInfotechIcon.png" alt="K"
                class="brand-logo-icon sidebar-brand-icon">
        </a>
    </div>

    <ul class="sidebar-nav">
        <?php if ($isSuperAdmin || hasPermission('employee.view') || hasPermission('leave.recommend') || hasPermission('leave.approve') || hasPermission('role.manage')): ?>
            <!-- MAIN -->
            <li class="nav-header px-3 mb-1 text-muted uppercase small fw-bold"
                style="font-size: 0.7rem; letter-spacing: 0.5px;">MAIN</li>

            <li class="nav-item">
                <a href="LeaveApplication.php"
                    class="nav-link <?php echo ($currentScript == 'LeaveApplication.php') ? 'active' : ''; ?>">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <!-- WORKFORCE -->
            <li class="nav-header px-3 mt-3 mb-1 text-muted uppercase small fw-bold"
                style="font-size: 0.7rem; letter-spacing: 0.5px;">WORKFORCE</li>

            <?php if (hasPermission('employee.view') || $isSuperAdmin): ?>
                <li class="nav-item">
                    <a href="ListEmployee.php"
                        class="nav-link <?php echo (in_array($currentScript, ['ListEmployee.php', 'AddEmployee.php'])) ? 'active' : ''; ?>">
                        <i class="bi bi-people-fill"></i>
                        <span>Employees</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="VerificationQueue.php"
                        class="nav-link <?php echo ($currentScript == 'VerificationQueue.php') ? 'active' : ''; ?>">
                        <i class="bi bi-person-check-fill"></i>
                        <span>Verification Queue</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if (hasPermission('document.view') || $isSuperAdmin): ?>
                <li class="nav-item">
                    <a href="EmployeeDocuments.php"
                        class="nav-link <?php echo ($currentScript == 'EmployeeDocuments.php') ? 'active' : ''; ?>">
                        <i class="bi bi-folder-check"></i>
                        <span>Employee Documents</span>
                    </a>
                </li>
            <?php endif; ?>

            <!-- LEAVE MANAGEMENT -->
            <li class="nav-header px-3 mt-3 mb-1 text-muted uppercase small fw-bold"
                style="font-size: 0.7rem; letter-spacing: 0.5px;">LEAVE MANAGEMENT</li>

            <?php if (hasPermission('leave.recommend')): ?>
                <li class="nav-item">
                    <a href="Applications.php"
                        class="nav-link <?php echo ($currentScript == 'Applications.php') ? 'active' : ''; ?>">
                        <i class="bi bi-file-earmark-check-fill"></i>
                        <span>Pending Approvals</span>
                        <?php if ($recomCount > 0): ?>
                            <span class="badge bg-danger rounded-pill badge-count"><?php echo $recomCount; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endif; ?>

            <?php if (hasPermission('leave.approve') || $isSuperAdmin): ?>
                <li class="nav-item">
                    <a href="RecomandedApplications.php"
                        class="nav-link <?php echo ($currentScript == 'RecomandedApplications.php') ? 'active' : ''; ?>">
                        <i class="bi bi-patch-check-fill"></i>
                        <span>Final Approvals</span>
                        <?php if ($finalCount > 0): ?>
                            <span class="badge bg-warning text-dark rounded-pill badge-count"><?php echo $finalCount; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endif; ?>

            <?php if (hasPermission('leave.allocate') || hasPermission('leave.balance.manage') || $isSuperAdmin): ?>
                <li class="nav-item">
                    <a href="ManageCredits.php"
                        class="nav-link <?php echo ($currentScript == 'ManageCredits.php') ? 'active' : ''; ?>">
                        <i class="bi bi-plus-circle-dotted"></i>
                        <span>Leave Allocations</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if (hasPermission('report.view') || $isSuperAdmin): ?>
                <li class="nav-item">
                    <a href="LeaveLedger.php"
                        class="nav-link <?php echo ($currentScript == 'LeaveLedger.php') ? 'active' : ''; ?>">
                        <i class="bi bi-journal-text"></i>
                        <span>Leave Ledger Reports</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if (hasPermission('leave.audit.view') || $isSuperAdmin): ?>
                <li class="nav-item">
                    <a href="LeaveAuditHistory.php"
                        class="nav-link <?php echo ($currentScript == 'LeaveAuditHistory.php') ? 'active' : ''; ?>">
                        <i class="bi bi-shield-check"></i>
                        <span>Leave Audit Log</span>
                    </a>
                </li>
            <?php endif; ?>

            <!-- ADMINISTRATION -->
            <li class="nav-header px-3 mt-3 mb-1 text-muted uppercase small fw-bold"
                style="font-size: 0.7rem; letter-spacing: 0.5px;">ADMINISTRATION</li>

            <?php if ($isSuperAdmin): ?>
                <li class="nav-item">
                    <a href="ManageLeaveTypes.php"
                        class="nav-link <?php echo ($currentScript == 'ManageLeaveTypes.php') ? 'active' : ''; ?>">
                        <i class="bi bi-gear-wide-connected"></i>
                        <span>Leave Types</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if (hasPermission('role.manage') || $isSuperAdmin): ?>
                <li class="nav-item">
                    <a href="ManageRoles.php"
                        class="nav-link <?php echo ($currentScript == 'ManageRoles.php') ? 'active' : ''; ?>">
                        <i class="bi bi-shield-lock-fill"></i>
                        <span>Roles & Permissions</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if (hasPermission('system.settings') || $isSuperAdmin): ?>
                <li class="nav-item">
                    <a href="SystemSettings.php"
                        class="nav-link <?php echo ($currentScript == 'SystemSettings.php') ? 'active' : ''; ?>">
                        <i class="bi bi-gear-fill"></i>
                        <span>Settings</span>
                    </a>
                </li>
            <?php endif; ?>

            <!-- ORGANIZATION & PROFILE -->
            <li class="nav-header px-3 mt-3 mb-1 text-muted uppercase small fw-bold"
                style="font-size: 0.7rem; letter-spacing: 0.5px;">ORGANIZATION & PROFILE</li>

            <li class="nav-item">
                <a href="HolidayCalendar.php"
                    class="nav-link <?php echo ($currentScript == 'HolidayCalendar.php') ? 'active' : ''; ?>">
                    <i class="bi bi-calendar-event-fill"></i>
                    <span>Holiday Calendar</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="UserProfile.php"
                    class="nav-link <?php echo ($currentScript == 'UserProfile.php') ? 'active' : ''; ?>">
                    <i class="bi bi-person-badge-fill"></i>
                    <span>My Profile</span>
                </a>
            </li>

        <?php else: ?>
            <!-- REGULAR EMPLOYEE NAVIGATION -->
            <li class="nav-header px-3 mb-1 text-muted uppercase small fw-bold"
                style="font-size: 0.7rem; letter-spacing: 0.5px;">EMPLOYEE PORTAL</li>

            <li class="nav-item">
                <a href="LeaveApplication.php"
                    class="nav-link <?php echo ($currentScript == 'LeaveApplication.php') ? 'active' : ''; ?>">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="LeaveApplication.php#my-requests" class="nav-link">
                    <i class="bi bi-clock-history"></i>
                    <span>My Leave Requests</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="Onboarding.php"
                    class="nav-link <?php echo ($currentScript == 'Onboarding.php') ? 'active' : ''; ?>">
                    <i class="bi bi-card-checklist"></i>
                    <span>Profile Onboarding</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="LeaveLedger.php"
                    class="nav-link <?php echo ($currentScript == 'LeaveLedger.php') ? 'active' : ''; ?>">
                    <i class="bi bi-journal-text"></i>
                    <span>My Leave History</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="HolidayCalendar.php"
                    class="nav-link <?php echo ($currentScript == 'HolidayCalendar.php') ? 'active' : ''; ?>">
                    <i class="bi bi-calendar-event-fill"></i>
                    <span>Holiday Calendar</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="UserProfile.php"
                    class="nav-link <?php echo ($currentScript == 'UserProfile.php') ? 'active' : ''; ?>">
                    <i class="bi bi-person-badge-fill"></i>
                    <span>My Profile</span>
                </a>
            </li>
        <?php endif; ?>
    </ul>

    <!-- Logout Footer inside Sidebar -->
    <div class="p-3 border-top border-secondary border-opacity-10">
        <form action="../controller/LogoutController.php" method="POST" class="logout-form m-0">
            <?php renderCsrfField(); ?>
            <button type="submit"
                class="nav-link text-danger d-flex align-items-center rounded-3 p-2 border-0 bg-transparent w-100 text-start">
                <i class="bi bi-box-arrow-right me-2 fs-5" aria-hidden="true"></i>
                <span>Sign Out</span>
            </button>
        </form>
    </div>
</aside>
<div id="sidebar-mobile-overlay" class="d-none position-fixed top-0 start-0 w-100 h-100 bg-dark bg-opacity-50"
    style="z-index: 1035;" aria-hidden="true"></div>
