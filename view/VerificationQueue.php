<?php
include_once("../model/EmployeeModel.php");
include_once("../model/OnboardingModel.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once("includes/security.php");
checkAuthenticated();

$roleId = isset($_SESSION['role_id']) ? intval($_SESSION['role_id']) : (isset($_SESSION['empType']) ? intval($_SESSION['empType']) : 3);
if ($roleId != 1 && $roleId != 2 && !hasPermission('employee.edit')) {
    http_response_code(403);
    die("Security Error: Access Denied. Only HR/Admin can access the Verification Queue.");
}

$onboardingModel = new OnboardingModel();

$selectedCode = isset($_GET['code']) ? trim($_GET['code']) : null;
$statusFilter = isset($_GET['status']) ? trim($_GET['status']) : null;

$employeesRes = $onboardingModel->getPendingVerifications($statusFilter);
$selectedDetails = $selectedCode ? $onboardingModel->getOnboardingDetails($selectedCode) : null;

// If no code selected but list exists, default select first PENDING_VERIFICATION employee
if (!$selectedDetails && $employeesRes && mysqli_num_rows($employeesRes) > 0) {
    mysqli_data_seek($employeesRes, 0);
    $firstEmp = mysqli_fetch_assoc($employeesRes);
    if ($firstEmp) {
        $selectedCode = $firstEmp['eEmployeeCodeNumber'];
        $selectedDetails = $onboardingModel->getOnboardingDetails($selectedCode);
    }
    mysqli_data_seek($employeesRes, 0);
}

$pageTitle = "Kuberam Infotech | Employee Verification Queue";
$pageHeaderTitle = "Employee Verification Queue";
$assetPath = "../assets/";
include("includes/header.php");
?>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content">
            <div class="row mb-4">
                <div class="col-12 d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div>
                        <h4 class="font-heading fw-bold text-dark m-0">
                            <i class="bi bi-shield-check text-primary me-2"></i>Employee Profile Verification Queue
                        </h4>
                        <p class="text-muted small mb-0 mt-1">Review, verify, approve, or reject employee first-login profiles and uploaded identity documents.</p>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="VerificationQueue.php" class="btn btn-sm <?php echo empty($statusFilter) ? 'btn-primary' : 'btn-outline-secondary'; ?> font-heading fw-semibold">All</a>
                        <a href="VerificationQueue.php?status=PENDING_VERIFICATION" class="btn btn-sm <?php echo $statusFilter === 'PENDING_VERIFICATION' ? 'btn-warning text-dark' : 'btn-outline-warning'; ?> font-heading fw-semibold">
                            Pending Verification
                        </a>
                        <a href="VerificationQueue.php?status=APPROVED" class="btn btn-sm <?php echo $statusFilter === 'APPROVED' ? 'btn-success' : 'btn-outline-success'; ?> font-heading fw-semibold">Approved</a>
                        <a href="VerificationQueue.php?status=REJECTED" class="btn btn-sm <?php echo $statusFilter === 'REJECTED' ? 'btn-danger' : 'btn-outline-danger'; ?> font-heading fw-semibold">Rejected</a>
                    </div>
                </div>
            </div>

            <?php if (isset($_SESSION['verificationSuccess'])): ?>
                <div class="alert alert-success border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2 shadow-sm">
                    <i class="bi bi-check-circle-fill fs-5 text-success"></i>
                    <div><?php echo htmlspecialchars($_SESSION['verificationSuccess']); unset($_SESSION['verificationSuccess']); ?></div>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['verificationError'])): ?>
                <div class="alert alert-danger border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2 shadow-sm">
                    <i class="bi bi-exclamation-triangle-fill fs-5 text-danger"></i>
                    <div><?php echo htmlspecialchars($_SESSION['verificationError']); unset($_SESSION['verificationError']); ?></div>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Left Column: Verification Queue List -->
                <div class="col-12 col-lg-5 col-xl-4">
                    <div class="card-modern h-100">
                        <div class="card-header-modern d-flex align-items-center justify-content-between">
                            <h6 class="m-0 font-heading fw-bold">Verification Submissions</h6>
                            <span class="badge bg-primary rounded-pill"><?php echo $employeesRes ? mysqli_num_rows($employeesRes) : 0; ?></span>
                        </div>
                        <div class="card-body-modern p-0">
                            <div class="list-group list-group-flush border-0">
                                <?php if ($employeesRes && mysqli_num_rows($employeesRes) > 0): ?>
                                    <?php while ($emp = mysqli_fetch_assoc($employeesRes)): ?>
                                        <?php
                                            $isActive = ($selectedCode === $emp['eEmployeeCodeNumber']);
                                            $stClass = 'bg-secondary-subtle text-secondary';
                                            if ($emp['onboarding_status'] === 'PENDING_VERIFICATION') $stClass = 'bg-warning-subtle text-warning-emphasis fw-bold';
                                            elseif ($emp['onboarding_status'] === 'APPROVED') $stClass = 'bg-success-subtle text-success fw-bold';
                                            elseif ($emp['onboarding_status'] === 'REJECTED') $stClass = 'bg-danger-subtle text-danger fw-bold';
                                        ?>
                                        <a href="VerificationQueue.php?code=<?php echo urlencode($emp['eEmployeeCodeNumber']); ?><?php echo $statusFilter ? '&status=' . urlencode($statusFilter) : ''; ?>"
                                           class="list-group-item list-group-item-action p-3 border-0 border-bottom <?php echo $isActive ? 'bg-primary-subtle border-start border-4 border-primary' : ''; ?>">
                                            <div class="d-flex align-items-center justify-content-between mb-1">
                                                <span class="font-heading fw-bold text-dark fs-6">
                                                    <?php echo htmlspecialchars($emp['eFirstName'] . ' ' . $emp['eLastName']); ?>
                                                </span>
                                                <span class="badge <?php echo $stClass; ?> font-heading px-2 py-1" style="font-size: 0.75rem;">
                                                    <?php echo htmlspecialchars($emp['onboarding_status']); ?>
                                                </span>
                                            </div>
                                            <div class="d-flex align-items-center justify-content-between text-muted small">
                                                <span><code><?php echo htmlspecialchars($emp['eEmployeeCodeNumber']); ?></code> &bull; <?php echo htmlspecialchars($emp['dptName'] ?? 'Unassigned'); ?></span>
                                            </div>
                                        </a>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <div class="p-4 text-center text-muted">
                                        <i class="bi bi-inbox fs-2 text-muted d-block mb-2"></i>
                                        No employee verification submissions found.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Verification Review Panel -->
                <div class="col-12 col-lg-7 col-xl-8">
                    <?php if ($selectedDetails): ?>
                        <?php
                            $selEmp = $selectedDetails['employee'];
                            $selBank = $selectedDetails['bank'];
                            $selDocs = $selectedDetails['documents'];
                        ?>
                        <div class="card-modern mb-4">
                            <!-- Card Header & Actions -->
                            <div class="card-header-modern p-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
                                <div>
                                    <h5 class="font-heading fw-bold text-dark m-0">
                                        <?php echo htmlspecialchars($selEmp['eFirstName'] . ' ' . $selEmp['eLastName']); ?>
                                    </h5>
                                    <small class="text-muted">Code: <code><?php echo htmlspecialchars($selEmp['eEmployeeCodeNumber']); ?></code> &bull; Email: <?php echo htmlspecialchars($selEmp['eEmailAddress'] ?? 'N/A'); ?></small>
                                </div>
                                <div class="d-flex gap-2">
                                    <?php if ($selEmp['onboarding_status'] !== 'APPROVED'): ?>
                                        <button type="button" class="btn btn-success font-heading fw-bold px-4" data-bs-toggle="modal" data-bs-target="#approveModal">
                                            <i class="bi bi-check-circle-fill me-1"></i> Approve Verification
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($selEmp['onboarding_status'] !== 'REJECTED'): ?>
                                        <button type="button" class="btn btn-outline-danger font-heading fw-bold px-4" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                            <i class="bi bi-x-circle-fill me-1"></i> Reject
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="card-body-modern p-4">
                                <!-- Rejection Reason Banner if previously rejected -->
                                <?php if ($selEmp['onboarding_status'] === 'REJECTED' && !empty($selEmp['onboarding_rejection_reason'])): ?>
                                    <div class="alert alert-danger border-0 rounded-3 p-3 mb-4">
                                        <div class="fw-bold font-heading mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i> Previously Rejected</div>
                                        <div class="small"><strong>Reason:</strong> <?php echo htmlspecialchars($selEmp['onboarding_rejection_reason']); ?></div>
                                        <?php if (!empty($selEmp['onboarding_verified_by'])): ?>
                                            <small class="text-muted d-block mt-1">Rejected by HR <code><?php echo htmlspecialchars($selEmp['onboarding_verified_by']); ?></code> on <?php echo htmlspecialchars($selEmp['onboarding_verified_at']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if ($selEmp['onboarding_status'] === 'APPROVED'): ?>
                                    <div class="alert alert-success border-0 rounded-3 p-3 mb-4">
                                        <div class="fw-bold font-heading mb-1"><i class="bi bi-shield-check me-1"></i> Profile Verified & Approved</div>
                                        <small class="text-muted d-block">Approved by HR <code><?php echo htmlspecialchars($selEmp['onboarding_verified_by']); ?></code> on <?php echo htmlspecialchars($selEmp['onboarding_verified_at']); ?></small>
                                    </div>
                                <?php endif; ?>

                                <!-- Profile & Contact Info -->
                                <h6 class="font-heading fw-bold text-primary mb-3"><i class="bi bi-person-lines-fill me-2"></i>Personal & Contact Details</h6>
                                <div class="row g-3 mb-4 bg-light p-3 rounded-3">
                                    <div class="col-12 col-md-4">
                                        <small class="text-muted d-block fw-semibold">Personal Mobile</small>
                                        <span class="fw-bold text-dark"><?php echo htmlspecialchars($selEmp['ePhoneNumberPersonal'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <small class="text-muted d-block fw-semibold">Office Mobile</small>
                                        <span class="fw-bold text-dark"><?php echo htmlspecialchars($selEmp['ePhoneNumberOffice'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <small class="text-muted d-block fw-semibold">Gender / DOB</small>
                                        <span class="fw-bold text-dark"><?php echo htmlspecialchars(($selEmp['eGender'] ?? 'N/A') . ' / ' . ($selEmp['eDateOfBirth'] ?? 'N/A')); ?></span>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <small class="text-muted d-block fw-semibold">Present Address</small>
                                        <span class="fw-semibold text-dark"><?php echo htmlspecialchars($selEmp['ePresentAddress'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <small class="text-muted d-block fw-semibold">Permanent Address</small>
                                        <span class="fw-semibold text-dark"><?php echo htmlspecialchars($selEmp['eParmanentAddress'] ?? 'N/A'); ?></span>
                                    </div>
                                </div>

                                <!-- Bank Details -->
                                <h6 class="font-heading fw-bold text-primary mb-3"><i class="bi bi-bank me-2"></i>Bank Account Information</h6>
                                <div class="row g-3 mb-4 bg-light p-3 rounded-3">
                                    <div class="col-12 col-md-4">
                                        <small class="text-muted d-block fw-semibold">Account Holder Name</small>
                                        <span class="fw-bold text-dark"><?php echo htmlspecialchars($selBank['account_holder_name'] ?? 'Not provided'); ?></span>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <small class="text-muted d-block fw-semibold">Bank Name</small>
                                        <span class="fw-bold text-dark"><?php echo htmlspecialchars($selBank['bank_name'] ?? 'Not provided'); ?></span>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <small class="text-muted d-block fw-semibold">Account Number</small>
                                        <span class="fw-bold text-dark">
                                            <?php echo isset($selBank['account_number']) ? htmlspecialchars(OnboardingModel::maskAccountNumber($selBank['account_number'])) : 'Not provided'; ?>
                                        </span>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <small class="text-muted d-block fw-semibold">IFSC Code</small>
                                        <span class="fw-bold text-dark"><?php echo htmlspecialchars($selBank['ifsc_code'] ?? 'N/A'); ?></span>
                                    </div>
                                </div>

                                <!-- Uploaded Documents -->
                                <h6 class="font-heading fw-bold text-primary mb-3"><i class="bi bi-file-earmark-medical me-2"></i>Uploaded Documents</h6>
                                <?php if (!empty($selDocs)): ?>
                                    <div class="table-responsive">
                                        <table class="table align-middle text-nowrap mb-0 border">
                                            <thead class="bg-light">
                                                <tr>
                                                    <th class="small font-heading text-muted">Category</th>
                                                    <th class="small font-heading text-muted">File Name</th>
                                                    <th class="small font-heading text-muted">Uploaded At</th>
                                                    <th class="small font-heading text-muted text-end">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($selDocs as $doc): ?>
                                                    <tr>
                                                        <td>
                                                            <span class="badge bg-primary-subtle text-primary font-heading fw-bold">
                                                                <?php echo htmlspecialchars($doc['document_type']); ?>
                                                            </span>
                                                        </td>
                                                        <td class="small fw-semibold text-dark"><?php echo htmlspecialchars($doc['file_name']); ?></td>
                                                        <td class="small text-muted"><?php echo htmlspecialchars($doc['uploaded_at']); ?></td>
                                                        <td class="text-end">
                                                            <a href="../controller/DocumentController.php?id=<?php echo $doc['id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary font-heading fw-semibold">
                                                                <i class="bi bi-eye-fill me-1"></i> Preview / Download
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-warning border-0 rounded-3 p-3">
                                        <i class="bi bi-exclamation-circle me-1"></i> No verification documents uploaded yet.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Approve Confirmation Modal -->
                        <div class="modal fade" id="approveModal" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow-lg">
                                    <div class="modal-header bg-success text-white">
                                        <h5 class="modal-title font-heading fw-bold"><i class="bi bi-check-circle-fill me-2"></i>Approve Employee Verification</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <form action="../controller/OnboardingController.php" method="post">
                                        <?php renderCsrfField(); ?>
                                        <input type="hidden" name="target_employee_code" value="<?php echo htmlspecialchars($selEmp['eEmployeeCodeNumber']); ?>">
                                        <div class="modal-body p-4 text-center">
                                            <i class="bi bi-shield-check fs-1 text-success d-block mb-3"></i>
                                            <h5 class="font-heading fw-bold mb-2">Approve <?php echo htmlspecialchars($selEmp['eFirstName'] . ' ' . $selEmp['eLastName']); ?>?</h5>
                                            <p class="text-muted small">
                                                This will mark the employee profile and identity documents as verified and grant full portal access to the employee.
                                            </p>
                                        </div>
                                        <div class="modal-footer bg-light p-3">
                                            <button type="button" class="btn btn-outline-secondary font-heading" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="btnApproveOnboarding" class="btn btn-success font-heading fw-bold px-4">
                                                <i class="bi bi-check-circle-fill me-1"></i> Approve Verification
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Reject Confirmation Modal -->
                        <div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow-lg">
                                    <div class="modal-header bg-danger text-white">
                                        <h5 class="modal-title font-heading fw-bold"><i class="bi bi-x-circle-fill me-2"></i>Reject Employee Verification</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <form action="../controller/OnboardingController.php" method="post">
                                        <?php renderCsrfField(); ?>
                                        <input type="hidden" name="target_employee_code" value="<?php echo htmlspecialchars($selEmp['eEmployeeCodeNumber']); ?>">
                                        <div class="modal-body p-4">
                                            <p class="text-muted small mb-3">Please specify a clear rejection reason. This message will be displayed to the employee so they can correct their submission.</p>

                                            <div class="mb-3">
                                                <label for="rejection_reason" class="form-label font-heading fw-semibold">Rejection Reason <span class="text-danger">*</span></label>
                                                <textarea name="rejection_reason" id="rejection_reason" rows="3" class="form-control" placeholder="e.g. Address proof is unclear. Please upload a clearer copy." required></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light p-3">
                                            <button type="button" class="btn btn-outline-secondary font-heading" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="btnRejectOnboarding" class="btn btn-danger font-heading fw-bold px-4">
                                                <i class="bi bi-x-circle-fill me-1"></i> Reject Verification
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                    <?php else: ?>
                        <div class="card-modern p-5 text-center text-muted">
                            <i class="bi bi-person-bounding-box fs-1 text-muted d-block mb-3"></i>
                            Select an employee submission from the left panel to review details.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include("includes/footer.php"); ?>
