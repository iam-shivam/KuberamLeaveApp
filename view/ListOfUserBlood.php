<?php 
include("../model/EmployeeModel.php"); 

if (!isset($_SESSION['officeUserName'])) {
    header("Location: ../index.php");
    exit();
}

$pageTitle = "Kuberam Infotech | Employee Blood Directory";
$pageHeaderTitle = "Blood Group Directory";
$assetPath = "../assets/";
include("includes/header.php");

$objEmployee = new Employee();
$bldResult = $objEmployee->getEmpBloodInfo();
$singleResult = $objEmployee->getAllEmpBloodInfo();
?>

<script>
// Dynamic non-refreshing blood directory row filter
function filterBloodDirectory() {
    var bId = document.getElementById('bloodSelect').value;
    var searchVal = document.getElementById('bloodSearch').value.toLowerCase().trim();
    var rows = document.querySelectorAll('#blood-table tbody tr');

    rows.forEach(function(row) {
        if (!row.hasAttribute('data-blood-id')) return;
        var rowBlood = row.getAttribute('data-blood-id');
        var rowText = row.textContent.toLowerCase();

        var matchesBlood = (!bId || rowBlood === bId);
        var matchesSearch = (!searchVal || rowText.includes(searchVal));

        if (matchesBlood && matchesSearch) {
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
                            <i class="bi bi-heart-pulse-fill text-danger me-2"></i>Employee Blood Group Directory
                        </h5>
                        <small class="text-muted">Emergency contact information and blood group details</small>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <div class="input-group input-group-sm" style="max-width: 260px;">
                            <span class="input-group-text bg-body-tertiary border-end-0 text-muted">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" id="bloodSearch" class="form-control border-start-0" placeholder="Search employee..." oninput="filterBloodDirectory()">
                        </div>
                    </div>
                </div>

                <div class="card-body-modern">
                    <form role="form" method="get" onsubmit="return false;">
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-5 col-lg-4">
                                <label for="bloodSelect" class="form-label text-muted small fw-semibold">Filter by Blood Group</label>
                                <select class="form-select" name="cat" id="bloodSelect" onchange="filterBloodDirectory()">
                                    <option value="">All Blood Groups</option>
                                    <?php
                                    while ($row = mysqli_fetch_array($bldResult)) {
                                        echo "<option value='".$row['bId']."'>".htmlspecialchars($row['bName'])."</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>

                        <div class="table-responsive-modern">
                            <table class="table-modern" id="blood-table">
                                <thead>
                                    <tr>
                                        <th>Employee Name</th>
                                        <th>Department</th>
                                        <th>Designation</th>
                                        <th>Blood Group</th>
                                        <th>Phone Numbers</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $rowCount = 0;
                                    while ($singleResult && ($row2 = mysqli_fetch_array($singleResult))) {
                                        $rowCount++;
                                    ?>
                                        <tr data-blood-id="<?php echo htmlspecialchars($row2['eBloodGroup'] ?? ''); ?>">
                                            <td class="fw-bold">
                                                <?php echo htmlspecialchars($row2['eFirstName']." ".$row2['eLastName']); ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary-subtle text-body rounded-pill"><?php echo htmlspecialchars($row2['dptName']); ?></span>
                                            </td>
                                            <td class="text-muted">
                                                <?php echo htmlspecialchars($row2['desiDesignationName']); ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-danger-subtle text-danger fw-bold rounded-pill px-3 py-1">
                                                    <i class="bi bi-droplet-fill me-1"></i><?php echo htmlspecialchars($row2['bName']); ?>
                                                </span>
                                            </td>
                                            <td class="small">
                                                <div><i class="bi bi-phone me-1 text-primary"></i>Personal: <?php echo htmlspecialchars($row2['ePhoneNumberPersonal']); ?></div>
                                                <div><i class="bi bi-telephone me-1 text-muted"></i>Office: <?php echo htmlspecialchars($row2['ePhoneNumberOffice']); ?></div>
                                            </td>
                                        </tr>
                                    <?php } ?>

                                    <?php if ($rowCount == 0): ?>
                                        <tr>
                                            <td colspan="5" class="p-0">
                                                <div class="empty-state">
                                                    <i class="bi bi-heart-pulse empty-state-icon"></i>
                                                    <div class="empty-state-title">No Contacts Found</div>
                                                    <div class="empty-state-desc">No employees matching the selected blood group filter.</div>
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