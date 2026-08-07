<?php 
$assetPath = "../assets/";
$pageTitle = "Kuberam Infotech | 404 Not Found";
include("includes/header.php");
?>

<div class="auth-page position-relative">
    <div class="auth-card text-center" style="max-width: 480px;">
        <div class="mb-4">
            <img src="../assets/images/KuberamInfotechIcon.png" alt="Kuberam Infotech" class="brand-logo-icon mb-3" style="width: 54px; height: 54px;">
            <h1 class="display-4 font-heading fw-bold text-primary mb-0">404</h1>
            <h4 class="font-heading fw-bold mt-2">Page Not Found</h4>
            <p class="text-muted small">The requested page or resource could not be located or you don't have sufficient privileges.</p>
        </div>

        <a href="../index.php" class="btn btn-primary-kuberam w-100 py-2.5 font-heading fw-semibold">
            <i class="bi bi-house-door-fill me-1"></i> Return to Main Portal
        </a>
    </div>
</div>

<?php include("includes/footer.php"); ?>
