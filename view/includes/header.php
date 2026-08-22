<?php
if (!isset($assetPath)) {
    $assetPath = file_exists('assets/css/modern-app.css') ? 'assets/' : '../assets/';
}

// Include Security & Session Guard
$securityFile = file_exists('view/includes/security.php') ? 'view/includes/security.php' : 'includes/security.php';
if (file_exists($securityFile)) {
    include_once($securityFile);
}

if (!isset($pageTitle)) {
    $pageTitle = "Kuberam Infotech Leave Management System | Enterprise Edition";
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>

    <!-- Kuberam Infotech Favicon -->
    <link rel="icon" type="image/png" href="<?php echo $assetPath; ?>images/KuberamInfotechIcon.png">
    <link rel="shortcut icon" type="image/png" href="<?php echo $assetPath; ?>images/KuberamInfotechIcon.png">

    <!-- CSS Vendor & Fonts -->
    <link rel="stylesheet" href="<?php echo $assetPath; ?>css/bootstrap5.min.css">
    <link rel="stylesheet" href="<?php echo $assetPath; ?>css/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?php echo $assetPath; ?>css/modern-app.css">
    
    <!-- Instant Theme Initializer Script -->
    <script>
    (function () {
        var storedTheme = localStorage.getItem('kuberam_theme_pref');
        var theme = storedTheme || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-bs-theme', theme);
    })();
    </script>

    <!-- JS Vendor Libraries (FullCalendar, Chart.js, Export Helpers) -->
    <script src="<?php echo $assetPath; ?>js/fullcalendar.min.js"></script>
    <script src="<?php echo $assetPath; ?>js/chart.min.js"></script>
    <script src="<?php echo $assetPath; ?>js/export-helpers.js"></script>
</head>
<body>
