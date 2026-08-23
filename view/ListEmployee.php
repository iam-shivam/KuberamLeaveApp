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
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-3" 
                                                onclick="viewEmployeeDetails('<?php echo htmlspecialchars($empResult['eEmployeeCodeNumber']); ?>')" 
                                                data-bs-toggle="modal" data-bs-target="#dynamicEmployeeModal">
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

            <!-- Single Dynamic Employee Profile Modal (API Driven) -->
            <div class="modal fade" id="dynamicEmployeeModal" tabindex="-1" aria-labelledby="dynamicEmployeeModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content rounded-4 border-0 shadow">
                        <div class="modal-header border-0 pb-0">
                            <h5 class="modal-title fw-bold" id="dynamicEmployeeModalLabel">
                                <i class="bi bi-person-vcard me-2 text-primary"></i>Employee Profile — <span id="dynEmpNameHeader">Loading...</span>
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <div class="modal-body p-4">
                            <!-- Nav Tabs -->
                            <ul class="nav nav-tabs border-bottom mb-3" id="dynEmpTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active font-heading fw-semibold" id="dyn-overview-tab" data-bs-toggle="tab" data-bs-target="#dyn-overview" type="button" role="tab">Overview</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link font-heading fw-semibold" id="dyn-leave-tab" data-bs-toggle="tab" data-bs-target="#dyn-leave" type="button" role="tab">Leave Quotas</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link font-heading fw-semibold" id="dyn-docs-tab" data-bs-toggle="tab" data-bs-target="#dyn-docs" type="button" role="tab">Documents</button>
                                </li>
                            </ul>

                            <div class="tab-content" id="dynEmpTabContent">
                                <!-- 1. Overview Tab -->
                                <div class="tab-pane fade show active" id="dyn-overview" role="tabpanel">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="p-3 bg-light rounded-3">
                                                <small class="text-muted d-block fw-semibold uppercase" style="font-size: 0.75rem;">Employee Identity</small>
                                                <div class="fw-bold text-dark fs-6 mt-1" id="dynEmpFullName">...</div>
                                                <div class="text-primary font-monospace fw-bold">Code: <span id="dynEmpCode">...</span></div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="p-3 bg-light rounded-3">
                                                <small class="text-muted d-block fw-semibold uppercase" style="font-size: 0.75rem;">Organization Role</small>
                                                <div class="fw-semibold text-dark mt-1" id="dynEmpDpt">...</div>
                                                <small class="text-muted" id="dynEmpDesi">...</small>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="p-3 border rounded-3">
                                                <small class="text-muted d-block fw-semibold uppercase" style="font-size: 0.75rem;">Contact Email</small>
                                                <div class="text-dark font-monospace mt-1" id="dynEmpEmail">...</div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="p-3 border rounded-3">
                                                <small class="text-muted d-block fw-semibold uppercase" style="font-size: 0.75rem;">Contact Phone</small>
                                                <div class="text-dark font-monospace mt-1" id="dynEmpPhone">...</div>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="p-3 border rounded-3">
                                                <small class="text-muted d-block fw-semibold uppercase mb-1" style="font-size: 0.75rem;">Account & Onboarding Status</small>
                                                <div id="dynEmpStatusBadge" class="d-flex align-items-center gap-2 mt-1">
                                                    <span class="spinner-border spinner-border-sm text-primary"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- 2. Leave Quotas Tab -->
                                <div class="tab-pane fade" id="dyn-leave" role="tabpanel">
                                    <div class="p-3 bg-light rounded-3 mb-3">
                                        <h6 class="fw-bold text-primary mb-2"><i class="bi bi-wallet2 me-1"></i>Configured Allocations</h6>
                                        <div id="dynEmpBalancesContainer">
                                            <div class="text-center py-3">
                                                <div class="spinner-border text-primary spinner-border-sm"></div>
                                                <div class="small text-muted mt-1">Fetching Leave Allocations...</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- 3. Documents Tab -->
                                <div class="tab-pane fade" id="dyn-docs" role="tabpanel">
                                    <div class="p-3 border rounded-3">
                                        <h6 class="fw-bold text-primary mb-2"><i class="bi bi-folder-check me-1"></i>Uploaded Onboarding Documents</h6>
                                        <small class="text-muted d-block mb-3">Aadhaar Card, Bank Passbook, and HR Verification Documents.</small>
                                        <a href="#" id="dynEmpDocsLink" class="btn btn-sm btn-outline-primary rounded-pill">
                                            <i class="bi bi-shield-check me-1"></i>View Verified Employee Documents
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer border-0 pt-0">
                            <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
