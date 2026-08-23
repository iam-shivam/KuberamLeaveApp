<?php
/**
 * Kuberam Infotech - Reusable Employee Details Modal
 * Consolidated single modal view for Employee Details across all directory pages.
 */
if (!isset($empResult)) return;

$eId = intval($empResult['eId']);
$empCode = $empResult['eEmployeeCodeNumber'];
$fullName = trim($empResult['eFirstName'] . ' ' . ($empResult['eLastName'] ?? ''));
$dptName = $empResult['dptName'] ?? 'N/A';
$desiName = $empResult['desiDesignationName'] ?? 'N/A';
$email = $empResult['eEmailAddress'] ?? 'N/A';
$phone = !empty($empResult['ePhoneNumberPersonal']) ? $empResult['ePhoneNumberPersonal'] : ($empResult['ePhoneNumberOffice'] ?? 'N/A');
$joinDate = !empty($empResult['eJoiningDate'] ?? null) ? date('M d, Y', strtotime($empResult['eJoiningDate'])) : 'N/A';
$isVerified = intval($empResult['eEmployeeVerification'] ?? 0);
$onboardingStatus = $empResult['onboarding_status'] ?? 'INCOMPLETE';

$userRoleId = $_SESSION['role_id'] ?? ($_SESSION['empType'] ?? 3);
$isSuperAdmin = ($userRoleId == 1);
$isAdmin = ($userRoleId == 2 || $isSuperAdmin);
?>

