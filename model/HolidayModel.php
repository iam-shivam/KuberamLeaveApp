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
     * Parse the saturday_holiday_weeks system setting into a sorted, deduplicated
     * array of integers in range [1,5].
     *
     * Accepts a comma-separated string like "1,3,5".
     * Invalid tokens and values outside 1–5 are discarded; duplicates are removed.
     *
     * Three distinct cases:
     *   • Key absent from DB   → fallback default [1,3,5]  (never configured)
     *   • Stored as ""         → [] returned    (admin explicitly set all Saturdays working)
     *   • Stored as "0,xyz"    → fallback [1,3,5] (all tokens invalid, treat as unconfigured)
     *   • Stored as "1,3,5"   → [1,3,5] returned (normal case)
     *
     * @return int[]
     */
    private function parseSaturdayHolidayWeeks()
    {
        $sentinel   = '__NOT_SET__';
        $objSetting = new SystemSetting();
        $raw        = $objSetting->getSetting('saturday_holiday_weeks', $sentinel);

        // Key has never been written to the database → use the default schedule
        if ($raw === $sentinel) {
            return [1, 3, 5];
        }

        // Admin explicitly saved an empty value → all Saturdays are working days
        if ($raw === '') {
            return [];
        }

        // Parse valid tokens
        $weeks = [];
        foreach (explode(',', $raw) as $token) {
            $val = intval(trim($token));
            if ($val >= 1 && $val <= 5) {
                $weeks[] = $val;
            }
        }

        // Remove duplicates, sort ascending
        $weeks = array_unique($weeks);
        sort($weeks);

        // If every stored token was invalid, treat the record as unconfigured
        if (empty($weeks)) {
            return [1, 3, 5];
        }

        return $weeks;
    }

    /**
     * Determine the reason a specific date is a holiday (if any).
     *
     * Evaluation order (highest precedence first):
     *   1. Sunday          → always SUNDAY
     *   2. Company holiday → PUBLIC_HOLIDAY (explicit date overrides recurring Saturday schedule)
     *   3. Saturday week   → HOLIDAY_SATURDAY if the week number is in saturday_holiday_weeks setting
     *   4. Otherwise       → WORKING
     *
     * Returns: 'SUNDAY' | 'PUBLIC_HOLIDAY' | 'HOLIDAY_SATURDAY' | 'WORKING'
     *
     * @param string     $dateStr             Any strtotime()-parseable date string.
     * @param array|null $companyHolidaysArray Pre-fetched list of 'Y-m-d' holiday date strings,
     *                                         or null to fetch from DB automatically.
     */
    public function getHolidayReason($dateStr, $companyHolidaysArray = null)
    {
        $time = strtotime($dateStr);
        if (!$time) return 'WORKING';

        $dayOfWeek = date('w', $time); // 0 = Sunday … 6 = Saturday

        // 1. Sunday is always a non-working day
        if ($dayOfWeek == 0) {
            return 'SUNDAY';
        }

        $dateFormatted = date('Y-m-d', $time);

        // Lazy-load company holidays when not pre-fetched
        if ($companyHolidaysArray === null) {
            $companyHolidaysArray = [];
            $holidaysResult = $this->getAllHolidays();
            if ($holidaysResult) {
                while ($hRow = mysqli_fetch_array($holidaysResult)) {
                    $companyHolidaysArray[] = $hRow['holiday_date'];
                }
            }
        }

        // 2. Explicit company holiday — takes precedence over the recurring Saturday schedule
        if (in_array($dateFormatted, $companyHolidaysArray)) {
            return 'PUBLIC_HOLIDAY';
        }

        // 3. Saturday — check against the configured office schedule
        if ($dayOfWeek == 6) {
            $dayOfMonth     = intval(date('j', $time));
            $saturdayNumber = (int) ceil($dayOfMonth / 7);

            $holidayWeeks = $this->parseSaturdayHolidayWeeks();
            if (in_array($saturdayNumber, $holidayWeeks)) {
                return 'HOLIDAY_SATURDAY';
            }
        }

        return 'WORKING';
    }

    /**
     * Check if a specific date is a holiday
     */
    public function isHolidayDate($dateStr, $companyHolidaysArray = null)
    {
        return $this->getHolidayReason($dateStr, $companyHolidaysArray) !== 'WORKING';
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
            
            if ($excludeHolidays) {
                if (!$this->isHolidayDate($currentDateStr, $holidayDates)) {
                    $chargeableDays++;
                }
            } else {
                $chargeableDays++;
            }
            
            $current = strtotime('+1 day', $current);
        }

        return $chargeableDays;
    }

    /**
     * Add a new system/company holiday
     */
    public function addHoliday($name, $startDate, $endDate, $description, $createdBy)
    {
        $startDate = trim($startDate);
        $endDate = empty($endDate) ? $startDate : trim($endDate);
        
        // Prevent duplicate on exact same date
        $checkSql = "SELECT `id` FROM `company_holidays` WHERE `holiday_date` = ? LIMIT 1";
        $res = $this->executePrepared($checkSql, "s", [$startDate]);
        if ($res && mysqli_num_rows($res) > 0) {
            return false;
        }

        $sql = "INSERT INTO `company_holidays` (`holiday_name`, `holiday_date`, `start_date`, `end_date`, `description`, `is_active`, `created_by`, `created_at`) 
                VALUES (?, ?, ?, ?, ?, 1, ?, NOW())";
        return $this->executePrepared($sql, "ssssss", [$name, $startDate, $startDate, $endDate, $description, $createdBy]);
    }

    /**
     * Update an existing holiday
     */
    public function updateHoliday($id, $name, $startDate, $endDate, $description, $isActive)
    {
        $id = intval($id);
        $startDate = trim($startDate);
        $endDate = empty($endDate) ? $startDate : trim($endDate);
        $isActive = intval($isActive);

        $sql = "UPDATE `company_holidays` 
                SET `holiday_name` = ?, `holiday_date` = ?, `start_date` = ?, `end_date` = ?, `description` = ?, `is_active` = ? 
                WHERE `id` = ?";
        return $this->executePrepared($sql, "sssssii", [$name, $startDate, $startDate, $endDate, $description, $isActive, $id]);
    }

    /**
     * Toggle holiday active status
     */
    public function toggleHolidayStatus($id, $isActive)
    {
        $id = intval($id);
        $isActive = intval($isActive);
        $sql = "UPDATE `company_holidays` SET `is_active` = ? WHERE `id` = ?";
        return $this->executePrepared($sql, "ii", [$isActive, $id]);
    }

    /**
     * Delete a holiday
     */
    public function deleteHoliday($id)
    {
        $id = intval($id);
        $sql = "DELETE FROM `company_holidays` WHERE `id` = ?";
        return $this->executePrepared($sql, "i", [$id]);
    }
}
?>
