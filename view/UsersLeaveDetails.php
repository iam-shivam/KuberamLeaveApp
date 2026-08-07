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

$pageTitle = "Kuberam Infotech | Employee Leave History";
$pageHeaderTitle = "User Leave History & Summary";
$assetPath = "../assets/";
include("includes/header.php");

$applicantUserCodeNumber = isset($_GET['cat']) ? $_GET['cat'] : null;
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
                            <i class="bi bi-clock-history text-primary me-2"></i>
                            <?php echo $applicantUserCodeNumber ? "Leave History for Employee: ".htmlspecialchars($applicantUserCodeNumber) : "Employee Leave History"; ?>
                        </h5>
                        <small class="text-muted">Chronological record of approved leave requests</small>
                    </div>

                    <a href="ListEmployee.php" class="btn btn-light border btn-sm font-heading">
                        <i class="bi bi-people me-1"></i> Back to Employee Directory
                    </a>
                </div>

                <div class="card-body-modern p-0">
                    <div class="table-responsive-modern">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th>Leave From</th>
                                    <th>Leave To</th>
                                    <th>Duration</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if (isset($applicantUserCodeNumber)) {
                                    $objEmployee = new Employee();
                                    $result = $objEmployee->getAllleaveHistoryForOneUser($applicantUserCodeNumber);
                                    $rowCount = 0;
                                    
                                    if ($result && mysqli_num_rows($result) > 0) {
                                        while ($row = mysqli_fetch_array($result)) {
                                            $rowCount++;
                                        ?>
                                            <tr>
                                                <td class="fw-semibold">
                                                    <i class="bi bi-calendar-event me-2 text-primary"></i><?php echo htmlspecialchars($row['lLeaveFromDate']); ?>
                                                </td>
                                                <td class="fw-semibold">
                                                    <i class="bi bi-calendar-check me-2 text-success"></i><?php echo htmlspecialchars($row['lLeaveToDate']); ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1"><?php echo htmlspecialchars($row['lTotalLeaveDays']); ?> Days</span>
                                                </td>
                                                <td>
                                                    <span class="badge-status approved">Approved</span>
                                                </td>
                                            </tr>
                                        <?php
                                        }
                                    } else {
                                        ?>
                                        <tr>
                                            <td colspan="4" class="p-0">
                                                <div class="empty-state">
                                                    <i class="bi bi-calendar-x empty-state-icon"></i>
                                                    <div class="empty-state-title">No Leave History</div>
                                                    <div class="empty-state-desc">This employee has not taken any leaves using this system yet.</div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php
                                    }
                                } else {
                                    ?>
                                    <tr>
                                        <td colspan="4" class="p-0">
                                            <div class="empty-state">
                                                <i class="bi bi-person-bounding-box empty-state-icon"></i>
                                                <div class="empty-state-title">Select an Employee</div>
                                                <div class="empty-state-desc">Please <a href="ListEmployee.php" class="text-primary fw-semibold">return to Employee Directory</a> and select an employee code to view their leave details.</div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include("includes/footer.php"); ?>