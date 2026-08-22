<?php
/**
 * Kuberam Infotech - Centralized Leave Policy Model
 */

require_once(__DIR__ . "/DbOperationModel.php");

class LeavePolicyModel extends DbOperation
{
    /**
     * Get configured current leave year from system settings (default: 2026)
     */
    public function getCurrentLeaveYear()
    {
        $sql = "SELECT `setting_value` FROM `system_settings` WHERE `setting_key` = 'current_leave_year' LIMIT 1";
        $res = $this->executePrepared($sql);
        if ($res && ($row = mysqli_fetch_assoc($res))) {
            return intval($row['setting_value']);
        }
        return intval(date('Y'));
    }

    /**
     * Get policy for a leave type and year
     */
    public function getPolicyForLeaveType($leaveTypeId, $year = null)
    {
        if ($year === null) {
            $year = $this->getCurrentLeaveYear();
        }
        $sql = "SELECT p.*, lt.`leave_code`, lt.`leave_name` 
                FROM `leave_policies` p 
                JOIN `leave_types` lt ON p.`leave_type_id` = lt.`id` 
                WHERE p.`leave_type_id` = ? AND p.`leave_year` = ? LIMIT 1";
        $res = $this->executePrepared($sql, "ii", [intval($leaveTypeId), intval($year)]);
        if ($res && ($row = mysqli_fetch_assoc($res))) {
            return $row;
        }
        return null;
    }

    /**
     * Get all leave policies for a given year
     */
    public function getAllPoliciesForYear($year = null)
    {
        if ($year === null) {
            $year = $this->getCurrentLeaveYear();
        }
        $sql = "SELECT lt.`id` as `leave_type_id`, lt.`leave_code`, lt.`leave_name`, lt.`max_annual_allocation` as `default_allocation`,
                       p.`id` as `policy_id`, p.`leave_year`, COALESCE(p.`annual_allocation`, lt.`max_annual_allocation`) as `annual_allocation`,
                       COALESCE(p.`is_active`, lt.`is_active`) as `is_active`, p.`updated_at`
                FROM `leave_types` lt
                LEFT JOIN `leave_policies` p ON lt.`id` = p.`leave_type_id` AND p.`leave_year` = ?
                ORDER BY lt.`id` ASC";
        return $this->executePrepared($sql, "i", [intval($year)]);
    }

    /**
     * Create or update a policy entry
     */
    public function savePolicy($leaveTypeId, $year, $allocation, $effectiveDate = null, $isActive = 1, $createdBy = null)
    {
        $typeId = intval($leaveTypeId);
        $y = intval($year);
        $alloc = floatval($allocation);
        $act = intval($isActive);

        $sql = "INSERT INTO `leave_policies` (`leave_type_id`, `leave_year`, `annual_allocation`, `effective_date`, `is_active`, `created_by`, `updated_by`)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                `annual_allocation` = VALUES(`annual_allocation`),
                `effective_date` = VALUES(`effective_date`),
                `is_active` = VALUES(`is_active`),
                `updated_by` = VALUES(`updated_by`)";
        $params = [$typeId, $y, $alloc, $effectiveDate, $act, $createdBy, $createdBy];
        return $this->executePrepared($sql, "iidsdss", $params);
    }
}
