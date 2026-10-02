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
$allocatedLeaveTypes = $objType->getAllocatedLeaveTypesForEmployee($userCode);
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
$roleId = isset($_SESSION['role_id']) ? intval($_SESSION['role_id']) : $empType;
$isSuperAdmin = ($roleId === 1 || $empType === 1);
$isAdmin = ($roleId === 2 || $isSuperAdmin);
$allowedStatusFilters = ['ALL', 'PENDING', 'APPROVED', 'REJECTED', 'CANCELLED'];
$statusFilter = strtoupper(trim($_GET['status'] ?? 'ALL'));
if (!in_array($statusFilter, $allowedStatusFilters, true)) {
    $statusFilter = 'ALL';
}
$allUserHistoryRes = $objLeaveApp->getFilteredUserApplications($userCode, 'ALL');
$filteredUserHistoryRes = $objLeaveApp->getFilteredUserApplications($userCode, $statusFilter);
$leaveFormOld = isset($_SESSION['leaveFormOld']) && is_array($_SESSION['leaveFormOld']) ? $_SESSION['leaveFormOld'] : [];

// System-wide administrative stats
$totalEmployeesCount = 0;
$pendingApprovalsCount = 0;
$approvedLeavesCount = 0;
$rejectedLeavesCount = 0;
$cancelledLeavesCount = 0;
$activeLeaveTypesCount = count($applicableLeaveTypes);

if ($isAdmin) {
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
}

// User Personal KPI Metrics
$totalUserPending = 0;
$totalUserApproved = 0;
$totalUserRejected = 0;
$totalUserCancelled = 0;
$userUsedDays = 0;
$userHistoryList = [];
$upcomingApprovedLeave = null;

foreach ($leaveSummaries as $data) {
    $userUsedDays += floatval($data['summary']['used_days']);
}

if ($allUserHistoryRes) {
    while ($row = mysqli_fetch_assoc($allUserHistoryRes)) {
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

        $leaveStartTimestamp = strtotime($row['lLeaveFromDate']);
        if ($st === 1 && $leaveStartTimestamp >= strtotime(date('Y-m-d')) && (
            $upcomingApprovedLeave === null || $leaveStartTimestamp < strtotime($upcomingApprovedLeave['lLeaveFromDate'])
        )) {
            $upcomingApprovedLeave = $row;
        }
    }
}

