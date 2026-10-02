<?php
/**
 * Kuberam Infotech - Reusable Leave Application Details Modal
 * Unified single modal view for Leave Applications across all pages.
 */
if (!isset($appRow)) return;

$lId = intval($appRow['lId']);
$applicantCode = $appRow['lEmployeeCodeNumberWhoApply'];
$applicantName = (!empty($appRow['eFirstName'])) ? trim($appRow['eFirstName'] . ' ' . ($appRow['eLastName'] ?? '')) : $applicantCode;
$leaveName = $appRow['leave_name'] ?? ($appRow['lType'] ?? 'Leave');
$leaveCode = $appRow['leave_code'] ?? 'LV';
$fromDate = date('M d, Y', strtotime($appRow['lLeaveFromDate']));
$toDate = date('M d, Y', strtotime($appRow['lLeaveToDate']));
$days = floatval($appRow['lTotalLeaveDays']);
$reason = htmlspecialchars($appRow['lLeaveReason'] ?: 'No explanation provided.');
$applyDate = !empty($appRow['lApplyDate']) ? date('M d, Y', strtotime($appRow['lApplyDate'])) : 'N/A';
$hasDoc = !empty($appRow['lDocumentPath']);

$isRecom = intval($appRow['lIsRecomanded']);
$isAppr = intval($appRow['lIsApproved']);
$cancelReason = $appRow['lCancelReason'] ?? '';

$currentUserCode = $_SESSION['officeUserCode'] ?? '';
$userRoleId = $_SESSION['role_id'] ?? ($_SESSION['empType'] ?? 3);
$isSuperAdmin = ($userRoleId == 1);
$isAdmin = ($userRoleId == 2 || $isSuperAdmin);
$isSupervisor = function_exists('isSupervisorUser') && isSupervisorUser($currentUserCode);
$canRecommend = function_exists('canAccessEmployeeInScope') && canAccessEmployeeInScope($applicantCode, 'leave.recommend', false);
$canApprove = function_exists('hasPermission') ? hasPermission('leave.approve') : $isAdmin;
$canReject = function_exists('hasPermission') ? hasPermission('leave.reject') : $isSuperAdmin;
$isOwner = ($applicantCode === $currentUserCode);
$hasDocumentPermissions = function_exists('hasPermission') && hasPermission('document.view') && hasPermission('document.download');
$canViewAttachment = $isOwner || ($hasDocumentPermissions && (!$isSupervisor || canAccessEmployeeInScope($applicantCode, 'document.view', false)));
$canPrint = $isOwner || ($isSupervisor ? $canRecommend : (function_exists('hasPermission') && hasPermission('leave.view')));
?>

