<?php

require_once(__DIR__ . '/environment.php');

$allowEmptyPassword = in_array(APP_ENV, ['local', 'development', 'test', 'testing'], true);

if (!defined('DB_HOST')) {
    define('DB_HOST', kuberamRequireEnvironmentValue('DB_HOST', 'Database'));
}

if (!defined('DB_PORT')) {
    $databasePort = filter_var(
        kuberamRequireEnvironmentValue('DB_PORT', 'Database'),
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 65535]]
    );

    if ($databasePort === false) {
        error_log('Database configuration contains an invalid DB_PORT value.');
        throw new RuntimeException('Database configuration is incomplete.');
    }

    define('DB_PORT', $databasePort);
}

if (!defined('DB_USER')) {
    define('DB_USER', kuberamRequireEnvironmentValue('DB_USER', 'Database'));
}

if (!defined('DB_PASS')) {
    define('DB_PASS', kuberamRequireEnvironmentValue('DB_PASS', 'Database', $allowEmptyPassword));
}

if (!defined('DB_NAME')) {
    define('DB_NAME', kuberamRequireEnvironmentValue('DB_NAME', 'Database'));
}
