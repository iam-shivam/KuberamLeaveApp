<?php
include_once(__DIR__ . "/../model/SystemSettingModel.php");

class EmailNotificationHelper
{
    /**
     * Send email notification if enabled in system settings
     */
    public static function sendEmail($toEmail, $subject, $body)
    {
        $objSetting = new SystemSetting();
        $emailEnabled = ($objSetting->getSetting('email_notifications_enabled', '1') == '1');

        if (!$emailEnabled || empty($toEmail)) {
            return false;
        }

        $companyName = $objSetting->getSetting('company_name', 'Kuberam Infotech');
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: no-reply@kuberaminfotech.com" . "\r\n";

        $fullMessage = "
        <html>
        <head>
            <title>" . htmlspecialchars($subject) . "</title>
        </head>
        <body style='font-family: Arial, sans-serif; background-color: #f4f6f9; padding: 20px;'>
            <div style='max-width: 600px; margin: 0 auto; background: #ffffff; padding: 24px; border-radius: 8px; border: 1px solid #e2e8f0;'>
                <h3 style='color: #4f46e5; margin-top: 0;'>" . htmlspecialchars($companyName) . " - Portal Notice</h3>
                <div>" . $body . "</div>
                <hr style='border: none; border-top: 1px solid #e2e8f0; margin-top: 24px;'>
                <small style='color: #64748b;'>This is an automated notification from the " . htmlspecialchars($companyName) . " Leave Portal.</small>
            </div>
        </body>
        </html>";

        // Try standard PHP mail function (suppress errors if mail server not setup locally)
        try {
            return @mail($toEmail, $subject, $fullMessage, $headers);
        } catch (Throwable $e) {
            return false;
        }
    }
}
?>