<div class="modal fade" id="leaveAppModal_<?php echo $lId; ?>" tabindex="-1" aria-labelledby="leaveAppModalLabel_<?php echo $lId; ?>" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="leaveAppModalLabel_<?php echo $lId; ?>">
                    <i class="bi bi-file-earmark-text me-2 text-primary"></i>Leave Application Details #<?php echo $lId; ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 h-100">
                            <small class="text-muted d-block fw-semibold uppercase mb-1" style="font-size: 0.75rem;">Applicant Details</small>
                            <div class="fw-bold text-dark fs-6"><?php echo htmlspecialchars($applicantName); ?></div>
                            <small class="text-muted">Employee Code: <?php echo htmlspecialchars($applicantCode); ?></small>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 h-100">
                            <small class="text-muted d-block fw-semibold uppercase mb-1" style="font-size: 0.75rem;">Leave Category & Duration</small>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-primary rounded-pill"><?php echo htmlspecialchars($leaveCode); ?></span>
                                <strong class="text-dark"><?php echo htmlspecialchars($leaveName); ?></strong>
                            </div>
                            <div class="small text-muted">
                                <strong><?php echo $fromDate; ?></strong> to <strong><?php echo $toDate; ?></strong>
                                <span class="badge bg-success-subtle text-success border border-success-subtle ms-2"><?php echo function_exists('formatLeaveDays') ? formatLeaveDays($days) : $days; ?> Day(s)</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="p-3 border rounded-3">
                            <small class="text-muted d-block fw-semibold uppercase mb-1" style="font-size: 0.75rem;">Current Workflow Status</small>
                            <div class="d-flex align-items-center gap-2">
                                <?php if ($isAppr === 1): ?>
                                    <span class="badge bg-success rounded-pill px-3 py-1"><i class="bi bi-check-circle me-1"></i>Approved</span>
                                <?php elseif ($isAppr === -1): ?>
                                    <span class="badge bg-danger rounded-pill px-3 py-1"><i class="bi bi-x-circle me-1"></i>Rejected</span>
                                <?php elseif ($isAppr === -2): ?>
                                    <span class="badge bg-secondary rounded-pill px-3 py-1"><i class="bi bi-slash-circle me-1"></i>Cancelled</span>
                                <?php elseif ($isRecom === 1): ?>
                                    <span class="badge bg-info text-dark rounded-pill px-3 py-1"><i class="bi bi-hand-thumbs-up me-1"></i>Recommended</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark rounded-pill px-3 py-1"><i class="bi bi-clock me-1"></i>Pending Review</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 border rounded-3">
                            <small class="text-muted d-block fw-semibold uppercase mb-1" style="font-size: 0.75rem;">Submitted Date & Supporting Doc</small>
                            <div class="small text-dark mb-1"><i class="bi bi-calendar3 me-1"></i>Applied: <?php echo $applyDate; ?></div>
                            <div>
                                <?php if ($hasDoc && $canViewAttachment): ?>
                                    <a href="../controller/LeaveDocumentController.php?id=<?php echo $lId; ?>" target="_blank" class="btn btn-sm btn-outline-info rounded-pill px-3 py-0">
                                        <i class="bi bi-paperclip me-1"></i>View Attachment
                                    </a>
                                <?php elseif ($hasDoc): ?>
                                    <span class="text-muted small">Attachment restricted</span>
                                <?php else: ?>
                                    <span class="text-muted small">No document attached</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-muted small fw-semibold">Reason for Leave</label>
                    <div class="p-3 bg-body-tertiary rounded-3 border text-dark"><?php echo $reason; ?></div>
                </div>

                <?php if (!empty($cancelReason)): ?>
                    <div class="mb-3">
                        <label class="form-label text-danger small fw-semibold">Cancellation Reason</label>
                        <div class="p-3 bg-danger-subtle text-danger rounded-3 border border-danger-subtle"><?php echo htmlspecialchars($cancelReason); ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="modal-footer border-0 pt-0">
                <form action="../controller/LeaveApplicationController.php" method="POST" class="d-flex flex-wrap gap-2 w-100 justify-content-end">
                    <?php if (function_exists('renderCsrfField')) renderCsrfField(); ?>

                    <!-- Contextual Actions -->
                    <?php if ($isAppr === 0 && $isRecom === 0 && $canRecommend && !$isOwner): ?>
                        <button type="submit" name="btnRecomand" value="<?php echo $lId; ?>" class="btn btn-success rounded-3">
                            <i class="bi bi-hand-thumbs-up me-1"></i>Recommend
                        </button>
                    <?php endif; ?>

                    <?php if ($isAppr === 0 && $isRecom === 1 && $canApprove && !$isOwner): ?>
                        <button type="submit" name="btnApproved" value="<?php echo $lId; ?>" class="btn btn-primary rounded-3">
                            <i class="bi bi-check-circle me-1"></i>Approve
                        </button>
                    <?php endif; ?>
                    <?php if ($isAppr === 0 && $isRecom === 1 && $canReject && !$isOwner): ?>
                        <button type="submit" name="btnNotApproved" value="<?php echo $lId; ?>" class="btn btn-danger rounded-3">
                            <i class="bi bi-x-circle me-1"></i>Reject
                        </button>
                    <?php endif; ?>

                    <?php if (in_array($isAppr, [0, 1]) && $isRecom !== -1 && ($isOwner || $canApprove)): ?>
                        <button type="button" class="btn btn-outline-danger rounded-3" data-bs-toggle="modal" data-bs-target="#cancelModal<?php echo $lId; ?>" data-bs-dismiss="modal">
                            <i class="bi bi-slash-circle me-1"></i>Cancel Leave
                        </button>
                    <?php endif; ?>

                    <?php if ($canPrint): ?>
                        <a href="printApplicationForUser.php?id=<?php echo $lId; ?>" target="_blank" class="btn btn-outline-secondary rounded-3">
                            <i class="bi bi-printer me-1"></i>Print
                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Close</button>
                </form>
            </div>
        </div>
    </div>
</div>
