<?php 
/**
 * Kuberam Infotech - Employee Directory View
 */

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

        <main id="app-content" class="p-4">
            <!-- Header Card -->
            <div class="card border-0 rounded-4 shadow-sm mb-4 bg-primary text-white overflow-hidden">
                <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <h4 class="mb-1 fw-bold text-white"><i class="bi bi-people-fill me-2"></i>Company Employee Directory</h4>
                        <p class="mb-0 text-white-50">Manage employee accounts, department allocations, and view employee profiles.</p>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" onclick="exportTableToCSV('employee-table', 'kuberam_employees_directory.csv')" class="btn btn-light text-primary fw-bold rounded-3 shadow-sm">
                            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
                        </button>
                        <?php if (hasPermission('employee.create')): ?>
                            <a href="AddEmployee.php" class="btn btn-light text-primary fw-bold rounded-3 shadow-sm">
                                <i class="bi bi-person-plus-fill me-1"></i> Add Employee
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Department Filter & Search Card -->
            <div class="card border-0 rounded-4 shadow-sm mb-4">
                <div class="card-body p-4">
                    <form role="form" action="../controller/AddEmployeeController.php" method="post">
                        <?php if (function_exists('renderCsrfField')) renderCsrfField(); ?>
                        <div class="row g-3 align-items-end">
                            <div class="col-12 col-md-5 col-lg-4">
                                <label for="empDptName" class="form-label text-muted small fw-semibold">Filter by Department</label>
                                <select class="form-select form-select-lg" name="cat" id="empDptName" onchange="filterEmployeeTable()">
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
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text bg-body-tertiary border-end-0 text-muted">
                                        <i class="bi bi-search"></i>
                                    </span>
                                    <input type="text" class="form-control border-start-0" id="empSearch" placeholder="Search by name, code, or designation..." oninput="filterEmployeeTable()">
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Employee Directory Table Card -->
            <div class="card border-0 rounded-4 shadow-sm overflow-hidden">
                <div class="table-responsive-modern">
                    <table class="table-modern" id="employee-table">
                        <thead>
                            <tr>
                                <th class="ps-4">Employee Code</th>
                                <th>Full Name</th>
                                <th>Department</th>
                                <th>Designation</th>
                                <th>Status & Onboarding</th>
                                <th class="pe-4 text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $employeesList = [];
                            if ($singleResult) {
                                while ($row = mysqli_fetch_array($singleResult)) {
                                    $employeesList[] = $row;
                                }
                            }
                            $rowCount = count($employeesList);
                            foreach ($employeesList as $empResult):
                            ?>
                                <tr data-dept-id="<?php echo htmlspecialchars($empResult['eDptId'] ?? ''); ?>">
                                    <td class="ps-4">
                                        <a href="UsersLeaveDetails.php?cat=<?php echo htmlspecialchars($empResult['eEmployeeCodeNumber']); ?>" class="fw-bold text-decoration-none text-primary">
                                            <i class="bi bi-person-vcard me-1"></i><?php echo htmlspecialchars($empResult['eEmployeeCodeNumber']); ?>
                                        </a>
                                    </td>
                                    <td class="fw-semibold">
                                        <?php echo htmlspecialchars($empResult['eFirstName']." ".$empResult['eLastName']); ?>
                                        <?php if (intval($empResult['eEmpType'] ?? 3) === 1): ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-0.5 ms-1 small">Super Admin</span>
                                        <?php elseif (intval($empResult['eEmpType'] ?? 3) === 2): ?>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-0.5 ms-1 small">Admin</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary-subtle text-body rounded-pill px-3 py-1"><?php echo htmlspecialchars($empResult['dptName']); ?></span>
                                    </td>
                                    <td class="text-muted">
                                        <?php echo htmlspecialchars($empResult['desiDesignationName']); ?>
                                    </td>
                                    <td>
                                        <?php if ($empResult['eEmployeeVerification'] == 1): ?>
                                            <span class="badge bg-success rounded-pill px-3 py-1">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark rounded-pill px-3 py-1">Pending</span>
                                        <?php endif; ?>

                                        <?php if (isset($empResult['onboarding_status']) && $empResult['onboarding_status'] === 'COMPLETED'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1 ms-1">Onboarded</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-dark border border-warning-subtle rounded-pill px-2 py-1 ms-1">Incomplete Profile</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-3" data-bs-toggle="modal" data-bs-target="#employeeModal_<?php echo $empResult['eId']; ?>">
                                            <i class="bi bi-eye me-1"></i> View
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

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
            </div>

            <!-- Employee Modals Rendered Outside Table DOM -->
            <?php 
            foreach ($employeesList as $empResult) {
                include("includes/employee-details-modal.php");
            }
            ?>
        </main>
    </div>
</div>

<?php include("includes/footer.php"); ?>
