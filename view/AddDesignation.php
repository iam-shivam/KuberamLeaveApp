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

$pageTitle = "Kuberam Infotech | Add Designation";
$pageHeaderTitle = "Create Designation";
$assetPath = "../assets/";
include("includes/header.php");

$objDesignation = new Designation();
$dptResult = $objDesignation->getAllDpt();
?>

<div id="app-wrapper">
    <?php include("includes/sidebar.php"); ?>

    <div id="app-main">
        <?php include("includes/topbar.php"); ?>

        <main id="app-content">
            <div class="row justify-content-center">
                <div class="col-12 col-md-8 col-lg-6">
                    <div class="card-modern">
                        <div class="card-header-modern">
                            <h5 class="m-0 font-heading fw-bold">
                                <i class="bi bi-briefcase-fill text-primary me-2"></i>Add New Designation
                            </h5>
                            <a href="ListDesignation.php" class="btn btn-light border btn-sm font-heading">
                                <i class="bi bi-arrow-left me-1"></i> View List
                            </a>
                        </div>
                        <div class="card-body-modern">
                            <?php if (isset($_SESSION['msgForDesiCreate']) && $_SESSION['msgForDesiCreate'] == 1): ?>
                                <div class="alert alert-success border-0 rounded-3 mb-4 d-flex align-items-center gap-2">
                                    <i class="bi bi-check-circle-fill fs-5"></i>
                                    <div>
                                        <strong>Designation Created Successfully!</strong>
                                    </div>
                                </div>
                                <?php unset($_SESSION['msgForDesiCreate']); ?>
                            <?php endif; ?>

                            <form role="form" action="../controller/AddDesignationController.php" method="post">
                                <div class="mb-3">
                                    <label for="dptSelect" class="form-label">Department</label>
                                    <select class="form-select" name="cat" id="dptSelect" required>
                                        <option value="">Select Department...</option>
                                        <?php
                                        while ($row = mysqli_fetch_array($dptResult)) {
                                            echo "<option value='".$row['dptId']."'>".htmlspecialchars($row['dptName'])."</option>";
                                        }
                                        ?>
                                    </select>
                                </div>

                                <div class="mb-4">
                                    <label for="desiDesignationName" class="form-label">Designation Title</label>
                                    <input type="text" class="form-control" placeholder="e.g. Senior Software Engineer, HR Specialist..." name="desiDesignationName" id="desiDesignationName" required>
                                </div>

                                <button type="submit" name="btnSubmit" class="btn btn-primary-kuberam w-100 py-2.5 font-heading fw-semibold">
                                    <i class="bi bi-check-circle-fill me-1"></i> Save Designation
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include("includes/footer.php"); ?>
