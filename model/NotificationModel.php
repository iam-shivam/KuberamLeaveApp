<?php
include_once("DbOperationModel.php");
include_once(__DIR__ . "/../config/EmailNotificationHelper.php");

class NotificationModel extends DbOperation
{
    /**
     * Create an in-app notification and dispatch email if configured
     */
    public function createNotification($recipientCode, $eventType, $applicationId, $title, $message, $recipientEmail = '')
    {
        $objConnection = new Connection();
        $objConnection->dbConnection();
        $con = $objConnection->con;

        $safeRecipient = mysqli_real_escape_string($con, $recipientCode);
        $safeType = mysqli_real_escape_string($con, $eventType);
        $safeAppId = intval($applicationId);
        $safeTitle = mysqli_real_escape_string($con, $title);
        $safeMsg = mysqli_real_escape_string($con, $message);

        // Prevent duplicate notification insert for same app ID and event type within last minute
        $checkSql = "SELECT `id` FROM `system_notifications` 
                     WHERE `recipient_code` = '$safeRecipient' 
                     AND `event_type` = '$safeType' 
                     AND `leave_application_id` = $safeAppId 
                     AND `created_at` >= (NOW() - INTERVAL 1 MINUTE)";
        $checkRes = mysqli_query($con, $checkSql);
        if ($checkRes && mysqli_num_rows($checkRes) > 0) {
            $objConnection->dbCloseConnection();
            return false;
        }

        $sql = "INSERT INTO `system_notifications` (`recipient_code`, `event_type`, `leave_application_id`, `title`, `message`, `is_read`, `created_at`) 
                VALUES ('$safeRecipient', '$safeType', $safeAppId, '$safeTitle', '$safeMsg', 0, NOW())";
        
        $res = mysqli_query($con, $sql);
        $objConnection->dbCloseConnection();

        // Dispatch Email if email address provided
        if (!empty($recipientEmail)) {
            EmailNotificationHelper::sendEmail($recipientEmail, $title, "<p>" . nl2br(htmlspecialchars($message)) . "</p>");
        }

        return $res;
    }

    /**
     * Get unread notification count for a user or admin role
     */
    public function getUnreadCount($userCode, $empType = 3)
    {
        $objDbOperation = new DbOperation();
        if ($empType == 1 || $empType == 2) {
            $cond = "(`recipient_code` = '" . addslashes($userCode) . "' OR `recipient_code` = 'ADMIN') AND `is_read` = 0";
        } else {
            $cond = "`recipient_code` = '" . addslashes($userCode) . "' AND `is_read` = 0";
        }
        $res = $objDbOperation->dbSelect("COUNT(`id`) AS cnt", "`system_notifications`", $cond);
        if ($res && ($row = mysqli_fetch_array($res))) {
            return intval($row['cnt']);
        }
        return 0;
    }

    /**
     * Get recent notifications for a user or admin role
     */
    public function getRecentNotifications($userCode, $empType = 3, $limit = 10)
    {
        $objDbOperation = new DbOperation();
        if ($empType == 1 || $empType == 2) {
            $cond = "(`recipient_code` = '" . addslashes($userCode) . "' OR `recipient_code` = 'ADMIN') ORDER BY `id` DESC LIMIT " . intval($limit);
        } else {
            $cond = "`recipient_code` = '" . addslashes($userCode) . "' ORDER BY `id` DESC LIMIT " . intval($limit);
        }
        return $objDbOperation->dbSelect("*", "`system_notifications`", $cond);
    }

    /**
     * Mark a notification as read
     */
    public function markAsRead($notificationId)
    {
        $objConnection = new Connection();
        $objConnection->dbConnection();
        $con = $objConnection->con;

        $nId = intval($notificationId);
        $sql = "UPDATE `system_notifications` SET `is_read` = 1 WHERE `id` = $nId";
        $res = mysqli_query($con, $sql);
        $objConnection->dbCloseConnection();
        return $res;
    }

    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead($userCode)
    {
        $objConnection = new Connection();
        $objConnection->dbConnection();
        $con = $objConnection->con;

        $safeUser = mysqli_real_escape_string($con, $userCode);
        $sql = "UPDATE `system_notifications` SET `is_read` = 1 WHERE `recipient_code` = '$safeUser' OR `recipient_code` = 'ADMIN'";
        $res = mysqli_query($con, $sql);
        $objConnection->dbCloseConnection();
        return $res;
    }
}
?>
