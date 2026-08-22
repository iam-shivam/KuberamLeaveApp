<?php
include_once("../model/LeaveApplicationModel.php");
include_once("../model/LeaveCreditModel.php");
include_once("../model/HolidayModel.php");
include_once("../model/EmployeeModel.php");

if (!isset($_SESSION['officeUserName'])) {
    header("Location: ../index.php");
    exit();
}

$userCode = isset($_SESSION['officeUserCode']) ? $_SESSION['officeUserCode'] : (isset($_SESSION['officeUserName']) ? $_SESSION['officeUserName'] : '');
$empType = isset($_SESSION['empType']) ? intval($_SESSION['empType']) : 3;

// Trigger automatic monthly Sick Leave allocation check
$objCredit = new LeaveCreditModel();
$objCredit->processMonthlySickLeaveAllocations();

// Fetch Balance Summaries (Sick = 1, Annual = 2)
$sickSummary = $objCredit->getBalanceSummary($userCode, 1);
$annualSummary = $objCredit->getBalanceSummary($userCode, 2);

// Fetch Upcoming Holiday
$objHoliday = new HolidayModel();
$upcomingRes = $objHoliday->getUpcomingHolidays(1);
$nextHoliday = ($upcomingRes && ($hRow = mysqli_fetch_array($upcomingRes))) ? $hRow : null;

$pageTitle = "Kuberam Infotech | Leave Portal & Dashboard";
$pageHeaderTitle = "Leave Portal & Dashboard";
$assetPath = "../assets/";
include("includes/header.php");

$objLeaveApp = new LeaveApplication();
$userHistoryRes = $objLeaveApp->getAllleaveHistory($userCode);
$objEmp = new Employee();
$allEmployeesRes = $objEmp->getAllEmp();

$roleId = isset($_SESSION['role_id']) ? intval($_SESSION['role_id']) : $empType;
$isSuperAdmin = ($roleId === 1 || $empType === 1);
$isAdmin = ($roleId === 2 || $isSuperAdmin);

$totalEmployeesCount = 0;
$incompleteProfilesCount = 0;
$pendingDocsCount = 0;
$totalAdminsCount = 0;

