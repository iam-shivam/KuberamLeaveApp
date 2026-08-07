<?php 
include("../model/DesignationModel.php"); 

if (!isset($_SESSION['officeUserName'])) {
    header("Location: ../index.php");
    exit();
}

if ($_SESSION['empType'] != 1) {
    header("Location: LeaveApplication.php");
    exit();
}

$pageTitle = "Kuberam Infotech | Designation Directory";
$pageHeaderTitle = "Designation Management";
$assetPath = "../assets/";
include("includes/header.php");

$objDesignation = new Designation();
$dptResult = $objDesignation->getAllDpt();
$singleResult = $objDesignation->getAllDesi();
?>

<script>
// Dynamic non-refreshing designation directory row filter
function filterDesignationTable() {
    var dptId = document.getElementById('catSelect').value;
    var searchVal = document.getElementById('desiSearch').value.toLowerCase().trim();
    var rows = document.querySelectorAll('#designation-table tbody tr');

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
                            <i class="bi bi-briefcase-fill text-primary me-2"></i>Company Designations
                        </h5>
                        <small class="text-muted">Manage designation titles mapped per department</small>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <a href="AddDesignation.php" class="btn btn-primary-kuberam btn-sm font-heading d-inline-flex align-items-center gap-1">
                            <i class="bi bi-plus-circle-fill"></i> Add Designation
                        </a>
                    </div>
                </div>

                <div class="card-body-modern">
                    <form role="form" method="get" onsubmit="return false;">
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-5 col-lg-4">
                                <label for="catSelect" class="form-label text-muted small fw-semibold">Filter by Department</label>
                                <select class="form-select" name="cat" id="catSelect" onchange="filterDesignationTable()">
                                    <option value="">All Departments</option>
                                    <?php
                                    while ($row = mysqli_fetch_array($dptResult)) {
                                        echo "<option value='".$row['dptId']."'>".htmlspecialchars($row['dptName'])."</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="col-12 col-md-7 col-lg-5 ms-auto">
                                <label for="desiSearch" class="form-label text-muted small fw-semibold">Search Designation</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-body-tertiary border-end-0 text-muted">
                                        <i class="bi bi-search"></i>
                                    </span>
                                    <input type="text" class="form-control border-start-0" id="desiSearch" placeholder="Filter by designation or department..." oninput="filterDesignationTable()">
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive-modern">
                            <table class="table-modern" id="designation-table">
                                <thead>
                                    <tr>
                                        <th>Designation Name</th>
                                        <th>Department</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $rowCount = 0;
                                    while ($singleResult && ($empResult = mysqli_fetch_array($singleResult))) {
                                        $rowCount++;
                                    ?>
                                        <tr data-dept-id="<?php echo htmlspecialchars($empResult['desiDptId'] ?? ''); ?>">
                                            <td class="fw-bold text-primary">
                                                <i class="bi bi-briefcase me-2"></i><?php echo htmlspecialchars($empResult['desiDesignationName']); ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary-subtle text-body rounded-pill"><?php echo htmlspecialchars($empResult['dptName']); ?></span>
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
                                                    <i class="bi bi-briefcase empty-state-icon"></i>
                                                    <div class="empty-state-title">No Designations Found</div>
                                                    <div class="empty-state-desc">No designations found for the selected department filter.</div>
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
