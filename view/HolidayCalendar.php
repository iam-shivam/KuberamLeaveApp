<?php
include_once("../model/HolidayModel.php");

if (!isset($_SESSION['officeUserName'])) {
    header("Location: ../index.php");
    exit();
}

$pageTitle = "Kuberam Infotech | Holiday Calendar";
$pageHeaderTitle = "Company Holiday Calendar";
$assetPath = "../assets/";
include("includes/header.php");

$objHoliday = new HolidayModel();
$holidaysRes = $objHoliday->getAllHolidays();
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
                            <i class="bi bi-calendar-event-fill text-primary me-2"></i>Official Company Holidays (2026)
                        </h5>
                        <small class="text-muted">Company holidays are excluded from chargeable leave days</small>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-success-subtle text-success fw-bold rounded-pill px-3 py-1.5">
                            <i class="bi bi-shield-check me-1"></i>Auto Holiday Deduction Active
                        </span>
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
                                ?>
                                        <tr class="<?php echo $isPast ? 'text-muted opacity-75' : ''; ?>">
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
                                                <?php if ($isPast): ?>
                                                    <span class="badge bg-secondary-subtle text-muted rounded-pill">Completed</span>
                                                <?php else: ?>
                                                    <span class="badge-status approved">Upcoming</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                <?php
                                    }
                                }
                                ?>

                                <?php if ($rowCount == 0): ?>
                                    <tr>
                                        <td colspan="5" class="p-0">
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

<?php include("includes/footer.php"); ?>
