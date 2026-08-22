<?php
include_once("../model/EmployeeModel.php");
include_once("../model/OnboardingModel.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once("includes/security.php");
checkAuthenticated();

$empCode = $_SESSION['officeUserCode'];
$empObj = new Employee();
$empRes = $empObj->getEmpInfoByCode($empCode);
$empData = ($empRes && ($r = mysqli_fetch_assoc($empRes))) ? $r : [];

$onboardingModel = new OnboardingModel();
$bankData = $onboardingModel->getBankDetails($empCode);
$aadhaarDocsRes = $onboardingModel->getEmployeeDocuments($empCode, 'AADHAAR');
$latestAadhaar = ($aadhaarDocsRes && ($dRow = mysqli_fetch_assoc($aadhaarDocsRes))) ? $dRow : null;

// Calculate Completion Percentage
$completionPercent = 25; // Personal Details pre-filled
if (!empty($latestAadhaar)) $completionPercent += 35;
if (!empty($bankData)) $completionPercent += 40;

$pageTitle = "Kuberam Infotech | Employee Profile Onboarding";
$pageHeaderTitle = "Employee Onboarding Wizard";
$assetPath = "../assets/";
include("includes/header.php");
?>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content">
            <div class="row justify-content-center">
                <div class="col-12 col-xl-10">

                    <!-- Header Banner -->
                    <div class="card-modern mb-4">
                        <div class="card-body-modern p-4">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
                                <div>
                                    <h4 class="font-heading fw-bold m-0 text-primary">
                                        <i class="bi bi-card-checklist me-2"></i>Complete Employee Profile Onboarding
                                    </h4>
                                    <p class="text-muted small mb-0 mt-1">Please complete your official HR profile by verifying personal details, uploading your Aadhaar Card, and providing bank details.</p>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 font-heading fw-bold fs-6">
                                        Completion: <?php echo $completionPercent; ?>%
                                    </span>
                                </div>
                            </div>

                            <!-- Progress Bar -->
                            <div class="progress rounded-pill bg-light" style="height: 10px;">
                                <div class="progress-bar bg-primary rounded-pill progress-bar-striped progress-bar-animated" role="progressbar" style="width: <?php echo $completionPercent; ?>%;" aria-valuenow="<?php echo $completionPercent; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    </div>

                    <?php if (isset($_SESSION['onboardingError'])): ?>
                        <div class="alert alert-danger border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2">
                            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                            <div><?php echo htmlspecialchars($_SESSION['onboardingError']); unset($_SESSION['onboardingError']); ?></div>
                        </div>
                    <?php endif; ?>

                    <form action="../controller/OnboardingController.php" method="post" enctype="multipart/form-data" id="onboardingForm">
                        <?php renderCsrfField(); ?>

                        <!-- STEP 1: Personal Details Review -->
                        <div class="card-modern mb-4">
                            <div class="card-header-modern">
                                <h5 class="m-0 font-heading fw-bold">
                                    <span class="badge bg-primary me-2 rounded-circle">1</span> Personal & Employment Profile
                                </h5>
                                <small class="text-muted">Review your official employee profile details recorded by HR</small>
                            </div>
                            <div class="card-body-modern">
                                <div class="row g-3 mb-3">
                                    <div class="col-12 col-md-4">
                                        <label class="form-label text-muted small fw-semibold">Employee Code</label>
                                        <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($empData['eEmployeeCodeNumber'] ?? $empCode); ?>" readonly>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label text-muted small fw-semibold">First Name</label>
                                        <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($empData['eFirstName'] ?? ''); ?>" readonly>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label text-muted small fw-semibold">Last Name</label>
                                        <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($empData['eLastName'] ?? ''); ?>" readonly>
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label text-muted small fw-semibold">Registered Email</label>
                                        <input type="email" class="form-control bg-light" value="<?php echo htmlspecialchars($empData['eEmailAddress'] ?? ''); ?>" readonly>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ePhoneNumberPersonal" class="form-label font-heading fw-semibold">Personal Mobile Number</label>
                                        <input type="text" name="ePhoneNumberPersonal" id="ePhoneNumberPersonal" class="form-control" value="<?php echo htmlspecialchars($empData['ePhoneNumberPersonal'] ?? ''); ?>" placeholder="10-digit mobile number" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="ePresentAddress" class="form-label font-heading fw-semibold">Current Residence Address</label>
                                    <textarea name="ePresentAddress" id="ePresentAddress" rows="2" class="form-control" placeholder="Enter present residential address" required><?php echo htmlspecialchars($empData['ePresentAddress'] ?? ''); ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- STEP 2: Aadhaar Card Verification -->
                        <div class="card-modern mb-4">
                            <div class="card-header-modern">
                                <h5 class="m-0 font-heading fw-bold">
                                    <span class="badge bg-primary me-2 rounded-circle">2</span> Aadhaar Identity Verification
                                </h5>
                                <small class="text-muted">Aadhaar Card is required as official identity proof (PDF, JPG, PNG max 5MB)</small>
                            </div>
                            <div class="card-body-modern">
                                <?php if ($latestAadhaar): ?>
                                    <div class="alert alert-success border-0 rounded-3 p-3 mb-3 d-flex align-items-center justify-content-between">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="bi bi-file-earmark-check-fill fs-4 text-success"></i>
                                            <div>
                                                <div class="fw-bold">Aadhaar Document Submitted</div>
                                                <small class="text-muted">File: <?php echo htmlspecialchars($latestAadhaar['file_name']); ?> &bull; Status: <strong class="text-success"><?php echo htmlspecialchars($latestAadhaar['status']); ?></strong></small>
                                            </div>
                                        </div>
                                        <a href="../controller/DocumentController.php?id=<?php echo $latestAadhaar['id']; ?>" target="_blank" class="btn btn-outline-success btn-sm font-heading fw-semibold">
                                            <i class="bi bi-eye-fill me-1"></i> View Submitted Aadhaar
                                        </a>
                                    </div>
                                <?php endif; ?>

                                <div class="p-3 border rounded-3 bg-light">
                                    <label for="aadhaar_file" class="form-label font-heading fw-semibold">Upload Aadhaar Card Document <?php echo $latestAadhaar ? '(Re-upload to replace)' : '<span class="text-danger">*</span>'; ?></label>
                                    <input type="file" name="aadhaar_file" id="aadhaar_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png" <?php echo $latestAadhaar ? '' : 'required'; ?>>
                                    <small class="text-muted mt-1 d-block"><i class="bi bi-shield-lock-fill text-primary me-1"></i> Your document is stored securely with encrypted access control.</small>
                                </div>
                            </div>
                        </div>

                        <!-- STEP 3: Bank Account Details -->
                        <div class="card-modern mb-4">
                            <div class="card-header-modern">
                                <h5 class="m-0 font-heading fw-bold">
                                    <span class="badge bg-primary me-2 rounded-circle">3</span> Bank Account Details
                                </h5>
                                <small class="text-muted">Bank details for official company payroll and leave reimbursements</small>
                            </div>
                            <div class="card-body-modern">
                                <div class="row g-3 mb-3">
                                    <div class="col-12 col-md-6">
                                        <label for="account_holder_name" class="form-label font-heading fw-semibold">Account Holder Name</label>
                                        <input type="text" name="account_holder_name" id="account_holder_name" class="form-control" value="<?php echo htmlspecialchars($bankData['account_holder_name'] ?? ($empData['eFirstName'] . ' ' . $empData['eLastName'])); ?>" placeholder="As per bank record" required>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="bank_name" class="form-label font-heading fw-semibold">Bank Name</label>
                                        <input type="text" name="bank_name" id="bank_name" class="form-control" value="<?php echo htmlspecialchars($bankData['bank_name'] ?? ''); ?>" placeholder="e.g. HDFC Bank, State Bank of India" required>
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-12 col-md-6">
                                        <label for="account_number" class="form-label font-heading fw-semibold">Bank Account Number</label>
                                        <input type="text" name="account_number" id="account_number" class="form-control" value="<?php echo htmlspecialchars($bankData['account_number'] ?? ''); ?>" placeholder="Enter complete account number" required>
                                        <?php if (!empty($bankData['account_number'])): ?>
                                            <small class="text-muted d-block mt-1">Masked display preview: <code class="text-primary fw-bold"><?php echo OnboardingModel::maskAccountNumber($bankData['account_number']); ?></code></small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ifsc_code" class="form-label font-heading fw-semibold">IFSC Code</label>
                                        <input type="text" name="ifsc_code" id="ifsc_code" class="form-control text-uppercase" value="<?php echo htmlspecialchars($bankData['ifsc_code'] ?? ''); ?>" placeholder="e.g. HDFC0001234" required>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="card-modern mb-4">
                            <div class="card-body-modern text-end">
                                <button type="submit" name="btnSubmitOnboarding" class="btn btn-primary-kuberam py-3 px-5 font-heading fw-bold fs-6">
                                    <i class="bi bi-check-circle-fill me-2"></i> Save & Complete Onboarding
                                </button>
                            </div>
                        </div>

                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include("includes/footer.php"); ?>
