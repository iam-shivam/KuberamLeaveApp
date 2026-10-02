<?php
/**
 * Kuberam Infotech - Centralized Leave Types Management View
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once("includes/security.php");

$empType = isset($_SESSION['empType']) ? intval($_SESSION['empType']) : 3;
$roleId = isset($_SESSION['role_id']) ? intval($_SESSION['role_id']) : $empType;
$isSuperAdmin = ($roleId === 1 || $empType === 1);

if (!$isSuperAdmin) {
    http_response_code(403);
    die("<div style='font-family: sans-serif; padding: 40px; text-align: center; color: #dc2626; background: #fef2f2; border-radius: 12px; margin: 40px auto; max-width: 600px; border: 1px solid #fca5a5;'>
            <h2 style='margin-bottom: 10px;'>403 - Access Denied</h2>
            <p>Only Super Admin can manage organization leave definitions, active categories, and applicability rules.</p>
            <a href='LeaveApplication.php' style='display: inline-block; margin-top: 15px; background: #2563eb; color: #fff; padding: 10px 20px; text-decoration: none; border-radius: 6px; font-weight: bold;'>Return to Dashboard</a>
         </div>");
}

require_once("../model/LeaveTypeModel.php");
require_once("../model/DepartmentModel.php");
require_once("../model/DesignationModel.php");
require_once("../model/EmployeeModel.php");

$pageTitle = "Kuberam Infotech | Centralized Leave Types Management";
$pageHeaderTitle = "Centralized Leave Types Management";
$assetPath = "../assets/";
include("includes/header.php");

$objType = new LeaveTypeModel();
$allTypesRes = $objType->getAllLeaveTypes(false);

$deptObj = new Department();
$departments = $deptObj->getAllDpt(" ASC");

$desiObj = new Designation();
$designations = $desiObj->getAllDesi();

$empObj = new Employee();
$employeesRes = $empObj->getAllEmp();
$employees = [];
if ($employeesRes) {
    while ($emp = mysqli_fetch_assoc($employeesRes)) {
        $employees[] = $emp;
    }
}

$typesList = [];
if ($allTypesRes) {
    while ($t = mysqli_fetch_assoc($allTypesRes)) {
        $t['applicability'] = $objType->getLeaveTypeApplicability($t['id']);
        $typesList[] = $t;
    }
}
?>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content" class="p-4">
            <!-- App Alerts -->
            <?php if (isset($_SESSION['appSuccess'])): ?>
                <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2 shadow-sm">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div><?php echo htmlspecialchars($_SESSION['appSuccess']); unset($_SESSION['appSuccess']); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['appError'])): ?>
                <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2 shadow-sm">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div><?php echo htmlspecialchars($_SESSION['appError']); unset($_SESSION['appError']); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Page Header Card -->
            <div class="card border-0 rounded-4 shadow-sm mb-4 bg-primary text-white overflow-hidden">
                <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <h4 class="mb-1 fw-bold text-white"><i class="bi bi-gear-wide-connected me-2"></i>Centralized Leave Types Management</h4>
                        <p class="mb-0 text-white-50">Configure organization-wide leave definitions, maximum annual quotas, and applicability rules.</p>
                    </div>
                    <div>
                        <button type="button" class="btn btn-light btn-lg text-primary fw-bold rounded-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#createTypeModal">
                            <i class="bi bi-plus-circle-fill me-2"></i>Add New Leave Type
                        </button>
                    </div>
                </div>
            </div>

            <!-- Leave Types Directory Table -->
            <div class="card border-0 rounded-4 shadow-sm">
                <div class="card-header bg-transparent border-0 p-4 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-dark"><i class="bi bi-list-stars me-2 text-primary"></i>Configured Leave Types</h5>
                    <span class="badge bg-primary rounded-pill fs-6 px-3 py-2"><?php echo count($typesList); ?> Active Types</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted uppercase small">
                                <tr>
                                    <th class="ps-4">Code / Name</th>
                                    <th>Max Allocation</th>
                                    <th>Type</th>
                                    <th>Requires Approval</th>
                                    <th>Document</th>
                                    <th>Applicability</th>
                                    <th>Status</th>
                                    <th class="pe-4 text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($typesList)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-muted">
                                            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                            No leave types configured yet. Click <strong>Add New Leave Type</strong> to create one.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($typesList as $type): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="badge bg-dark text-white fw-bold px-2 py-1 fs-7"><?php echo htmlspecialchars($type['leave_code']); ?></span>
                                                    <div>
                                                        <strong class="text-dark d-block"><?php echo htmlspecialchars($type['leave_name']); ?></strong>
                                                        <small class="text-muted"><?php echo htmlspecialchars($type['description'] ?: 'No description'); ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="fw-bold text-primary fs-6"><?php echo number_format($type['max_annual_allocation'], 1); ?> Days</span>
                                            </td>
                                            <td>
                                                <?php if ($type['is_paid']): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">Paid</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2 py-1">Unpaid</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($type['requires_approval']): ?>
                                                    <span class="text-success small fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Required</span>
                                                <?php else: ?>
                                                    <span class="text-muted small">Auto-Approved</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($type['requires_document']): ?>
                                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle rounded-pill px-2 py-1"><i class="bi bi-paperclip me-1"></i>Required</span>
                                                <?php else: ?>
                                                    <span class="text-muted small">Optional</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($type['applicable_all']): ?>
                                                    <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-2 py-1"><i class="bi bi-globe me-1"></i>All Employees</span>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#applicabilityModal<?php echo $type['id']; ?>">
                                                        <i class="bi bi-sliders me-1"></i>Rules (<?php echo count($type['applicability']['departments']) + count($type['applicability']['designations']) + count($type['applicability']['employees']); ?>)
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($type['is_active']): ?>
                                                    <span class="badge bg-success rounded-pill px-3 py-1">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary rounded-pill px-3 py-1">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="pe-4 text-end">
                                                <div class="btn-group">
                                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-3 me-1" data-bs-toggle="modal" data-bs-target="#editTypeModal<?php echo $type['id']; ?>">
                                                        <i class="bi bi-pencil-square"></i> Edit
                                                    </button>
                                                    <form action="../controller/LeaveTypeController.php?action=toggle_status" method="POST" class="d-inline">
                                                        <?php renderCsrfField(); ?>
                                                        <input type="hidden" name="id" value="<?php echo intval($type['id']); ?>">
                                                        <button type="submit" class="btn btn-sm <?php echo $type['is_active'] ? 'btn-outline-warning' : 'btn-outline-success'; ?> rounded-3" data-confirm="Are you sure you want to toggle the status of this leave type?" data-confirm-title="Toggle Leave Status">
                                                            <i class="bi bi-power" aria-hidden="true"></i> <?php echo $type['is_active'] ? 'Disable' : 'Enable'; ?>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>

                                        <!-- Edit Modal -->
                                        <div class="modal fade" id="editTypeModal<?php echo $type['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                                <div class="modal-content rounded-4 border-0 shadow">
                                                    <form action="../controller/LeaveTypeController.php?action=update_type" method="POST">
                                                        <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                                                        <input type="hidden" name="id" value="<?php echo $type['id']; ?>">
                                                        <div class="modal-header border-0 pb-0">
                                                            <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2 text-primary"></i>Edit Leave Type: <?php echo htmlspecialchars($type['leave_name']); ?></h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body p-4">
                                                            <div class="row g-3">
                                                                <div class="col-md-4">
                                                                    <label class="form-label fw-semibold">Leave Code</label>
                                                                    <input type="text" class="form-control" name="leave_code" value="<?php echo htmlspecialchars($type['leave_code']); ?>" required>
                                                                </div>
                                                                <div class="col-md-8">
                                                                    <label class="form-label fw-semibold">Leave Name</label>
                                                                    <input type="text" class="form-control" name="leave_name" value="<?php echo htmlspecialchars($type['leave_name']); ?>" required>
                                                                </div>
                                                                <div class="col-12">
                                                                    <label class="form-label fw-semibold">Description</label>
                                                                    <textarea class="form-control" name="description" rows="2"><?php echo htmlspecialchars($type['description']); ?></textarea>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <label class="form-label fw-semibold">Max Annual Allocation (Days)</label>
                                                                    <input type="number" step="0.5" min="0" class="form-control" name="max_annual_allocation" value="<?php echo number_format($type['max_annual_allocation'], 1); ?>" required>
                                                                </div>
                                                                <div class="col-md-6 d-flex align-items-center gap-3 pt-4">
                                                                    <div class="form-check form-switch">
                                                                        <input class="form-check-input" type="checkbox" name="is_paid" value="1" id="edit_paid_<?php echo $type['id']; ?>" <?php echo $type['is_paid'] ? 'checked' : ''; ?>>
                                                                        <label class="form-check-label fw-semibold" for="edit_paid_<?php echo $type['id']; ?>">Paid Leave</label>
                                                                    </div>
                                                                    <div class="form-check form-switch">
                                                                        <input class="form-check-input" type="checkbox" name="requires_approval" value="1" id="edit_appr_<?php echo $type['id']; ?>" <?php echo $type['requires_approval'] ? 'checked' : ''; ?>>
                                                                        <label class="form-check-label fw-semibold" for="edit_appr_<?php echo $type['id']; ?>">Requires Approval</label>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <div class="form-check form-switch">
                                                                        <input class="form-check-input" type="checkbox" name="requires_document" value="1" id="edit_doc_<?php echo $type['id']; ?>" <?php echo $type['requires_document'] ? 'checked' : ''; ?>>
                                                                        <label class="form-check-label fw-semibold" for="edit_doc_<?php echo $type['id']; ?>">Requires Supporting Document</label>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <div class="form-check form-switch">
                                                                        <input class="form-check-input" type="checkbox" name="applicable_all" value="1" id="edit_all_<?php echo $type['id']; ?>" <?php echo $type['applicable_all'] ? 'checked' : ''; ?>>
                                                                        <label class="form-check-label fw-semibold" for="edit_all_<?php echo $type['id']; ?>">Applicable to All Employees</label>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer border-0 pt-0">
                                                            <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-primary rounded-3 px-4">Save Changes</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Applicability Modal -->
                                        <div class="modal fade" id="applicabilityModal<?php echo $type['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                                <div class="modal-content rounded-4 border-0 shadow">
                                                    <form action="../controller/LeaveTypeController.php?action=save_applicability" method="POST">
                                                        <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                                                        <input type="hidden" name="leave_type_id" value="<?php echo $type['id']; ?>">
                                                        <div class="modal-header border-0 pb-0">
                                                            <h5 class="modal-title fw-bold"><i class="bi bi-sliders me-2 text-info"></i>Applicability Rules for <?php echo htmlspecialchars($type['leave_name']); ?></h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body p-4">
                                                            <div class="form-check form-switch mb-3 p-3 bg-light rounded-3 border">
                                                                <input class="form-check-input ms-0 me-2" type="checkbox" name="applicable_all" value="1" id="app_all_<?php echo $type['id']; ?>" <?php echo $type['applicable_all'] ? 'checked' : ''; ?>>
                                                                <label class="form-check-label fw-bold" for="app_all_<?php echo $type['id']; ?>">Applicable to All Employees in Organization</label>
                                                            </div>

                                                            <p class="small text-muted mb-3"><i class="bi bi-info-circle me-1"></i>Or restrict to specific departments, designations, or employees (Precedence: Employee > Designation > Department > All):</p>

                                                            <div class="row g-3">
                                                                <div class="col-md-4">
                                                                    <label class="form-label fw-semibold">Applicable Departments</label>
                                                                    <select class="form-select" name="departments[]" multiple size="5">
                                                                        <?php 
                                                                        if ($departments) {
                                                                            mysqli_data_seek($departments, 0);
                                                                            while ($d = mysqli_fetch_assoc($departments)) {
                                                                                $sel = in_array($d['dptId'], $type['applicability']['departments']) ? 'selected' : '';
                                                                                echo "<option value='{$d['dptId']}' $sel>" . htmlspecialchars($d['dptName']) . "</option>";
                                                                            }
                                                                        }
                                                                        ?>
                                                                    </select>
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label class="form-label fw-semibold">Applicable Designations</label>
                                                                    <select class="form-select" name="designations[]" multiple size="5">
                                                                        <?php 
                                                                        if ($designations) {
                                                                            mysqli_data_seek($designations, 0);
                                                                            while ($ds = mysqli_fetch_assoc($designations)) {
                                                                                $sel = in_array($ds['desiId'], $type['applicability']['designations']) ? 'selected' : '';
                                                                                echo "<option value='{$ds['desiId']}' $sel>" . htmlspecialchars($ds['desiDesignationName']) . "</option>";
                                                                            }
                                                                        }
                                                                        ?>
                                                                    </select>
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label class="form-label fw-semibold">Specific Employees</label>
                                                                    <select class="form-select" name="employees[]" multiple size="5">
                                                                        <?php foreach ($employees as $emp): ?>
                                                                            <?php $sel = in_array($emp['eEmployeeCodeNumber'], $type['applicability']['employees']) ? 'selected' : ''; ?>
                                                                            <option value="<?php echo htmlspecialchars($emp['eEmployeeCodeNumber']); ?>" <?php echo $sel; ?>>
                                                                                <?php echo htmlspecialchars($emp['eFirstName'] . ' ' . $emp['eLastName'] . ' (' . $emp['eEmployeeCodeNumber'] . ')'); ?>
                                                                            </option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer border-0 pt-0">
                                                            <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-info text-white rounded-3 px-4">Save Rules</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Create Modal -->
            <div class="modal fade" id="createTypeModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content rounded-4 border-0 shadow">
                        <form action="../controller/LeaveTypeController.php?action=create_type" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
                            <div class="modal-header border-0 pb-0">
                                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle-fill me-2 text-primary"></i>Create New Leave Type</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Leave Code <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="leave_code" placeholder="e.g. PL, ML, COMP" required>
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label fw-semibold">Leave Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="leave_name" placeholder="e.g. Personal Leave" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Description</label>
                                        <textarea class="form-control" name="description" rows="2" placeholder="Brief description of leave policy"></textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Default Annual Allocation (Days)</label>
                                        <input type="number" step="0.5" min="0" class="form-control" name="max_annual_allocation" value="5.0" required>
                                    </div>
                                    <div class="col-md-6 d-flex align-items-center gap-3 pt-4">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="is_paid" value="1" id="create_paid" checked>
                                            <label class="form-check-label fw-semibold" for="create_paid">Paid Leave</label>
                                        </div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="requires_approval" value="1" id="create_appr" checked>
                                            <label class="form-check-label fw-semibold" for="create_appr">Requires Approval</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="requires_document" value="1" id="create_doc">
                                            <label class="form-check-label fw-semibold" for="create_doc">Requires Supporting Document</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="applicable_all" value="1" id="create_all" checked>
                                            <label class="form-check-label fw-semibold" for="create_all">Applicable to All Employees</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer border-0 pt-0">
                                <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary rounded-3 px-4">Create Leave Type</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<?php include("includes/footer.php"); ?>
