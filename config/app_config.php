<?php
if (!defined('APP_URL')) {
    // Attempt to get from system settings if model is loaded
    if (class_exists('SystemSetting')) {
        $settingObj = new SystemSetting();
        $dbAppUrl = $settingObj->getSetting('app_url', '');
        if (!empty($dbAppUrl)) {
            define('APP_URL', rtrim($dbAppUrl, '/'));
        }
    }
}

if (!function_exists('getAppUrl')) {
    function getAppUrl() {
        return defined('APP_URL')
            ? rtrim(APP_URL, '/')
            : ((isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] !== 'localhost' && $_SERVER['HTTP_HOST'] !== '127.0.0.1')
                ? 'https://leave.kuberaminfotech.com'
                : 'http://localhost/onlineLeaveManagementApplication');
    }
}
?>
