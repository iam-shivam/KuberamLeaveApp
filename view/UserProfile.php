<?php 
include_once("../model/UserModel.php"); 
include_once("../model/LeaveCreditModel.php");

if (!isset($_SESSION['officeUserName'])) {
    header("Location: ../index.php");
    exit();
}

$userCode = isset($_SESSION['officeUserCode']) ? $_SESSION['officeUserCode'] : (isset($_SESSION['officeUserName']) ? $_SESSION['officeUserName'] : '');
$empType = isset($_SESSION['empType']) ? intval($_SESSION['empType']) : 3;

$pageTitle = "Kuberam Infotech | " . ($empType == 1 ? "Administrator Profile" : ($empType == 2 ? "Manager Profile" : "User Profile"));
$pageHeaderTitle = ($empType == 1 ? "System Administrator Profile" : ($empType == 2 ? "Manager / HR Profile" : "Employee Profile & Settings"));
$assetPath = "../assets/";
include("includes/header.php");

$objUser = new User();
$resultForUser = $objUser->getUserInformation();
$userData = mysqli_fetch_array($resultForUser);

// Fetch Sick & Annual leave balances from LeaveCreditModel
$objCredit = new LeaveCreditModel();
$sickSummary = $objCredit->getBalanceSummary($userCode, 1);
$annualSummary = $objCredit->getBalanceSummary($userCode, 2);
?>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content">
            <!-- Profile Hero Header -->
            <div class="card-modern mb-4 <?php echo ($empType == 1) ? 'border-primary shadow-sm' : ''; ?>">
                <div class="card-body-modern p-4">
                    <div class="d-flex flex-column flex-sm-row align-items-center gap-4">
                        <div class="position-relative">
                            <div class="<?php echo ($empType == 1) ? 'bg-gradient text-white bg-primary' : (($empType == 2) ? 'bg-indigo text-white' : 'bg-primary text-white'); ?> rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm flex-shrink-0" style="width: 86px; height: 86px; font-size: 2.4rem;">
                                <?php echo strtoupper(substr($_SESSION['officeUserName'], 0, 1)); ?>
                            </div>
                            <?php if ($empType == 1): ?>
                                <span class="position-absolute bottom-0 end-0 bg-warning text-dark p-1.5 rounded-circle shadow-sm" title="System Administrator">
                                    <i class="bi bi-shield-fill-check fs-6"></i>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="text-center text-sm-start flex-grow-1">
                            <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-sm-start gap-2 mb-1">
                                <h4 class="font-heading fw-bold m-0"><?php echo htmlspecialchars($userData['eFirstName']." ".$userData['eLastName']); ?></h4>
                                <?php if ($empType == 1): ?>
                                    <span class="badge bg-warning text-dark fw-bold rounded-pill px-3 py-1 font-heading">
                                        <i class="bi bi-shield-lock-fill me-1"></i> System Administrator
                                    </span>
                                <?php elseif ($empType == 2): ?>
                                    <span class="badge bg-indigo text-white fw-bold rounded-pill px-3 py-1 font-heading">
                                        <i class="bi bi-person-gear me-1"></i> Manager / HR
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 font-heading">
                                        <i class="bi bi-person-fill me-1"></i> Employee Profile
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-sm-start gap-2 mb-2">
                                <span class="badge bg-secondary-subtle text-body rounded-pill px-3 py-1"><?php echo htmlspecialchars($userData['desiDesignationName']); ?></span>
                                <span class="badge bg-secondary-subtle text-body rounded-pill px-3 py-1"><?php echo htmlspecialchars($userData['dptName']); ?></span>
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-sm-start gap-3 small text-muted">
                                <div><i class="bi bi-person-vcard me-1 text-primary"></i>Code: <strong><?php echo htmlspecialchars($userData['eEmployeeCodeNumber']); ?></strong></div>
                                <div><i class="bi bi-envelope me-1 text-primary"></i>Email: <strong><?php echo htmlspecialchars($userData['eEmailAddress']); ?></strong></div>
                                <div><i class="bi bi-clock-history me-1 text-primary"></i>Last Login: <strong><?php echo htmlspecialchars($userData['eLastLogin'] ?? 'Recent'); ?></strong></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($empType == 1 || $empType == 2): ?>
                <!-- Administrator Quick Control & Privilege Panel (Distinct Admin Section) -->
                <div class="row g-4 mb-4">
                    <div class="col-12 col-md-6">
                        <div class="card-modern h-100 border-primary border-opacity-25">
                            <div class="card-header-modern bg-body-tertiary">
                                <h5 class="m-0 font-heading fw-bold fs-6">
                                    <i class="bi bi-shield-check text-primary me-2"></i>Administrator Privileges & Controls
                                </h5>
                            </div>
                            <div class="card-body-modern">
                                <p class="small text-muted mb-3">You have elevated administrative privileges on the Kuberam Infotech Leave Management System.</p>
                                <div class="row g-2">
                                    <?php if ($empType == 1): ?>
                                        <div class="col-6">
                                            <a href="SystemSettings.php" class="btn btn-outline-primary btn-sm w-100 p-2 text-start d-flex align-items-center gap-2">
                                                <i class="bi bi-gear-fill fs-5"></i>
                                                <div>
                                                    <div class="fw-semibold">System Settings</div>
                                                    <small class="text-muted" style="font-size: 0.7rem;">Monthly credits & caps</small>
                                                </div>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <div class="col-6">
                                        <a href="ManageCredits.php" class="btn btn-outline-primary btn-sm w-100 p-2 text-start d-flex align-items-center gap-2">
                                            <i class="bi bi-plus-circle-fill fs-5"></i>
                                            <div>
                                                <div class="fw-semibold">Credit Control</div>
                                                <small class="text-muted" style="font-size: 0.7rem;">Add/remove credits</small>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-6">
                                        <a href="ListEmployee.php" class="btn btn-outline-primary btn-sm w-100 p-2 text-start d-flex align-items-center gap-2">
                                            <i class="bi bi-people-fill fs-5"></i>
                                            <div>
                                                <div class="fw-semibold">Employee Directory</div>
                                                <small class="text-muted" style="font-size: 0.7rem;">Manage staff accounts</small>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="col-6">
                                        <a href="LeaveLedger.php" class="btn btn-outline-primary btn-sm w-100 p-2 text-start d-flex align-items-center gap-2">
                                            <i class="bi bi-journal-text fs-5"></i>
                                            <div>
                                                <div class="fw-semibold">Audit Ledger</div>
                                                <small class="text-muted" style="font-size: 0.7rem;">Immutable log history</small>
                                            </div>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="card-modern h-100">
                            <div class="card-header-modern bg-body-tertiary">
                                <h5 class="m-0 font-heading fw-bold fs-6">
                                    <i class="bi bi-pie-chart-fill text-primary me-2"></i>My Leave Quota Overview
                                </h5>
                            </div>
                            <div class="card-body-modern p-0">
                                <div class="table-responsive-modern">
                                    <table class="table-modern">
                                        <thead>
                                            <tr>
                                                <th>Leave Category</th>
                                                <th>Total Credited</th>
                                                <th>Used</th>
                                                <th>Reserved</th>
                                                <th>Available</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td class="fw-bold text-warning"><i class="bi bi-bandaid-fill me-1"></i>Sick Leave</td>
                                                <td><?php echo number_format($sickSummary['total_credited'], 1); ?> Days</td>
                                                <td><?php echo number_format($sickSummary['used_days'], 1); ?> Days</td>
                                                <td><?php echo number_format($sickSummary['reserved_balance'], 1); ?> Days</td>
                                                <td class="fw-bold text-success"><?php echo number_format($sickSummary['available_balance'], 1); ?> Days</td>
                                            </tr>
                                            <tr>
                                                <td class="fw-bold text-primary"><i class="bi bi-calendar-check-fill me-1"></i>Annual Leave</td>
                                                <td><?php echo number_format($annualSummary['total_credited'], 1); ?> Days</td>
                                                <td><?php echo number_format($annualSummary['used_days'], 1); ?> Days</td>
                                                <td><?php echo number_format($annualSummary['reserved_balance'], 1); ?> Days</td>
                                                <td class="fw-bold text-success"><?php echo number_format($annualSummary['available_balance'], 1); ?> Days</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <?php if ($empType == 3): ?>
                    <!-- Employee Only Leave Quota Table -->
                    <div class="col-12 col-xl-6">
                        <div class="card-modern h-100">
                            <div class="card-header-modern">
                                <h5 class="m-0 font-heading fw-bold fs-6">
                                    <i class="bi bi-pie-chart-fill text-primary me-2"></i>My Leave Quota Overview
                                </h5>
                            </div>
                            <div class="card-body-modern p-0">
                                <div class="table-responsive-modern">
                                    <table class="table-modern">
                                        <thead>
                                            <tr>
                                                <th>Leave Category</th>
                                                <th>Total Credited</th>
                                                <th>Used</th>
                                                <th>Reserved</th>
                                                <th>Available</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td class="fw-bold text-warning"><i class="bi bi-bandaid-fill me-1"></i>Sick Leave</td>
                                                <td><?php echo number_format($sickSummary['total_credited'], 1); ?> Days</td>
                                                <td><?php echo number_format($sickSummary['used_days'], 1); ?> Days</td>
                                                <td><?php echo number_format($sickSummary['reserved_balance'], 1); ?> Days</td>
                                                <td class="fw-bold text-success"><?php echo number_format($sickSummary['available_balance'], 1); ?> Days</td>
                                            </tr>
                                            <tr>
                                                <td class="fw-bold text-primary"><i class="bi bi-calendar-check-fill me-1"></i>Annual Leave</td>
                                                <td><?php echo number_format($annualSummary['total_credited'], 1); ?> Days</td>
                                                <td><?php echo number_format($annualSummary['used_days'], 1); ?> Days</td>
                                                <td><?php echo number_format($annualSummary['reserved_balance'], 1); ?> Days</td>
                                                <td class="fw-bold text-success"><?php echo number_format($annualSummary['available_balance'], 1); ?> Days</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Personal Information & Update Form -->
                <div class="col-12 <?php echo ($empType == 1 || $empType == 2) ? 'col-xl-12' : 'col-xl-6'; ?>">
                    <div class="card-modern h-100">
                        <div class="card-header-modern">
                            <h5 class="m-0 font-heading fw-bold fs-6">
                                <i class="bi bi-shield-lock-fill text-primary me-2"></i>Update Personal Details & Security
                            </h5>
                        </div>
                        <div class="card-body-modern">
                            <?php if (isset($_SESSION['UserInfoUpdated'])): ?>
                                <?php if ($_SESSION['UserInfoUpdated'] == 1): ?>
                                    <div class="alert alert-success border-0 small rounded-3 mb-3">
                                        <i class="bi bi-check-circle-fill me-1"></i> Profile updated successfully!
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-danger border-0 small rounded-3 mb-3">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i> Update failed. Please try again.
                                    </div>
                                <?php endif; ?>
                                <?php unset($_SESSION['UserInfoUpdated']); ?>
                            <?php endif; ?>

                            <form role="form" action="../controller/UserController.php" method="post">
                                <div class="row g-3 mb-3">
                                    <div class="col-6 col-md-3">
                                        <label class="form-label text-muted">Gender</label>
                                        <div class="fw-semibold"><?php echo htmlspecialchars($userData['eGender']); ?></div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label text-muted">Blood Group</label>
                                        <div class="fw-semibold text-danger"><i class="bi bi-droplet-fill me-1"></i><?php echo htmlspecialchars($userData['bName']); ?></div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label text-muted">Date of Birth</label>
                                        <div class="fw-semibold"><?php echo htmlspecialchars($userData['eDateOfBirth']); ?></div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label text-muted">Office Phone</label>
                                        <div class="fw-semibold"><?php echo htmlspecialchars($userData['ePhoneNumberOffice']); ?></div>
                                    </div>
                                </div>

                                <hr class="my-3 opacity-25">

                                <div class="row g-3 mb-3">
                                    <div class="col-12 col-md-6">
                                        <label for="userPersonalPhoneNumber" class="form-label">Personal Phone Number</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($userData['ePhoneNumberPersonal']); ?>" name="userPersonalPhoneNumber" id="userPersonalPhoneNumber" required>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="userPresentAddress" class="form-label">Present Address</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($userData['ePresentAddress']); ?>" name="userPresentAddress" id="userPresentAddress" required>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label for="userPassword" class="form-label">Account Password</label>
                                    <input type="password" class="form-control" value="<?php echo htmlspecialchars($userData['ePassword']); ?>" name="userPassword" id="userPassword" required>
                                </div>

                                <button type="submit" name="btnUserInfoUpdate" class="btn btn-primary-kuberam py-2.5 px-4 font-heading fw-semibold">
                                    <i class="bi bi-save me-1"></i> Save Profile Changes
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include("includes/footer.php"); ?>