if ($filteredUserHistoryRes) {
    while ($row = mysqli_fetch_assoc($filteredUserHistoryRes)) {
        $userHistoryList[] = $row;
    }
}
$myLeavesList = $userHistoryList;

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

        <main id="app-content">
            <div class="leave-workspace">
            <!-- App Alerts / Notifications -->
            <?php if (isset($_SESSION['appSuccess'])): ?>
                <div class="alert alert-success alert-dismissible fade show rounded-3 p-3 mb-4 d-flex align-items-center gap-2" role="status" aria-live="polite">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div><?php echo htmlspecialchars($_SESSION['appSuccess']); unset($_SESSION['appSuccess']); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['appError'])): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-3 p-3 mb-4 d-flex align-items-center gap-2" role="alert" aria-live="assertive">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div><?php echo htmlspecialchars($_SESSION['appError']); unset($_SESSION['appError']); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php
            $hour = date('H');
            $greeting = ($hour < 12) ? "Good morning" : (($hour < 17) ? "Good afternoon" : "Good evening");
            $displayUserName = isset($_SESSION['user_full_name']) && !empty($_SESSION['user_full_name']) ? $_SESSION['user_full_name'] : $_SESSION['officeUserName'];
            ?>
            <header class="workspace-heading">
                <div>
                    <div class="text-muted mb-1"><?php echo $greeting . ', ' . htmlspecialchars($displayUserName); ?></div>
                    <h1><?php echo htmlspecialchars($headerTitle); ?></h1>
                    <p><?php echo htmlspecialchars($headerSubtitle); ?></p>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="workspace-period">Leave year <?php echo date('Y'); ?></span>
                    <?php if (!$isAdmin): ?>
                        <a href="#apply-leave" class="btn btn-primary px-4 fw-semibold">Apply for leave</a>
                    <?php else: ?>
                        <a href="Applications.php" class="btn btn-primary px-4 fw-semibold">Open approvals queue</a>
                    <?php endif; ?>
                </div>
            </header>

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
                <section class="mb-4" aria-labelledby="leave-balances-heading">
                    <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
                        <div>
                            <h2 class="h5 mb-1" id="leave-balances-heading">Available leave by type</h2>
                            <p class="text-muted small mb-0">Balances shown for leave year <?php echo date('Y'); ?>. Each entitlement remains separate.</p>
                        </div>
                    </div>
                    <div class="row g-3">
                    <?php if (empty($leaveSummaries)): ?>
                        <div class="col-12">
                            <div class="alert alert-info rounded-3 p-3 mb-0" role="status">
                                No leave types are configured for your account. Contact HR for allocation details.
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($leaveSummaries as $tId => $data): ?>
                            <?php 
                            $ltInfo = $data['info'];
                            $sum = $data['summary'];
                            ?>
                            <div class="col-12 col-sm-6 col-xl-4">
                                <div class="balance-card">
                                    <div class="balance-card-title"><?php echo htmlspecialchars($ltInfo['leave_name']); ?></div>
                                    <div class="balance-card-value"><?php echo formatLeaveDays($sum['available_balance']); ?> days available</div>
                                    <dl class="balance-breakdown">
                                        <div><dt>Allocated</dt><dd><?php echo formatLeaveDays($sum['total_credited']); ?></dd></div>
                                        <div><dt>Reserved</dt><dd><?php echo formatLeaveDays($sum['reserved_balance']); ?></dd></div>
                                        <div><dt>Used</dt><dd><?php echo formatLeaveDays($sum['used_days']); ?></dd></div>
                                    </dl>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </div>
                </section>

                <section class="row g-3 mb-4" aria-label="Leave overview">
                    <div class="col-12 col-md-4">
                        <div class="summary-card">
                            <div class="summary-card-label">Pending requests</div>
                            <p class="summary-card-value"><?php echo $totalUserPending; ?> awaiting a decision</p>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="summary-card">
                            <div class="summary-card-label">Upcoming approved leave</div>
                            <p class="summary-card-value">
                                <?php if ($upcomingApprovedLeave): ?>
                                    <?php echo date('M j, Y', strtotime($upcomingApprovedLeave['lLeaveFromDate'])); ?>
                                    <?php if ($upcomingApprovedLeave['lLeaveToDate'] !== $upcomingApprovedLeave['lLeaveFromDate']): ?>
                                        to <?php echo date('M j, Y', strtotime($upcomingApprovedLeave['lLeaveToDate'])); ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    None scheduled
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="summary-card">
                            <div class="summary-card-label">Next company holiday</div>
                            <p class="summary-card-value">
                                <?php echo $nextHoliday ? htmlspecialchars($nextHoliday['holiday_name']) . ' · ' . date('M j, Y', strtotime($nextHoliday['holiday_date'])) : 'No upcoming holiday'; ?>
                            </p>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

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
                <section class="workspace-panel mb-4" id="leave-review" aria-labelledby="leave-review-heading">
                    <div class="workspace-panel-header">
                        <div>
                            <h2 id="leave-review-heading">Review your leave request</h2>
                            <p>The chargeable-day result below comes from the same server logic used at final submission.</p>
                        </div>
                        <span class="status-label pending">Awaiting confirmation</span>
                    </div>
                    <form role="form" action="../controller/LeaveApplicationController.php" method="post" class="p-4">
                        <?php if (function_exists('renderCsrfField')) renderCsrfField(); ?>
                        <input type="hidden" name="submission_key" value="<?php echo htmlspecialchars($_SESSION['leaveSubmissionKey'] ?? ''); ?>">
                        <dl class="review-grid mb-4">
                            <div><dt>Leave type</dt><dd><?php echo htmlspecialchars($selectedLt); ?></dd></div>
                            <div><dt>Dates</dt><dd><?php echo date('M j, Y', strtotime($empLeaveFrom)); ?> to <?php echo date('M j, Y', strtotime($empLeaveTo)); ?></dd></div>
                            <div><dt>Chargeable days</dt><dd><?php echo formatLeaveDays($empLeaveDays); ?> days</dd></div>
                            <div><dt>Standby delegate</dt><dd><?php echo $altEmpCodeName !== '' ? htmlspecialchars($altEmpCodeName) : 'Not provided'; ?></dd></div>
                            <div><dt>Contact address</dt><dd><?php echo $empAddress !== '' ? htmlspecialchars($empAddress) : 'Not provided'; ?></dd></div>
                            <div><dt>Supporting document</dt><dd><?php echo !empty($_SESSION['livDocumentPath']) ? 'Attached' : 'Not required'; ?></dd></div>
                            <div class="field-full"><dt>Reason</dt><dd><?php echo nl2br(htmlspecialchars($empLeaveReason)); ?></dd></div>
                        </dl>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" name="btnFinalSubmit" value="1" class="btn btn-primary px-4 fw-semibold">Confirm and submit</button>
                            <button type="submit" name="btnDiscardLeaveDraft" value="1" class="btn btn-outline-secondary px-4">Discard draft</button>
                        </div>
                    </form>
                </section>
            <?php endif; ?>

            <?php if (!$isAdmin && empty($_SESSION['checkLeave'])): ?>
                <section class="workspace-panel mb-4" id="apply-leave" aria-labelledby="apply-leave-heading">
                    <div class="workspace-panel-header">
                        <div>
                            <h2 id="apply-leave-heading">Apply for leave</h2>
                            <p>Complete the request, then continue to the server-calculated review step.</p>
                        </div>
                        <span class="form-required-note"><span class="text-danger" aria-hidden="true">*</span> Required fields</span>
                    </div>
                    <form action="../controller/LeaveApplicationController.php" method="POST" enctype="multipart/form-data">
                        <?php if (function_exists('renderCsrfField')) renderCsrfField(); ?>
                        <div class="leave-form-grid">
                            <div class="leave-form-fields">
                                <div class="field-full">
                                    <label class="form-label" for="leave-applicant">Applicant</label>
                                    <input type="text" class="form-control" id="leave-applicant" value="<?php echo htmlspecialchars($displayUserName . ' (' . $userCode . ')'); ?>" readonly>
                                </div>

                                <div class="field-full">
                                    <label class="form-label" for="seek_leave_type">Leave type <span class="text-danger" aria-hidden="true">*</span></label>
                                    <?php if (empty($allocatedLeaveTypes)): ?>
                                        <div class="alert alert-warning rounded-3 mb-0" role="status">No leave allocation is currently available. Contact HR before submitting a request.</div>
                                    <?php else: ?>
                                        <select class="form-select" name="livEmplivType" id="seek_leave_type" required aria-required="true" aria-describedby="leave-type-help">
                                            <option value="" disabled <?php echo empty($leaveFormOld['livEmplivType']) ? 'selected' : ''; ?>>Select a leave type</option>
                                            <?php foreach ($allocatedLeaveTypes as $lt): ?>
                                                <?php
                                                $typeId = intval($lt['id']);
                                                $typeSummary = $leaveSummaries[$typeId]['summary'] ?? [];
                                                $availableBalance = $typeSummary['available_balance'] ?? null;
                                                $reservedBalance = $typeSummary['reserved_balance'] ?? null;
                                                $requiresDocument = intval($lt['requires_document'] ?? 0);
                                                ?>
                                                <option value="<?php echo $typeId; ?>"
                                                    data-reqdoc="<?php echo $requiresDocument; ?>"
                                                    data-available="<?php echo $availableBalance !== null ? htmlspecialchars(formatLeaveDays($availableBalance)) : ''; ?>"
                                                    data-reserved="<?php echo $reservedBalance !== null ? htmlspecialchars(formatLeaveDays($reservedBalance)) : ''; ?>"
                                                    <?php echo (intval($leaveFormOld['livEmplivType'] ?? 0) === $typeId) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($lt['leave_name'] . ' (' . $lt['leave_code'] . ')'); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-text" id="leave-type-help">Only active leave types allocated to your account are listed.</div>
                                    <?php endif; ?>
                                </div>

                                <div>
                                    <label class="form-label" for="leave-from-date">From date <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input type="date" class="form-control" id="leave-from-date" name="livEmplivFrom" required aria-required="true" min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($leaveFormOld['livEmplivFrom'] ?? ''); ?>">
                                </div>
                                <div>
                                    <label class="form-label" for="leave-to-date">To date <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input type="date" class="form-control" id="leave-to-date" name="livEmplivTo" required aria-required="true" min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($leaveFormOld['livEmplivTo'] ?? ''); ?>">
                                </div>

                                <div class="field-full">
                                    <label class="form-label" for="leave-reason">Reason <span class="text-danger" aria-hidden="true">*</span></label>
                                    <textarea class="form-control" id="leave-reason" name="livReason" rows="4" required aria-required="true" maxlength="1000" placeholder="Briefly explain the reason for this request"><?php echo htmlspecialchars($leaveFormOld['livReason'] ?? ''); ?></textarea>
                                </div>

                                <div class="field-full" id="document_upload_container" hidden>
                                    <label class="form-label" for="leave_document_input">Supporting document <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input type="file" class="form-control" name="leave_document" id="leave_document_input" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" aria-describedby="leave-document-help">
                                    <div class="form-text" id="leave-document-help">Accepted: PDF, JPG, or PNG. Maximum file size: 5 MB.</div>
                                </div>

                                <div>
                                    <label class="form-label" for="leave-delegate">Standby delegate</label>
                                    <input type="text" class="form-control" id="leave-delegate" name="livAltEmpCode" maxlength="50" placeholder="Employee code" value="<?php echo htmlspecialchars($leaveFormOld['livAltEmpCode'] ?? ''); ?>">
                                    <div class="form-text">Optional. Enter the employee code used by the existing workflow.</div>
                                </div>
                                <div>
                                    <label class="form-label" for="leave-address">Contact address while away</label>
                                    <input type="text" class="form-control" id="leave-address" name="livAddress" maxlength="255" placeholder="Optional contact address" value="<?php echo htmlspecialchars($leaveFormOld['livAddress'] ?? ''); ?>">
                                </div>
                            </div>

                            <aside class="leave-form-summary" aria-labelledby="request-summary-heading">
                                <h3 id="request-summary-heading">Request summary</h3>
                                <div class="leave-summary-row"><span>Leave type</span><strong id="leave-summary-type">Not selected</strong></div>
                                <div class="leave-summary-row"><span>Available balance</span><strong id="leave-summary-available">Unavailable</strong></div>
                                <div class="leave-summary-row"><span>Reserved balance</span><strong id="leave-summary-reserved">Unavailable</strong></div>
                                <p class="server-calculation-note">Chargeable days exclude configured holidays and weekends. The server calculates the exact total after you continue; no estimate is shown here.</p>
                                <?php if (!empty($allocatedLeaveTypes)): ?>
                                    <button type="submit" name="btnSubmit" value="1" class="btn btn-primary w-100 mt-4 fw-semibold">Continue to review</button>
                                <?php endif; ?>
                            </aside>
                        </div>
                    </form>
                </section>
            <?php endif; ?>

            <?php if (!$isAdmin): ?>
            <section class="workspace-panel" id="my-requests" aria-labelledby="my-requests-heading">
                <div class="workspace-panel-header">
                    <div>
                        <?php if ($isAdmin): ?>
                            <h2 id="my-requests-heading">System leave applications</h2>
                            <p>Organization-wide employee leave requests and decision history.</p>
                        <?php else: ?>
                            <h2 id="my-requests-heading">My leave requests</h2>
                            <p>Track the recommendation stage, final decision, and available actions.</p>
                        <?php endif; ?>
                    </div>
                    <nav class="status-filter" aria-label="Filter leave requests by status">
                        <a href="LeaveApplication.php?status=ALL#my-requests" class="btn btn-sm px-3 <?php echo ($statusFilter === 'ALL') ? 'btn-primary' : 'btn-light border'; ?>" <?php echo ($statusFilter === 'ALL') ? 'aria-current="page"' : ''; ?>>All</a>
                        <a href="LeaveApplication.php?status=PENDING#my-requests" class="btn btn-sm px-3 <?php echo ($statusFilter === 'PENDING') ? 'btn-primary' : 'btn-light border'; ?>" <?php echo ($statusFilter === 'PENDING') ? 'aria-current="page"' : ''; ?>>Pending (<?php echo $totalUserPending; ?>)</a>
                        <a href="LeaveApplication.php?status=APPROVED#my-requests" class="btn btn-sm px-3 <?php echo ($statusFilter === 'APPROVED') ? 'btn-primary' : 'btn-light border'; ?>" <?php echo ($statusFilter === 'APPROVED') ? 'aria-current="page"' : ''; ?>>Approved (<?php echo $totalUserApproved; ?>)</a>
                        <a href="LeaveApplication.php?status=REJECTED#my-requests" class="btn btn-sm px-3 <?php echo ($statusFilter === 'REJECTED') ? 'btn-primary' : 'btn-light border'; ?>" <?php echo ($statusFilter === 'REJECTED') ? 'aria-current="page"' : ''; ?>>Rejected (<?php echo $totalUserRejected; ?>)</a>
                        <a href="LeaveApplication.php?status=CANCELLED#my-requests" class="btn btn-sm px-3 <?php echo ($statusFilter === 'CANCELLED') ? 'btn-primary' : 'btn-light border'; ?>" <?php echo ($statusFilter === 'CANCELLED') ? 'aria-current="page"' : ''; ?>>Cancelled (<?php echo $totalUserCancelled; ?>)</a>
                    </nav>
                </div>
                <div>
                    <div class="table-scroll-region" tabindex="0" aria-label="Leave requests table. Scroll horizontally to view all columns on small screens.">
                        <table class="table table-hover align-middle mb-0">
                            <caption class="visually-hidden">Leave requests matching the <?php echo htmlspecialchars(strtolower($statusFilter)); ?> status filter.</caption>
                            <thead class="bg-light text-muted uppercase small">
                                <tr>
                                    <th scope="col" class="ps-4">Ref #</th>
                                    <th scope="col">Leave type</th>
                                    <th scope="col">Dates</th>
                                    <th scope="col">Chargeable days</th>
                                    <th scope="col">Recommendation</th>
                                    <th scope="col">Final status</th>
                                    <th scope="col">Document</th>
                                    <th scope="col" class="pe-4 text-end">Actions</th>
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
                                            <td><span class="fw-semibold"><?php echo htmlspecialchars($lTypeStr); ?></span></td>
                                            <td class="small"><?php echo $fromDate; ?> &ndash; <?php echo $toDate; ?></td>
                                            <td><?php echo formatLeaveDays($days); ?> days</td>
                                            <td>
                                                <?php if ($isRecom === 1): ?>
                                                    <span class="status-label approved">Recommended</span>
                                                <?php elseif ($isRecom === -1): ?>
                                                    <span class="status-label rejected">Declined</span>
                                                <?php else: ?>
                                                    <span class="status-label pending">Pending recommendation</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($isAppr === 1): ?>
                                                    <span class="status-label approved">Approved</span>
                                                <?php elseif ($isAppr === -1): ?>
                                                    <span class="status-label rejected">Rejected</span>
                                                <?php elseif ($isAppr === -2): ?>
                                                    <span class="status-label cancelled">Cancelled</span>
                                                <?php else: ?>
                                                    <span class="status-label pending">Pending final decision</span>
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
                                                <button type="button" class="btn btn-sm btn-outline-primary rounded-3" data-bs-toggle="modal" data-bs-target="#leaveAppModal_<?php echo $lId; ?>">
                                                    <i class="bi bi-eye me-1"></i> View
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Modals Rendered Outside Table DOM -->
            <?php 
            if (!empty($myLeavesList)):
                foreach ($myLeavesList as $row):
                    $appRow = $row;
                    $lId = $row['lId'];
                    $isAppr = intval($row['lIsApproved']);
                    $isRecom = intval($row['lIsRecomanded']);
                    include("includes/leave-details-modal.php");
                    
                    if (in_array($isAppr, [0, 1]) && $isRecom !== -1): ?>
                        <!-- Cancel Modal -->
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
                    <?php endif;
                endforeach;
            endif;
            ?>
            <?php endif; ?>

            </div>
        </main>
    </div>
