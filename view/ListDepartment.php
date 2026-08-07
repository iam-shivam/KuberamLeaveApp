<?php 
include("../model/DepartmentModel.php"); 

if (!isset($_SESSION['officeUserName'])) {
    header("Location: ../index.php");
    exit();
}

if ($_SESSION['empType'] != 1) {
    header("Location: LeaveApplication.php");
    exit();
}

$pageTitle = "Kuberam Infotech | Department Directory";
$pageHeaderTitle = "Department Management";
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
                            <i class="bi bi-building-fill text-primary me-2"></i>Company Departments
                        </h5>
                        <small class="text-muted">List of active organizational departments</small>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <a href="AddDepartment.php" class="btn btn-primary-kuberam btn-sm font-heading d-inline-flex align-items-center gap-1">
                            <i class="bi bi-plus-circle-fill"></i> Add Department
                        </a>
                    </div>
                </div>

                <div class="card-body-modern p-0">
                    <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
                        <div class="input-group input-group-sm" style="max-width: 280px;">
                            <span class="input-group-text bg-body-tertiary border-end-0 text-muted">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" class="form-control border-start-0" placeholder="Filter departments..." data-table-search="department-table">
                        </div>
                    </div>

                    <div class="table-responsive-modern">
                        <table class="table-modern" id="department-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Department Name</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $objDepartment = new Department();
                                $result = $objDepartment->getAllDpt("ASC");
                                $rowCount = 0;
                                while ($row = mysqli_fetch_array($result)) {
                                    $rowCount++;
                                ?>
                                    <tr>
                                        <td class="text-muted fw-semibold">#<?php echo htmlspecialchars($row['dptId']); ?></td>
                                        <td class="fw-bold text-primary">
                                            <i class="bi bi-building me-2"></i><?php echo htmlspecialchars($row['dptName']); ?>
                                        </td>
                                        <td>
                                            <span class="badge-status approved">Active</span>
                                        </td>
                                    </tr>
                                <?php } ?>

                                <?php if ($rowCount == 0): ?>
                                    <tr>
                                        <td colspan="3" class="p-0">
                                            <div class="empty-state">
                                                <i class="bi bi-building empty-state-icon"></i>
                                                <div class="empty-state-title">No Departments Found</div>
                                                <div class="empty-state-desc">No organizational departments are registered yet.</div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include("includes/footer.php"); ?>
