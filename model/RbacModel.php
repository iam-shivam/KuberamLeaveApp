<?php
/**
 * Kuberam Infotech - Role + Permission Based Access Control Model
 */

require_once(__DIR__ . "/DbOperationModel.php");

class RbacModel extends DbOperation
{
    private static $userPermissionCache = [];

    /**
     * Get user role information by employee code or user ID
     */
    public function getUserRoleInfo($employeeCode)
    {
        $sql = "SELECT e.`eId`, e.`eEmployeeCodeNumber`, e.`eEmpType`, e.`role_id`, e.`onboarding_status`,
                       e.`eEmployeeVerification`, r.`role_key`, r.`role_name`
                FROM `employeeinfo` e 
                LEFT JOIN `roles` r ON e.`role_id` = r.`role_id` 
                WHERE e.`eEmployeeCodeNumber` = ? LIMIT 1";
        $res = $this->executePrepared($sql, "s", [$employeeCode]);
        if ($res && ($row = mysqli_fetch_assoc($res))) {
            return $row;
        }
        return null;
    }

    /**
     * Check if employee has explicit permission
     */
    public function hasPermission($employeeCode, $permissionKey)
    {
        if (empty($employeeCode) || empty($permissionKey)) {
            return false;
        }

        // Cache key for performance within request
        $cacheKey = $employeeCode . '::' . $permissionKey;
        if (isset(self::$userPermissionCache[$cacheKey])) {
            return self::$userPermissionCache[$cacheKey];
        }

        // 1. Fetch user role and info
        $userInfo = $this->getUserRoleInfo($employeeCode);
        if (!$userInfo) {
            self::$userPermissionCache[$cacheKey] = false;
            return false;
        }

        if (intval($userInfo['eEmployeeVerification'] ?? 0) !== 1) {
            self::$userPermissionCache[$cacheKey] = false;
            return false;
        }

        $roleId = intval($userInfo['role_id'] ?? 3);

        // 2. Check user-specific override in user_permissions table
        $sqlUser = "SELECT up.`is_granted` 
                    FROM `user_permissions` up 
                    JOIN `permissions` p ON up.`permission_id` = p.`permission_id` 
                    WHERE up.`employee_code` = ? AND p.`permission_key` = ? LIMIT 1";
        $resUser = $this->executePrepared($sqlUser, "ss", [$employeeCode, $permissionKey]);
        if ($resUser && ($userRow = mysqli_fetch_assoc($resUser))) {
            $isGranted = intval($userRow['is_granted']) === 1;
            self::$userPermissionCache[$cacheKey] = $isGranted;
            return $isGranted;
        }

        // 3. Check role-level permission in role_permissions table
        $sqlRole = "SELECT rp.`role_id` 
                    FROM `role_permissions` rp 
                    JOIN `permissions` p ON rp.`permission_id` = p.`permission_id` 
                    WHERE rp.`role_id` = ? AND p.`permission_key` = ? LIMIT 1";
        $resRole = $this->executePrepared($sqlRole, "is", [$roleId, $permissionKey]);
        $hasRolePerm = ($resRole && mysqli_num_rows($resRole) > 0);

        self::$userPermissionCache[$cacheKey] = $hasRolePerm;
        return $hasRolePerm;
    }

    public function isSupervisor($employeeCode)
    {
        $userInfo = $this->getUserRoleInfo($employeeCode);
        return $userInfo
            && intval($userInfo['eEmployeeVerification'] ?? 0) === 1
            && ($userInfo['role_key'] ?? '') === 'SUPERVISOR';
    }

    public function canSupervisorAccessEmployee($actorEmployeeCode, $targetEmployeeCode, $requiredPermission = 'leave.recommend')
    {
        $actorEmployeeCode = (string) $actorEmployeeCode;
        $targetEmployeeCode = (string) $targetEmployeeCode;

        if ($actorEmployeeCode === '' || $targetEmployeeCode === '' || hash_equals($actorEmployeeCode, $targetEmployeeCode)) {
            return false;
        }

        if (!$this->hasPermission($actorEmployeeCode, $requiredPermission)) {
            return false;
        }

        $sql = "SELECT target.`eId`
                FROM `employeeinfo` actor
                INNER JOIN `roles` actor_role ON actor.`role_id` = actor_role.`role_id`
                INNER JOIN `employeeinfo` target ON target.`reporting_manager_employee_code` = actor.`eEmployeeCodeNumber`
                WHERE actor.`eEmployeeCodeNumber` = ?
                  AND target.`eEmployeeCodeNumber` = ?
                  AND actor_role.`role_key` = 'SUPERVISOR'
                  AND actor.`eEmployeeVerification` = 1
                  AND target.`eEmployeeVerification` = 1
                LIMIT 1";
        $result = $this->executePrepared($sql, "ss", [$actorEmployeeCode, $targetEmployeeCode]);
        return $result && mysqli_num_rows($result) === 1;
    }