if ($isAdmin) {
    try {
        $conn = $objCredit->getConnection();
        $res1 = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM `employeeinfo`");
        if ($res1 && $r = mysqli_fetch_assoc($res1)) $totalEmployeesCount = intval($r['cnt']);

        $res2 = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM `employeeinfo` WHERE `onboarding_status` = 'INCOMPLETE'");
        if ($res2 && $r = mysqli_fetch_assoc($res2)) $incompleteProfilesCount = intval($r['cnt']);

        $res3 = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM `employee_documents` WHERE `status` = 'PENDING'");
        if ($res3 && $r = mysqli_fetch_assoc($res3)) $pendingDocsCount = intval($r['cnt']);

        $res4 = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM `employeeinfo` WHERE `role_id` IN (1, 2) OR `eEmpType` = 1");
        if ($res4 && $r = mysqli_fetch_assoc($res4)) $totalAdminsCount = intval($r['cnt']);
    } catch (Exception $e) {}
}
?>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content">
            <!-- App Alerts / Errors (Inline) -->
            <?php if (isset($_SESSION['appSuccess'])): ?>
                <div class="alert alert-success border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div><?php echo htmlspecialchars($_SESSION['appSuccess']); unset($_SESSION['appSuccess']); ?></div>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['onboarding_status']) && $_SESSION['onboarding_status'] === 'INCOMPLETE'): ?>
                <div class="card-modern bg-warning-subtle border-warning mb-4">
                    <div class="card-body-modern d-flex align-items-center justify-content-between flex-wrap gap-3 p-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="avatar-circle-sm bg-warning text-dark fs-5 fw-bold">
                                <i class="bi bi-exclamation-triangle-fill"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold m-0 text-dark">Employee Onboarding Profile Incomplete</h6>
                                <small class="text-muted">Please submit your Aadhaar Card and Bank Details to complete your official HR profile.</small>
                            </div>
                        </div>
                        <a href="Onboarding.php" class="btn btn-warning py-2 px-3 fw-bold font-heading">
                            <i class="bi bi-shield-check me-1"></i> Complete Profile Now
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($isAdmin): ?>
                <!-- Super Admin / Admin Executive KPI Cards Row -->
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
                                <div class="stat-label">Pending Approvals</div>
                                <div class="stat-val text-warning"><?php echo intval($recomCount + $finalCount); ?></div>
                                <small class="text-muted">Awaiting Admin Action</small>
                            </div>
                            <div class="stat-icon warning">
                                <i class="bi bi-file-earmark-diff-fill"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="stat-card">
                            <div>
                                <div class="stat-label">Pending Documents</div>
                                <div class="stat-val text-danger"><?php echo $pendingDocsCount; ?></div>
                                <small class="text-muted">Aadhaar/Bank Verifications</small>
                            </div>
                            <div class="stat-icon danger">
                                <i class="bi bi-folder-symlink-fill"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="stat-card">
                            <div>
                                <div class="stat-label">System Admins</div>
                                <div class="stat-val text-success"><?php echo $totalAdminsCount; ?></div>
                                <small class="text-muted">Super Admins & HR Managers</small>
                            </div>
                            <div class="stat-icon success">
                                <i class="bi bi-shield-lock-fill"></i>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Stat Cards Widgets Row (Personal Balances & Holidays) -->
            <div class="row g-3 mb-4">
                <!-- 1. Sick Leave Balance Widget -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div>
                            <div class="stat-label">Sick Leave Balance</div>
                            <div class="stat-val text-warning"><?php echo number_format($sickSummary['available_balance'], 1); ?> Days</div>
                            <small class="text-muted" style="font-size: 0.75rem;">
                                Total: <?php echo number_format($sickSummary['total_credited'], 1); ?> | Reserved: <?php echo number_format($sickSummary['reserved_balance'], 1); ?>
                            </small>
                        </div>
                        <div class="stat-icon warning">
                            <i class="bi bi-bandaid-fill"></i>
                        </div>
                    </div>
                </div>

                <!-- 2. Annual Leave Balance Widget -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div>
                            <div class="stat-label">Annual Leave Balance</div>
                            <div class="stat-val text-primary"><?php echo number_format($annualSummary['available_balance'], 1); ?> Days</div>
                            <small class="text-muted" style="font-size: 0.75rem;">
                                Total: <?php echo number_format($annualSummary['total_credited'], 1); ?> | Reserved: <?php echo number_format($annualSummary['reserved_balance'], 1); ?>
                            </small>
                        </div>
                        <div class="stat-icon primary">
                            <i class="bi bi-calendar-check-fill"></i>
                        </div>
                    </div>
                </div>

                <!-- 3. Pending Requests Count Widget -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div>
                            <div class="stat-label">My Pending Requests</div>
                            <div class="stat-val text-info"><?php echo intval($recomCount + $finalCount); ?></div>
                            <small class="text-muted" style="font-size: 0.75rem;">In review workflow</small>
                        </div>
                        <div class="stat-icon indigo">
                            <i class="bi bi-clock-history"></i>
                        </div>
                    </div>
                </div>

                <!-- 4. Upcoming Holiday Widget -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div>
                            <div class="stat-label">Upcoming Holiday</div>
                            <div class="stat-val text-success" style="font-size: 1.1rem; line-height: 1.2;">
                                <?php echo $nextHoliday ? htmlspecialchars($nextHoliday['holiday_name']) : 'No Upcoming'; ?>
                            </div>
                            <small class="text-muted" style="font-size: 0.75rem;">
                                <?php echo $nextHoliday ? date('M d, Y', strtotime($nextHoliday['holiday_date'])) : 'Schedule clear'; ?>
                            </small>
                        </div>
                        <div class="stat-icon success">
                            <i class="bi bi-award-fill"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Layout Row -->
            <div class="row g-4 mb-4">
                <!-- Left Column: Leave Application Form / Review -->
                <div class="col-12 col-lg-5 col-xl-4">
                    <div class="card-modern h-100">
                        <div class="card-header-modern">
                            <h5 class="m-0 font-heading fw-bold fs-6">
                                <i class="bi bi-file-earmark-plus-fill text-primary me-2"></i>Apply for Leave
                            </h5>
                        </div>
                        <div class="card-body-modern">
                            <?php if (isset($_SESSION['checkLeave']) && $_SESSION['checkLeave'] == 1):
                                $altEmpCodeName = isset($_SESSION['livAltEmpCode']) ? $_SESSION['livAltEmpCode'] : '';
                                $empLeaveFrom = isset($_SESSION['livEmplivFrom']) ? $_SESSION['livEmplivFrom'] : '';
                                $empLeaveTo = isset($_SESSION['livEmplivTo']) ? $_SESSION['livEmplivTo'] : '';
                                $empAddress = isset($_SESSION['livAddress']) ? $_SESSION['livAddress'] : '';
                                $empLeaveReason = isset($_SESSION['livReason']) ? $_SESSION['livReason'] : '';
                                $empLeaveDays = isset($_SESSION['LeaveDays']) ? $_SESSION['LeaveDays'] : '';
                                $empLeaveType = isset($_SESSION['livEmplivType']) ? $_SESSION['livEmplivType'] : 1;
                                ?>

                                <!-- Final Review Step Form -->
                                <form role="form" action="../controller/LeaveApplicationController.php" method="post">
                                    <?php if (function_exists('renderCsrfField')) renderCsrfField(); ?>
                                    <div class="alert alert-warning border-0 small rounded-3 mb-3">
                                        <i class="bi bi-info-circle-fill me-1"></i> Review details and net chargeable days before final submission.
                                    </div>
                                    <?php if (isset($_SESSION['appError'])): ?>
                                        <div class="alert alert-danger border-0 small rounded-3 mb-3 d-flex align-items-center gap-2">
                                            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                                            <div><?php echo htmlspecialchars($_SESSION['appError']); unset($_SESSION['appError']); ?></div>
                                        </div>
                                    <?php endif; ?>

                                    <div class="mb-3">
                                        <label class="form-label text-muted small fw-semibold">Applicant</label>
                                        <input type="text" class="form-control bg-body-tertiary" value="<?php echo htmlspecialchars($_SESSION['officeUserName']); ?>" readonly>
                                        <input type="hidden" name="livEmpCode" value="<?php echo htmlspecialchars($userCode); ?>">
                                        <input type="hidden" name="livType" value="<?php echo $empLeaveType; ?>">
                                        <input type="hidden" name="livEmpFrom" value="<?php echo htmlspecialchars($empLeaveFrom); ?>">
                                        <input type="hidden" name="livEmpTo" value="<?php echo htmlspecialchars($empLeaveTo); ?>">
                                        <input type="hidden" name="livEmpReason" value="<?php echo htmlspecialchars($empLeaveReason); ?>">
                                        <input type="hidden" name="livAltEmployeeCode" value="<?php echo htmlspecialchars($altEmpCodeName); ?>">
                                        <input type="hidden" name="livEmpAddress" value="<?php echo htmlspecialchars($empAddress); ?>">
                                    </div>

                                    <div class="p-3 bg-body-tertiary rounded-3 border mb-3 small">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span class="text-muted">Leave Type:</span>
                                            <span class="fw-bold text-primary"><?php echo ($empLeaveType == 1) ? 'Sick Leave' : 'Annual Leave'; ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-1">
                                            <span class="text-muted">Duration:</span>
                                            <span class="fw-semibold"><?php echo htmlspecialchars($empLeaveFrom); ?> to <?php echo htmlspecialchars($empLeaveTo); ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span class="text-muted">Net Chargeable Days:</span>
                                            <span class="fw-bold text-success fs-6"><?php echo $empLeaveDays; ?> Days</span>
                                        </div>
                                    </div>

                                    <div class="d-grid gap-2">
                                        <button type="submit" name="btnFinalSubmit" class="btn btn-primary-kuberam py-2.5 font-heading fw-semibold">
                                            <i class="bi bi-send-fill me-1"></i> Confirm & Submit Application
                                        </button>
                                        <a href="LeaveApplication.php" class="btn btn-light border btn-sm text-muted">Cancel</a>
                                    </div>
                                </form>

                            <?php else: ?>
                                <!-- Initial Application Form -->
                                <form role="form" action="../controller/LeaveApplicationController.php" method="post">
                                    <?php if (function_exists('renderCsrfField')) renderCsrfField(); ?>
                                    <!-- Leave Type Selection -->
                                    <div class="mb-3">
                                        <label class="form-label text-muted small fw-semibold">Select Leave Category</label>
                                        <div class="leave-type-grid">
                                            <label class="leave-type-option">
                                                <input type="radio" name="livEmplivType" value="1" checked required>
                                                <div class="leave-type-card p-3 border rounded-3 text-center">
                                                    <i class="bi bi-bandaid-fill fs-4 text-warning d-block mb-1"></i>
                                                    <span class="fw-bold d-block small">Sick Leave</span>
                                                    <small class="text-muted d-block" style="font-size: 0.7rem;">Available: <?php echo number_format($sickSummary['available_balance'], 1); ?>d</small>
                                                </div>
                                            </label>

                                            <label class="leave-type-option">
                                                <input type="radio" name="livEmplivType" value="2" required>
                                                <div class="leave-type-card p-3 border rounded-3 text-center">
                                                    <i class="bi bi-calendar-check-fill fs-4 text-primary d-block mb-1"></i>
                                                    <span class="fw-bold d-block small">Annual Leave</span>
                                                    <small class="text-muted d-block" style="font-size: 0.7rem;">Available: <?php echo number_format($annualSummary['available_balance'], 1); ?>d</small>
                                                </div>
                                            </label>
                                        </div>
                                    </div>

                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <label for="livEmplivFrom" class="form-label text-muted small fw-semibold">From Date</label>
                                            <input type="date" name="livEmplivFrom" id="livEmplivFrom" class="form-control" required>
                                        </div>
                                        <div class="col-6">
                                            <label for="livEmplivTo" class="form-label text-muted small fw-semibold">To Date</label>
                                            <input type="date" name="livEmplivTo" id="livEmplivTo" class="form-control" required>
                                        </div>
                                    </div>

                                    <?php if (isset($_SESSION['appError'])): ?>
                                        <div class="alert alert-danger border-0 small rounded-3 mb-3 d-flex align-items-center gap-2">
                                            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                                            <div><?php echo htmlspecialchars($_SESSION['appError']); unset($_SESSION['appError']); ?></div>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="mb-3">
                                        <label for="livAltEmpCode" class="form-label text-muted small fw-semibold">Standby Alternative Colleague</label>
                                        <select name="livAltEmpCode" id="livAltEmpCode" class="form-select" required>
                                            <option value="">-- Select Colleague --</option>
                                            <?php
                                            if ($allEmployeesRes) {
                                                while ($empR = mysqli_fetch_array($allEmployeesRes)) {
                                                    if ($empR['eEmployeeCodeNumber'] != $userCode) {
                                                        echo "<option value='" . htmlspecialchars($empR['eEmployeeCodeNumber']) . "'>" . htmlspecialchars($empR['eFirstName'] . " " . $empR['eLastName'] . " (" . $empR['eEmployeeCodeNumber'] . ")") . "</option>";
                                                    }
                                                }
                                            }
                                            ?>
                                        </select>
                                    </div>

                                    <div class="mb-4">
                                        <label for="livReason" class="form-label text-muted small fw-semibold">Reason for Leave</label>
                                        <textarea name="livReason" id="livReason" rows="2" class="form-control" placeholder="Provide reason..." required></textarea>
                                    </div>

                                    <button type="submit" name="btnSubmit" class="btn btn-primary-kuberam w-100 py-2.5 font-heading fw-semibold">
                                        <i class="bi bi-arrow-right-circle me-1"></i> Proceed to Review
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Column: My Applications & Timeline Progress -->
                <div class="col-12 col-lg-7 col-xl-8">
                    <div class="card-modern h-100">
                        <div class="card-header-modern">
                            <h5 class="m-0 font-heading fw-bold fs-6">
                                <i class="bi bi-clock-history text-primary me-2"></i>My Leave History & Status Timeline
                            </h5>
                        </div>
                        <div class="card-body-modern p-0">
                            <div class="table-responsive-modern">
                                <table class="table-modern">
                                    <thead>
                                        <tr>
                                            <th>Applied Date</th>
                                            <th>Leave Type</th>
                                            <th>Period</th>
                                            <th>Days</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $rowCount = 0;
                                        if ($userHistoryRes) {
                                            while ($hRow = mysqli_fetch_array($userHistoryRes)) {
                                                $rowCount++;
                                                $leaveName = ($hRow['lLeaveId'] == 1) ? 'Sick Leave' : 'Annual Leave';
                                                $isPending     = ($hRow['lIsApproved'] == 0 && $hRow['lIsRecomanded'] == 0);
                                                $isRecommended = ($hRow['lIsApproved'] == 0 && $hRow['lIsRecomanded'] == 1);

                                                // Status badge
                                                if ($hRow['lIsApproved'] == 1) {
                                                    $statusBadge = '<span class="badge-status approved"><i class="bi bi-check-circle-fill me-1"></i>Approved</span>';
                                                } elseif ($hRow['lIsApproved'] == -1) {
                                                    $statusBadge = '<span class="badge-status rejected"><i class="bi bi-x-circle-fill me-1"></i>Declined</span>';
                                                } elseif ($isRecommended) {
                                                    $statusBadge = '<span class="badge-status info"><i class="bi bi-hand-thumbs-up-fill me-1"></i>Recommended</span>';
                                                } else {
                                                    $statusBadge = '<span class="badge-status pending"><i class="bi bi-clock me-1"></i>Pending Review</span>';
                                                }
                                        ?>
                                                <tr>
                                                    <td class="text-muted small"><?php echo htmlspecialchars($hRow['lApplyDate']); ?></td>
                                                    <td class="fw-bold text-primary"><?php echo htmlspecialchars($leaveName); ?></td>
                                                    <td class="small fw-medium"><?php echo htmlspecialchars($hRow['lLeaveFromDate']); ?> to <?php echo htmlspecialchars($hRow['lLeaveToDate']); ?></td>
                                                    <td class="fw-bold"><?php echo htmlspecialchars($hRow['lTotalLeaveDays']); ?> Days</td>
                                                    <td><?php echo $statusBadge; ?></td>
                                                    <td>
                                                        <?php if ($isPending): ?>
                                                            <form method="post" action="../controller/LeaveApplicationController.php" class="withdraw-form" style="display:inline;">
                                                                <?php if (function_exists('renderCsrfField')) renderCsrfField(); ?>
                                                                <input type="hidden" name="btnWithdrawLeave" value="<?php echo intval($hRow['lId']); ?>">
                                                                <button type="button"
                                                                        class="btn btn-sm btn-outline-danger btn-withdraw"
                                                                        data-from="<?php echo htmlspecialchars($hRow['lLeaveFromDate']); ?>"
                                                                        data-to="<?php echo htmlspecialchars($hRow['lLeaveToDate']); ?>">
                                                                    <i class="bi bi-x-circle me-1"></i>Withdraw
                                                                </button>
                                                            </form>
                                                        <?php else: ?>
                                                            <span class="text-muted small">—</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                        <?php
                                            }
                                        }
                                        ?>

                                        <?php if ($rowCount == 0): ?>
                                            <tr>
                                                <td colspan="6" class="p-0">
                                                    <div class="empty-state">
                                                        <i class="bi bi-inbox empty-state-icon"></i>
                                                        <div class="empty-state-title">No Leave Applications</div>
                                                        <div class="empty-state-desc">You have not submitted any leave applications yet.</div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Withdraw Confirmation Modal -->
