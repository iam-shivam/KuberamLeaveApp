<?php
/**
 * Kuberam Infotech - Centralized Leave Type Model
 */

require_once(__DIR__ . "/DbOperationModel.php");

class LeaveTypeModel extends DbOperation
{
    /**
     * Fetch all leave types (optionally only active ones)
     */
    public function getAllLeaveTypes($activeOnly = false)
    {
        $sql = "SELECT * FROM `leave_types` ";
        if ($activeOnly) {
            $sql .= "WHERE `is_active` = 1 ";
        }
        $sql .= "ORDER BY `id` ASC";
        return $this->executePrepared($sql);
    }

    /**
     * Fetch a single leave type by ID
     */
    public function getLeaveTypeById($id)
    {
        $sql = "SELECT * FROM `leave_types` WHERE `id` = ? LIMIT 1";
        $res = $this->executePrepared($sql, "i", [intval($id)]);
        if ($res && ($row = mysqli_fetch_assoc($res))) {
            return $row;
        }
        return null;
    }

    /**
     * Fetch a single leave type by Code (e.g., 'CL', 'SL', 'PL')
     */
    public function getLeaveTypeByCode($code)
    {
        $sql = "SELECT * FROM `leave_types` WHERE `leave_code` = ? LIMIT 1";
        $res = $this->executePrepared($sql, "s", [trim($code)]);
        if ($res && ($row = mysqli_fetch_assoc($res))) {
            return $row;
        }
        return null;
    }

    /**
     * Create a new centralized leave type
     */
    public function createLeaveType($data, $createdBy = null)
    {
        $code = strtoupper(trim($data['leave_code']));
        $name = trim($data['leave_name']);
        $desc = trim($data['description'] ?? '');
        $maxAlloc = floatval($data['max_annual_allocation'] ?? 0.00);
        $isPaid = isset($data['is_paid']) ? intval($data['is_paid']) : 1;
        $isActive = isset($data['is_active']) ? intval($data['is_active']) : 1;
        $reqAppr = isset($data['requires_approval']) ? intval($data['requires_approval']) : 1;
        $reqDoc = isset($data['requires_document']) ? intval($data['requires_document']) : 0;
        $applAll = isset($data['applicable_all']) ? intval($data['applicable_all']) : 1;

        $sql = "INSERT INTO `leave_types` 
                (`leave_code`, `leave_name`, `description`, `max_annual_allocation`, `is_paid`, `is_active`, `requires_approval`, `requires_document`, `applicable_all`, `created_by`, `updated_by`) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $params = [$code, $name, $desc, $maxAlloc, $isPaid, $isActive, $reqAppr, $reqDoc, $applAll, $createdBy, $createdBy];
        return $this->executePrepared($sql, "sssddiiiiis", $params);
    }

    /**
     * Update an existing leave type
     */
    public function updateLeaveType($id, $data, $updatedBy = null)
    {
        $code = strtoupper(trim($data['leave_code']));
        $name = trim($data['leave_name']);
        $desc = trim($data['description'] ?? '');
        $maxAlloc = floatval($data['max_annual_allocation'] ?? 0.00);
        $isPaid = isset($data['is_paid']) ? intval($data['is_paid']) : 1;
        $isActive = isset($data['is_active']) ? intval($data['is_active']) : 1;
        $reqAppr = isset($data['requires_approval']) ? intval($data['requires_approval']) : 1;
        $reqDoc = isset($data['requires_document']) ? intval($data['requires_document']) : 0;
        $applAll = isset($data['applicable_all']) ? intval($data['applicable_all']) : 1;

        $sql = "UPDATE `leave_types` SET 
                `leave_code` = ?, 
                `leave_name` = ?, 
                `description` = ?, 
                `max_annual_allocation` = ?, 
                `is_paid` = ?, 
                `is_active` = ?, 
                `requires_approval` = ?, 
                `requires_document` = ?, 
                `applicable_all` = ?, 
                `updated_by` = ? 
                WHERE `id` = ?";
        $params = [$code, $name, $desc, $maxAlloc, $isPaid, $isActive, $reqAppr, $reqDoc, $applAll, $updatedBy, intval($id)];
        return $this->executePrepared($sql, "sssddiiiisi", $params);
    }

    /**
     * Set applicability mappings (using normalized junction tables per Rule #5)
     */
    public function setLeaveTypeApplicability($leaveTypeId, array $deptIds = [], array $designationIds = [], array $employeeCodes = [])
    {
        $typeId = intval($leaveTypeId);
        $conn = $this->getConnection();

        // Clear existing mappings
        mysqli_query($conn, "DELETE FROM `leave_type_departments` WHERE `leave_type_id` = $typeId");
        mysqli_query($conn, "DELETE FROM `leave_type_designations` WHERE `leave_type_id` = $typeId");
        mysqli_query($conn, "DELETE FROM `leave_type_employees` WHERE `leave_type_id` = $typeId");

        // Insert department mappings
        foreach ($deptIds as $dId) {
            $dId = intval($dId);
            if ($dId > 0) {
                mysqli_query($conn, "INSERT IGNORE INTO `leave_type_departments` (`leave_type_id`, `department_id`) VALUES ($typeId, $dId)");
            }
        }

        // Insert designation mappings
        foreach ($designationIds as $dsId) {
            $dsId = intval($dsId);
            if ($dsId > 0) {
                mysqli_query($conn, "INSERT IGNORE INTO `leave_type_designations` (`leave_type_id`, `designation_id`) VALUES ($typeId, $dsId)");
            }
        }

        // Insert employee mappings
        foreach ($employeeCodes as $empCode) {
            $empCode = mysqli_real_escape_string($conn, trim($empCode));
            if (!empty($empCode)) {
                mysqli_query($conn, "INSERT IGNORE INTO `leave_type_employees` (`leave_type_id`, `employee_code`) VALUES ($typeId, '$empCode')");
            }
        }
        return true;
    }