function viewEmployeeDetails(empCode) {
    document.getElementById('dynEmpNameHeader').textContent = 'Loading Profile...';
    document.getElementById('dynEmpFullName').textContent = 'Loading...';
    document.getElementById('dynEmpCode').textContent = empCode;
    document.getElementById('dynEmpDpt').textContent = '...';
    document.getElementById('dynEmpDesi').textContent = '...';
    document.getElementById('dynEmpEmail').textContent = '...';
    document.getElementById('dynEmpPhone').textContent = '...';
    document.getElementById('dynEmpStatusBadge').innerHTML = '<span class="spinner-border spinner-border-sm text-primary"></span>';
    document.getElementById('dynEmpBalancesContainer').innerHTML = '<div class="text-center py-3"><div class="spinner-border text-primary spinner-border-sm"></div><div class="small text-muted mt-1">Fetching Leave Allocations...</div></div>';
    
    fetch('../controller/GetEmployeeDetailsController.php?empCode=' + encodeURIComponent(empCode))
        .then(function(res) { 
            return res.text(); 
        })
        .then(function(text) {
            var data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('API Invalid JSON response:', text);
                document.getElementById('dynEmpBalancesContainer').innerHTML = '<div class="text-danger small py-2">Error loading employee profile (invalid format).</div>';
                return;
            }
            if (!data || !data.success) {
                document.getElementById('dynEmpBalancesContainer').innerHTML = '<div class="text-danger small py-2">' + (data.message || 'Error fetching employee details.') + '</div>';
                return;
            }
            var emp = data.employee;
            document.getElementById('dynEmpNameHeader').textContent = emp.fullName;
            document.getElementById('dynEmpFullName').textContent = emp.fullName;
            document.getElementById('dynEmpCode').textContent = emp.eEmployeeCodeNumber;
            document.getElementById('dynEmpDpt').textContent = emp.dptName;
            document.getElementById('dynEmpDesi').textContent = emp.desiDesignationName;
            document.getElementById('dynEmpEmail').textContent = emp.email;
            document.getElementById('dynEmpPhone').textContent = emp.phone;
            
            var statusHtml = (emp.eEmployeeVerification === 1) ? '<span class="badge bg-success rounded-pill px-3 py-1 me-1">Active</span>' : '<span class="badge bg-warning text-dark rounded-pill px-3 py-1 me-1">Pending</span>';
            if (emp.onboarding_status === 'COMPLETED') {
                statusHtml += '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">Onboarded</span>';
            } else {
                statusHtml += '<span class="badge bg-warning-subtle text-dark border border-warning-subtle rounded-pill px-2 py-1">Incomplete Profile</span>';
            }
            document.getElementById('dynEmpStatusBadge').innerHTML = statusHtml;
            
            var docsLink = document.getElementById('dynEmpDocsLink');
            if (docsLink) {
                docsLink.href = 'EmployeeDocuments.php?emp=' + encodeURIComponent(emp.eEmployeeCodeNumber);
            }
            
            var balances = data.balances;
            if (!balances || balances.length === 0) {
                document.getElementById('dynEmpBalancesContainer').innerHTML = '<div class="text-muted small py-2">No active leave allocations found for this employee.</div>';
            } else {
                var html = '<div class="table-responsive"><table class="table table-sm table-borderless align-middle mb-0">';
                html += '<thead class="text-muted small"><tr><th>Leave Category</th><th>Total Credited</th><th>Used</th><th>Available Balance</th></tr></thead><tbody>';
                balances.forEach(function(b) {
                    html += '<tr><td><span class="badge bg-secondary me-1">' + b.leave_code + '</span><strong>' + b.leave_name + '</strong></td>' +
                            '<td>' + b.total_credited + ' Days</td>' +
                            '<td>' + b.used_days + ' Days</td>' +
                            '<td><strong class="text-success">' + b.available_balance + ' Days</strong></td></tr>';
                });
                html += '</tbody></table></div>';
                document.getElementById('dynEmpBalancesContainer').innerHTML = html;
            }
        })
        .catch(function(err) {
            console.error(err);
            document.getElementById('dynEmpBalancesContainer').innerHTML = '<div class="text-danger small py-2">Failed to load leave quotas.</div>';
        });
}
</script>

<?php include("includes/footer.php"); ?>
