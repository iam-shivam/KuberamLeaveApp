<?php
/**
 * Kuberam Infotech - Centralized Leave Audit History View
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once("includes/security.php");
if (!hasPermission('leave.audit.view') && !hasPermission('report.view')) {
    checkPermission('leave.audit.view');
}

require_once("../model/LeaveCreditModel.php");

$pageTitle = "Kuberam Infotech | Leave Audit History & System Logs";
$pageHeaderTitle = "Leave Audit History & System Logs";
$assetPath = "../assets/";
include("includes/header.php");

$empFilter = trim($_GET['emp'] ?? '');
$actionFilter = trim($_GET['action'] ?? '');

$objCredit = new LeaveCreditModel();
$auditLogsRes = $objCredit->getAuditLogs($empFilter, $actionFilter, 150);

$logs = [];
if ($auditLogsRes) {
    while ($r = mysqli_fetch_assoc($auditLogsRes)) {
        $logs[] = $r;
    }
}
?>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content" class="p-4">
            <!-- Header Card -->
            <div class="card border-0 rounded-4 shadow-sm mb-4 bg-dark text-white overflow-hidden">
                <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <h4 class="mb-1 fw-bold text-white"><i class="bi bi-shield-check me-2 text-warning"></i>Centralized Leave Audit History</h4>
                        <p class="mb-0 text-white-50">Immutable system logs recording all manual balance adjustments, policy changes, and approval transactions.</p>
                    </div>
                </div>
            </div>

            <!-- Filter Controls Card -->
            <div class="card border-0 rounded-4 shadow-sm mb-4">
                <div class="card-body p-3">
                    <form method="GET" action="LeaveAuditHistory.php" class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <input type="text" class="form-control" name="emp" placeholder="Filter by Employee Code (e.g. BOE0003)" value="<?php echo htmlspecialchars($empFilter); ?>">
                        </div>
                        <div class="col-md-4">
                            <select class="form-select" name="action">
                                <option value="">All Actions</option>
                                <option value="MANUAL_BALANCE_ADJUSTMENT" <?php echo ($actionFilter === 'MANUAL_BALANCE_ADJUSTMENT') ? 'selected' : ''; ?>>Manual Adjustment</option>
                                <option value="LEAVE_APPROVED_DEDUCTION" <?php echo ($actionFilter === 'LEAVE_APPROVED_DEDUCTION') ? 'selected' : ''; ?>>Approval Deduction</option>
                                <option value="AUTOMATIC_SICK_ALLOCATION" <?php echo ($actionFilter === 'AUTOMATIC_SICK_ALLOCATION') ? 'selected' : ''; ?>>Automatic Allocation</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary rounded-3 flex-fill"><i class="bi bi-filter me-1"></i>Filter</button>
                            <a href="LeaveAuditHistory.php" class="btn btn-light rounded-3">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Audit Logs Table -->
            <div class="card border-0 rounded-4 shadow-sm">
                <div class="card-header bg-transparent border-0 p-4 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-journal-check me-2 text-primary"></i>Audit Log Trail</h5>
                    <span class="badge bg-secondary rounded-pill px-3 py-2"><?php echo count($logs); ?> Records</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted uppercase small">
                                <tr>
                                    <th class="ps-4">Timestamp / IP</th>
                                    <th>Action</th>
                                    <th>Performed By</th>
                                    <th>Target Employee</th>
                                    <th>Leave Type</th>
                                    <th>Previous → New</th>
                                    <th class="pe-4">Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($logs)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i class="bi bi-journal-x fs-1 d-block mb-2 text-secondary"></i>
                                            No audit logs matching specified criteria.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($logs as $log): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <small class="fw-bold d-block text-dark"><?php echo htmlspecialchars($log['created_at']); ?></small>
                                                <small class="text-muted"><?php echo htmlspecialchars($log['ip_address'] ?? '127.0.0.1'); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1">
                                                    <?php echo htmlspecialchars($log['action']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="fw-semibold text-dark"><?php echo htmlspecialchars($log['created_by']); ?></span>
                                            </td>
                                            <td>
                                                <span class="fw-semibold text-dark">
                                                    <?php echo htmlspecialchars(($log['eFirstName'] ? $log['eFirstName'] . ' ' . $log['eLastName'] : '') . ' (' . $log['target_employee'] . ')'); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-dark text-white"><?php echo htmlspecialchars($log['leave_name'] ?? 'Leave'); ?></span>
                                            </td>
                                            <td>
                                                <?php if ($log['previous_value'] !== null && $log['new_value'] !== null): ?>
                                                    <span class="text-muted"><?php echo number_format($log['previous_value'], 1); ?></span>
                                                    <i class="bi bi-arrow-right mx-1 text-primary"></i>
                                                    <span class="fw-bold text-success"><?php echo number_format($log['new_value'], 1); ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">N/A</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="pe-4">
                                                <small class="text-secondary"><?php echo htmlspecialchars($log['details']); ?></small>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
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