    /**
     * Get applicability lists for a leave type
     */
    public function getLeaveTypeApplicability($leaveTypeId)
    {
        $typeId = intval($leaveTypeId);
        $result = [
            'departments' => [],
            'designations' => [],
            'employees' => []
        ];

        $res1 = $this->executePrepared("SELECT `department_id` FROM `leave_type_departments` WHERE `leave_type_id` = ?", "i", [$typeId]);
        if ($res1) {
            while ($r = mysqli_fetch_assoc($res1)) {
                $result['departments'][] = intval($r['department_id']);
            }
        }

        $res2 = $this->executePrepared("SELECT `designation_id` FROM `leave_type_designations` WHERE `leave_type_id` = ?", "i", [$typeId]);
        if ($res2) {
            while ($r = mysqli_fetch_assoc($res2)) {
                $result['designations'][] = intval($r['designation_id']);
            }
        }

        $res3 = $this->executePrepared("SELECT `employee_code` FROM `leave_type_employees` WHERE `leave_type_id` = ?", "i", [$typeId]);
        if ($res3) {
            while ($r = mysqli_fetch_assoc($res3)) {
                $result['employees'][] = $r['employee_code'];
            }
        }

        return $result;
    }

    /**
     * Resolve eligible active leave types for a specific employee
     * Precedence: Employee-specific > Designation-specific > Department-specific > Organization-wide
     */
    public function getApplicableLeaveTypesForEmployee($employeeCode)
    {
        $conn = $this->getConnection();
        $safeCode = mysqli_real_escape_string($conn, trim($employeeCode));

        // Get employee info (department and designation)
        $empRes = mysqli_query($conn, "SELECT `eDptId`, `eDesignationId` FROM `employeeinfo` WHERE `eEmployeeCodeNumber` = '$safeCode' LIMIT 1");
        $empDptId = 0;
        $empDesiId = 0;
        if ($empRes && ($empRow = mysqli_fetch_assoc($empRes))) {
            $empDptId = intval($empRow['eDptId']);
            $empDesiId = intval($empRow['eDesignationId']);
        }

        $allTypes = $this->getAllLeaveTypes(true);
        $applicableTypes = [];

        if ($allTypes) {
            while ($lt = mysqli_fetch_assoc($allTypes)) {
                $typeId = intval($lt['id']);

                // 1. Organization-wide
                if (!empty($lt['applicable_all'])) {
                    $applicableTypes[] = $lt;
                    continue;
                }

                // 2. Employee-specific
                $empCheck = mysqli_query($conn, "SELECT 1 FROM `leave_type_employees` WHERE `leave_type_id` = $typeId AND `employee_code` = '$safeCode' LIMIT 1");
                if ($empCheck && mysqli_num_rows($empCheck) > 0) {
                    $applicableTypes[] = $lt;
                    continue;
                }

                // 3. Designation-specific
                if ($empDesiId > 0) {
                    $desCheck = mysqli_query($conn, "SELECT 1 FROM `leave_type_designations` WHERE `leave_type_id` = $typeId AND `designation_id` = $empDesiId LIMIT 1");
                    if ($desCheck && mysqli_num_rows($desCheck) > 0) {
                        $applicableTypes[] = $lt;
                        continue;
                    }
                }

                // 4. Department-specific
                if ($empDptId > 0) {
                    $dptCheck = mysqli_query($conn, "SELECT 1 FROM `leave_type_departments` WHERE `leave_type_id` = $typeId AND `department_id` = $empDptId LIMIT 1");
                    if ($dptCheck && mysqli_num_rows($dptCheck) > 0) {
                        $applicableTypes[] = $lt;
                        continue;
                    }
                }
            }
        }

        return $applicableTypes;
    }

    /**
     * Resolve active leave types that have explicit employee allocations or active balances assigned
     */
    public function getAllocatedLeaveTypesForEmployee($employeeCode)
    {
        $conn = $this->getConnection();
        $safeCode = mysqli_real_escape_string($conn, trim($employeeCode));

        $applicableTypes = $this->getApplicableLeaveTypesForEmployee($safeCode);
        $allocatedTypes = [];

        foreach ($applicableTypes as $lt) {
            $typeId = intval($lt['id']);
            
            // Check if explicit leave_credits or employee_leave_allocations record exists with allocation > 0
            $check1 = mysqli_query($conn, "SELECT 1 FROM `leave_credits` WHERE `employee_code` = '$safeCode' AND `leave_type_id` = $typeId AND (`total_credited` > 0 OR `available_balance` > 0) LIMIT 1");
            if ($check1 && mysqli_num_rows($check1) > 0) {
                $allocatedTypes[] = $lt;
                continue;
            }

            $check2 = mysqli_query($conn, "SELECT 1 FROM `employee_leave_allocations` WHERE `employee_code` = '$safeCode' AND `leave_type_id` = $typeId AND `allocated_days` > 0 LIMIT 1");
            if ($check2 && mysqli_num_rows($check2) > 0) {
                $allocatedTypes[] = $lt;
                continue;
            }
        }

        return $allocatedTypes;
    }
}
