<?php
/**
 * Kuberam Infotech - Employee Leave Allocation Model
 */

require_once(__DIR__ . "/DbOperationModel.php");
require_once(__DIR__ . "/LeaveCreditModel.php");
require_once(__DIR__ . "/LeaveTypeModel.php");
require_once(__DIR__ . "/LeavePolicyModel.php");

class LeaveAllocationModel extends DbOperation
{
    /**
     * Get employee's allocated leave balances for a specific leave year
     */
    public function getAllocationsForEmployee($empCode, $year = null)
    {
        if ($year === null) {
            $objPolicy = new LeavePolicyModel();
            $year = $objPolicy->getCurrentLeaveYear();
        }

        $objType = new LeaveTypeModel();
        $applicableTypes = $objType->getApplicableLeaveTypesForEmployee($empCode);

        $objCredit = new LeaveCreditModel();
        $allocations = [];

        foreach ($applicableTypes as $lt) {
            $typeId = intval($lt['id']);
            $summary = $objCredit->getBalanceSummary($empCode, $typeId);
            
            // Check explicit employee_leave_allocations record
            $sql = "SELECT `allocated_days` FROM `employee_leave_allocations` 
                    WHERE `employee_code` = ? AND `leave_type_id` = ? AND `leave_year` = ? LIMIT 1";
            $res = $this->executePrepared($sql, "sii", [$empCode, $typeId, intval($year)]);
            $allocatedDays = $summary['total_credited'];
            if ($res && ($r = mysqli_fetch_assoc($res))) {
                $allocatedDays = floatval($r['allocated_days']);
            }

            $allocations[] = [
                'leave_type_id' => $typeId,
                'leave_code' => $lt['leave_code'],
                'leave_name' => $lt['leave_name'],
                'description' => $lt['description'],
                'is_paid' => $lt['is_paid'],
                'allocated_days' => $allocatedDays,
                'total_credited' => $summary['total_credited'],
                'used_days' => $summary['used_days'],
                'reserved_balance' => $summary['reserved_balance'],
                'current_balance' => $summary['current_balance'],
                'available_balance' => $summary['available_balance']
            ];
        }

        return $allocations;
    }

    /**
     * Set or adjust employee leave allocation
     */
    public function setAllocation($empCode, $leaveTypeId, $allocatedDays, $year = null, $createdBy = null)
    {
        if ($year === null) {
            $objPolicy = new LeavePolicyModel();
            $year = $objPolicy->getCurrentLeaveYear();
        }

        $typeId = intval($leaveTypeId);
        $allocDays = floatval($allocatedDays);
        $y = intval($year);

        $objCredit = new LeaveCreditModel();
        $currentSummary = $objCredit->getBalanceSummary($empCode, $typeId);
        $oldAlloc = $currentSummary['total_credited'];

        // Save allocation entry
        $sql = "INSERT INTO `employee_leave_allocations` (`employee_code`, `leave_type_id`, `leave_year`, `allocated_days`, `created_by`)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE `allocated_days` = VALUES(`allocated_days`), `updated_at` = NOW()";
        $this->executePrepared($sql, "siids", [$empCode, $typeId, $y, $allocDays, $createdBy]);

        // Sync with leave_credits
        $diff = $allocDays - $oldAlloc;
        if ($diff != 0) {
            $objCredit->addCreditByAdmin($empCode, $typeId, $diff, "Year $y Leave Allocation Update (Set to $allocDays days)", $createdBy);
        }

        return true;
    }
}
