<?php 
include("../model/EmployeeModel.php"); 

if (!isset($_SESSION['officeUserName'])) {
    header("Location: ../index.php");
    exit();
}

if ($_SESSION['empType'] != 1 && $_SESSION['empType'] != 2) {
    header("Location: LeaveApplication.php");
    exit();
}

$pageTitle = "Kuberam Infotech | Add New Employee";
$pageHeaderTitle = "Add New Employee Account";
$assetPath = "../assets/";
include("includes/header.php");

$objEmployee = new Employee();
$dptResult = $objEmployee->getAllDptDesi();
$bloodResult = $objEmployee->allBloodInfo();
$desiResult = $objEmployee->getAllDesi();
?>

<script>
// Non-refreshing dynamic Designation filtering based on Department selection
function filterDesignations() {
    var dptSelect = document.getElementById('empDptName');
    var desiSelect = document.getElementById('empDesiName');
    if (!dptSelect || !desiSelect) return;
    
    var selectedDptId = dptSelect.value;
    var options = desiSelect.querySelectorAll('option');

    options.forEach(function(opt) {
        if (!opt.value) return; // Keep "Select Designation..." default option
        var deptId = opt.getAttribute('data-dept');
        if (!selectedDptId || deptId === selectedDptId) {
            opt.style.display = '';
            opt.hidden = false;
            opt.disabled = false;
        } else {
            opt.style.display = 'none';
            opt.hidden = true;
            opt.disabled = true;
        }
    });

    // Reset designation selection if current selected option is now hidden
    if (desiSelect.selectedIndex > 0 && desiSelect.options[desiSelect.selectedIndex].disabled) {
        desiSelect.selectedIndex = 0;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    filterDesignations();
});

