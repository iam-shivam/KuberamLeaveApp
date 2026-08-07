<?php
include_once("../model/LeaveCreditModel.php");
include_once("../model/EmployeeModel.php");

if (!isset($_SESSION['officeUserName'])) {
    header("Location: ../index.php");
    exit();
}

$empType = isset($_SESSION['empType']) ? intval($_SESSION['empType']) : 3;
if ($empType != 1 && $empType != 2) {
    header("Location: LeaveApplication.php");
    exit();
}

$pageTitle = "Kuberam Infotech | Manage Leave Credits";
$pageHeaderTitle = "Leave Credit Management";
$assetPath = "../assets/";
include("includes/header.php");

$objEmp = new Employee();
$employeesRes = $objEmp->getAllEmp();
?>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content">
            <div class="row justify-content-center">
                <div class="col-12 col-lg-8">
                    <div class="card-modern mb-4">
                        <div class="card-header-modern">
                            <h5 class="m-0 font-heading fw-bold">
                                <i class="bi bi-plus-circle-fill text-primary me-2"></i>Add or Adjust Leave Credits
                            </h5>
                            <small class="text-muted">Manually grant Annual Leave or Sick Leave credits to employees with audit remarks</small>
                        </div>
                        <div class="card-body-modern">
                            <?php if (isset($_SESSION['creditSuccess'])): ?>
                                <div class="alert alert-success border-0 rounded-3 p-3 mb-3 d-flex align-items-center gap-2">
                                    <i class="bi bi-check-circle-fill fs-5"></i>
                                    <div><?php echo htmlspecialchars($_SESSION['creditSuccess']); unset($_SESSION['creditSuccess']); ?></div>
                                </div>
                            <?php endif; ?>

                            <?php if (isset($_SESSION['creditError'])): ?>
                                <div class="alert alert-danger border-0 rounded-3 p-3 mb-3 d-flex align-items-center gap-2">
                                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                                    <div><?php echo htmlspecialchars($_SESSION['creditError']); unset($_SESSION['creditError']); ?></div>
                                </div>
                            <?php endif; ?>

                            <form action="../controller/LeaveCreditController.php" method="post">
                                <div class="mb-3">
                                    <label for="empCode" class="form-label font-heading fw-semibold">Select Employee</label>
                                    <select name="empCode" id="empCode" class="form-select" required>
                                        <option value="">-- Choose Employee --</option>
                                        <?php
                                        if ($employeesRes) {
                                            while ($empRow = mysqli_fetch_array($employeesRes)) {
                                                echo "<option value='" . htmlspecialchars($empRow['eEmployeeCodeNumber']) . "'>" . htmlspecialchars($empRow['eFirstName'] . " " . $empRow['eLastName'] . " (" . $empRow['eEmployeeCodeNumber'] . ")") . "</option>";
                                            }
                                        }
                                        ?>
                                    </select>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-12 col-md-6">
                                        <label for="leaveTypeId" class="form-label font-heading fw-semibold">Leave Type</label>
                                        <select name="leaveTypeId" id="leaveTypeId" class="form-select" required>
                                            <option value="2" selected>Annual Leave</option>
                                            <option value="1">Sick Leave</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="actionType" class="form-label font-heading fw-semibold">Action</label>
                                        <select name="actionType" id="actionType" class="form-select" required>
                                            <option value="ADD">Add Credits (+)</option>
                                            <option value="DEDUCT">Deduct Credits (-)</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="days" class="form-label font-heading fw-semibold">Number of Days</label>
                                    <input type="number" step="0.5" min="0.5" name="days" id="days" class="form-control" placeholder="e.g. 5.0 or 10.0" required>
                                </div>

                                <div class="mb-4">
                                    <label for="reason" class="form-label font-heading fw-semibold">Reason / Audit Remarks</label>
                                    <textarea name="reason" id="reason" rows="3" class="form-control" placeholder="e.g. Yearly Allocation, Performance Reward, Manual Adjustment" required></textarea>
                                </div>

                                <button type="submit" name="btnAddCredit" class="btn btn-primary-kuberam py-2.5 px-4 font-heading fw-semibold">
                                    <i class="bi bi-check-lg me-1"></i> Apply Credit Adjustment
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
