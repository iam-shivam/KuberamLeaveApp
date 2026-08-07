<?php
include_once("DbOperationModel.php");
include_once("SystemSettingModel.php");

class HolidayModel extends DbOperation
{
    /**
     * Get all registered company holidays ordered by date
     */
    public function getAllHolidays()
    {
        $objDbOperation = new DbOperation();
        return $objDbOperation->dbSelect("*", "`company_holidays`", "1 ORDER BY `holiday_date` ASC");
    }

    /**
     * Get upcoming company holidays from current date
     */
    public function getUpcomingHolidays($limit = 5)
    {
        $objDbOperation = new DbOperation();
        $today = date('Y-m-d');
        return $objDbOperation->dbSelect("*", "`company_holidays`", "`holiday_date` >= '$today' ORDER BY `holiday_date` ASC LIMIT " . intval($limit));
    }

    /**
     * Calculate net chargeable leave days between two dates excluding holidays (if enabled in settings)
     */
    public function calculateNetLeaveDays($fromDateStr, $toDateStr)
    {
        $fromTime = strtotime($fromDateStr);
        $toTime = strtotime($toDateStr);

        if (!$fromTime || !$toTime || $fromTime > $toTime) {
            return 0;
        }

        // Check if holiday exclusion is enabled
        $objSetting = new SystemSetting();
        $excludeHolidays = ($objSetting->getSetting('exclude_holidays_from_leave_days', '1') == '1');

        // Fetch all holiday dates into array
        $holidayDates = [];
        if ($excludeHolidays) {
            $holidaysResult = $this->getAllHolidays();
            if ($holidaysResult) {
                while ($hRow = mysqli_fetch_array($holidaysResult)) {
                    $holidayDates[] = $hRow['holiday_date'];
                }
            }
        }

        $chargeableDays = 0;
        $current = $fromTime;

        while ($current <= $toTime) {
            $currentDateStr = date('Y-m-d', $current);
            // Check if current date is in registered holiday dates
            if ($excludeHolidays && in_array($currentDateStr, $holidayDates)) {
                // Exclude company holiday
            } else {
                $chargeableDays++;
            }
            $current = strtotime('+1 day', $current);
        }

        return $chargeableDays;
    }
}
?>
