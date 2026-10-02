<?php
include_once("../model/LeaveCreditModel.php");
include_once("../model/EmployeeModel.php");

if (!isset($_SESSION['officeUserName'])) {
    header("Location: ../index.php");
    exit();
}

$userCode = isset($_SESSION['officeUserCode']) ? $_SESSION['officeUserCode'] : (isset($_SESSION['officeUserName']) ? $_SESSION['officeUserName'] : '');
$empType = isset($_SESSION['empType']) ? intval($_SESSION['empType']) : 3;

$pageTitle = ($empType == 1 || $empType == 2) ? "Kuberam Infotech | Audit Ledger Reports" : "Kuberam Infotech | My Leave History";
$pageHeaderTitle = ($empType == 1 || $empType == 2) ? "Company Audit Ledger Reports" : "My Leave History & Ledger";
$assetPath = "../assets/";
include("includes/header.php");

$filterEmp = ($empType == 3) ? $userCode : (isset($_GET['empCode']) ? trim($_GET['empCode']) : '');
$filterType = isset($_GET['leaveTypeId']) ? intval($_GET['leaveTypeId']) : 0;
$fromDate = isset($_GET['fromDate']) ? trim($_GET['fromDate']) : '';
$toDate = isset($_GET['toDate']) ? trim($_GET['toDate']) : '';

$objCredit = new LeaveCreditModel();
$ledgerRes = $objCredit->getFilteredLedgerReports($filterEmp, $filterType, $fromDate, $toDate);

$objEmp = new Employee();
$employeesRes = ($empType == 1 || $empType == 2) ? $objEmp->getAllEmp() : null;
?>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content">
            <div class="card-modern mb-4">
                <div class="card-header-modern flex-wrap gap-3">
                    <div>
                        <h5 class="m-0 font-heading fw-bold">
                            <i class="bi bi-journal-bookmark-fill text-primary me-2"></i>Leave Credit Transaction Ledger
                        </h5>
                        <small class="text-muted">Immutable audit trail of all leave credits, debits, reservations, and adjustments</small>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <button type="button" onclick="exportTableToCSV('ledger-table', 'leave_ledger_report.csv')" class="btn btn-outline-secondary btn-sm font-heading d-inline-flex align-items-center gap-1">
                            <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
                        </button>
                    </div>
                </div>

                <div class="card-body-modern">
                    <form method="get" action="LeaveLedger.php" class="row g-3 mb-4">
                        <?php if ($empType == 1 || $empType == 2): ?>
                            <div class="col-12 col-md-3">
                                <label class="form-label text-muted small fw-semibold">Filter Employee</label>
                                <select name="empCode" class="form-select form-select-sm">
                                    <option value="">All Employees</option>
                                    <?php
                                    if ($employeesRes) {
                                        while ($eRow = mysqli_fetch_array($employeesRes)) {
                                            $sel = ($filterEmp == $eRow['eEmployeeCodeNumber']) ? 'selected' : '';
                                            echo "<option value='" . htmlspecialchars($eRow['eEmployeeCodeNumber']) . "' $sel>" . htmlspecialchars($eRow['eFirstName'] . " " . $eRow['eLastName']) . "</option>";
                                        }
                                    }
                                    ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="col-12 col-md-3">
                            <label class="form-label text-muted small fw-semibold">Leave Type</label>
                            <select name="leaveTypeId" class="form-select form-select-sm">
                                <option value="">All Leave Types</option>
                                <option value="1" <?php echo ($filterType == 1) ? 'selected' : ''; ?>>Sick Leave</option>
                                <option value="2" <?php echo ($filterType == 2) ? 'selected' : ''; ?>>Annual Leave</option>
                            </select>
                        </div>

                        <div class="col-6 col-md-2">
                            <label class="form-label text-muted small fw-semibold">From Date</label>
                            <input type="date" name="fromDate" value="<?php echo htmlspecialchars($fromDate); ?>" class="form-control form-select-sm">
                        </div>

                        <div class="col-6 col-md-2">
                            <label class="form-label text-muted small fw-semibold">To Date</label>
                            <input type="date" name="toDate" value="<?php echo htmlspecialchars($toDate); ?>" class="form-control form-select-sm">
                        </div>

                        <div class="col-12 col-md-2 d-flex align-items-end gap-2">
                            <button type="submit" class="btn btn-primary-kuberam btn-sm w-100 font-heading fw-semibold">
                                <i class="bi bi-filter me-1"></i> Filter
                            </button>
                            <a href="LeaveLedger.php" class="btn btn-light border btn-sm text-muted">Reset</a>
                        </div>
                    </form>

                    <div class="table-responsive-modern">
                        <table class="table-modern" id="ledger-table">
                            <thead>
                                <tr>
                                    <th>Timestamp</th>
                                    <th>Employee</th>
                                    <th>Leave Type</th>
                                    <th>Type</th>
                                    <th>Days</th>
                                    <th>Balance After</th>
                                    <th>Reason / Remarks</th>
                                    <th>Recorded By</th>
                                </tr>
                            </thead>
                            <tbody>
                                 <?php
                                $rowCount = 0;
                                if ($ledgerRes) {
                                    while ($row = mysqli_fetch_array($ledgerRes)) {
                                        $rowCount++;
                                        $txType = strtoupper($row['transaction_type'] ?? '');
                                        $txBadgeClass = ($txType == 'CREDIT') ? 'credit' : (($txType == 'DEBIT') ? 'debit' : 'accrual');
                                ?>
                                        <tr>
                                            <td class="text-muted small"><?php echo date('Y-m-d H:i', strtotime($row['created_at'])); ?></td>
                                            <td class="fw-semibold">
                                                <?php echo htmlspecialchars(($row['eFirstName'] ?? '') . " " . ($row['eLastName'] ?? '')); ?>
                                                <div class="text-muted small"><?php echo htmlspecialchars($row['employee_code']); ?></div>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary-subtle text-body rounded-pill"><?php echo htmlspecialchars($row['lType'] ?? (($row['leave_type_id'] == 1) ? 'Sick Leave' : 'Annual Leave')); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge-ledger-tx <?php echo $txBadgeClass; ?>"><?php echo htmlspecialchars($txType); ?></span>
                                            </td>
                                            <td class="fw-bold <?php echo ($row['transaction_type'] == 'CREDIT') ? 'text-success' : 'text-danger'; ?>">
                                                <?php echo ($row['transaction_type'] == 'CREDIT' ? '+' : '-') . formatLeaveDays($row['days']); ?>
                                            </td>
                                            <td class="fw-semibold text-primary"><?php echo formatLeaveDays($row['balance_after']); ?> Days</td>
                                            <td class="small text-muted" style="max-width: 250px;"><?php echo htmlspecialchars($row['reason']); ?></td>
                                            <td class="small text-muted"><?php echo htmlspecialchars($row['created_by']); ?></td>
                                        </tr>
                                <?php
                                    }
                                }
                                ?>

                                <?php if ($rowCount == 0): ?>
                                    <tr>
                                        <td colspan="8" class="p-0">
                                            <div class="empty-state">
                                                <i class="bi bi-journal-x empty-state-icon"></i>
                                                <div class="empty-state-title">No Ledger Records Found</div>
                                                <div class="empty-state-desc">There are no transaction records matching your filter parameters.</div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include("includes/footer.php"); ?>
