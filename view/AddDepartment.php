<?php 
include("../model/DepartmentModel.php"); 

if (!isset($_SESSION['officeUserName'])) {
    header("Location: ../index.php");
    exit();
}

if ($_SESSION['empType'] != 1) {
    header("Location: LeaveApplication.php");
    exit();
}

$pageTitle = "Kuberam Infotech | Add Department";
$pageHeaderTitle = "Create Department";
$assetPath = "../assets/";
include("includes/header.php");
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
                                <i class="bi bi-building-plus text-primary me-2"></i>Add New Department
                            </h5>
                            <a href="ListDepartment.php" class="btn btn-light border btn-sm font-heading">
                                <i class="bi bi-arrow-left me-1"></i> View List
                            </a>
                        </div>
                        <div class="card-body-modern">
                            <?php if (isset($_SESSION['msgForDptCreate']) && $_SESSION['msgForDptCreate'] == 1): ?>
                                <div class="alert alert-success border-0 rounded-3 mb-4 d-flex align-items-center gap-2">
                                    <i class="bi bi-check-circle-fill fs-5"></i>
                                    <div>
                                        <strong>Department Created Successfully!</strong>
                                    </div>
                                </div>
                                <?php unset($_SESSION['msgForDptCreate']); ?>
                            <?php endif; ?>

                            <form role="form" action="../controller/AddDepartmentController.php" method="post">
                                <div class="mb-4">
                                    <label for="dptName" class="form-label">Department Name</label>
                                    <input type="text" class="form-control" placeholder="e.g. Information Technology, Human Resources..." name="dptName" id="dptName" required>
                                </div>

                                <button type="submit" name="btnSubmit" class="btn btn-primary-kuberam w-100 py-2.5 font-heading fw-semibold">
                                    <i class="bi bi-check-circle-fill me-1"></i> Save Department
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