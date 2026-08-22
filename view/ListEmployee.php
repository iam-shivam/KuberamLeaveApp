<?php 
include_once("../model/EmployeeModel.php"); 
include_once("includes/security.php");

checkPermission('employee.view');

$pageTitle = "Kuberam Infotech | Employee Directory";
$pageHeaderTitle = "Employee Directory & Management";
$assetPath = "../assets/";
include("includes/header.php");

$objEmployee = new Employee();
$dptResult = $objEmployee->getAllDptInfo();
$singleResult = $objEmployee->getAllEmp();
?>

<script>
// Filter table rows dynamically without refreshing the page
function filterEmployeeTable() {
    var dptId = document.getElementById('empDptName').value;
    var searchVal = document.getElementById('empSearch').value.toLowerCase().trim();
    var rows = document.querySelectorAll('#employee-table tbody tr');

    rows.forEach(function(row) {
        if (!row.hasAttribute('data-dept-id')) return;
        var rowDpt = row.getAttribute('data-dept-id');
        var rowText = row.textContent.toLowerCase();

        var matchesDept = (!dptId || rowDpt === dptId);
        var matchesSearch = (!searchVal || rowText.includes(searchVal));

        if (matchesDept && matchesSearch) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}
</script>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content">
            <div class="card-modern mb-4">
                <div class="card-header-modern flex-wrap gap-3">
                    <div>
                        <h5 class="m-0 font-heading fw-bold">
                            <i class="bi bi-people-fill text-primary me-2"></i>Company Employees Directory
                        </h5>
                        <small class="text-muted">Manage employee verification statuses, roles, and department allocations</small>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <button type="button" onclick="exportTableToCSV('employee-table', 'kuberam_employees_directory.csv')" class="btn btn-outline-secondary btn-sm font-heading d-inline-flex align-items-center gap-1">
                            <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
                        </button>
                        <?php if (hasPermission('employee.create')): ?>
                            <a href="AddEmployee.php" class="btn btn-primary-kuberam btn-sm d-inline-flex align-items-center gap-1 font-heading">
                                <i class="bi bi-person-plus-fill"></i> Add Employee
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card-body-modern">
                    <form role="form" action="../controller/AddEmployeeController.php" method="post">
                        <?php if (function_exists('renderCsrfField')) renderCsrfField(); ?>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-5 col-lg-4">
                                <label for="empDptName" class="form-label text-muted small fw-semibold">Filter by Department</label>
                                <select class="form-select" name="cat" id="empDptName" onchange="filterEmployeeTable()">
                                    <option value="">All Departments</option>
                                    <?php
                                    while ($row = mysqli_fetch_array($dptResult)) {
                                        echo "<option value='".$row['dptId']."'>".htmlspecialchars($row['dptName'])."</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="col-12 col-md-7 col-lg-5 ms-auto">
                                <label for="empSearch" class="form-label text-muted small fw-semibold">Search Employee</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-body-tertiary border-end-0 text-muted">
                                        <i class="bi bi-search"></i>
                                    </span>
                                    <input type="text" class="form-control border-start-0" id="empSearch" placeholder="Search by name, code, or designation..." oninput="filterEmployeeTable()">
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive-modern">
                            <table class="table-modern" id="employee-table">
                                <thead>
                                    <tr>
                                        <th>Employee Code</th>
                                        <th>Full Name</th>
                                        <th>Department</th>
                                        <th>Designation</th>
                                        <th>Status & Onboarding</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $rowCount = 0;
                                    while ($singleResult && ($empResult = mysqli_fetch_array($singleResult))) {
                                        $rowCount++;
                                    ?>
                                        <tr data-dept-id="<?php echo htmlspecialchars($empResult['eDptId'] ?? ''); ?>">
                                            <td>
                                                <a href="UsersLeaveDetails.php?cat=<?php echo htmlspecialchars($empResult['eEmployeeCodeNumber']); ?>" class="fw-bold text-decoration-none text-primary">
                                                    <i class="bi bi-person-vcard me-1"></i><?php echo htmlspecialchars($empResult['eEmployeeCodeNumber']); ?>
                                                </a>
                                            </td>
                                            <td class="fw-semibold">
                                                <?php echo htmlspecialchars($empResult['eFirstName']." ".$empResult['eLastName']); ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary-subtle text-body rounded-pill"><?php echo htmlspecialchars($empResult['dptName']); ?></span>
                                            </td>
                                            <td class="text-muted">
                                                <?php echo htmlspecialchars($empResult['desiDesignationName']); ?>
                                            </td>
                                            <td>
                                                <?php if ($empResult['eEmployeeVerification'] == 1): ?>
                                                    <span class="badge-status approved">Active</span>
                                                <?php else: ?>
                                                    <span class="badge-status pending">Pending</span>
                                                <?php endif; ?>

                                                <?php if (isset($empResult['onboarding_status']) && $empResult['onboarding_status'] === 'COMPLETED'): ?>
                                                    <span class="badge bg-success-subtle text-success rounded-pill ms-1">Onboarded</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning-subtle text-dark rounded-pill ms-1">Incomplete</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end">
                                                <div class="btn-group btn-group-sm">
                                                    <?php if ($empResult['eEmployeeVerification'] == 1): ?>
                                                        <button type="submit" value="<?php echo $empResult['eId']; ?>" name="btnVerify" class="btn btn-light border text-danger" title="Deactivate Employee">
                                                            <i class="bi bi-pause-circle-fill me-1"></i> In-Active
                                                        </button>
                                                        <?php if ($empResult['eEmpType'] == 3): ?>
                                                            <button type="submit" value="<?php echo $empResult['eId']; ?>" name="btnCoordinator" class="btn btn-outline-primary">
                                                                <i class="bi bi-person me-1"></i> Normal User
                                                            </button>
                                                        <?php elseif ($empResult['eEmpType'] == 2): ?>
                                                            <button type="submit" value="<?php echo $empResult['eId']; ?>" name="btnCoordinator" class="btn btn-primary">
                                                                <i class="bi bi-shield-check me-1"></i> Coordinator
                                                            </button>
                                                        <?php else: ?>
                                                            <button type="button" class="btn btn-secondary disabled">
                                                                <i class="bi bi-shield-lock me-1"></i> Admin
                                                            </button>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <button type="submit" value="<?php echo $empResult['eId']; ?>" name="btnVerify" class="btn btn-success">
                                                            <i class="bi bi-check-circle-fill me-1"></i> Verify & Activate
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php } ?>

                                    <?php if ($rowCount == 0): ?>
                                        <tr>
                                            <td colspan="6" class="p-0">
                                                <div class="empty-state">
                                                    <i class="bi bi-people empty-state-icon"></i>
                                                    <div class="empty-state-title">No Employees Found</div>
                                                    <div class="empty-state-desc">There are no employee records matching the selected department filter.</div>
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