<div class="modal fade" id="employeeModal_<?php echo $eId; ?>" tabindex="-1" aria-labelledby="employeeModalLabel_<?php echo $eId; ?>" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="employeeModalLabel_<?php echo $eId; ?>">
                    <i class="bi bi-person-vcard me-2 text-primary"></i>Employee Profile — <?php echo htmlspecialchars($fullName); ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <!-- Nav Tabs -->
                <ul class="nav nav-tabs border-bottom mb-3" id="empTab_<?php echo $eId; ?>" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active font-heading fw-semibold" id="overview-tab-<?php echo $eId; ?>" data-bs-toggle="tab" data-bs-target="#overview-<?php echo $eId; ?>" type="button" role="tab">Overview</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link font-heading fw-semibold" id="leave-tab-<?php echo $eId; ?>" data-bs-toggle="tab" data-bs-target="#leave-<?php echo $eId; ?>" type="button" role="tab">Leave Quotas</button>
                    </li>
                    <?php if ($isAdmin || hasPermission('document.view')): ?>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link font-heading fw-semibold" id="docs-tab-<?php echo $eId; ?>" data-bs-toggle="tab" data-bs-target="#docs-<?php echo $eId; ?>" type="button" role="tab">Documents</button>
                        </li>
                    <?php endif; ?>
                </ul>

                <div class="tab-content" id="empTabContent_<?php echo $eId; ?>">
                    <!-- 1. Overview Tab -->
                    <div class="tab-pane fade show active" id="overview-<?php echo $eId; ?>" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded-3">
                                    <small class="text-muted d-block fw-semibold uppercase" style="font-size: 0.75rem;">Employee Identity</small>
                                    <div class="fw-bold text-dark fs-6 mt-1"><?php echo htmlspecialchars($fullName); ?></div>
                                    <div class="text-primary font-monospace fw-bold">Code: <?php echo htmlspecialchars($empCode); ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded-3">
                                    <small class="text-muted d-block fw-semibold uppercase" style="font-size: 0.75rem;">Organization Role</small>
                                    <div class="fw-semibold text-dark mt-1"><?php echo htmlspecialchars($dptName); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($desiName); ?></small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 border rounded-3">
                                    <small class="text-muted d-block fw-semibold uppercase" style="font-size: 0.75rem;">Contact Email</small>
                                    <div class="text-dark font-monospace mt-1"><?php echo htmlspecialchars($email); ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 border rounded-3">
                                    <small class="text-muted d-block fw-semibold uppercase" style="font-size: 0.75rem;">Contact Phone</small>
                                    <div class="text-dark font-monospace mt-1"><?php echo htmlspecialchars($phone); ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 border rounded-3">
                                    <small class="text-muted d-block fw-semibold uppercase" style="font-size: 0.75rem;">Joining Date</small>
                                    <div class="text-dark mt-1"><?php echo $joinDate; ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 border rounded-3">
                                    <small class="text-muted d-block fw-semibold uppercase" style="font-size: 0.75rem;">Account & Onboarding Status</small>
                                    <div class="d-flex align-items-center gap-2 mt-1">
                                        <?php if ($isVerified === 1): ?>
                                            <span class="badge bg-success rounded-pill px-3 py-1">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark rounded-pill px-3 py-1">Pending</span>
                                        <?php endif; ?>

                                        <?php if ($onboardingStatus === 'COMPLETED'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">Onboarded</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-dark border border-warning-subtle rounded-pill px-2 py-1">Incomplete Profile</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Leave Quotas Tab -->
                    <div class="tab-pane fade" id="leave-<?php echo $eId; ?>" role="tabpanel">
                        <div class="p-3 bg-light rounded-3 mb-3">
                            <h6 class="fw-bold text-primary mb-2"><i class="bi bi-wallet2 me-1"></i>Configured Allocations for <?php echo htmlspecialchars($empCode); ?></h6>
                            <?php
                            require_once(__DIR__ . "/../../model/LeaveCreditModel.php");
                            static $objCred = null;
                            if ($objCred === null) {
                                $objCred = new LeaveCreditModel();
                            }
                            $balances = $objCred->getAllEmployeeBalances($empCode);
                            if (empty($balances)) {
                                echo "<div class='text-muted small py-2'>No active leave allocations found for this employee.</div>";
                            } else {
                                echo "<div class='table-responsive'><table class='table table-sm table-borderless align-middle mb-0'>";
                                echo "<thead class='text-muted small'><tr><th>Leave Category</th><th>Total Credited</th><th>Used</th><th>Available Balance</th></tr></thead><tbody>";
                                foreach ($balances as $b) {
                                    $cName = htmlspecialchars($b['leave_name'] ?? 'Leave');
                                    $cCode = htmlspecialchars($b['leave_code'] ?? 'LV');
                                    $avail = function_exists('formatLeaveDays') ? formatLeaveDays($b['available_balance']) : $b['available_balance'];
                                    $used = function_exists('formatLeaveDays') ? formatLeaveDays($b['used_days']) : $b['used_days'];
                                    $tot = function_exists('formatLeaveDays') ? formatLeaveDays($b['total_credited']) : $b['total_credited'];
                                    echo "<tr><td><span class='badge bg-secondary me-1'>$cCode</span><strong>$cName</strong></td><td>{$tot} Days</td><td>{$used} Days</td><td><strong class='text-success'>{$avail} Days</strong></td></tr>";
                                }
                                echo "</tbody></table></div>";
                            }
                            ?>
                        </div>
                    </div>

                    <!-- 3. Documents Tab -->
                    <?php if ($isAdmin || hasPermission('document.view')): ?>
                        <div class="tab-pane fade" id="docs-<?php echo $eId; ?>" role="tabpanel">
                            <div class="p-3 border rounded-3">
                                <h6 class="fw-bold text-primary mb-2"><i class="bi bi-folder-check me-1"></i>Uploaded Onboarding Documents</h6>
                                <small class="text-muted d-block mb-3">Aadhaar Card, Bank Passbook, and HR Verification Documents.</small>
                                <a href="EmployeeDocuments.php?emp=<?php echo htmlspecialchars($empCode); ?>" class="btn btn-sm btn-outline-primary rounded-pill">
                                    <i class="bi bi-shield-check me-1"></i>View Verified Employee Documents
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
