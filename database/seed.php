<?php
require_once(__DIR__ . '/../model/ConnectionModel.php');

$success = false;
$errorMsg = '';

$objCon = new Connection();
$objCon->dbConnection();
$conn = $objCon->con;

if (!$conn) {
    $errorMsg = "Database connection failed. Please check MySQL service in XAMPP.";
} else {
    // 1. Run seeder.sql
    $seederFile = __DIR__ . '/seeder.sql';
    $updateFile = __DIR__ . '/update_leave_system.sql';

    if (!file_exists($seederFile)) {
        $errorMsg = "Seeder SQL file not found at " . $seederFile;
    } else {
        $sql = file_get_contents($seederFile);
        if (file_exists($updateFile)) {
            $sql .= "\n" . file_get_contents($updateFile);
        }

        if (mysqli_multi_query($conn, $sql)) {
            do {
                if ($result = mysqli_store_result($conn)) {
                    mysqli_free_result($result);
                }
            } while (mysqli_next_result($conn));
            $success = true;
        } else {
            $success = false;
            $errorMsg = mysqli_error($conn);
        }
    }
    $objCon->dbCloseConnection();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kuberam Infotech | Database Seeder</title>
    <link rel="stylesheet" href="../assets/css/bootstrap5.min.css">
    <link rel="stylesheet" href="../assets/css/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/modern-app.css">
</head>

<body class="auth-page">
    <div class="auth-card text-center" style="max-width: 520px;">
        <div class="mb-4">
            <img src="../assets/images/KUBERAM INFOTECH LOGO.png" alt="Kuberam Infotech" class="auth-logo mb-2">
            <h4 class="font-heading fw-bold mt-2 mb-1">Database Seeder Execution</h4>
            <p class="text-muted small">Kuberam Infotech Enterprise Edition v2.0</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success border-0 rounded-3 text-start p-3 mb-4">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <i class="bi bi-check-circle-fill fs-4 text-success"></i>
                    <h6 class="m-0 font-heading fw-bold">Database Reset & Seeded Successfully!</h6>
                </div>
                <div class="small text-muted mb-3">All previous sample user records have been cleared and your primary Admin
                    Accounts have been seeded.</div>

                <div class="bg-body-tertiary p-3 rounded-3 border small mb-3">
                    <h6 class="fw-bold text-primary mb-2">Admin Account #1</h6>
                    <div class="mb-1"><strong>Name:</strong> Vinay Patel</div>
                    <div class="mb-1"><strong>Email / Login:</strong> <code
                            class="text-primary">vinaypatel.vp4141@gmail.com</code></div>
                    <div class="mb-1"><strong>Office Code:</strong> <code class="text-primary">BOE0001</code></div>
                    <div><strong>Password:</strong> <code class="text-danger">7359414155V&vinay</code></div>
                </div>

                <div class="bg-body-tertiary p-3 rounded-3 border small mb-3">
                    <h6 class="fw-bold text-primary mb-2">Admin Account #2</h6>
                    <div class="mb-1"><strong>Name:</strong> Jay Mehta</div>
                    <div class="mb-1"><strong>Email / Login:</strong> <code class="text-primary">jmehta721@gmail.com</code>
                    </div>
                    <div class="mb-1"><strong>Office Code:</strong> <code class="text-primary">BOE0002</code></div>
                    <div><strong>Password:</strong> <code class="text-danger">8155943833J&jay</code></div>
                </div>
            </div>

            <a href="../index.php" class="btn btn-primary-kuberam w-100 py-2.5 font-heading fw-semibold">
                <i class="bi bi-box-arrow-in-right me-1"></i> Proceed to Login Portal
            </a>
        <?php else: ?>
            <div class="alert alert-danger border-0 rounded-3 text-start p-3 mb-4">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <i class="bi bi-exclamation-triangle-fill fs-4 text-danger"></i>
                    <h6 class="m-0 font-heading fw-bold">Database Seeding Error</h6>
                </div>
                <div class="small"><?php echo htmlspecialchars($errorMsg); ?></div>
            </div>

            <a href="seed.php" class="btn btn-light border w-100 py-2">
                Try Again
            </a>
        <?php endif; ?>
    </div>
</body>

</html>