<?php
include_once("../model/LeaveApplicationModel.php");
include_once("../model/LeaveCreditModel.php");
include_once("../model/HolidayModel.php");
include_once("../model/EmployeeModel.php");
include_once("../model/LeaveTypeModel.php");
include_once("../model/LeavePolicyModel.php");

if (!isset($_SESSION['officeUserName'])) {
    header("Location: ../index.php");
    exit();
}

$userCode = isset($_SESSION['officeUserCode']) ? $_SESSION['officeUserCode'] : (isset($_SESSION['officeUserName']) ? $_SESSION['officeUserName'] : '');
$empType = isset($_SESSION['empType']) ? intval($_SESSION['empType']) : 3;

// Trigger automatic monthly Sick Leave allocation check
$objCredit = new LeaveCreditModel();
$objCredit->processMonthlySickLeaveAllocations();

// Fetch Applicable Leave Types and Balance Summaries dynamically for the logged-in user
$objType = new LeaveTypeModel();
$applicableLeaveTypes = $objType->getApplicableLeaveTypesForEmployee($userCode);
$leaveSummaries = [];
$hasPersonalAllocations = false;

foreach ($applicableLeaveTypes as $lt) {
    $tId = intval($lt['id']);
    $sum = $objCredit->getBalanceSummary($userCode, $tId);
    $leaveSummaries[$tId] = [
        'info' => $lt,
        'summary' => $sum
    ];
    if (floatval($sum['total_credited']) > 0 || floatval($sum['used_days']) > 0 || floatval($sum['reserved_balance']) > 0) {
        $hasPersonalAllocations = true;
    }
}

// Fetch Upcoming Holiday
$objHoliday = new HolidayModel();
$upcomingRes = $objHoliday->getUpcomingHolidays(1);
$nextHoliday = ($upcomingRes && ($hRow = mysqli_fetch_array($upcomingRes))) ? $hRow : null;

$pageTitle = "Kuberam Infotech | HR Leave Management";
$pageHeaderTitle = "HR Leave Management";
$assetPath = "../assets/";
include("includes/header.php");

$objLeaveApp = new LeaveApplication();
$statusFilter = trim($_GET['status'] ?? 'ALL');
$userHistoryRes = $objLeaveApp->getFilteredUserApplications($userCode, $statusFilter);

$roleId = isset($_SESSION['role_id']) ? intval($_SESSION['role_id']) : $empType;
$isSuperAdmin = ($roleId === 1 || $empType === 1);
$isAdmin = ($roleId === 2 || $isSuperAdmin);

// System-wide administrative stats
$totalEmployeesCount = 0;
$pendingApprovalsCount = 0;
$approvedLeavesCount = 0;
$rejectedLeavesCount = 0;
$cancelledLeavesCount = 0;
$activeLeaveTypesCount = count($applicableLeaveTypes);

try {
    $conn = $objCredit->getConnection();
    $r1 = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM `employeeinfo`");
    if ($r1 && $row = mysqli_fetch_assoc($r1)) $totalEmployeesCount = intval($row['cnt']);

    $r2 = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM `employeeleaveapplicationdetails` WHERE (`lIsApproved` = 0 OR `lIsApproved` IS NULL) AND `lIsRecomanded` != -1");
    if ($r2 && $row = mysqli_fetch_assoc($r2)) $pendingApprovalsCount = intval($row['cnt']);

    $r3 = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM `employeeleaveapplicationdetails` WHERE `lIsApproved` = 1");
    if ($r3 && $row = mysqli_fetch_assoc($r3)) $approvedLeavesCount = intval($row['cnt']);

    $r4 = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM `employeeleaveapplicationdetails` WHERE `lIsApproved` = -1 OR `lIsRecomanded` = -1");
    if ($r4 && $row = mysqli_fetch_assoc($r4)) $rejectedLeavesCount = intval($row['cnt']);

    $r5 = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM `employeeleaveapplicationdetails` WHERE `lIsApproved` = -2");
    if ($r5 && $row = mysqli_fetch_assoc($r5)) $cancelledLeavesCount = intval($row['cnt']);
} catch (Exception $e) {}