</div>

<script>
function updateLeaveFormSummary() {
    var select = document.getElementById('seek_leave_type');
    var container = document.getElementById('document_upload_container');
    var input = document.getElementById('leave_document_input');
    var typeSummary = document.getElementById('leave-summary-type');
    var availableSummary = document.getElementById('leave-summary-available');
    var reservedSummary = document.getElementById('leave-summary-reserved');

    if (!select || select.selectedIndex < 0) return;

    var selectedOption = select.options[select.selectedIndex];
    var hasSelection = selectedOption.value !== '';
    var requiresDocument = selectedOption.getAttribute('data-reqdoc') === '1';
    var available = selectedOption.getAttribute('data-available');
    var reserved = selectedOption.getAttribute('data-reserved');

    if (container && input) {
        container.hidden = !requiresDocument;
        input.required = requiresDocument;
        input.setAttribute('aria-required', requiresDocument ? 'true' : 'false');
    }

    if (typeSummary) typeSummary.textContent = hasSelection ? selectedOption.text.trim() : 'Not selected';
    if (availableSummary) availableSummary.textContent = hasSelection && available !== '' ? available + ' days' : 'Unavailable';
    if (reservedSummary) reservedSummary.textContent = hasSelection && reserved !== '' ? reserved + ' days' : 'Unavailable';
}

document.addEventListener('DOMContentLoaded', function () {
    var select = document.getElementById('seek_leave_type');
    var fromDate = document.getElementById('leave-from-date');
    var toDate = document.getElementById('leave-to-date');

    if (select) {
        select.addEventListener('change', updateLeaveFormSummary);
        updateLeaveFormSummary();
    }

    if (fromDate && toDate) {
        fromDate.addEventListener('change', function () {
            toDate.min = fromDate.value || '<?php echo date('Y-m-d'); ?>';
            if (toDate.value && fromDate.value && toDate.value < fromDate.value) {
                toDate.value = fromDate.value;
            }
        });
    }
});
</script>

<?php include("includes/footer.php"); ?>
