<?php
/**
 * Kuberam Infotech - SMTP Email Configuration Settings
 * Update these settings with your SMTP mail server credentials (e.g., Gmail App Password, Office365, Mailtrap, or Corporate Mail Server).
 */

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 465); // 465 for SSL, 587 for TLS
define('SMTP_ENCRYPTION', 'ssl'); // 'ssl' or 'tls' or null

// SMTP Authentication Credentials
define('SMTP_USERNAME', 'kuberaminfotech@gmail.com');
define('SMTP_PASSWORD', 'njgy uxtd cmpe okxk'); // Enter Gmail 16-character App Password here

// Sender Identity
define('FROM_EMAIL', 'kuberaminfotech@gmail.com');
define('FROM_NAME', 'Kuberam Infotech HR Portal');