// User Personal KPI Metrics
$totalUserPending = 0;
$totalUserApproved = 0;
$totalUserRejected = 0;
$totalUserCancelled = 0;
$userUsedDays = 0;
$userHistoryList = [];

foreach ($leaveSummaries as $data) {
    $userUsedDays += floatval($data['summary']['used_days']);
}

if ($userHistoryRes) {
    while ($row = mysqli_fetch_assoc($userHistoryRes)) {
        $st = intval($row['lIsApproved']);
        $rec = intval($row['lIsRecomanded']);
        if ($st === 1) {
            $totalUserApproved++;
        } elseif ($st === -1 || $rec === -1) {
            $totalUserRejected++;
        } elseif ($st === -2) {
            $totalUserCancelled++;
        } else {
            $totalUserPending++;
        }
        $userHistoryList[] = $row;
    }
}

// Role-specific Header Config
$headerTitle = "My Leave Portal";
$headerSubtitle = "View leave balances, apply for leave, and track request history.";
if ($isSuperAdmin) {
    $headerTitle = "Leave Administration";
    $headerSubtitle = "System-wide leave requests, active leave categories, and role-based approvals.";
} elseif ($isAdmin) {
    $headerTitle = "Leave Management";
    $headerSubtitle = "Review employee leave requests and monitor organization leave usage.";
}
?>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content" class="p-4">
            <!-- App Alerts / Notifications -->
            <?php if (isset($_SESSION['appSuccess'])): ?>
                <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2 shadow-sm">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div><?php echo htmlspecialchars($_SESSION['appSuccess']); unset($_SESSION['appSuccess']); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['appError'])): ?>
                <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2 shadow-sm">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div><?php echo htmlspecialchars($_SESSION['appError']); unset($_SESSION['appError']); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Clean Portal Header Card -->
            <div class="card border-0 rounded-4 shadow-sm mb-4 bg-primary text-white overflow-hidden">
                <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <h4 class="mb-1 fw-bold text-white"><i class="bi bi-calendar-range-fill me-2"></i><?php echo $headerTitle; ?></h4>
                        <p class="mb-0 text-white-50"><?php echo $headerSubtitle; ?></p>
                    </div>
                    <div>
                        <button type="button" class="btn btn-light btn-lg text-primary fw-bold rounded-3 shadow-sm px-4" data-bs-toggle="modal" data-bs-target="#seekLeaveModal">
                            <i class="bi bi-plus-circle-fill me-2"></i>+ Seek Leave
                        </button>
                    </div>
                </div>
            </div>

            <!-- Role-Aware KPI Dashboard Section -->
            <?php if ($isSuperAdmin): ?>
                <!-- SUPER ADMIN DASHBOARD: High-Level Administrative Metrics -->
                <div class="row g-3 mb-4">
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="stat-card">
                            <div>
                                <div class="stat-label">Total Employees</div>
                                <div class="stat-val text-primary"><?php echo $totalEmployeesCount; ?></div>
                                <small class="text-muted">Registered Personnel</small>
                            </div>
                            <div class="stat-icon primary">
                                <i class="bi bi-people-fill"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="stat-card">
                            <div>
                                <div class="stat-label">Pending Requests</div>
                                <div class="stat-val text-warning"><?php echo $pendingApprovalsCount; ?></div>
                                <small class="text-muted">Awaiting Review</small>
                            </div>
                            <div class="stat-icon warning">
                                <i class="bi bi-clock-history"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="stat-card">
                            <div>
                                <div class="stat-label">Approved Leaves</div>
                                <div class="stat-val text-success"><?php echo $approvedLeavesCount; ?></div>
                                <small class="text-muted">Approved Applications</small>
                            </div>
                            <div class="stat-icon success">
                                <i class="bi bi-check-circle-fill"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="stat-card">
                            <div>
                                <div class="stat-label">Active Leave Types</div>
                                <div class="stat-val text-info"><?php echo $activeLeaveTypesCount; ?></div>
                                <small class="text-muted">Configured Categories</small>
                            </div>
                            <div class="stat-icon info">
                                <i class="bi bi-gear-wide-connected"></i>
                            </div>
                        </div>
                    </div>
                </div>
            <?php elseif ($isAdmin): ?>
                <!-- ADMIN DASHBOARD: Management Metrics -->
                <div class="row g-3 mb-4">
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="stat-card">
                            <div>
                                <div class="stat-label">Pending Approvals</div>
                                <div class="stat-val text-warning"><?php echo $pendingApprovalsCount; ?></div>
                                <small class="text-muted">Awaiting Admin Review</small>
                            </div>
                            <div class="stat-icon warning">
                                <i class="bi bi-file-earmark-diff-fill"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="stat-card">
                            <div>
                                <div class="stat-label">Total Employees</div>
                                <div class="stat-val text-primary"><?php echo $totalEmployeesCount; ?></div>
                                <small class="text-muted">Active Staff</small>
                            </div>
                            <div class="stat-icon primary">
                                <i class="bi bi-people-fill"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="stat-card">
                            <div>
                                <div class="stat-label">Approved Leaves</div>
                                <div class="stat-val text-success"><?php echo $approvedLeavesCount; ?></div>
                                <small class="text-muted">Granted Requests</small>
                            </div>
                            <div class="stat-icon success">
                                <i class="bi bi-check-circle-fill"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="stat-card">
                            <div>
                                <div class="stat-label">Upcoming Holiday</div>
                                <div class="stat-val text-success" style="font-size: 1.1rem; line-height: 1.2;">
                                    <?php echo $nextHoliday ? htmlspecialchars($nextHoliday['holiday_name']) : 'Clear Schedule'; ?>
                                </div>
                                <small class="text-muted" style="font-size: 0.75rem;">
                                    <?php echo $nextHoliday ? date('M d, Y', strtotime($nextHoliday['holiday_date'])) : 'No upcoming holiday'; ?>
                                </small>
                            </div>
                            <div class="stat-icon success">
                                <i class="bi bi-calendar-event-fill"></i>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- EMPLOYEE DASHBOARD: Personal Leave Quotas & Metrics -->
                <div class="row g-3 mb-4">
                    <?php if (empty($leaveSummaries)): ?>
                        <div class="col-12">
                            <div class="alert alert-info border-0 rounded-3 p-3">
                                <i class="bi bi-info-circle-fill me-2"></i>No leave types configured yet. Please contact HR/Admin to set up leave allocations.
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($leaveSummaries as $tId => $data): ?>
                            <?php 
                            $ltInfo = $data['info'];
                            $sum = $data['summary'];
                            $badgeClass = ($tId == 1) ? 'warning' : (($tId == 2) ? 'primary' : (($tId == 3) ? 'success' : 'info'));
                            ?>
                            <div class="col-12 col-sm-6 col-xl-3">
                                <div class="stat-card">
                                    <div>
                                        <div class="stat-label"><?php echo htmlspecialchars($ltInfo['leave_name']); ?></div>
                                        <div class="stat-val text-<?php echo $badgeClass; ?>"><?php echo number_format($sum['available_balance'], 1); ?> Days</div>
                                        <small class="text-muted" style="font-size: 0.75rem;">
                                            Total: <?php echo number_format($sum['total_credited'], 1); ?> | Used: <?php echo number_format($sum['used_days'], 1); ?>
                                        </small>
                                    </div>
                                    <div class="stat-icon <?php echo $badgeClass; ?>">
                                        <i class="bi bi-wallet2"></i>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <!-- Upcoming Holiday Card -->
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="stat-card">
                                <div>
                                    <div class="stat-label">Upcoming Holiday</div>
                                    <div class="stat-val text-success" style="font-size: 1.1rem; line-height: 1.2;">
                                        <?php echo $nextHoliday ? htmlspecialchars($nextHoliday['holiday_name']) : 'Clear Schedule'; ?>
                                    </div>
                                    <small class="text-muted" style="font-size: 0.75rem;">
                                        <?php echo $nextHoliday ? date('M d, Y', strtotime($nextHoliday['holiday_date'])) : 'No upcoming holiday'; ?>
                                    </small>
                                </div>
                                <div class="stat-icon success">
                                    <i class="bi bi-calendar-event-fill"></i>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Review Step Box (If In Progress) -->
            <?php if (isset($_SESSION['checkLeave']) && $_SESSION['checkLeave'] == 1):
                $altEmpCodeName = $_SESSION['livAltEmpCode'] ?? '';
                $empLeaveFrom = $_SESSION['livEmplivFrom'] ?? '';
                $empLeaveTo = $_SESSION['livEmplivTo'] ?? '';
                $empAddress = $_SESSION['livAddress'] ?? '';
                $empLeaveReason = $_SESSION['livReason'] ?? '';
                $empLeaveDays = $_SESSION['LeaveDays'] ?? '';
                $empLeaveType = $_SESSION['livEmplivType'] ?? 1;
                $selectedLt = isset($leaveSummaries[$empLeaveType]) ? $leaveSummaries[$empLeaveType]['info']['leave_name'] : 'Leave';
                ?>
                <div class="card border-0 rounded-4 shadow-sm mb-4 bg-warning-subtle border-warning">
                    <div class="card-body p-4">
                        <h5 class="fw-bold text-dark mb-3"><i class="bi bi-check2-square me-2 text-warning"></i>Confirm Your Leave Application</h5>
                        <form role="form" action="../controller/LeaveApplicationController.php" method="post">
                            <?php if (function_exists('renderCsrfField')) renderCsrfField(); ?>
                            <input type="hidden" name="livEmpCode" value="<?php echo htmlspecialchars($userCode); ?>">
                            <input type="hidden" name="livType" value="<?php echo $empLeaveType; ?>">
                            <input type="hidden" name="livEmpFrom" value="<?php echo htmlspecialchars($empLeaveFrom); ?>">
                            <input type="hidden" name="livEmpTo" value="<?php echo htmlspecialchars($empLeaveTo); ?>">
                            <input type="hidden" name="livEmpReason" value="<?php echo htmlspecialchars($empLeaveReason); ?>">
                            <input type="hidden" name="livAltEmployeeCode" value="<?php echo htmlspecialchars($altEmpCodeName); ?>">
                            <input type="hidden" name="livEmpAddress" value="<?php echo htmlspecialchars($empAddress); ?>">

                            <div class="row g-3 mb-3">
                                <div class="col-md-4"><strong class="text-muted">Leave Type:</strong><br><span class="fw-bold text-primary"><?php echo htmlspecialchars($selectedLt); ?></span></div>
                                <div class="col-md-4"><strong class="text-muted">Duration:</strong><br><span class="fw-semibold"><?php echo htmlspecialchars($empLeaveFrom); ?> to <?php echo htmlspecialchars($empLeaveTo); ?></span></div>
                                <div class="col-md-4"><strong class="text-muted">Chargeable Days:</strong><br><span class="fw-bold text-success fs-5"><?php echo $empLeaveDays; ?> Days</span></div>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="submit" name="btnFinalSubmit" class="btn btn-primary px-4 rounded-3 fw-bold"><i class="bi bi-send-fill me-1"></i>Confirm & Submit Request</button>
                                <a href="LeaveApplication.php" class="btn btn-light rounded-3">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <!-- My Leave Requests Directory Table -->
            <div class="card border-0 rounded-4 shadow-sm" id="my-requests">
                <div class="card-header bg-transparent border-0 p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <h5 class="mb-1 fw-bold text-dark"><i class="bi bi-clock-history me-2 text-primary"></i>My Leave Requests</h5>
                        <small class="text-muted">Personal leave applications and status history</small>
                    </div>
                    <!-- Status Filter Tabs -->
                    <div class="btn-group rounded-pill p-1 bg-light border">
                        <a href="LeaveApplication.php?status=ALL#my-requests" class="btn btn-sm rounded-pill px-3 <?php echo ($statusFilter === 'ALL') ? 'btn-primary' : 'btn-light'; ?>">All</a>
                        <a href="LeaveApplication.php?status=PENDING#my-requests" class="btn btn-sm rounded-pill px-3 <?php echo ($statusFilter === 'PENDING') ? 'btn-warning text-dark' : 'btn-light'; ?>">Pending (<?php echo $totalUserPending; ?>)</a>
                        <a href="LeaveApplication.php?status=APPROVED#my-requests" class="btn btn-sm rounded-pill px-3 <?php echo ($statusFilter === 'APPROVED') ? 'btn-success' : 'btn-light'; ?>">Approved (<?php echo $totalUserApproved; ?>)</a>
                        <a href="LeaveApplication.php?status=REJECTED#my-requests" class="btn btn-sm rounded-pill px-3 <?php echo ($statusFilter === 'REJECTED') ? 'btn-danger' : 'btn-light'; ?>">Rejected (<?php echo $totalUserRejected; ?>)</a>
                        <a href="LeaveApplication.php?status=CANCELLED#my-requests" class="btn btn-sm rounded-pill px-3 <?php echo ($statusFilter === 'CANCELLED') ? 'btn-secondary' : 'btn-light'; ?>">Cancelled (<?php echo $totalUserCancelled; ?>)</a>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted uppercase small">
                                <tr>
                                    <th class="ps-4">Ref #</th>
                                    <th>Leave Category</th>
                                    <th>Duration</th>
                                    <th>Days</th>
                                    <th>Recommendation</th>
                                    <th>Final Status</th>
                                    <th>Document</th>
                                    <th class="pe-4 text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($userHistoryList)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-muted">
                                            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                            No leave applications found matching filter.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($userHistoryList as $row): ?>
                                        <?php 
                                        $lId = $row['lId'];
                                        $lTypeStr = $row['leave_name'] ?? 'Leave';
                                        $fromDate = date('M d, Y', strtotime($row['lLeaveFromDate']));
                                        $toDate = date('M d, Y', strtotime($row['lLeaveToDate']));
                                        $days = $row['lTotalLeaveDays'];
                                        $isRecom = intval($row['lIsRecomanded']);
                                        $isAppr = intval($row['lIsApproved']);
                                        $hasDoc = !empty($row['lDocumentPath']);
                                        ?>
                                        <tr>
                                            <td class="ps-4 fw-bold">#<?php echo $lId; ?></td>
                                            <td><span class="badge bg-dark text-white"><?php echo htmlspecialchars($lTypeStr); ?></span></td>
                                            <td class="small text-dark"><?php echo $fromDate . ' — ' . $toDate; ?></td>
                                            <td><span class="fw-bold text-primary"><?php echo $days; ?>d</span></td>
                                            <td>
                                                <?php if ($isRecom === 1): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Recommended</span>
                                                <?php elseif ($isRecom === -1): ?>
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">Declined</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle rounded-pill">Pending Rec.</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($isAppr === 1): ?>
                                                    <span class="badge bg-success rounded-pill px-3 py-1"><i class="bi bi-check-circle me-1"></i>Approved</span>
                                                <?php elseif ($isAppr === -1): ?>
                                                    <span class="badge bg-danger rounded-pill px-3 py-1"><i class="bi bi-x-circle me-1"></i>Rejected</span>
                                                <?php elseif ($isAppr === -2): ?>
                                                    <span class="badge bg-secondary rounded-pill px-3 py-1"><i class="bi bi-slash-circle me-1"></i>Cancelled</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark rounded-pill px-3 py-1"><i class="bi bi-clock me-1"></i>Pending Final</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($hasDoc): ?>
                                                    <a href="../controller/LeaveDocumentController.php?id=<?php echo $lId; ?>" target="_blank" class="btn btn-sm btn-outline-info rounded-pill px-2 py-0" title="View Attachment">
                                                        <i class="bi bi-paperclip"></i> View File
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted small">None</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="pe-4 text-end">
                                                <div class="btn-group">
                                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 me-1" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $lId; ?>">
                                                        <i class="bi bi-eye"></i> View
                                                    </button>
                                                    <a href="printApplicationForUser.php?id=<?php echo $lId; ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-3 me-1">
                                                        <i class="bi bi-printer"></i> Print
                                                    </a>
                                                    <?php if (in_array($isAppr, [0, 1]) && $isRecom !== -1): ?>
                                                        <button type="button" class="btn btn-sm btn-outline-danger rounded-3" data-bs-toggle="modal" data-bs-target="#cancelModal<?php echo $lId; ?>">
                                                            <i class="bi bi-x-circle"></i> Cancel
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>

                                        <!-- View Modal -->
                                        <div class="modal fade" id="viewModal<?php echo $lId; ?>" tabindex="-1">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content rounded-4 border-0 shadow">
                                                    <div class="modal-header border-0 pb-0">
                                                        <h5 class="modal-title fw-bold"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Leave Request #<?php echo $lId; ?> Details</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body p-4">
                                                        <div class="p-3 bg-light rounded-3 mb-3">
                                                            <div class="d-flex justify-content-between mb-2">
                                                                <span class="text-muted">Category:</span>
                                                                <strong class="text-primary"><?php echo htmlspecialchars($lTypeStr); ?></strong>
                                                            </div>
                                                            <div class="d-flex justify-content-between mb-2">
                                                                <span class="text-muted">Duration:</span>
                                                                <span><?php echo $fromDate; ?> to <?php echo $toDate; ?> (<?php echo $days; ?> days)</span>
                                                            </div>
                                                            <div class="d-flex justify-content-between mb-2">
                                                                <span class="text-muted">Applicant:</span>
                                                                <span><?php echo htmlspecialchars($row['lEmployeeCodeNumberWhoApply']); ?></span>
                                                            </div>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label text-muted small fw-semibold">Reason for Leave</label>
                                                            <p class="p-3 bg-body-tertiary rounded-3 border text-dark mb-0"><?php echo htmlspecialchars($row['lLeaveReason'] ?: 'No reason specified'); ?></p>
                                                        </div>
                                                        <?php if (!empty($row['lCancelReason'])): ?>
                                                            <div class="mb-3">
                                                                <label class="form-label text-danger small fw-semibold">Cancellation Reason</label>
                                                                <p class="p-3 bg-danger-subtle text-danger rounded-3 border border-danger-subtle mb-0"><?php echo htmlspecialchars($row['lCancelReason']); ?></p>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="modal-footer border-0 pt-0">
                                                        <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Close</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Cancel Modal -->
                                        <?php if (in_array($isAppr, [0, 1]) && $isRecom !== -1): ?>
                                            <div class="modal fade" id="cancelModal<?php echo $lId; ?>" tabindex="-1">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content rounded-4 border-0 shadow">
                                                        <form action="../controller/LeaveApplicationController.php" method="POST">
                                                            <?php if (function_exists('renderCsrfField')) renderCsrfField(); ?>
                                                            <input type="hidden" name="btnCancelLeave" value="<?php echo $lId; ?>">
                                                            <div class="modal-header border-0 pb-0">
                                                                <h5 class="modal-title fw-bold text-danger"><i class="bi bi-exclamation-octagon-fill me-2"></i>Cancel Leave Request #<?php echo $lId; ?></h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body p-4">
                                                                <p class="mb-3 text-dark">Are you sure you want to cancel this leave application? <?php echo ($isAppr === 1) ? '<br><strong class="text-success">Note:</strong> Since this request was approved, your deducted balance will be automatically restored.' : ''; ?></p>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-semibold">Reason for Cancellation <span class="text-danger">*</span></label>
                                                                    <textarea class="form-control" name="cancel_reason" rows="3" placeholder="Provide cancellation reason..." required></textarea>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer border-0 pt-0">
                                                                <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Keep Application</button>
                                                                <button type="submit" class="btn btn-danger rounded-3 px-4">Confirm Cancellation</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Simplified Seek Leave Modal (Universal Access) -->
            <div class="modal fade" id="seekLeaveModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content rounded-4 border-0 shadow">
                        <form action="../controller/LeaveApplicationController.php" method="POST" enctype="multipart/form-data">
                            <?php if (function_exists('renderCsrfField')) renderCsrfField(); ?>
                            <div class="modal-header border-0 pb-0">
                                <h5 class="modal-title fw-bold"><i class="bi bi-calendar-plus-fill me-2 text-primary"></i>+ Seek Leave</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="row g-3">
                                    <!-- 1. Applicant (Read Only) -->
                                    <div class="col-12">
                                        <label class="form-label fw-semibold text-muted small">Applicant</label>
                                        <input type="text" class="form-control bg-light text-dark fw-bold" value="<?php echo htmlspecialchars($_SESSION['officeUserName'] . ' (' . $userCode . ')'); ?>" readonly>
                                    </div>

                                    <!-- 2. Leave Category Dropdown (Database ONLY) -->
                                    <div class="col-12">
                                        <label class="form-label fw-semibold text-dark">Leave Type <span class="text-danger">*</span></label>
                                        <?php if (empty($applicableLeaveTypes)): ?>
                                            <div class="alert alert-warning border-0 p-3 rounded-3 mb-0">
                                                <i class="bi bi-exclamation-triangle-fill me-1"></i> No leave types configured yet.
                                                <?php if ($isSuperAdmin): ?>
                                                    <div class="mt-2">
                                                        <a href="ManageLeaveTypes.php" class="btn btn-sm btn-primary rounded-pill"><i class="bi bi-plus-circle me-1"></i>+ Add Leave Type</a>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="d-block mt-1 text-muted small">Please contact HR/Admin to configure leave categories.</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <select name="livEmplivType" id="seek_leave_type" class="form-select form-select-lg" onchange="toggleDocumentField()" required>
                                                <option value="">Select Leave Type ▼</option>
                                                <?php foreach ($applicableLeaveTypes as $lt): ?>
                                                    <?php 
                                                    $tId = intval($lt['id']);
                                                    $sum = $leaveSummaries[$tId]['summary'] ?? ['available_balance' => 0];
                                                    $reqDoc = !empty($lt['requires_document']) ? 1 : 0;
                                                    ?>
                                                    <option value="<?php echo $tId; ?>" data-reqdoc="<?php echo $reqDoc; ?>">
                                                        <?php echo htmlspecialchars($lt['leave_name']) . ' (' . htmlspecialchars($lt['leave_code']) . ') — Available: ' . number_format($sum['available_balance'], 1) . ' days'; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php endif; ?>
                                    </div>

                                    <!-- 3. From Date -->
                                    <div class="col-6">
                                        <label class="form-label fw-semibold text-dark">From Date <span class="text-danger">*</span></label>
                                        <input type="date" name="livEmplivFrom" class="form-control" required>
                                    </div>

                                    <!-- 4. To Date -->
                                    <div class="col-6">
                                        <label class="form-label fw-semibold text-dark">To Date <span class="text-danger">*</span></label>
                                        <input type="date" name="livEmplivTo" class="form-control" required>
                                    </div>

                                    <!-- 5. Reason -->
                                    <div class="col-12">
                                        <label class="form-label fw-semibold text-dark">Reason <span class="text-danger">*</span></label>
                                        <textarea name="livReason" rows="3" class="form-control" placeholder="Tell us why you need leave..." required></textarea>
                                    </div>

                                    <!-- 6. Supporting Document (Shown ONLY when required) -->
                                    <div class="col-12" id="document_upload_container" style="display: none;">
                                        <div class="p-3 bg-warning-subtle rounded-3 border border-warning">
                                            <label class="form-label fw-bold text-dark"><i class="bi bi-paperclip me-1"></i>Supporting Document <span class="text-danger">*</span></label>
                                            <input type="file" name="leave_document" id="leave_document_input" class="form-control">
                                            <small class="text-muted d-block mt-1">Accepted formats: JPG, PNG, PDF (Max file size: 5 MB)</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer border-0 pt-0">
                                <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancel</button>
                                <?php if (!empty($applicableLeaveTypes)): ?>
                                    <button type="submit" name="btnSubmit" class="btn btn-primary rounded-3 px-4 fw-bold">Submit Leave Request</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<script>
function toggleDocumentField() {
    var select = document.getElementById('seek_leave_type');
    var container = document.getElementById('document_upload_container');
    var input = document.getElementById('leave_document_input');
    
    if (select && select.selectedIndex >= 0) {
        var selectedOpt = select.options[select.selectedIndex];
        var reqDoc = selectedOpt.getAttribute('data-reqdoc');
        if (reqDoc === "1") {
            container.style.display = "block";
            input.setAttribute('required', 'required');
        } else {
            container.style.display = "none";
            input.removeAttribute('required');
        }
    }
}
</script>

<?php include("includes/footer.php"); ?>
