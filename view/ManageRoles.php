<?php
include_once("../model/RbacModel.php");
include_once("../model/EmployeeModel.php");
include_once("../model/DepartmentModel.php");
include_once("../model/DesignationModel.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once("includes/security.php");
checkPermission('role.manage');

$pageTitle = "Kuberam Infotech | Roles & Permission Management";
$pageHeaderTitle = "Roles & Permission Management";
$assetPath = "../assets/";
include("includes/header.php");

$rbac = new RbacModel();
$groupedPermissions = $rbac->getAllPermissionsGrouped();
$adminRolePerms = $rbac->getRolePermissionIds(2); // ADMIN default permissions

$deptObj = new Department();
$departments = $deptObj->getAllDpt(" ASC");

$desiObj = new Designation();
$designations = $desiObj->getAllDesi();

// Fetch existing Admins
$conn = $rbac->getConnection();
$adminsQuery = "SELECT e.*, r.role_name, d.dptName, des.desiDesignationName 
               FROM `employeeinfo` e 
               LEFT JOIN `roles` r ON e.role_id = r.role_id 
               LEFT JOIN `employeedepartment` d ON e.eDptId = d.dptId 
               LEFT JOIN `employeedesignation` des ON e.eDesignationId = des.desiId 
               WHERE e.role_id IN (1, 2) OR e.eEmpType = 1 
               ORDER BY e.role_id ASC, e.eId ASC";
$adminsRes = mysqli_query($conn, $adminsQuery);
?>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content">
            <!-- Header Banner -->
            <div class="card-modern mb-4">
                <div class="card-body-modern d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div>
                        <h4 class="font-heading fw-bold m-0 text-primary">
                            <i class="bi bi-shield-lock-fill me-2"></i>Roles & Permission Access Control
                        </h4>
                        <p class="text-muted small mb-0 mt-1">Configure granular module permissions for Administrators and Manager roles across Kuberam Infotech.</p>
                    </div>
                    <button class="btn btn-primary-kuberam py-2 px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#createAdminModal">
                        <i class="bi bi-person-plus-fill me-1"></i> Create New Admin Account
                    </button>
                </div>
            </div>

            <?php if (isset($_SESSION['roleSuccess'])): ?>
                <div class="alert alert-success border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div><?php echo htmlspecialchars($_SESSION['roleSuccess']); unset($_SESSION['roleSuccess']); ?></div>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['roleError'])): ?>
                <div class="alert alert-danger border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div><?php echo htmlspecialchars($_SESSION['roleError']); unset($_SESSION['roleError']); ?></div>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Admin Users Directory -->
                <div class="col-12 col-xl-6">
                    <div class="card-modern h-100">
                        <div class="card-header-modern">
                            <h5 class="m-0 font-heading fw-bold">
                                <i class="bi bi-person-workspace text-primary me-2"></i>System Administrators & HR Managers
                            </h5>
                            <small class="text-muted">Users assigned to Super Admin or Admin access roles</small>
                        </div>
                        <div class="card-body-modern p-0">
                            <div class="table-responsive-modern">
                                <table class="table-modern">
                                    <thead>
                                        <tr>
                                            <th>Admin / Code</th>
                                            <th>Role</th>
                                            <th>Department</th>
                                            <th>Verification</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($adminsRes && mysqli_num_rows($adminsRes) > 0): ?>
                                            <?php while ($adminRow = mysqli_fetch_assoc($adminsRes)): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <div class="avatar-circle-sm bg-primary text-white font-heading fw-bold">
                                                                <?php echo strtoupper(substr($adminRow['eFirstName'], 0, 1) . substr($adminRow['eLastName'], 0, 1)); ?>
                                                            </div>
                                                            <div>
                                                                <div class="fw-bold text-body"><?php echo htmlspecialchars($adminRow['eFirstName'] . ' ' . $adminRow['eLastName']); ?></div>
                                                                <small class="text-muted"><?php echo htmlspecialchars($adminRow['eEmployeeCodeNumber']); ?> &bull; <?php echo htmlspecialchars($adminRow['eEmailAddress']); ?></small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <?php if ($adminRow['role_id'] == 1): ?>
                                                            <span class="badge bg-danger-subtle text-danger rounded-pill fw-bold"><i class="bi bi-shield-fill-check me-1"></i>Super Admin</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-primary-subtle text-primary rounded-pill fw-bold"><i class="bi bi-person-badge-fill me-1"></i>Admin</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="small text-muted">
                                                        <?php echo htmlspecialchars($adminRow['dptName'] ?? 'Executive Board'); ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge-status approved">Active</span>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4" class="text-center p-4 text-muted">No Admin accounts found.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Admin Role Permissions Configuration matrix -->
                <div class="col-12 col-xl-6">
                    <div class="card-modern h-100">
                        <div class="card-header-modern flex-wrap gap-2">
                            <div>
                                <h5 class="m-0 font-heading fw-bold">
                                    <i class="bi bi-sliders text-primary me-2"></i>Admin Role Permissions Matrix
                                </h5>
                                <small class="text-muted">Configure default assigned modules for Admin accounts</small>
                            </div>
                        </div>
                        <div class="card-body-modern">
                            <form action="../controller/RoleController.php" method="post">
                                <?php renderCsrfField(); ?>
                                <input type="hidden" name="role_id" value="2"> <!-- ADMIN role -->

                                <div class="accordion accordion-flush" id="permissionsAccordion">
                                    <?php 
                                    $groupIndex = 0;
                                    foreach ($groupedPermissions as $groupName => $perms): 
                                        $groupIndex++;
                                        $collapseId = "collapseGroup" . $groupIndex;
                                    ?>
                                        <div class="accordion-item border rounded-3 mb-3 overflow-hidden">
                                            <h2 class="accordion-header" id="<?php echo "heading" . $groupIndex; ?>">
                                                <button class="accordion-button bg-light fw-bold font-heading py-2.5 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo $collapseId; ?>" aria-expanded="true">
                                                    <i class="bi bi-folder-fill text-primary me-2"></i><?php echo htmlspecialchars($groupName); ?>
                                                    <span class="badge bg-secondary-subtle text-dark rounded-pill ms-auto me-2"><?php echo count($perms); ?> perms</span>
                                                </button>
                                            </h2>
                                            <div id="<?php echo $collapseId; ?>" class="accordion-collapse collapse show" aria-labelledby="<?php echo "heading" . $groupIndex; ?>">
                                                <div class="accordion-body p-3">
                                                    <div class="row g-2">
                                                        <?php foreach ($perms as $p): ?>
                                                            <div class="col-12 col-md-6">
                                                                <div class="form-check p-2 border rounded-2 bg-white hover-shadow-sm">
                                                                    <input class="form-check-input ms-0 me-2" type="checkbox" name="permissions[]" value="<?php echo $p['permission_id']; ?>" id="perm_<?php echo $p['permission_id']; ?>" <?php echo in_array($p['permission_id'], $adminRolePerms) ? 'checked' : ''; ?>>
                                                                    <label class="form-check-label small fw-semibold" for="perm_<?php echo $p['permission_id']; ?>">
                                                                        <?php echo htmlspecialchars($p['permission_name']); ?>
                                                                        <div class="text-muted extra-small font-monospace"><?php echo htmlspecialchars($p['permission_key']); ?></div>
                                                                    </label>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <button type="submit" name="btnUpdatePermissions" class="btn btn-primary-kuberam w-100 py-2.5 font-heading fw-semibold mt-3">
                                    <i class="bi bi-save-fill me-1"></i> Save Admin Permission Matrix
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Create Admin Modal -->
<div class="modal fade" id="createAdminModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-primary text-white p-4">
                <h5 class="modal-title font-heading fw-bold m-0">
                    <i class="bi bi-person-plus-fill me-2"></i>Create New Administrator Account
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="../controller/RoleController.php" method="post">
                <div class="modal-body p-4">
                    <?php renderCsrfField(); ?>
                    
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="eEmployeeCodeNumber" class="form-label font-heading fw-semibold">Employee Code / Login ID</label>
                            <input type="text" name="eEmployeeCodeNumber" id="eEmployeeCodeNumber" class="form-control" placeholder="e.g. KUB-ADM-005" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="eEmailAddress" class="form-label font-heading fw-semibold">Email Address</label>
                            <input type="email" name="eEmailAddress" id="eEmailAddress" class="form-control" placeholder="admin@kuberaminfotech.com" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="eFirstName" class="form-label font-heading fw-semibold">First Name</label>
                            <input type="text" name="eFirstName" id="eFirstName" class="form-control" placeholder="First Name" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="eLastName" class="form-label font-heading fw-semibold">Last Name</label>
                            <input type="text" name="eLastName" id="eLastName" class="form-control" placeholder="Last Name" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="ePassword" class="form-label font-heading fw-semibold">Initial Password</label>
                            <div class="input-group">
                                <input type="password" name="ePassword" id="ePassword" class="form-control" placeholder="Minimum 6 characters" required>
                                <button type="button" class="btn btn-outline-secondary password-toggle-btn" title="Show password" aria-label="Show password">
                                    <i class="bi bi-eye-fill"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="role_id" class="form-label font-heading fw-semibold">Assign Role</label>
                            <select name="role_id" id="role_id" class="form-select" required>
                                <option value="2" selected>Admin / HR Manager</option>
                                <?php if (isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1): ?>
                                    <option value="1">Super Admin</option>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="eDptId" class="form-label font-heading fw-semibold">Department</label>
                            <select name="eDptId" id="eDptId" class="form-select" required>
                                <?php
                                if ($departments) {
                                    while ($dRow = mysqli_fetch_array($departments)) {
                                        echo "<option value='" . $dRow['dptId'] . "'>" . htmlspecialchars($dRow['dptName']) . "</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="eDesignationId" class="form-label font-heading fw-semibold">Designation</label>
                            <select name="eDesignationId" id="eDesignationId" class="form-select" required>
                                <?php
                                if ($designations) {
                                    while ($desRow = mysqli_fetch_array($designations)) {
                                        echo "<option value='" . $desRow['desiId'] . "'>" . htmlspecialchars($desRow['desiDesignationName']) . "</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-secondary px-4 font-heading" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="btnCreateAdmin" class="btn btn-primary-kuberam px-4 font-heading fw-semibold">
                        <i class="bi bi-check-lg me-1"></i> Create Admin Account
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include("includes/footer.php"); ?>
