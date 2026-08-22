<?php
if (file_exists(__DIR__ . '/../config/smtp_config.php')) {
    require_once(__DIR__ . '/../config/smtp_config.php');
}

require_once(__DIR__ . '/../vendor/autoload.php');

class Mailer
{
    var $transport;
    var $mailer;

    public function initMailer()
    {
        include_once(__DIR__ . "/SystemSettingModel.php");
        $objSetting = new SystemSetting();

        $host = $objSetting->getSetting('smtp_host', defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com');
        $port = intval($objSetting->getSetting('smtp_port', defined('SMTP_PORT') ? SMTP_PORT : 465));
        $enc = $objSetting->getSetting('smtp_encryption', defined('SMTP_ENCRYPTION') ? SMTP_ENCRYPTION : 'ssl');
        if ($enc === 'none' || $enc === '') {
            $enc = null;
        }
        $user = $objSetting->getSetting('smtp_username', defined('SMTP_USERNAME') ? SMTP_USERNAME : 'kuberaminfotech@gmail.com');
        $pass = $objSetting->getSetting('smtp_password', defined('SMTP_PASSWORD') ? SMTP_PASSWORD : '');

        // Create Swift SMTP Transport
        $this->transport = Swift_SmtpTransport::newInstance($host, $port, $enc)
            ->setUsername($user)
            ->setPassword($pass);

        $this->mailer = Swift_Mailer::newInstance($this->transport);
    }

    public function sendMessage($mailTo, $password)
    {
        try {
            include_once(__DIR__ . "/SystemSettingModel.php");
            $objSetting = new SystemSetting();
            $emailEnabled = ($objSetting->getSetting('email_notifications_enabled', '1') == '1');
            if (!$emailEnabled) {
                return false;
            }

            if (!$this->mailer) {
                $this->initMailer();
            }
            $fromEmail = $objSetting->getSetting('from_email', defined('FROM_EMAIL') ? FROM_EMAIL : 'kuberaminfotech@gmail.com');
            $fromName = $objSetting->getSetting('from_name', defined('FROM_NAME') ? FROM_NAME : 'Kuberam Infotech HR');

            $message = Swift_Message::newInstance('Recovered Password')
                ->setFrom(array($fromEmail => $fromName))
                ->setTo(array($mailTo => "Forgot Password"))
                ->setBody('Here is your recovered portal password: ' . $password);

            $result = $this->mailer->send($message);
            return $result;
        } catch (Exception $e) {
            $this->logEmailFallback($mailTo, 'Recovered Password', 'Here is your recovered portal password: ' . $password, $e->getMessage());
            return false;
        }
    }

    public function sendWelcomeEmail($mailTo, $empName, $empCode, $tempPassword)
    {
        include_once(__DIR__ . "/SystemSettingModel.php");
        $objSetting = new SystemSetting();
        $emailEnabled = ($objSetting->getSetting('email_notifications_enabled', '1') == '1');
        if (!$emailEnabled) {
            return false;
        }

        include_once(__DIR__ . "/../config/app_config.php");
        $loginUrl = getAppUrl() . "/index.php";

        $htmlBody = "
        <!DOCTYPE html>
        <html>
        <body style='font-family: Arial, sans-serif; background-color: #f8fafc; padding: 20px; color: #0f172a;'>
            <div style='max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; padding: 30px; border: 1px solid #e2e8f0;'>
                <div style='text-align: center; padding-bottom: 20px; border-bottom: 1px solid #e2e8f0;'>
                    <h2 style='color: #2563eb; margin: 0;'>Kuberam Infotech</h2>
                    <p style='color: #64748b; font-size: 14px; margin-top: 5px;'>Leave Management System - Enterprise Portal</p>
                </div>
                <div style='padding: 20px 0;'>
                    <h3 style='color: #0f172a;'>Welcome, " . htmlspecialchars($empName) . "!</h3>
                    <p style='color: #475569;'>Your employee account has been created successfully. Below are your official system login credentials:</p>
                    
                    <div style='background-color: #f1f5f9; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                        <p style='margin: 5px 0;'><strong>Employee ID / Office Code:</strong> <code style='color: #2563eb; font-size: 16px;'>" . htmlspecialchars($empCode) . "</code></p>
                        <p style='margin: 5px 0;'><strong>Registered Email:</strong> " . htmlspecialchars($mailTo) . "</p>
                        <p style='margin: 5px 0;'><strong>Temporary Password:</strong> <code style='color: #ef4444; font-size: 16px;'>" . htmlspecialchars($tempPassword) . "</code></p>
                    </div>

                    <div style='background-color: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; border-radius: 4px; margin-bottom: 20px;'>
                        <p style='margin: 0; color: #92400e; font-size: 13px;'>
                            <strong>Security Notice:</strong> Upon your first login, you will be required to change your temporary password to a secure personal password.
                        </p>
                    </div>

                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='" . $loginUrl . "' style='background-color: #2563eb; color: #ffffff; padding: 12px 28px; border-radius: 6px; text-decoration: none; font-weight: bold; display: inline-block;'>Login to Portal</a>
                    </div>
                </div>
                <div style='text-align: center; padding-top: 20px; border-top: 1px solid #e2e8f0; color: #94a3b8; font-size: 12px;'>
                    © " . date('Y') . " Kuberam Infotech. All rights reserved.
                </div>
            </div>
        </body>
        </html>
        ";

        try {
            if (!$this->mailer) {
                $this->initMailer();
            }
            $fromEmail = $objSetting->getSetting('from_email', defined('FROM_EMAIL') ? FROM_EMAIL : 'kuberaminfotech@gmail.com');
            $fromName = $objSetting->getSetting('from_name', defined('FROM_NAME') ? FROM_NAME : 'Kuberam Infotech HR');

            $message = Swift_Message::newInstance('Welcome to Kuberam Infotech - Your Account Credentials')
                ->setFrom(array($fromEmail => $fromName))
                ->setTo(array($mailTo => $empName))
                ->setBody($htmlBody, 'text/html');

            $result = $this->mailer->send($message);
            return $result;
        } catch (Exception $e) {
            $this->logEmailFallback($mailTo, 'Welcome to Kuberam Infotech', "Employee ID: $empCode | Temp Password: $tempPassword | Login URL: $loginUrl", $e->getMessage());
            return false;
        }
    }

    public function sendOnboardingNotificationEmail($hrEmail, $empName, $empCode)
    {
        include_once(__DIR__ . "/SystemSettingModel.php");
        $objSetting = new SystemSetting();
        $emailEnabled = ($objSetting->getSetting('email_notifications_enabled', '1') == '1');
        if (!$emailEnabled || empty($hrEmail)) {
            return false;
        }

        include_once(__DIR__ . "/../config/app_config.php");
        $portalUrl = getAppUrl() . "/view/EmployeeDocuments.php";

        $htmlBody = "
        <!DOCTYPE html>
        <html>
        <body style='font-family: Arial, sans-serif; background-color: #f8fafc; padding: 20px; color: #0f172a;'>
            <div style='max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; padding: 30px; border: 1px solid #e2e8f0;'>
                <div style='text-align: center; padding-bottom: 20px; border-bottom: 1px solid #e2e8f0;'>
                    <h2 style='color: #2563eb; margin: 0;'>Kuberam Infotech</h2>
                    <p style='color: #64748b; font-size: 14px; margin-top: 5px;'>Employee Management System - HR Notice</p>
                </div>
                <div style='padding: 20px 0;'>
                    <h3 style='color: #0f172a;'>Employee Onboarding Completed</h3>
                    <p style='color: #475569;'>Employee <strong>" . htmlspecialchars($empName) . "</strong> (Code: <code>" . htmlspecialchars($empCode) . "</code>) has completed their profile onboarding submission.</p>
                    
                    <div style='background-color: #f1f5f9; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                        <p style='margin: 5px 0;'><strong>Submission Status:</strong> <span style='color: #16a34a; font-weight: bold;'>COMPLETED</span></p>
                        <p style='margin: 5px 0;'><strong>Aadhaar Status:</strong> Submitted for Verification</p>
                        <p style='margin: 5px 0;'><strong>Bank Details Status:</strong> Recorded</p>
                    </div>

                    <div style='background-color: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; border-radius: 4px; margin-bottom: 20px;'>
                        <p style='margin: 0; color: #92400e; font-size: 13px;'>
                            <strong>Security Notice:</strong> In compliance with Aadhaar privacy regulations, sensitive documents are not attached to emails. Please log in to the portal to securely inspect and verify documents.
                        </p>
                    </div>

                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='" . $portalUrl . "' style='background-color: #2563eb; color: #ffffff; padding: 12px 28px; border-radius: 6px; text-decoration: none; font-weight: bold; display: inline-block;'>View Documents in Portal</a>
                    </div>
                </div>
                <div style='text-align: center; padding-top: 20px; border-top: 1px solid #e2e8f0; color: #94a3b8; font-size: 12px;'>
                    © " . date('Y') . " Kuberam Infotech. All rights reserved.
                </div>
            </div>
        </body>
        </html>
        ";

        try {
            if (!$this->mailer) {
                $this->initMailer();
            }
            $fromEmail = $objSetting->getSetting('from_email', defined('FROM_EMAIL') ? FROM_EMAIL : 'kuberaminfotech@gmail.com');
            $fromName = $objSetting->getSetting('from_name', defined('FROM_NAME') ? FROM_NAME : 'Kuberam Infotech HR');

            $message = Swift_Message::newInstance("Employee Document Submission - $empName ($empCode)")
                ->setFrom(array($fromEmail => $fromName))
                ->setTo(array($hrEmail => "Kuberam Infotech HR"))
                ->setBody($htmlBody, 'text/html');

            return $this->mailer->send($message);
        } catch (Exception $e) {
            $this->logEmailFallback($hrEmail, "Employee Document Submission - $empName", "Employee Code: $empCode Onboarding Completed", $e->getMessage());
            return false;
        }
    }

    private function logEmailFallback($recipient, $subject, $details, $errorMsg)
    {
        $logDir = __DIR__ . '/../logs';
        if (!file_exists($logDir)) {
            @mkdir($logDir, 0777, true);
        }
        $logFile = $logDir . '/email_dispatch.log';
        $entry = "[" . date('Y-m-d H:i:s') . "] TO: $recipient | SUBJECT: $subject | DETAILS: $details | SMTP ERROR: $errorMsg\n";
        @file_put_contents($logFile, $entry, FILE_APPEND);
    }
}