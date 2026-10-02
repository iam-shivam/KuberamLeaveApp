<?php
$assetPath = '../assets/';
$pageTitle = 'Kuberam Infotech | Password Help';
include('includes/header.php');
?>

<main class="auth-page position-relative" id="main-content">
    <div class="auth-card text-center">
        <div class="mb-4">
            <img src="../assets/images/KeberamInfotechLogo.png" alt="Kuberam Infotech" class="auth-logo mb-3"
                style="max-height: 52px; object-fit: contain;">
            <h1 class="h4 font-heading fw-bold mb-2">Password help</h1>
            <p class="text-muted mb-0">Self-service recovery is temporarily unavailable while a secure reset process is being introduced.</p>
        </div>

        <div class="alert alert-warning text-start" role="status">
            Contact your portal administrator through your approved internal support channel. Never send your current password by email or chat.
        </div>

        <a href="../index.php" class="btn btn-primary-kuberam w-100 py-2.5 fw-semibold">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Back to sign in
        </a>

        <div class="mt-4 pt-3 border-top border-secondary border-opacity-10 text-center">
            <small class="text-muted">&copy; <?php echo date('Y'); ?> Kuberam Infotech. All rights reserved.</small>
        </div>
    </div>
</main>

<?php include('includes/footer.php'); ?>
