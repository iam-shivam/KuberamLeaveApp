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
?>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content">
            <!-- App Alerts / Errors -->
            <?php if (isset($_SESSION['appError'])): ?>
                <div class="alert alert-danger border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div><?php echo htmlspecialchars($_SESSION['appError']); unset($_SESSION['appError']); ?></div>
                </div>
            <?php endif; ?>

            <!-- Stat Cards Widgets Row -->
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
                            <div class="stat-label">Pending Approvals</div>
                            <div class="stat-val text-info"><?php echo intval($recomCount + $finalCount); ?></div>
                            <small class="text-muted" style="font-size: 0.75rem;">Awaiting Admin review</small>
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
                                    <div class="alert alert-warning border-0 small rounded-3 mb-3">
                                        <i class="bi bi-info-circle-fill me-1"></i> Review details and net chargeable days before final submission.
                                    </div>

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

                                    <div class="mb-3">
                                        <label for="livReason" class="form-label text-muted small fw-semibold">Reason for Leave</label>
                                        <textarea name="livReason" id="livReason" rows="2" class="form-control" placeholder="Provide reason..." required></textarea>
                                    </div>

                                    <div class="mb-4">
                                        <label for="livAddress" class="form-label text-muted small fw-semibold">Emergency Contact Address</label>
                                        <input type="text" name="livAddress" id="livAddress" class="form-control" placeholder="Address while on leave" required>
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
                                            <th>Workflow Timeline Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $rowCount = 0;
                                        if ($userHistoryRes) {
                                            while ($hRow = mysqli_fetch_array($userHistoryRes)) {
                                                $rowCount++;
                                                $leaveName = ($hRow['lLeaveId'] == 1) ? 'Sick Leave' : 'Annual Leave';
                                                
                                                // Status mapping
                                                $statusBadge = '<span class="badge-status pending"><i class="bi bi-clock me-1"></i>Pending Review</span>';
                                                if ($hRow['lIsApproved'] == 1) {
                                                    $statusBadge = '<span class="badge-status approved"><i class="bi bi-check-circle-fill me-1"></i>Approved</span>';
                                                } elseif ($hRow['lIsApproved'] == -1) {
                                                    $statusBadge = '<span class="badge-status rejected"><i class="bi bi-x-circle-fill me-1"></i>Declined</span>';
                                                } elseif ($hRow['lIsRecomanded'] == 1) {
                                                    $statusBadge = '<span class="badge-status info"><i class="bi bi-hand-thumbs-up-fill me-1"></i>Recommended</span>';
                                                }
                                        ?>
                                                <tr>
                                                    <td class="text-muted small"><?php echo htmlspecialchars($hRow['lApplyDate']); ?></td>
                                                    <td class="fw-bold text-primary"><?php echo htmlspecialchars($leaveName); ?></td>
                                                    <td class="small fw-medium"><?php echo htmlspecialchars($hRow['lLeaveFromDate']); ?> to <?php echo htmlspecialchars($hRow['lLeaveToDate']); ?></td>
                                                    <td class="fw-bold"><?php echo htmlspecialchars($hRow['lTotalLeaveDays']); ?> Days</td>
                                                    <td><?php echo $statusBadge; ?></td>
                                                </tr>
                                        <?php
                                            }
                                        }
                                        ?>

                                        <?php if ($rowCount == 0): ?>
                                            <tr>
                                                <td colspan="5" class="p-0">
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

<?php include("includes/footer.php"); ?>