    public function canAccessEmployeeInScope($actorEmployeeCode, $targetEmployeeCode, $requiredPermission, $allowSelf = true)
    {
        $actorEmployeeCode = (string) $actorEmployeeCode;
        $targetEmployeeCode = (string) $targetEmployeeCode;

        if ($actorEmployeeCode === '' || $targetEmployeeCode === '') {
            return false;
        }

        $actorInfo = $this->getUserRoleInfo($actorEmployeeCode);
        if (!$actorInfo || intval($actorInfo['eEmployeeVerification'] ?? 0) !== 1) {
            return false;
        }

        if (hash_equals($actorEmployeeCode, $targetEmployeeCode)) {
            return (bool) $allowSelf;
        }

        if (!$this->hasPermission($actorEmployeeCode, $requiredPermission)) {
            return false;
        }

        if (($actorInfo['role_key'] ?? '') === 'SUPERVISOR') {
            return $this->canSupervisorAccessEmployee($actorEmployeeCode, $targetEmployeeCode, $requiredPermission);
        }

        return true;
    }

    /**
     * Returns null for an unrestricted permission scope, or an explicit list for supervisors/denied actors.
     */
    public function getScopedEmployeeCodes($actorEmployeeCode, $requiredPermission)
    {
        $actorEmployeeCode = (string) $actorEmployeeCode;
        if (!$this->hasPermission($actorEmployeeCode, $requiredPermission)) {
            return [];
        }

        if (!$this->isSupervisor($actorEmployeeCode)) {
            return null;
        }

        $sql = "SELECT target.`eEmployeeCodeNumber`
                FROM `employeeinfo` actor
                INNER JOIN `employeeinfo` target ON target.`reporting_manager_employee_code` = actor.`eEmployeeCodeNumber`
                WHERE actor.`eEmployeeCodeNumber` = ?
                  AND actor.`eEmployeeVerification` = 1
                  AND target.`eEmployeeVerification` = 1
                  AND target.`eEmployeeCodeNumber` <> actor.`eEmployeeCodeNumber`
                ORDER BY target.`eEmployeeCodeNumber`";
        $result = $this->executePrepared($sql, "s", [$actorEmployeeCode]);
        $employeeCodes = [];
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $employeeCodes[] = $row['eEmployeeCodeNumber'];
            }
        }
        return $employeeCodes;
    }

    /**
     * Get all available permissions grouped
     */
    public function getAllPermissionsGrouped()
    {
        $sql = "SELECT * FROM `permissions` ORDER BY `permission_group` ASC, `permission_id` ASC";
        $res = $this->executePrepared($sql, "", []);
        $grouped = [];
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $group = $row['permission_group'];
                if (!isset($grouped[$group])) {
                    $grouped[$group] = [];
                }
                $grouped[$group][] = $row;
            }
        }
        return $grouped;
    }

    /**
     * Get assigned permission IDs for a role
     */
    public function getRolePermissionIds($roleId)
    {
        $sql = "SELECT `permission_id` FROM `role_permissions` WHERE `role_id` = ?";
        $res = $this->executePrepared($sql, "i", [$roleId]);
        $permIds = [];
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $permIds[] = intval($row['permission_id']);
            }
        }
        return $permIds;
    }

    /**
     * Update permissions for an Admin/Role
     */
    public function updateRolePermissions($roleId, $permissionIds = [])
    {
        // Delete existing role permissions
        $delSql = "DELETE FROM `role_permissions` WHERE `role_id` = ?";
        $this->executePrepared($delSql, "i", [$roleId]);

        // Insert selected permissions
        if (!empty($permissionIds)) {
            $inSql = "INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES (?, ?)";
            foreach ($permissionIds as $pId) {
                $this->executePrepared($inSql, "ii", [$roleId, intval($pId)]);
            }
        }
        return true;
    }

    /**
     * Log audit action into database
     */
    public function logAudit($userCode, $action, $description)
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $sql = "INSERT INTO `audit_logs` (`user_code`, `action`, `description`, `ip_address`, `created_at`) 
                VALUES (?, ?, ?, ?, NOW())";
        return $this->executePrepared($sql, "ssss", [$userCode, $action, $description, $ip]);
    }
}
