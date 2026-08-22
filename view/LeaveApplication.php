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
foreach ($applicableLeaveTypes as $lt) {
    $tId = intval($lt['id']);
    $leaveSummaries[$tId] = [
        'info' => $lt,
        'summary' => $objCredit->getBalanceSummary($userCode, $tId)
    ];
}

// Fallbacks for legacy references
$sickSummary = isset($leaveSummaries[1]) ? $leaveSummaries[1]['summary'] : $objCredit->getBalanceSummary($userCode, 1);
$annualSummary = isset($leaveSummaries[2]) ? $leaveSummaries[2]['summary'] : $objCredit->getBalanceSummary($userCode, 2);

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
$totalLeaveTypesCount = count($applicableLeaveTypes);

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
                <div class="alert alert-success border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2 shadow-sm">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div><?php echo htmlspecialchars($_SESSION['appSuccess']); unset($_SESSION['appSuccess']); ?></div>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['onboarding_status']) && $_SESSION['onboarding_status'] === 'INCOMPLETE'): ?>
                <div class="card-modern bg-warning-subtle border-warning mb-4 shadow-sm">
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
                                <div class="stat-label">Active Leave Types</div>
                                <div class="stat-val text-success"><?php echo $totalLeaveTypesCount; ?></div>
                                <small class="text-muted">Centralized Categories</small>
                            </div>
                            <div class="stat-icon success">
                                <i class="bi bi-gear-wide-connected"></i>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Dynamic Personal Leave Balances Widgets Row -->
            <div class="row g-3 mb-4">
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
                                    Total: <?php echo number_format($sum['total_credited'], 1); ?> | Reserved: <?php echo number_format($sum['reserved_balance'], 1); ?>
                                </small>
                            </div>
                            <div class="stat-icon <?php echo $badgeClass; ?>">
                                <i class="bi bi-wallet2"></i>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Upcoming Holiday Widget -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div>
                            <div class="stat-label">Upcoming Company Holiday</div>
                            <div class="stat-val text-success" style="font-size: 1.1rem; line-height: 1.2;">
                                <?php echo $nextHoliday ? htmlspecialchars($nextHoliday['holiday_name']) : 'No Upcoming'; ?>
                            </div>
                            <small class="text-muted" style="font-size: 0.75rem;">
                                <?php echo $nextHoliday ? date('M d, Y', strtotime($nextHoliday['holiday_date'])) : 'Schedule clear'; ?>
                            </small>
                        </div>
                        <div class="stat-icon success">
                            <i class="bi bi-calendar-event-fill"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Layout Row -->
            <div class="row g-4 mb-4">
                <!-- Left Column: Leave Application Form / Review -->
                <div class="col-12 col-lg-5 col-xl-4">
                    <div class="card-modern h-100 shadow-sm">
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
                                $selectedLt = isset($leaveSummaries[$empLeaveType]) ? $leaveSummaries[$empLeaveType]['info']['leave_name'] : 'Leave';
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
                                            <span class="fw-bold text-primary"><?php echo htmlspecialchars($selectedLt); ?></span>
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
                                <!-- Initial Application Form with Dynamic Leave Types -->
                                <form role="form" action="../controller/LeaveApplicationController.php" method="post">
                                    <?php if (function_exists('renderCsrfField')) renderCsrfField(); ?>
                                    <!-- Dynamic Leave Type Selection -->
                                    <div class="mb-3">
                                        <label class="form-label text-muted small fw-semibold">Select Leave Category</label>
                                        <select name="livEmplivType" class="form-select form-select-lg fw-semibold" required>
                                            <?php foreach ($leaveSummaries as $tId => $data): ?>
                                                <?php 
                                                $ltInfo = $data['info'];
                                                $sum = $data['summary'];
                                                ?>
                                                <option value="<?php echo $tId; ?>">
                                                    <?php echo htmlspecialchars($ltInfo['leave_name']) . ' (' . htmlspecialchars($ltInfo['leave_code']) . ') — ' . number_format($sum['available_balance'], 1) . ' days available'; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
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
                                                mysqli_data_seek($allEmployeesRes, 0);
                                                while ($empR = mysqli_fetch_array($allEmployeesRes)) {
                                                    if ($empR['eEmployeeCodeNumber'] != $userCode) {
                                                        echo "<option value='" . htmlspecialchars($empR['eEmployeeCodeNumber']) . "'>" . htmlspecialchars($empR['eFirstName'] . " " . $empR['eLastName'] . " (" . $empR['eEmployeeCodeNumber'] . ")") . "</option>";
                                                    }
                                                }
                                            }
                                            ?>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="livAddress" class="form-label text-muted small fw-semibold">Address During Leave</label>
                                        <input type="text" name="livAddress" id="livAddress" class="form-control" placeholder="Contact address / location" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="livReason" class="form-label text-muted small fw-semibold">Reason for Leave</label>
                                        <textarea name="livReason" id="livReason" rows="2" class="form-control" placeholder="Brief explanation..." required></textarea>
                                    </div>

                                    <button type="submit" name="btnSubmit" class="btn btn-primary-kuberam w-100 py-2.5 font-heading fw-semibold">
                                        <i class="bi bi-arrow-right-circle-fill me-1"></i> Proceed to Review
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Personal Application History -->
                <div class="col-12 col-lg-7 col-xl-8">
                    <div class="card-modern h-100 shadow-sm">
                        <div class="card-header-modern d-flex justify-content-between align-items-center">
                            <h5 class="m-0 font-heading fw-bold fs-6">
                                <i class="bi bi-clock-history text-primary me-2"></i>My Leave History & Status
                            </h5>
                            <span class="badge bg-light text-dark border fw-normal">Logged User: <?php echo htmlspecialchars($userCode); ?></span>
                        </div>
                        <div class="card-body-modern p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="bg-light text-muted uppercase small">
                                        <tr>
                                            <th class="ps-4">Ref #</th>
                                            <th>Type</th>
                                            <th>From / To Date</th>
                                            <th>Days</th>
                                            <th>Recommendation</th>
                                            <th>Final Status</th>
                                            <th class="pe-4 text-end">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        if ($userHistoryRes && mysqli_num_rows($userHistoryRes) > 0) {
                                            while ($row = mysqli_fetch_array($userHistoryRes)) {
                                                $lId = $row['lId'];
                                                $lType = intval($row['lLeaveId']);
                                                $lTypeStr = isset($leaveSummaries[$lType]) ? $leaveSummaries[$lType]['info']['leave_code'] : (($lType == 1) ? 'SL' : 'EL');
                                                $fromDate = date('M d, Y', strtotime($row['lLeaveFromDate']));
                                                $toDate = date('M d, Y', strtotime($row['lLeaveToDate']));
                                                $days = $row['lTotalLeaveDays'];
                                                $isRecom = $row['lIsRecomanded'];
                                                $isAppr = $row['lIsApproved'];
                                                ?>
                                                <tr>
                                                    <td class="ps-4 fw-semibold">#<?php echo $lId; ?></td>
                                                    <td><span class="badge bg-secondary"><?php echo htmlspecialchars($lTypeStr); ?></span></td>
                                                    <td class="small"><?php echo $fromDate . ' - ' . $toDate; ?></td>
                                                    <td class="fw-bold"><?php echo $days; ?>d</td>
                                                    <td>
                                                        <?php if ($isRecom == 1): ?>
                                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Recommended</span>
                                                        <?php elseif ($isRecom == -1): ?>
                                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Not Recommended</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-warning-subtle text-dark border border-warning-subtle">Pending Rec.</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($isAppr == 1): ?>
                                                            <span class="badge bg-success">Approved</span>
                                                        <?php elseif ($isAppr == -1): ?>
                                                            <span class="badge bg-danger">Rejected</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-warning text-dark">Pending Final</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="pe-4 text-end">
                                                        <a href="printApplicationForUser.php?id=<?php echo $lId; ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-3">
                                                            <i class="bi bi-printer"></i> Print
                                                        </a>
                                                    </td>
                                                </tr>
                                                <?php
                                            }
                                        } else {
                                            echo "<tr><td colspan='7' class='text-center py-5 text-muted'><i class='bi bi-inbox fs-2 d-block mb-2'></i>No leave applications submitted yet.</td></tr>";
                                        }
                                        ?>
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

<?php include("includes/footer.php"); ?>