// Auto Generator for Employee ID & Temporary Password based on Email / Random
function generateCredentials() {
    var emailInput = document.getElementById('empEmailAddress').value.trim();
    var codeInput = document.getElementById('empCodeNum');
    var passInput = document.getElementById('empLoginPass');

    // 1. Generate Employee Code (e.g. EMP-1048)
    var randCode = 'EMP-' + Math.floor(1000 + Math.random() * 9000);
    codeInput.value = randCode;

    // 2. Generate Temporary Password (e.g. Kub#8924 or email-derived)
    if (emailInput.length > 0 && emailInput.includes('@')) {
        var emailPrefix = emailInput.split('@')[0].replace(/[^a-zA-Z0-9]/g, '');
        if (emailPrefix.length > 0) {
            var tempPass = emailPrefix.charAt(0).toUpperCase() + emailPrefix.slice(1, 6) + 'Kub#' + Math.floor(10 + Math.random() * 90);
            passInput.value = tempPass;
            return;
        }
    }
    
    // Default fallback temporary password
    var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    var pass = 'Kub#';
    for (var i = 0; i < 5; i++) {
        pass += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    passInput.value = pass;
}
</script>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content">
            <div class="row justify-content-center">
                <div class="col-12 col-xl-10">
                    <div class="card-modern mb-4">
                        <div class="card-header-modern flex-wrap gap-3">
                            <div>
                                <h5 class="m-0 font-heading fw-bold">
                                    <i class="bi bi-person-plus-fill text-primary me-2"></i>Create Employee Profile
                                </h5>
                                <small class="text-muted">Fill out organizational role, credentials, and contact details</small>
                            </div>

                            <a href="ListEmployee.php" class="btn btn-light border btn-sm font-heading">
                                <i class="bi bi-arrow-left me-1"></i> Back to Employee Directory
                            </a>
                        </div>

                        <div class="card-body-modern">
                            <?php if (isset($_SESSION['msgForEmpCreate']) && $_SESSION['msgForEmpCreate'] == 1): ?>
                                <div class="alert alert-success border-0 rounded-3 mb-4 d-flex align-items-center gap-3 p-3">
                                    <i class="bi bi-check-circle-fill fs-3 text-success flex-shrink-0"></i>
                                    <div>
                                        <h6 class="fw-bold mb-1">Employee Profile Created Successfully!</h6>
                                        <div class="small">
                                            A welcome email with login credentials, Employee ID, temporary password, and login portal link was dispatched to 
                                            <strong class="text-decoration-underline"><?php echo isset($_SESSION['msgEmpEmailSent']) ? htmlspecialchars($_SESSION['msgEmpEmailSent']) : 'the employee email'; ?></strong>.
                                        </div>
                                    </div>
                                </div>
                                <?php 
                                unset($_SESSION['msgForEmpCreate']); 
                                unset($_SESSION['msgEmpEmailSent']);
                                ?>
                            <?php endif; ?>

                            <form role="form" action="../controller/AddEmployeeController.php" method="post">
                                <?php if (function_exists('renderCsrfField')) renderCsrfField(); ?>

                                <!-- Section 1: Work Allocation -->
                                <h6 class="font-heading fw-bold text-primary mb-3">
                                    <i class="bi bi-building-gear me-1"></i>1. Department & Designation
                                </h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-12 col-md-6">
                                        <label for="empDptName" class="form-label">Department Name</label>
                                        <select class="form-select" name="cat" id="empDptName" onchange="filterDesignations()" required>
                                            <option value="">Select Department...</option>
                                            <?php
                                            if ($dptResult && ($dptResult instanceof mysqli_result || is_object($dptResult))) {
                                                while ($row = mysqli_fetch_array($dptResult)) {
                                                    echo "<option value='".$row['dptId']."'>".htmlspecialchars($row['dptName'])."</option>";
                                                }
                                            }
                                            ?>
                                        </select>
                                    </div>

                                    <div class="col-12 col-md-6">
                                        <label for="empDesiName" class="form-label">Designation Name</label>
                                        <select class="form-select" name="subcat" id="empDesiName" required>
                                            <option value="">Select Designation...</option>
                                            <?php
                                            if ($desiResult && ($desiResult instanceof mysqli_result || is_object($desiResult))) {
                                                while ($row2 = mysqli_fetch_array($desiResult)) {
                                                    echo "<option value='".$row2['desiId']."' data-dept='".$row2['desiDptId']."'>".htmlspecialchars($row2['desiDesignationName'])."</option>";
                                                }
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- Section 2: Account Access Credentials & Email Dispatch Notice -->
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <h6 class="font-heading fw-bold text-primary m-0">
                                        <i class="bi bi-shield-lock me-1"></i>2. System Credentials & Auto-Generator
                                    </h6>
                                    <button type="button" onclick="generateCredentials()" class="btn btn-outline-primary btn-sm font-heading d-inline-flex align-items-center gap-1">
                                        <i class="bi bi-magic"></i> Auto-Generate Credentials
                                    </button>
                                </div>

                                <!-- Welcome Email Dispatch Info Banner -->
                                <div class="alert alert-info border-0 rounded-3 mb-3 p-2.5 small d-flex align-items-center gap-2">
                                    <i class="bi bi-envelope-paper-fill fs-5 text-primary flex-shrink-0"></i>
                                    <div>
                                        <strong>Automatic Email Dispatch:</strong> Upon form submission, an automated welcome email containing the Employee ID, temporary password, login URL, and password-reset instructions will be sent via SwiftMailer to the employee's email.
                                    </div>
                                </div>

                                <div class="row g-3 mb-4">
                                    <div class="col-12 col-md-4">
                                        <label for="empEmailAddress" class="form-label">Email Address</label>
                                        <input type="email" class="form-control" placeholder="e.g. employee@kuberam.com" name="empEmailAddress" id="empEmailAddress" onblur="if(!document.getElementById('empCodeNum').value) generateCredentials();" required>
                                    </div>

                                    <div class="col-12 col-md-4">
                                        <label for="empCodeNum" class="form-label">Employee Code / ID</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" placeholder="e.g. EMP-105" name="empCodeNum" id="empCodeNum" required>
                                            <button type="button" onclick="generateCredentials()" class="btn btn-light border" title="Generate Code"><i class="bi bi-arrow-repeat"></i></button>
                                        </div>
                                    </div>

                                    <div class="col-12 col-md-4">
                                        <label for="empLoginPass" class="form-label">Temporary Login Password</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" placeholder="Temporary password..." name="empLoginPass" id="empLoginPass" required>
                                            <button type="button" onclick="generateCredentials()" class="btn btn-light border" title="Generate Password"><i class="bi bi-key"></i></button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Section 3: Personal Details -->
                                <h6 class="font-heading fw-bold text-primary mb-3">
                                    <i class="bi bi-person me-1"></i>3. Personal Information
                                </h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-12 col-md-6">
                                        <label for="empFirstName" class="form-label">First Name</label>
                                        <input type="text" class="form-control" placeholder="First Name..." name="empFirstName" id="empFirstName" required>
                                    </div>

                                    <div class="col-12 col-md-6">
                                        <label for="empLastName" class="form-label">Last Name</label>
                                        <input type="text" class="form-control" placeholder="Last Name..." name="empLastName" id="empLastName" required>
                                    </div>

                                    <div class="col-12 col-md-4">
                                        <label for="empDoB" class="form-label">Date of Birth</label>
                                        <input type="date" class="form-control" name="empDoB" id="empDoB" required>
                                    </div>

                                    <div class="col-12 col-md-4">
                                        <label for="empBloodGroup" class="form-label">Blood Group</label>
                                        <select class="form-select" name="empBloodGroup" id="empBloodGroup" required>
                                            <option value="">Select Blood Group...</option>
                                            <?php
                                            if ($bloodResult && ($bloodResult instanceof mysqli_result || is_object($bloodResult))) {
                                                while ($bloodRow = mysqli_fetch_array($bloodResult)) {
                                                    echo "<option value='".$bloodRow['bId']."'>".htmlspecialchars($bloodRow['bName'])."</option>";
                                                }
                                            }
                                            ?>
                                        </select>
                                    </div>

                                    <div class="col-12 col-md-4">
                                        <label for="empGender" class="form-label">Gender</label>
                                        <select class="form-select" name="empGender" id="empGender" required>
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Section 4: Contact Details -->
                                <h6 class="font-heading fw-bold text-primary mb-3">
                                    <i class="bi bi-telephone me-1"></i>4. Contact & Address
                                </h6>
                                <div class="row g-3 mb-4">
                                    <div class="col-12 col-md-6">
                                        <label for="empPhoneNumPersonal" class="form-label">Personal Phone Number</label>
                                        <input type="text" class="form-control" placeholder="Personal phone number..." name="empPhoneNumPersonal" id="empPhoneNumPersonal" required>
                                    </div>

                                    <div class="col-12 col-md-6">
                                        <label for="empPhoneNumOffice" class="form-label">Office Phone Number</label>
                                        <input type="text" class="form-control" placeholder="Office extension / phone..." name="empPhoneNumOffice" id="empPhoneNumOffice" required>
                                    </div>

                                    <div class="col-12 col-md-6">
                                        <label for="empParmanentAddress" class="form-label">Permanent Address</label>
                                        <textarea class="form-control" rows="2" placeholder="Permanent residence address..." name="empParmanentAddress" id="empParmanentAddress" required></textarea>
                                    </div>

                                    <div class="col-12 col-md-6">
                                        <label for="empPresentAddress" class="form-label">Present Address</label>
                                        <textarea class="form-control" rows="2" placeholder="Current living address..." name="empPresentAddress" id="empPresentAddress" required></textarea>
                                    </div>
                                </div>

                                <div class="pt-3 border-top d-flex justify-content-end gap-2">
                                    <a href="ListEmployee.php" class="btn btn-light border px-4 font-heading">Cancel</a>
                                    <button type="submit" name="btnSubmit" class="btn btn-primary-kuberam px-4 font-heading fw-semibold">
                                        <i class="bi bi-person-check-fill me-1"></i> Create Employee Account
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include("includes/footer.php"); ?>