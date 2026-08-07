<?php 
include("../model/LeaveApplicationModel.php"); 

if (!isset($_SESSION['officeUserName'])) {
    header("Location: ../index.php");
    exit();
}

if ($_SESSION['empType'] != 1 && $_SESSION['empType'] != 2) {
    header("Location: LeaveApplication.php");
    exit();
}

$pageTitle = "Kuberam Infotech | Recommended Leave Applications";
$pageHeaderTitle = "Final Leave Approvals";
$assetPath = "../assets/";
include("includes/header.php");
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
                            <i class="bi bi-patch-check-fill text-warning me-2"></i>Recommended Applications for Final Decision
                        </h5>
                        <small class="text-muted">Grant final approval or decline recommended leave requests</small>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <button type="button" onclick="exportTableToCSV('recommended-table', 'kuberam_recommended_leave_applications.csv')" class="btn btn-outline-secondary btn-sm font-heading d-inline-flex align-items-center gap-1">
                            <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
                        </button>
                        <div class="input-group input-group-sm" style="max-width: 240px;">
                            <span class="input-group-text bg-body-tertiary border-end-0 text-muted">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" class="form-control border-start-0" placeholder="Search applicant..." data-table-search="recommended-table">
                        </div>
                    </div>
                </div>

                <div class="card-body-modern p-0">
                    <?php
                    if (isset($_SESSION['livApplicationDetailsForOneUserId'])) {
                        $applicantUserId = $_SESSION['livApplicationDetailsForOneUserId'];
                        $applicantUserCodeNumber = $_SESSION['livApplicationDetailsForOneUserCode'];
                        unset($_SESSION['livApplicationDetailsForOneUserId']);
                        unset($_SESSION['livApplicationDetailsForOneUserCode']);
                        ?>
                        
                        <div class="p-3 bg-body-tertiary border-bottom">
                            <h6 class="fw-bold mb-2 text-primary">
                                <i class="bi bi-clock-history me-1"></i>Applicant History (Code: <?php echo htmlspecialchars($applicantUserCodeNumber); ?>)
                            </h6>
                            <div class="small text-muted mb-3">
                                <?php
                                $objLeaveApp = new LeaveApplication();
                                $livHistory = $objLeaveApp->getAllleaveHistory($applicantUserCodeNumber);
                                while ($historyForLeave = mysqli_fetch_array($livHistory)) {
                                    echo "<div class='mb-1'><i class='bi bi-calendar-check text-success me-1'></i> Leave from <strong>".$historyForLeave['lLeaveFromDate']."</strong> to <strong>".$historyForLeave['lLeaveToDate']."</strong> (Total: ".$historyForLeave['lTotalLeaveDays']." days)</div>";
                                }
                                ?>
                            </div>

                            <form role="form" action="../controller/LeaveApplicationController.php" method="post">
                                <?php if (function_exists('renderCsrfField')) renderCsrfField(); ?>

                                <div class="table-responsive-modern mb-3" style="max-width: 600px;">
                                    <table class="table-modern">
                                        <thead>
                                            <tr>
                                                <th>Leave Type</th>
                                                <th>CL</th>
                                                <th>SL</th>
                                                <th>EL</th>
                                                <th>ML</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td class="fw-semibold">Leave Due</td>
                                                <td><?php echo $objLeaveApp->leaveDue($applicantUserCodeNumber, 1); ?></td>
                                                <td><?php echo $objLeaveApp->leaveDue($applicantUserCodeNumber, 2); ?></td>
                                                <td><?php echo $objLeaveApp->leaveDue($applicantUserCodeNumber, 3); ?></td>
                                                <td><?php echo $objLeaveApp->leaveDue($applicantUserCodeNumber, 4); ?></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="p-3 border rounded-3 bg-surface" style="max-width: 600px;">
                                    <h6 class="fw-bold mb-3">Modify Terms Before Approval</h6>
                                    <div class="mb-3">
                                        <label class="form-label">Select Leave Type</label>
                                        <div class="d-flex flex-wrap gap-3">
                                            <?php
                                            $singleResult = $objLeaveApp->getLeaveType();
                                            while ($empResult = mysqli_fetch_array($singleResult)) {
                                            ?>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="userLeaveType" id="rlt-<?php echo $empResult['lId']; ?>" value="<?php echo $empResult['lId']; ?>">
                                                    <label class="form-check-label small" for="rlt-<?php echo $empResult['lId']; ?>"><?php echo $empResult['lType']; ?></label>
                                                </div>
                                            <?php } ?>
                                        </div>
                                    </div>

                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <label class="form-label">Leave From</label>
                                            <input type="date" class="form-control" name="userLeaveFrom" required>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label">Leave To</label>
                                            <input type="date" class="form-control" name="userLeaveTo" required>
                                        </div>
                                    </div>

                                    <button type="submit" value="<?php echo $applicantUserId; ?>" name="btnUserLeaveApplicationUpdate" class="btn btn-success btn-sm font-heading fw-semibold">
                                        <i class="bi bi-save me-1"></i> Update Terms
                                    </button>
                                </div>
                            </form>
                        </div>
                    <?php } ?>

                    <!-- Recommended Applications List Table -->
                    <form role="form" action="../controller/LeaveApplicationController.php" method="post">
                        <?php if (function_exists('renderCsrfField')) renderCsrfField(); ?>

                        <div class="table-responsive-modern">
                            <table class="table-modern" id="recommended-table">
                                <thead>
                                    <tr>
                                        <th>Apply Date</th>
                                        <th>Applicant Name</th>
                                        <th>Leave Range</th>
                                        <th>Total Days</th>
                                        <th>Leave Type</th>
                                        <th>Remaining</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $objLeaveApp = new LeaveApplication();
                                    $result = $objLeaveApp->getRecomandedApplication();
                                    $rowCount = 0;
                                    while ($row = mysqli_fetch_array($result)) {
                                        $rowCount++;
                                    ?>
                                        <tr>
                                            <td class="text-muted small">
                                                <i class="bi bi-calendar-event me-1"></i><?php echo htmlspecialchars($row['lApplyDate']); ?>
                                            </td>
                                            <td>
                                                <div class="fw-semibold"><?php echo htmlspecialchars($row['eFirstName']." ".$row['eLastName']); ?></div>
                                            </td>
                                            <td>
                                                <small class="fw-medium"><?php echo htmlspecialchars($row['lLeaveFromDate']); ?> to <?php echo htmlspecialchars($row['lLeaveToDate']); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary-subtle text-body rounded-pill"><?php echo htmlspecialchars($row['lTotalLeaveDays']); ?> Days</span>
                                            </td>
                                            <td>
                                                <span class="badge-status recommended"><?php echo htmlspecialchars($row['lType']); ?></span>
                                            </td>
                                            <td>
                                                <span class="fw-semibold text-primary"><?php echo htmlspecialchars($row['lTotalLeaveDaysRemain']); ?> Days</span>
                                            </td>
                                            <td class="text-end">
                                                <div class="btn-group btn-group-sm">
                                                    <button type="submit" value="<?php echo $row['lId']; ?>" name="btnApproved" class="btn btn-success d-inline-flex align-items-center gap-1">
                                                        <i class="bi bi-check-circle-fill"></i> Approve
                                                    </button>
                                                    <button type="submit" value="<?php echo $row['lId']; ?>" name="btnApplicationDetailsBeforeApprove" class="btn btn-light border d-inline-flex align-items-center gap-1">
                                                        <i class="bi bi-info-circle"></i> Details
                                                    </button>
                                                    <button type="submit" value="<?php echo $row['lId']; ?>" name="btnNotApproved" class="btn btn-danger d-inline-flex align-items-center gap-1" data-confirm="Are you sure you want to decline this leave application?">
                                                        <i class="bi bi-x-circle-fill"></i> Decline
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php } ?>

                                    <?php if ($rowCount == 0): ?>
                                        <tr>
                                            <td colspan="7" class="p-0">
                                                <div class="empty-state">
                                                    <i class="bi bi-check-all empty-state-icon"></i>
                                                    <div class="empty-state-title">No Recommended Applications</div>
                                                    <div class="empty-state-desc">There are no recommended leave applications waiting for final approval.</div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include("includes/footer.php"); ?>