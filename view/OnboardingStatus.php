<?php
include_once("../model/EmployeeModel.php");
include_once("../model/OnboardingModel.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once("includes/security.php");
checkAuthenticated();

$empCode = $_SESSION['officeUserCode'];
$onboardingModel = new OnboardingModel();
$details = $onboardingModel->getOnboardingDetails($empCode);

$empData = $details['employee'] ?? [];
$bankData = $details['bank'] ?? [];
$documents = $details['documents'] ?? [];

$pageTitle = "Kuberam Infotech | Profile Verification Pending";
$pageHeaderTitle = "Profile Verification Status";
$assetPath = "../assets/";
include("includes/header.php");
?>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content">
            <div class="row justify-content-center">
                <div class="col-12 col-xl-9">

                    <?php if (isset($_SESSION['appSuccess'])): ?>
                        <div class="alert alert-success border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2 shadow-sm">
                            <i class="bi bi-check-circle-fill fs-5 text-success"></i>
                            <div><?php echo htmlspecialchars($_SESSION['appSuccess']); unset($_SESSION['appSuccess']); ?></div>
                        </div>
                    <?php endif; ?>

                    <!-- Stepper Bar -->
                    <div class="card-modern mb-4">
                        <div class="card-body-modern p-4">
                            <div class="row text-center g-3">
                                <div class="col-3">
                                    <div class="badge bg-success-subtle text-success rounded-circle p-2 mb-2 fs-5"><i class="bi bi-check-lg"></i></div>
                                    <div class="font-heading fw-bold text-success small">1. Change Password</div>
                                    <small class="text-muted d-none d-md-block">Completed</small>
                                </div>
                                <div class="col-3">
                                    <div class="badge bg-success-subtle text-success rounded-circle p-2 mb-2 fs-5"><i class="bi bi-check-lg"></i></div>
                                    <div class="font-heading fw-bold text-success small">2. Profile Details</div>
                                    <small class="text-muted d-none d-md-block">Completed</small>
                                </div>
                                <div class="col-3">
                                    <div class="badge bg-success-subtle text-success rounded-circle p-2 mb-2 fs-5"><i class="bi bi-check-lg"></i></div>
                                    <div class="font-heading fw-bold text-success small">3. Upload Documents</div>
                                    <small class="text-muted d-none d-md-block">Completed</small>
                                </div>
                                <div class="col-3">
                                    <div class="badge bg-warning text-dark rounded-circle p-2 mb-2 fs-5"><i class="bi bi-hourglass-split"></i></div>
                                    <div class="font-heading fw-bold text-warning small">4. HR Verification</div>
                                    <small class="text-warning fw-semibold d-none d-md-block">Pending Review</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Main Verification Status Card -->
                    <div class="card-modern text-center p-4 mb-4">
                        <div class="card-body-modern py-4">
                            <div class="mb-3">
                                <span class="badge bg-warning-subtle text-warning p-3 rounded-circle fs-1 shadow-sm">
                                    <i class="bi bi-clock-history"></i>
                                </span>
                            </div>
                            <h3 class="font-heading fw-bold text-dark mb-2">Profile & Document Verification Pending</h3>
                            <p class="text-muted fs-6 mb-4 mx-auto" style="max-width: 600px;">
                                Your profile information and uploaded identity documents have been submitted and are currently being reviewed by HR/Admin.
                            </p>

                            <div class="alert alert-info border-0 rounded-3 p-3 text-start mb-4 mx-auto" style="max-width: 650px;">
                                <div class="d-flex align-items-center gap-2 fw-bold font-heading text-primary mb-1">
                                    <i class="bi bi-info-circle-fill fs-5"></i> What happens next?
                                </div>
                                <ul class="mb-0 ps-3 text-muted small">
                                    <li>Once HR approves your submission, you will receive full access to the Leave Portal.</li>
                                    <li>If any document requires clarification, HR will notify you with instructions to resubmit.</li>
                                </ul>
                            </div>

                            <div class="d-flex justify-content-center gap-3">
                                <form action="../controller/LogoutController.php" method="POST" class="logout-form">
                                    <?php renderCsrfField(); ?>
                                    <button type="submit" class="btn btn-outline-danger px-4 font-heading fw-semibold">
                                        <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i> Logout
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Submitted Information Summary -->
                    <div class="card-modern mb-4">
                        <div class="card-header-modern d-flex align-items-center justify-content-between">
                            <h5 class="m-0 font-heading fw-bold">
                                <i class="bi bi-folder-check text-primary me-2"></i>Submitted Information Summary
                            </h5>
                            <span class="badge bg-warning text-dark font-heading px-3 py-2">PENDING REVIEW</span>
                        </div>
                        <div class="card-body-modern">
                            <div class="row g-3 mb-4">
                                <div class="col-12 col-md-4">
                                    <small class="text-muted d-block fw-semibold">Employee Code</small>
                                    <span class="fw-bold text-dark"><?php echo htmlspecialchars($empData['eEmployeeCodeNumber'] ?? $empCode); ?></span>
                                </div>
                                <div class="col-12 col-md-4">
                                    <small class="text-muted d-block fw-semibold">Full Name</small>
                                    <span class="fw-bold text-dark"><?php echo htmlspecialchars(($empData['eFirstName'] ?? '') . ' ' . ($empData['eLastName'] ?? '')); ?></span>
                                </div>
                                <div class="col-12 col-md-4">
                                    <small class="text-muted d-block fw-semibold">Personal Mobile</small>
                                    <span class="fw-bold text-dark"><?php echo htmlspecialchars($empData['ePhoneNumberPersonal'] ?? 'Not provided'); ?></span>
                                </div>
                            </div>

                            <div class="mb-4">
                                <small class="text-muted d-block fw-semibold">Current Residence Address</small>
                                <span class="fw-semibold text-dark"><?php echo htmlspecialchars($empData['ePresentAddress'] ?? 'Not provided'); ?></span>
                            </div>

                            <h6 class="font-heading fw-bold border-top pt-3 text-muted mb-3">Bank Details</h6>
                            <div class="row g-3 mb-4">
                                <div class="col-12 col-md-4">
                                    <small class="text-muted d-block fw-semibold">Account Holder</small>
                                    <span class="fw-semibold text-dark"><?php echo htmlspecialchars($bankData['account_holder_name'] ?? 'N/A'); ?></span>
                                </div>
                                <div class="col-12 col-md-4">
                                    <small class="text-muted d-block fw-semibold">Bank Name</small>
                                    <span class="fw-semibold text-dark"><?php echo htmlspecialchars($bankData['bank_name'] ?? 'N/A'); ?></span>
                                </div>
                                <div class="col-12 col-md-4">
                                    <small class="text-muted d-block fw-semibold">Account Number</small>
                                    <span class="fw-semibold text-dark">
                                        <?php echo isset($bankData['account_number']) ? htmlspecialchars(OnboardingModel::maskAccountNumber($bankData['account_number'])) : 'N/A'; ?>
                                    </span>
                                </div>
                            </div>

                            <h6 class="font-heading fw-bold border-top pt-3 text-muted mb-3">Submitted Documents</h6>
                            <?php if (!empty($documents)): ?>
                                <div class="table-responsive">
                                    <table class="table align-middle text-nowrap mb-0">
                                        <thead class="bg-light">
                                            <tr>
                                                <th class="small font-heading text-muted">Document Type</th>
                                                <th class="small font-heading text-muted">File Name</th>
                                                <th class="small font-heading text-muted">Status</th>
                                                <th class="small font-heading text-muted text-end">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($documents as $doc): ?>
                                                <tr>
                                                    <td>
                                                        <span class="badge bg-primary-subtle text-primary font-heading fw-semibold">
                                                            <?php echo htmlspecialchars($doc['document_type']); ?>
                                                        </span>
                                                    </td>
                                                    <td class="small fw-semibold text-dark"><?php echo htmlspecialchars($doc['file_name']); ?></td>
                                                    <td>
                                                        <span class="badge bg-warning-subtle text-warning font-heading fw-semibold">
                                                            <?php echo htmlspecialchars($doc['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td class="text-end">
                                                        <a href="../controller/DocumentController.php?id=<?php echo $doc['id']; ?>" target="_blank" class="btn btn-sm btn-outline-primary font-heading">
                                                            <i class="bi bi-eye me-1"></i> View Document
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-muted small">No documents found.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
            </div>
        </main>
    </div>
</div>

<?php include("includes/footer.php"); ?>
