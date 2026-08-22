<?php
include_once("../model/OnboardingModel.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once("includes/security.php");
checkPermission('document.view');

$pageTitle = "Kuberam Infotech | Employee Documents Verification";
$pageHeaderTitle = "Employee Documents Verification";
$assetPath = "../assets/";
include("includes/header.php");

$onboardingModel = new OnboardingModel();
$statusFilter = isset($_GET['status']) ? trim($_GET['status']) : null;
$docsRes = $onboardingModel->getAllDocumentsForAdmin($statusFilter);
$canVerify = hasPermission('document.verify');
?>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content">
            <?php if (isset($_SESSION['docSuccess'])): ?>
                <div class="alert alert-success border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div><?php echo htmlspecialchars($_SESSION['docSuccess']); unset($_SESSION['docSuccess']); ?></div>
                </div>
            <?php endif; ?>

            <div class="card-modern mb-4">
                <div class="card-header-modern flex-wrap gap-3">
                    <div>
                        <h5 class="m-0 font-heading fw-bold">
                            <i class="bi bi-folder-check text-primary me-2"></i>Employee Document Verifications
                        </h5>
                        <small class="text-muted">Review, verify, and manage sensitive employee onboarding documents</small>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <a href="EmployeeDocuments.php" class="btn btn-sm <?php echo empty($statusFilter) ? 'btn-primary-kuberam' : 'btn-outline-secondary'; ?>">All</a>
                        <a href="EmployeeDocuments.php?status=PENDING" class="btn btn-sm <?php echo $statusFilter === 'PENDING' ? 'btn-warning' : 'btn-outline-secondary'; ?>">Pending</a>
                        <a href="EmployeeDocuments.php?status=VERIFIED" class="btn btn-sm <?php echo $statusFilter === 'VERIFIED' ? 'btn-success' : 'btn-outline-secondary'; ?>">Verified</a>
                        <a href="EmployeeDocuments.php?status=REJECTED" class="btn btn-sm <?php echo $statusFilter === 'REJECTED' ? 'btn-danger' : 'btn-outline-secondary'; ?>">Rejected</a>
                    </div>
                </div>

                <div class="card-body-modern p-0">
                    <div class="table-responsive-modern">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th>Document Type</th>
                                    <th>Submitted File</th>
                                    <th>Upload Date</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $rowCount = 0;
                                if ($docsRes) {
                                    while ($docRow = mysqli_fetch_assoc($docsRes)) {
                                        $rowCount++;
                                        $statusClass = ($docRow['status'] === 'VERIFIED') ? 'approved' : (($docRow['status'] === 'REJECTED') ? 'rejected' : 'pending');
                                ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-body"><?php echo htmlspecialchars($docRow['eFirstName'] . ' ' . $docRow['eLastName']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($docRow['employee_code']); ?> &bull; <?php echo htmlspecialchars($docRow['dptName'] ?? 'Department'); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary-subtle text-primary rounded-pill fw-bold">
                                                    <i class="bi bi-card-heading me-1"></i><?php echo htmlspecialchars($docRow['document_type']); ?>
                                                </span>
                                            </td>
                                            <td class="small font-monospace text-muted">
                                                <?php echo htmlspecialchars($docRow['file_name']); ?>
                                                <div class="extra-small text-muted"><?php echo number_format($docRow['file_size'] / 1024, 1); ?> KB</div>
                                            </td>
                                            <td class="small text-muted">
                                                <?php echo date('M d, Y H:i', strtotime($docRow['uploaded_at'])); ?>
                                            </td>
                                            <td>
                                                <span class="badge-status <?php echo $statusClass; ?>"><?php echo htmlspecialchars($docRow['status']); ?></span>
                                                <?php if ($docRow['status'] === 'REJECTED' && !empty($docRow['rejection_reason'])): ?>
                                                    <div class="extra-small text-danger mt-1"><?php echo htmlspecialchars($docRow['rejection_reason']); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end">
                                                <div class="btn-group btn-group-sm">
                                                    <a href="../controller/DocumentController.php?id=<?php echo $docRow['id']; ?>" target="_blank" class="btn btn-outline-primary" title="View Document Securely">
                                                        <i class="bi bi-eye-fill me-1"></i> View
                                                    </a>

                                                    <?php if ($canVerify && $docRow['status'] === 'PENDING'): ?>
                                                        <form action="../controller/OnboardingController.php" method="post" class="d-inline ms-1">
                                                            <?php renderCsrfField(); ?>
                                                            <input type="hidden" name="document_id" value="<?php echo $docRow['id']; ?>">
                                                            <button type="submit" name="btnVerifyDocument" class="btn btn-success" title="Mark as Verified">
                                                                <i class="bi bi-check-circle-fill me-1"></i> Verify
                                                            </button>
                                                        </form>
                                                        <button type="button" class="btn btn-outline-danger ms-1" data-bs-toggle="modal" data-bs-target="#rejectDocModal<?php echo $docRow['id']; ?>" title="Reject Document">
                                                            <i class="bi bi-x-circle-fill"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>

                                                <?php if ($canVerify): ?>
                                                    <!-- Reject Modal -->
                                                    <div class="modal fade text-start" id="rejectDocModal<?php echo $docRow['id']; ?>" tabindex="-1" aria-hidden="true">
                                                        <div class="modal-dialog modal-dialog-centered">
                                                            <div class="modal-content border-0 shadow-lg rounded-4">
                                                                <div class="modal-header bg-danger text-white p-3">
                                                                    <h5 class="modal-title font-heading fw-bold m-0">Reject Document Submission</h5>
                                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                                </div>
                                                                <form action="../controller/OnboardingController.php" method="post">
                                                                    <div class="modal-body p-4">
                                                                        <?php renderCsrfField(); ?>
                                                                        <input type="hidden" name="document_id" value="<?php echo $docRow['id']; ?>">
                                                                        <div class="mb-3">
                                                                            <label class="form-label font-heading fw-semibold">Rejection Remarks</label>
                                                                            <textarea name="rejection_reason" class="form-control" rows="3" placeholder="Enter clear rejection reason for employee..." required></textarea>
                                                                        </div>
                                                                    </div>
                                                                    <div class="modal-footer bg-light p-3">
                                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                        <button type="submit" name="btnRejectDocument" class="btn btn-danger">Confirm Rejection</button>
                                                                    </div>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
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
                                                <i class="bi bi-folder-x empty-state-icon"></i>
                                                <div class="empty-state-title">No Document Submissions Found</div>
                                                <div class="empty-state-desc">No employee onboarding documents match the selected filter.</div>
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
