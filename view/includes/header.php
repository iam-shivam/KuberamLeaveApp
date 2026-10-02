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
    <link rel="stylesheet" href="<?php echo $assetPath; ?>css/hr-workspace.css">
    
    <!-- Instant Theme Initializer & Universal Global Theme Switcher Script -->
    <script>
    (function () {
        var storedTheme = localStorage.getItem('kuberam_theme_pref');
        var theme = storedTheme || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-bs-theme', theme);
    })();

    window.toggleAppTheme = function() {
        var current = document.documentElement.getAttribute('data-bs-theme') || 'light';
        var nextTheme = (current === 'dark') ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', nextTheme);
        if (document.body) {
            document.body.setAttribute('data-bs-theme', nextTheme);
        }
        try {
            localStorage.setItem('kuberam_theme_pref', nextTheme);
        } catch (e) {}

        var btns = document.querySelectorAll('#theme-toggle-btn, .theme-toggle-btn, [data-action="toggle-theme"]');
        btns.forEach(function(btn) {
            var icon = btn.querySelector('i');
            if (icon) {
                if (nextTheme === 'dark') {
                    icon.className = 'bi bi-sun-fill text-warning fs-5';
                    btn.setAttribute('title', 'Switch to Light Mode');
                } else {
                    icon.className = 'bi bi-moon-stars-fill text-body-secondary fs-5';
                    btn.setAttribute('title', 'Switch to Dark Mode');
                }
            }
        });

        window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: nextTheme } }));
    };

    function toggleAppTheme() {
        if (typeof window.toggleAppTheme === 'function') {
            window.toggleAppTheme();
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        var current = document.documentElement.getAttribute('data-bs-theme') || 'light';
        if (document.body) {
            document.body.setAttribute('data-bs-theme', current);
        }
        var btns = document.querySelectorAll('#theme-toggle-btn, .theme-toggle-btn, [data-action="toggle-theme"]');
        btns.forEach(function(btn) {
            var icon = btn.querySelector('i');
            if (icon) {
                if (current === 'dark') {
                    icon.className = 'bi bi-sun-fill text-warning fs-5';
                    btn.setAttribute('title', 'Switch to Light Mode');
                } else {
                    icon.className = 'bi bi-moon-stars-fill text-body-secondary fs-5';
                    btn.setAttribute('title', 'Switch to Dark Mode');
                }
            }
        });
    });
    </script>

    <!-- JS Vendor Libraries (FullCalendar, Chart.js, Export Helpers) -->
    <script src="<?php echo $assetPath; ?>js/fullcalendar.min.js"></script>
    <script src="<?php echo $assetPath; ?>js/chart.min.js"></script>
    <script src="<?php echo $assetPath; ?>js/export-helpers.js"></script>
</head>
<body>
