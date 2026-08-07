<?php
// ==========================================================================
// Kuberam Infotech Leave Management System - Database Configuration
// ==========================================================================
// Hostinger Deployment Instructions:
// Update DB_NAME, DB_USER, and DB_PASS below with your Hostinger MySQL details.
// You can find these in Hostinger hPanel -> Databases -> MySQL Databases.
// ==========================================================================

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'leaveapp');
