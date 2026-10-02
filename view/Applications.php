<?php 
include("../model/LeaveApplicationModel.php"); 
require_once("includes/security.php");

checkPermission('leave.recommend');
$actingEmployeeCode = (string) $_SESSION['officeUserCode'];

$pageTitle = "Kuberam Infotech | Pending Leave Applications";
$pageHeaderTitle = "Pending Applications Approval";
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
                            <i class="bi bi-file-earmark-text-fill text-primary me-2"></i>Applications for Recommendation
                        </h5>
                        <small class="text-muted">Review employee leave requests and perform initial recommendation</small>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <button type="button" onclick="exportTableToCSV('applications-table', 'kuberam_pending_leave_applications.csv')" class="btn btn-outline-secondary btn-sm font-heading d-inline-flex align-items-center gap-1">
                            <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
                        </button>
                        <div class="input-group input-group-sm" style="max-width: 240px;">
                            <span class="input-group-text bg-body-tertiary border-end-0 text-muted">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" class="form-control border-start-0" placeholder="Search applicant..." data-table-search="applications-table">
                        </div>
                    </div>
                </div>

                <div class="card-body-modern p-0">
                    <?php
                    if (isset($_SESSION['livApplicationDetailsForOneUserId'])
                        && isset($_SESSION['livApplicationDetailsForOneUserCode'])
                        && canAccessEmployeeInScope($_SESSION['livApplicationDetailsForOneUserCode'], 'leave.recommend', false)) {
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
                                    echo "<div class='mb-1'><i class='bi bi-calendar-check text-success me-1'></i> On leave from <strong>".$historyForLeave['lLeaveFromDate']."</strong> to <strong>".$historyForLeave['lLeaveToDate']."</strong> (Total: ".$historyForLeave['lTotalLeaveDays']." days)</div>";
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
                                    <h6 class="fw-bold mb-3">Modify Leave Terms</h6>
                                    <div class="mb-3">
                                        <label class="form-label">Select Leave Type</label>
                                        <div class="d-flex flex-wrap gap-3">
                                            <?php
                                            $singleResult = $objLeaveApp->getLeaveType();
                                            while ($empResult = mysqli_fetch_array($singleResult)) {
                                            ?>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="userLeaveType" id="olt-<?php echo $empResult['lId']; ?>" value="<?php echo $empResult['lId']; ?>">
                                                    <label class="form-check-label small" for="olt-<?php echo $empResult['lId']; ?>"><?php echo $empResult['lType']; ?></label>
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

                    <!-- Applications List Table -->
                    <form role="form" action="../controller/LeaveApplicationController.php" method="post">
                        <?php if (function_exists('renderCsrfField')) renderCsrfField(); ?>

                        <div class="table-responsive-modern">
                            <table class="table-modern" id="applications-table">
                                <thead>
                                    <tr>
                                        <th>Apply Date</th>
                                        <th>Applicant Details</th>
                                        <th>Duration</th>
                                        <th>Total Days</th>
                                        <th>Leave Type</th>
                                        <th>Remaining</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $objLeaveApp = new LeaveApplication();
                                    $result = $objLeaveApp->getLeaveForRecomandation($actingEmployeeCode);
                                    $rowCount = 0;
                                    $applicationsList = [];
                                    while ($row = mysqli_fetch_array($result)) {
                                        $rowCount++;
                                        $applicationsList[] = $row;
                                    ?>
                                        <tr>
                                            <td class="text-muted small">
                                                <i class="bi bi-calendar-event me-1"></i><?php echo htmlspecialchars($row['lApplyDate']); ?>
                                            </td>
                                            <td>
                                                <div class="fw-semibold"><?php echo htmlspecialchars($row['eFirstName']." ".$row['eLastName']); ?></div>
                                                <small class="text-muted">Code: <?php echo htmlspecialchars($row['lEmployeeCodeNumberWhoApply']); ?></small>
                                            </td>
                                            <td>
                                                <small class="fw-medium"><?php echo htmlspecialchars($row['lLeaveFromDate']); ?> to <?php echo htmlspecialchars($row['lLeaveToDate']); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary-subtle text-body rounded-pill"><?php echo htmlspecialchars($row['lTotalLeaveDays']); ?> Days</span>
                                            </td>
                                            <td>
                                                <span class="badge-status info"><?php echo htmlspecialchars($row['lType']); ?></span>
                                            </td>
                                            <td>
                                                <span class="fw-semibold text-primary"><?php echo htmlspecialchars($row['lTotalLeaveDaysRemain']); ?> Days</span>
                                            </td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-sm btn-outline-primary rounded-3" data-bs-toggle="modal" data-bs-target="#leaveAppModal_<?php echo $row['lId']; ?>">
                                                    <i class="bi bi-eye me-1"></i> View
                                                </button>
                                            </td>
                                        </tr>
                                    <?php } ?>

                                    <?php if ($rowCount == 0): ?>
                                        <tr>
                                            <td colspan="7" class="p-0">
                                                <div class="empty-state">
                                                    <i class="bi bi-inbox empty-state-icon"></i>
                                                    <div class="empty-state-title">No Applications Pending</div>
                                                    <div class="empty-state-desc">There are currently no leave applications awaiting your recommendation.</div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </form>

                    <!-- Leave Modals Rendered Outside Table DOM -->
                    <?php 
                    if (!empty($applicationsList)) {
                        foreach ($applicationsList as $row) {
                            $appRow = $row;
                            include("includes/leave-details-modal.php");
                        }
                    }
                    ?>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include("includes/footer.php"); ?>
