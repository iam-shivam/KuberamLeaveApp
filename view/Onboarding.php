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

                    <!-- Onboarding Progress Stepper -->
                    <div class="card-modern mb-4">
                        <div class="card-body-modern p-4">
                            <div class="row text-center g-3">
                                <div class="col-3">
                                    <div class="badge bg-success-subtle text-success rounded-circle p-2 mb-2 fs-5"><i class="bi bi-check-lg"></i></div>
                                    <div class="font-heading fw-bold text-success small">1. Change Password</div>
                                    <small class="text-muted d-none d-md-block">Completed</small>
                                </div>
                                <div class="col-3">
                                    <div class="badge bg-primary text-white rounded-circle p-2 mb-2 fs-5">2</div>
                                    <div class="font-heading fw-bold text-primary small">2. Profile Details</div>
                                    <small class="text-primary fw-semibold d-none d-md-block">In Progress</small>
                                </div>
                                <div class="col-3">
                                    <div class="badge bg-primary text-white rounded-circle p-2 mb-2 fs-5">3</div>
                                    <div class="font-heading fw-bold text-primary small">3. Upload Documents</div>
                                    <small class="text-primary fw-semibold d-none d-md-block">In Progress</small>
                                </div>
                                <div class="col-3">
                                    <div class="badge bg-light text-muted rounded-circle p-2 mb-2 fs-5">4</div>
                                    <div class="font-heading fw-bold text-muted small">4. HR Verification</div>
                                    <small class="text-muted d-none d-md-block">Next Step</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Rejection Alert Banner if previously rejected -->
                    <?php if (!empty($empData['onboarding_rejection_reason']) || (isset($empData['onboarding_status']) && $empData['onboarding_status'] === 'REJECTED')): ?>
                        <div class="alert alert-danger border-0 rounded-3 p-4 mb-4 shadow-sm">
                            <div class="d-flex align-items-start gap-3">
                                <i class="bi bi-exclamation-octagon-fill fs-3 text-danger flex-shrink-0 mt-1"></i>
                                <div>
                                    <h5 class="font-heading fw-bold text-danger mb-1">Action Required — Verification Rejected</h5>
                                    <p class="mb-2 text-dark">Your profile/document verification was reviewed and rejected by HR/Admin.</p>
                                    <div class="p-3 bg-white rounded-3 border border-danger-subtle fw-semibold text-danger">
                                        <i class="bi bi-chat-quote me-2"></i>Reason: <?php echo htmlspecialchars($empData['onboarding_rejection_reason'] ?? 'Submitted details or documents were invalid/unclear.'); ?>
                                    </div>
                                    <small class="text-muted mt-2 d-block">Please update the required information or documents below and click <strong>Submit for Verification</strong> again.</small>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['onboardingError'])): ?>
                        <div class="alert alert-danger border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2">
                            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                            <div><?php echo htmlspecialchars($_SESSION['onboardingError']); unset($_SESSION['onboardingError']); ?></div>
                        </div>
                    <?php endif; ?>

                    <form action="../controller/OnboardingController.php" method="post" enctype="multipart/form-data" id="onboardingForm">
                        <?php renderCsrfField(); ?>

                        <!-- STEP 1: Personal & Residence Details -->
                        <div class="card-modern mb-4">
                            <div class="card-header-modern">
                                <h5 class="m-0 font-heading fw-bold">
                                    <span class="badge bg-primary me-2 rounded-circle">1</span> Personal & Employment Profile
                                </h5>
                                <small class="text-muted">Review and update your official employee profile information</small>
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
                                        <label for="ePhoneNumberPersonal" class="form-label font-heading fw-semibold">Personal Mobile Number <span class="text-danger">*</span></label>
                                        <input type="text" name="ePhoneNumberPersonal" id="ePhoneNumberPersonal" class="form-control" value="<?php echo htmlspecialchars($empData['ePhoneNumberPersonal'] ?? ''); ?>" placeholder="10-digit mobile number" required>
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-12 col-md-6">
                                        <label for="ePresentAddress" class="form-label font-heading fw-semibold">Current Residence Address <span class="text-danger">*</span></label>
                                        <textarea name="ePresentAddress" id="ePresentAddress" rows="2" class="form-control" placeholder="Enter present residential address" required><?php echo htmlspecialchars($empData['ePresentAddress'] ?? ''); ?></textarea>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="eParmanentAddress" class="form-label font-heading fw-semibold">Permanent Address <span class="text-danger">*</span></label>
                                        <textarea name="eParmanentAddress" id="eParmanentAddress" rows="2" class="form-control" placeholder="Enter permanent address" required><?php echo htmlspecialchars($empData['eParmanentAddress'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- STEP 2: Required Identity & Address Documents -->
                        <div class="card-modern mb-4">
                            <div class="card-header-modern">
                                <h5 class="m-0 font-heading fw-bold">
                                    <span class="badge bg-primary me-2 rounded-circle">2</span> Required Verification Documents
                                </h5>
                                <small class="text-muted">Upload clear scanned copies or photos (PDF, JPG, JPEG, PNG max 5MB each)</small>
                            </div>
                            <div class="card-body-modern">
                                <?php
                                    $idDocRes = $onboardingModel->getEmployeeDocuments($empCode, 'IDENTITY_PROOF');
                                    $latestIdDoc = ($idDocRes && ($r1 = mysqli_fetch_assoc($idDocRes))) ? $r1 : null;

                                    $addrDocRes = $onboardingModel->getEmployeeDocuments($empCode, 'ADDRESS_PROOF');
                                    $latestAddrDoc = ($addrDocRes && ($r2 = mysqli_fetch_assoc($addrDocRes))) ? $r2 : null;
                                ?>

                                <!-- Identity Proof -->
                                <div class="p-3 border rounded-3 bg-light mb-3">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <label for="identity_doc" class="form-label font-heading fw-semibold mb-0">
                                            Identity Proof (Passport / PAN / Driving License / Voter ID / Aadhaar) <?php echo ($latestIdDoc || $latestAadhaar) ? '' : '<span class="text-danger">*</span>'; ?>
                                        </label>
                                        <?php if ($latestIdDoc): ?>
                                            <span class="badge bg-success-subtle text-success font-heading"><i class="bi bi-check-circle me-1"></i> Uploaded: <?php echo htmlspecialchars($latestIdDoc['file_name']); ?></span>
                                        <?php elseif ($latestAadhaar): ?>
                                            <span class="badge bg-success-subtle text-success font-heading"><i class="bi bi-check-circle me-1"></i> Uploaded (Aadhaar): <?php echo htmlspecialchars($latestAadhaar['file_name']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <input type="file" name="identity_doc" id="identity_doc" class="form-control" accept=".pdf,.jpg,.jpeg,.png" <?php echo ($latestIdDoc || $latestAadhaar) ? '' : 'required'; ?>>
                                    <small class="text-muted d-block mt-1"><i class="bi bi-info-circle me-1"></i> Note: Uploading Aadhaar card in either this field or the Aadhaar field below satisfies identity verification.</small>
                                </div>

                                <!-- Address Proof -->
                                <div class="p-3 border rounded-3 bg-light mb-3">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <label for="address_doc" class="form-label font-heading fw-semibold mb-0">
                                            Address Proof (Electricity Bill / Rental Agreement / Bank Statement)
                                        </label>
                                        <?php if ($latestAddrDoc): ?>
                                            <span class="badge bg-success-subtle text-success font-heading"><i class="bi bi-check-circle me-1"></i> Uploaded: <?php echo htmlspecialchars($latestAddrDoc['file_name']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <input type="file" name="address_doc" id="address_doc" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                </div>

                                <!-- Profile Photo -->
                                <div class="p-3 border rounded-3 bg-light mb-3">
                                    <label for="profile_photo" class="form-label font-heading fw-semibold mb-1">
                                        Profile Photo (Formal Headshot Image)
                                    </label>
                                    <input type="file" name="profile_photo" id="profile_photo" class="form-control" accept=".jpg,.jpeg,.png">
                                </div>

                                <!-- Aadhaar Card -->
                                <div class="p-3 border rounded-3 bg-light">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <label for="aadhaar_file" class="form-label font-heading fw-semibold mb-0">
                                            Aadhaar Card Document
                                        </label>
                                        <?php if ($latestAadhaar): ?>
                                            <span class="badge bg-success-subtle text-success font-heading"><i class="bi bi-check-circle me-1"></i> Uploaded: <?php echo htmlspecialchars($latestAadhaar['file_name']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <input type="file" name="aadhaar_file" id="aadhaar_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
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
                                    <i class="bi bi-send-check-fill me-2"></i> Submit for Verification
                                </button>
                            </div>
                        </div>

                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const idInput = document.getElementById('identity_doc');
    const aadhaarInput = document.getElementById('aadhaar_file');

    function syncProofRequirements() {
        if (!idInput || !aadhaarInput) return;
        const hasExistingProof = <?php echo ($latestIdDoc || $latestAadhaar) ? 'true' : 'false'; ?>;
        if (hasExistingProof) {
            idInput.removeAttribute('required');
            return;
        }

        if (aadhaarInput.files && aadhaarInput.files.length > 0) {
            idInput.removeAttribute('required');
        } else if (idInput.files && idInput.files.length > 0) {
            idInput.removeAttribute('required');
        } else {
            idInput.setAttribute('required', 'required');
        }
    }

    if (idInput && aadhaarInput) {
        idInput.addEventListener('change', syncProofRequirements);
        aadhaarInput.addEventListener('change', syncProofRequirements);
    }
});
</script>

<?php include("includes/footer.php"); ?>
