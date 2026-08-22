<?php
/**
 * Kuberam Infotech - Centralized Leave Allocation & Credit Management View
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once("includes/security.php");
if (!hasPermission('leave.allocate') && !hasPermission('leave.balance.manage')) {
    checkPermission('leave.allocate');
}

require_once("../model/LeaveCreditModel.php");
require_once("../model/LeaveTypeModel.php");
require_once("../model/LeaveAllocationModel.php");
require_once("../model/EmployeeModel.php");

$pageTitle = "Kuberam Infotech | Employee Leave Allocation & Balance Management";
$pageHeaderTitle = "Employee Leave Allocation & Balance";
$assetPath = "../assets/";
include("includes/header.php");

$selectedEmp = trim($_GET['emp'] ?? '');

$objEmp = new Employee();
$employeesRes = $objEmp->getAllEmp();
$employeesList = [];
if ($employeesRes) {
    while ($emp = mysqli_fetch_assoc($employeesRes)) {
        $employeesList[] = $emp;
    }
}

$objType = new LeaveTypeModel();
$allTypesRes = $objType->getAllLeaveTypes(true);
$leaveTypes = [];
if ($allTypesRes) {
    while ($lt = mysqli_fetch_assoc($allTypesRes)) {
        $leaveTypes[] = $lt;
    }
}

$allocations = [];
if (!empty($selectedEmp)) {
    $objAlloc = new LeaveAllocationModel();
    $allocations = $objAlloc->getAllocationsForEmployee($selectedEmp);
}
?>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content" class="p-4">
            <!-- App Alerts -->
            <?php if (isset($_SESSION['appSuccess']) || isset($_SESSION['creditSuccess'])): ?>
                <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2 shadow-sm">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div><?php echo htmlspecialchars($_SESSION['appSuccess'] ?? $_SESSION['creditSuccess']); unset($_SESSION['appSuccess'], $_SESSION['creditSuccess']); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['appError']) || isset($_SESSION['creditError'])): ?>
                <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2 shadow-sm">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div><?php echo htmlspecialchars($_SESSION['appError'] ?? $_SESSION['creditError']); unset($_SESSION['appError'], $_SESSION['creditError']); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Header Card -->
            <div class="card border-0 rounded-4 shadow-sm mb-4 bg-primary text-white overflow-hidden">
                <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <h4 class="mb-1 fw-bold text-white"><i class="bi bi-sliders me-2"></i>Employee Leave Allocation & Balance Management</h4>
                        <p class="mb-0 text-white-50">Manage employee-wise yearly allocations, perform audited manual balance adjustments, and inspect current balances.</p>
                    </div>
                </div>
            </div>

            <!-- Employee Selection Form -->
            <div class="card border-0 rounded-4 shadow-sm mb-4">
                <div class="card-body p-4">
                    <form method="GET" action="ManageCredits.php" class="row g-3 align-items-end">
                        <div class="col-md-9">
                            <label class="form-label fw-bold"><i class="bi bi-person-bounding-box me-1 text-primary"></i>Select Employee to View / Manage Allocations</label>
                            <select name="emp" class="form-select form-select-lg" onchange="this.form.submit()">
                                <option value="">-- Choose Employee --</option>
                                <?php foreach ($employeesList as $emp): ?>
                                    <?php $sel = ($selectedEmp === $emp['eEmployeeCodeNumber']) ? 'selected' : ''; ?>
                                    <option value="<?php echo htmlspecialchars($emp['eEmployeeCodeNumber']); ?>" <?php echo $sel; ?>>
                                        <?php echo htmlspecialchars($emp['eFirstName'] . ' ' . $emp['eLastName'] . ' (' . $emp['eEmployeeCodeNumber'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary btn-lg w-100 rounded-3"><i class="bi bi-search me-1"></i>Load Allocations</button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if (!empty($selectedEmp)): ?>
                <!-- Employee Leave Allocations Table -->
                <div class="card border-0 rounded-4 shadow-sm mb-4">
                    <div class="card-header bg-transparent border-0 p-4 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-wallet2 me-2 text-primary"></i>Active Leave Balances for <?php echo htmlspecialchars($selectedEmp); ?></h5>
                        <button type="button" class="btn btn-primary rounded-3" data-bs-toggle="modal" data-bs-target="#adjustBalanceModal">
                            <i class="bi bi-plus-slash-minus me-1"></i>Adjust Balance
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light text-muted uppercase small">
                                    <tr>
                                        <th class="ps-4">Leave Type</th>
                                        <th>Total Credited</th>
                                        <th>Used Days</th>
                                        <th>Reserved (Pending)</th>
                                        <th>Available Balance</th>
                                        <th class="pe-4 text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($allocations)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">No active leave allocations found for this employee.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($allocations as $alloc): ?>
                                            <tr>
                                                <td class="ps-4">
                                                    <span class="badge bg-dark text-white me-2"><?php echo htmlspecialchars($alloc['leave_code']); ?></span>
                                                    <strong class="text-dark"><?php echo htmlspecialchars($alloc['leave_name']); ?></strong>
                                                </td>
                                                <td><span class="fw-bold text-dark"><?php echo number_format($alloc['total_credited'], 1); ?> Days</span></td>
                                                <td><span class="text-danger fw-semibold"><?php echo number_format($alloc['used_days'], 1); ?> Days</span></td>
                                                <td><span class="text-warning fw-semibold"><?php echo number_format($alloc['reserved_balance'], 1); ?> Days</span></td>
                                                <td>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 fs-6">
                                                        <?php echo number_format($alloc['available_balance'], 1); ?> Days Available
                                                    </span>
                                                </td>
                                                <td class="pe-4 text-end">
                                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-3" data-bs-toggle="modal" data-bs-target="#setAllocModal<?php echo $alloc['leave_type_id']; ?>">
                                                        <i class="bi bi-pencil-square"></i> Set Quota
                                                    </button>
                                                </td>
                                            </tr>

                                            <!-- Set Quota Modal -->
                                            <div class="modal fade" id="setAllocModal<?php echo $alloc['leave_type_id']; ?>" tabindex="-1">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content rounded-4 border-0 shadow">
                                                        <form action="../controller/LeaveAllocationController.php?action=set_allocation" method="POST">
                                                            <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                                                            <input type="hidden" name="employee_code" value="<?php echo htmlspecialchars($selectedEmp); ?>">
                                                            <input type="hidden" name="leave_type_id" value="<?php echo $alloc['leave_type_id']; ?>">
                                                            <div class="modal-header border-0 pb-0">
                                                                <h5 class="modal-title fw-bold">Set Annual Quota: <?php echo htmlspecialchars($alloc['leave_name']); ?></h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body p-4">
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-semibold">Target Employee</label>
                                                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($selectedEmp); ?>" disabled>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-semibold">Allocated Days Quota</label>
                                                                    <input type="number" step="0.5" min="0" class="form-control" name="allocated_days" value="<?php echo number_format($alloc['total_credited'], 1); ?>" required>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer border-0 pt-0">
                                                                <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancel</button>
                                                                <button type="submit" class="btn btn-primary rounded-3 px-4">Update Allocation</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Adjust Balance Modal -->
                <div class="modal fade" id="adjustBalanceModal" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content rounded-4 border-0 shadow">
                            <form action="../controller/LeaveAllocationController.php?action=adjust_balance" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                                <input type="hidden" name="employee_code" value="<?php echo htmlspecialchars($selectedEmp); ?>">
                                <div class="modal-header border-0 pb-0">
                                    <h5 class="modal-title fw-bold"><i class="bi bi-plus-slash-minus me-2 text-primary"></i>Adjust Leave Balance</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body p-4">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Leave Type</label>
                                        <select class="form-select" name="leave_type_id" required>
                                            <?php foreach ($leaveTypes as $lt): ?>
                                                <option value="<?php echo $lt['id']; ?>"><?php echo htmlspecialchars($lt['leave_name'] . ' (' . $lt['leave_code'] . ')'); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Adjustment Days (Positive to add, Negative to deduct)</label>
                                        <input type="number" step="0.5" class="form-control" name="adjustment_days" placeholder="e.g. 2.5 or -1.0" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Reason / Audit Remark <span class="text-danger">*</span></label>
                                        <textarea class="form-control" name="reason" rows="3" placeholder="Provide reason for audit log entry..." required></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer border-0 pt-0">
                                    <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary rounded-3 px-4">Apply Adjustment</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        </main>
    </div>
</div>

<?php include("includes/footer.php"); ?>
