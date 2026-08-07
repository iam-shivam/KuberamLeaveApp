<?php
include_once("DbOperationModel.php");

class SystemSetting extends DbOperation
{
    /**
     * Fetch a system setting value by key with fallback default
     */
    public function getSetting($key, $default = '')
    {
        $objDbOperation = new DbOperation();
        $columnsName = "`setting_value`";
        $tablesName = "`system_settings`";
        $conditions = "`setting_key` = '" . addslashes($key) . "'";
        $result = $objDbOperation->dbSelect($columnsName, $tablesName, $conditions);
        
        if ($result && ($row = mysqli_fetch_array($result))) {
            return $row['setting_value'];
        }
        return $default;
    }

    /**
     * Update or insert a system setting key/value pair
     */
    public function updateSetting($key, $value)
    {
        $objConnection = new Connection();
        $objConnection->dbConnection();
        $con = $objConnection->con;

        $safeKey = mysqli_real_escape_string($con, $key);
        $safeVal = mysqli_real_escape_string($con, $value);

        $sql = "INSERT INTO `system_settings` (`setting_key`, `setting_value`) 
                VALUES ('$safeKey', '$safeVal') 
                ON DUPLICATE KEY UPDATE `setting_value` = '$safeVal'";
        
        $res = mysqli_query($con, $sql);
        $objConnection->dbCloseConnection();
        return $res;
    }

    /**
     * Get all system settings as an associative array
     */
    public function getAllSettings()
    {
        $objDbOperation = new DbOperation();
        $result = $objDbOperation->dbSelect("*", "`system_settings`", "1");
        $settings = [];
        if ($result) {
            while ($row = mysqli_fetch_array($result)) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        }
        return $settings;
    }
}
?>
