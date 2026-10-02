<?php

if (!function_exists('kuberamLoadEnvironmentFile')) {
    function kuberamLoadEnvironmentFile($path)
    {
        if (!is_file($path) || !is_readable($path)) {
            return;
        }

        $values = @parse_ini_file($path, false, INI_SCANNER_RAW);
        if (!is_array($values)) {
            throw new RuntimeException('Environment configuration file is invalid.');
        }

        foreach ($values as $name => $value) {
            if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $name)) {
                continue;
            }

            if (getenv($name) !== false || array_key_exists($name, $_ENV) || array_key_exists($name, $_SERVER)) {
                continue;
            }

            $stringValue = (string) $value;
            putenv($name . '=' . $stringValue);
            $_ENV[$name] = $stringValue;
            $_SERVER[$name] = $stringValue;
        }
    }
}

$processEnvironment = getenv('APP_ENV');
$hasProcessEnvironment = $processEnvironment !== false
    || array_key_exists('APP_ENV', $_ENV)
    || array_key_exists('APP_ENV', $_SERVER);
if (!$hasProcessEnvironment) {
    kuberamLoadEnvironmentFile(dirname(__DIR__) . '/.env');
}

if (!function_exists('kuberamEnvironmentValue')) {
    function kuberamEnvironmentValue($name)
    {
        $value = getenv($name);
        if ($value !== false) {
            return (string) $value;
        }

        if (array_key_exists($name, $_ENV)) {
            return (string) $_ENV[$name];
        }

        if (array_key_exists($name, $_SERVER)) {
            return (string) $_SERVER[$name];
        }

        return null;
    }
}

if (!function_exists('kuberamRequireEnvironmentValue')) {
    function kuberamRequireEnvironmentValue($name, $context, $allowEmpty = false)
    {
        $value = kuberamEnvironmentValue($name);
        if ($value === null || (!$allowEmpty && trim($value) === '')) {
            error_log(sprintf('%s configuration is missing the required %s environment variable.', $context, $name));
            throw new RuntimeException($context . ' configuration is incomplete.');
        }

        return $value;
    }
}

if (!defined('APP_ENV')) {
    $configuredEnvironment = kuberamEnvironmentValue('APP_ENV');
    define('APP_ENV', strtolower(trim($configuredEnvironment ?: 'production')));
}
