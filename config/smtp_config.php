<?php

require_once(__DIR__ . '/environment.php');

if (!defined('SMTP_HOST')) {
    define('SMTP_HOST', trim((string) kuberamEnvironmentValue('SMTP_HOST')));
}

if (!defined('SMTP_PORT')) {
    $smtpPort = filter_var(kuberamEnvironmentValue('SMTP_PORT'), FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 65535],
    ]);
    define('SMTP_PORT', $smtpPort === false ? 0 : $smtpPort);
}

if (!defined('SMTP_ENCRYPTION')) {
    $smtpEncryption = strtolower(trim((string) kuberamEnvironmentValue('SMTP_ENCRYPTION')));
    define('SMTP_ENCRYPTION', in_array($smtpEncryption, ['ssl', 'tls'], true) ? $smtpEncryption : '');
}

if (!defined('SMTP_USERNAME')) {
    define('SMTP_USERNAME', trim((string) kuberamEnvironmentValue('SMTP_USERNAME')));
}

if (!defined('SMTP_PASSWORD')) {
    define('SMTP_PASSWORD', (string) kuberamEnvironmentValue('SMTP_PASSWORD'));
}

if (!defined('FROM_EMAIL')) {
    define('FROM_EMAIL', trim((string) kuberamEnvironmentValue('FROM_EMAIL')));
}

if (!defined('FROM_NAME')) {
    define('FROM_NAME', trim((string) kuberamEnvironmentValue('FROM_NAME')));
}

if (!defined('SMTP_CONFIGURED')) {
    define('SMTP_CONFIGURED', SMTP_HOST !== '' && SMTP_PORT > 0 && SMTP_USERNAME !== '' && SMTP_PASSWORD !== '');
}
