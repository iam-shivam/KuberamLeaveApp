<?php
include_once("../model/HolidayModel.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once("includes/security.php");

$pageTitle = "Kuberam Infotech | Holiday Calendar";
$pageHeaderTitle = "Company Holiday Calendar";
$assetPath = "../assets/";
include("includes/header.php");

$objHoliday = new HolidayModel();
$holidaysRes = $objHoliday->getAllHolidays();
$canManage = hasPermission('holiday.manage');
?>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content">
            <?php if (isset($_SESSION['holidaySuccess'])): ?>
                <div class="alert alert-success border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div><?php echo htmlspecialchars($_SESSION['holidaySuccess']); unset($_SESSION['holidaySuccess']); ?></div>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['holidayError'])): ?>
                <div class="alert alert-danger border-0 rounded-3 p-3 mb-4 d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div><?php echo htmlspecialchars($_SESSION['holidayError']); unset($_SESSION['holidayError']); ?></div>
                </div>
            <?php endif; ?>

            <!-- Standard Indian Bank-Style Saturday & Weekend Schedule Visual Card -->
            <div class="card border-0 rounded-4 shadow-sm mb-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                        <div>
                            <h6 class="font-heading fw-bold m-0 text-primary">
                                <i class="bi bi-bank2 me-2"></i>Saturday & Weekend Office Calendar Rules
                            </h6>
                            <small class="text-muted">Standard Indian Bank-Style Saturday Schedule (2nd & 4th Saturday Holidays)</small>
                        </div>
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fw-semibold small">Active Schedule</span>
                    </div>

                    <div class="row g-2">
                        <div class="col-6 col-sm-4 col-md-2">
                            <div class="sat-day-card working">
                                <div class="fw-bold small text-body">1st Saturday</div>
                                <div class="badge bg-success-subtle text-success rounded-pill px-2 py-0.5 mt-1" style="font-size: 0.68rem;">Working Day</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-4 col-md-2">
                            <div class="sat-day-card holiday">
                                <div class="fw-bold small text-body">2nd Saturday</div>
                                <div class="badge bg-danger-subtle text-danger rounded-pill px-2 py-0.5 mt-1" style="font-size: 0.68rem;">Bank Holiday</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-4 col-md-2">
                            <div class="sat-day-card working">
                                <div class="fw-bold small text-body">3rd Saturday</div>
                                <div class="badge bg-success-subtle text-success rounded-pill px-2 py-0.5 mt-1" style="font-size: 0.68rem;">Working Day</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-4 col-md-2">
                            <div class="sat-day-card holiday">
                                <div class="fw-bold small text-body">4th Saturday</div>
                                <div class="badge bg-danger-subtle text-danger rounded-pill px-2 py-0.5 mt-1" style="font-size: 0.68rem;">Bank Holiday</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-4 col-md-2">
                            <div class="sat-day-card working">
                                <div class="fw-bold small text-body">5th Saturday</div>
                                <div class="badge bg-success-subtle text-success rounded-pill px-2 py-0.5 mt-1" style="font-size: 0.68rem;">Working Day</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-4 col-md-2">
                            <div class="sat-day-card holiday">
                                <div class="fw-bold small text-body">All Sundays</div>
                                <div class="badge bg-secondary-subtle text-muted rounded-pill px-2 py-0.5 mt-1" style="font-size: 0.68rem;">Weekly Off</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-modern mb-4">
                <div class="card-header-modern flex-wrap gap-3">
                    <div>
                        <h5 class="m-0 font-heading fw-bold">
                            <i class="bi bi-calendar-event-fill text-primary me-2"></i>Official Company Holidays (<?php echo date('Y'); ?>)
                        </h5>
                        <small class="text-muted">Company holidays and system schedule management for Kuberam Infotech</small>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <?php if ($canManage): ?>
                            <button type="button" class="btn btn-primary-kuberam btn-sm font-heading fw-semibold d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#addHolidayModal">
                                <i class="bi bi-plus-lg"></i> Add New Holiday
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card-body-modern p-0">
                    <div class="table-responsive-modern">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th>Holiday Date</th>
                                    <th>Day</th>
                                    <th>Holiday Name</th>
                                    <th>Description</th>
                                    <th>Status</th>
                                    <?php if ($canManage): ?>
                                        <th class="text-end">Actions</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $rowCount = 0;
                                $today = date('Y-m-d');
                                if ($holidaysRes) {
                                    while ($hRow = mysqli_fetch_array($holidaysRes)) {
                                        $rowCount++;
                                        $hDate = $hRow['holiday_date'];
                                        $isPast = ($hDate < $today);
                                        $isActive = isset($hRow['is_active']) ? (intval($hRow['is_active']) === 1) : true;
                                ?>
                                        <tr class="<?php echo ($isPast || !$isActive) ? 'text-muted opacity-75' : ''; ?>">
                                            <td class="fw-bold text-primary">
                                                <i class="bi bi-calendar-check me-2"></i><?php echo date('F d, Y', strtotime($hDate)); ?>
                                            </td>
                                            <td class="fw-semibold text-body">
                                                <?php echo date('l', strtotime($hDate)); ?>
                                            </td>
                                            <td class="fw-bold">
                                                <?php echo htmlspecialchars($hRow['holiday_name']); ?>
                                            </td>
                                            <td class="small text-muted">
                                                <?php echo htmlspecialchars($hRow['description'] ?? 'Official Company Holiday'); ?>
                                            </td>
                                            <td>
                                                <?php if (!$isActive): ?>
                                                    <span class="badge bg-secondary-subtle text-muted rounded-pill">Disabled</span>
                                                <?php elseif ($isPast): ?>
                                                    <span class="badge bg-secondary-subtle text-muted rounded-pill">Completed</span>
                                                <?php else: ?>
                                                    <span class="badge-status approved">Upcoming</span>
                                                <?php endif; ?>
                                            </td>
                                            <?php if ($canManage): ?>
                                                <td class="text-end">
                                                    <form action="../controller/HolidayController.php" method="post" class="d-inline">
                                                        <?php renderCsrfField(); ?>
                                                        <input type="hidden" name="holiday_id" value="<?php echo $hRow['id']; ?>">
                                                        <input type="hidden" name="is_active" value="<?php echo $isActive ? '0' : '1'; ?>">
                                                        <button type="submit" name="btnToggleStatus" class="btn btn-sm <?php echo $isActive ? 'btn-outline-warning' : 'btn-outline-success'; ?>" title="<?php echo $isActive ? 'Deactivate Holiday' : 'Activate Holiday'; ?>">
                                                            <i class="bi <?php echo $isActive ? 'bi-eye-slash-fill' : 'bi-eye-fill'; ?>"></i>
                                                        </button>
                                                    </form>
                                                    <form action="../controller/HolidayController.php" method="post" class="d-inline ms-1">
                                                        <?php renderCsrfField(); ?>
                                                        <input type="hidden" name="holiday_id" value="<?php echo $hRow['id']; ?>">
                                                        <button type="submit" name="btnDeleteHoliday" class="btn btn-sm btn-outline-danger" title="Delete Holiday" data-confirm="Are you sure you want to remove this company holiday?" data-confirm-title="Delete Holiday">
                                                            <i class="bi bi-trash-fill"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                <?php
                                    }
                                }
                                ?>

                                <?php if ($rowCount == 0): ?>
                                    <tr>
                                        <td colspan="<?php echo $canManage ? '6' : '5'; ?>" class="p-0">
                                            <div class="empty-state">
                                                <i class="bi bi-calendar-x empty-state-icon"></i>
                                                <div class="empty-state-title">No Holidays Registered</div>
                                                <div class="empty-state-desc">No company holidays have been configured in the system.</div>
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

<?php if ($canManage): ?>
<!-- Add Holiday Modal -->
<div class="modal fade" id="addHolidayModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-primary text-white p-4">
                <h5 class="modal-title font-heading fw-bold m-0">
                    <i class="bi bi-calendar-plus-fill me-2"></i>Add Official System Holiday
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="../controller/HolidayController.php" method="post">
                <div class="modal-body p-4">
                    <?php renderCsrfField(); ?>
                    
                    <div class="mb-3">
                        <label for="holiday_name" class="form-label font-heading fw-semibold">Holiday Name</label>
                        <input type="text" name="holiday_name" id="holiday_name" class="form-control" placeholder="e.g. Independence Day, Diwali" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="start_date" class="form-label font-heading fw-semibold">Start Date</label>
                            <input type="date" name="start_date" id="start_date" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="end_date" class="form-label font-heading fw-semibold">End Date (Optional)</label>
                            <input type="date" name="end_date" id="end_date" class="form-control">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label font-heading fw-semibold">Description / Remarks</label>
                        <textarea name="description" id="description" rows="3" class="form-control" placeholder="e.g. Official National Holiday / Office Closed"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3">
                    <button type="button" class="btn btn-secondary px-4 font-heading" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="btnAddHoliday" class="btn btn-primary-kuberam px-4 font-heading fw-semibold">
                        <i class="bi bi-check-lg me-1"></i> Save Holiday
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include("includes/footer.php"); ?>