<div id="withdrawModal" class="kuberam-modal-overlay">
    <div class="kuberam-modal-card">
        <div class="kuberam-modal-header">
            <div class="kuberam-modal-icon-wrap danger">
                <i class="bi bi-trash3-fill"></i>
            </div>
            <div>
                <div class="kuberam-modal-title">Withdraw Leave Application?</div>
                <div class="kuberam-modal-subtitle">This action cannot be undone.</div>
            </div>
        </div>
        <p id="withdrawModalBody" class="kuberam-modal-body"></p>
        <div class="kuberam-modal-footer">
            <button id="withdrawCancelBtn" class="kuberam-modal-btn cancel">
                <i class="bi bi-x-lg me-1"></i>Cancel
            </button>
            <button id="withdrawConfirmBtn" class="kuberam-modal-btn danger">
                <i class="bi bi-trash3 me-1"></i>Yes, Withdraw
            </button>
        </div>
    </div>
</div>

<style>
/* ── Theme-aware Kuberam Modal ──────────────────────────────── */
.kuberam-modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 9999;
    background: rgba(0, 0, 0, 0.55);
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
    align-items: center;
    justify-content: center;
    padding: 1rem;
}
.kuberam-modal-overlay.active {
    display: flex;
}
.kuberam-modal-card {
    background: var(--app-surface);
    border: 1px solid var(--app-border);
    border-radius: 20px;
    padding: 2rem;
    max-width: 440px;
    width: 100%;
    box-shadow: 0 25px 60px rgba(0,0,0,0.25);
    animation: kuberamModalIn .22s cubic-bezier(.34,1.56,.64,1);
}
@keyframes kuberamModalIn {
    from { opacity:0; transform: scale(.92) translateY(-12px); }
    to   { opacity:1; transform: scale(1)   translateY(0); }
}
.kuberam-modal-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}
.kuberam-modal-icon-wrap {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.4rem;
    flex-shrink: 0;
}
.kuberam-modal-icon-wrap.danger {
    background: rgba(239,68,68,.12);
    color: var(--kuberam-rose, #ef4444);
}
.kuberam-modal-title {
    font-family: var(--font-heading);
    font-weight: 700;
    font-size: 1.05rem;
    color: var(--app-text);
    line-height: 1.3;
}
.kuberam-modal-subtitle {
    font-size: .8rem;
    color: var(--app-text-muted);
    margin-top: 2px;
}
.kuberam-modal-body {
    font-size: .9rem;
    color: var(--app-text-muted);
    line-height: 1.6;
    margin: 0 0 1.5rem 0;
    padding: 1rem;
    background: var(--app-surface-hover);
    border-radius: 10px;
    border: 1px solid var(--app-border-subtle);
}
.kuberam-modal-footer {
    display: flex;
    gap: .75rem;
    justify-content: flex-end;
}
.kuberam-modal-btn {
    display: inline-flex;
    align-items: center;
    padding: .55rem 1.4rem;
    border-radius: 10px;
    font-family: var(--font-heading);
    font-weight: 600;
    font-size: .875rem;
    cursor: pointer;
    border: none;
    transition: all .18s ease;
}
.kuberam-modal-btn.cancel {
    background: var(--app-surface-hover);
    color: var(--app-text);
    border: 1px solid var(--app-border);
}
.kuberam-modal-btn.cancel:hover {
    background: var(--app-border);
}
.kuberam-modal-btn.danger {
    background: var(--kuberam-rose, #ef4444);
    color: #fff;
}
.kuberam-modal-btn.danger:hover {
    background: #dc2626;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(239,68,68,.35);
}
</style>

<script>
(function () {
    const modal      = document.getElementById('withdrawModal');
    const modalBody  = document.getElementById('withdrawModalBody');
    const confirmBtn = document.getElementById('withdrawConfirmBtn');
    const cancelBtn  = document.getElementById('withdrawCancelBtn');
    let pendingForm  = null;

    function openModal(form, from, to) {
        pendingForm = form;
        modalBody.textContent = 'You are about to withdraw your leave application from ' + from + ' to ' + to + '. Are you sure you want to proceed?';
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        modal.classList.remove('active');
        document.body.style.overflow = '';
        pendingForm = null;
    }

    document.querySelectorAll('.btn-withdraw').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openModal(
                btn.closest('.withdraw-form'),
                btn.dataset.from,
                btn.dataset.to
            );
        });
    });

    confirmBtn.addEventListener('click', function () {
        if (pendingForm) pendingForm.submit();
        closeModal();
    });

    cancelBtn.addEventListener('click', closeModal);

    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('active')) closeModal();
    });
})();
</script>

<?php include("includes/footer.php"); ?>
