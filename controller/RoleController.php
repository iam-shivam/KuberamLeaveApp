<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . "/../view/includes/security.php");
require_once(__DIR__ . "/../model/RbacModel.php");
require_once(__DIR__ . "/../model/EmployeeModel.php");

checkPermission('role.manage');
verifyCsrfToken();

$rbac = new RbacModel();

// 1. Update Admin / Role Permissions (btnUpdatePermissions)
if (isset($_POST['btnUpdatePermissions'])) {
    $targetRoleId = isset($_POST['role_id']) ? intval($_POST['role_id']) : 0;
    $selectedPerms = isset($_POST['permissions']) && is_array($_POST['permissions']) ? $_POST['permissions'] : [];

    if ($targetRoleId > 0) {
        $rbac->updateRolePermissions($targetRoleId, $selectedPerms);
        logAuditEvent('UPDATE_ROLE_PERMISSIONS', "Updated permissions for role ID: " . $targetRoleId);
        $_SESSION['roleSuccess'] = "Role permissions updated successfully.";
    } else {
        $_SESSION['roleError'] = "Invalid role selected.";
    }
    header("Location: ../view/ManageRoles.php");
    exit();
}

// 2. Create New Admin (btnCreateAdmin)
if (isset($_POST['btnCreateAdmin'])) {
    $empCode = trim($_POST['eEmployeeCodeNumber'] ?? '');
    $firstName = trim($_POST['eFirstName'] ?? '');
    $lastName = trim($_POST['eLastName'] ?? '');
    $email = trim($_POST['eEmailAddress'] ?? '');
    $password = trim($_POST['ePassword'] ?? '');
    $deptId = intval($_POST['eDptId'] ?? 1);
    $desiId = intval($_POST['eDesignationId'] ?? 1);
    $roleId = intval($_POST['role_id'] ?? 2);
    $selectedPerms = isset($_POST['permissions']) && is_array($_POST['permissions']) ? $_POST['permissions'] : [];

    // Super Admin cannot be created by non-Super Admin
    $currentUserRoleId = isset($_SESSION['role_id']) ? intval($_SESSION['role_id']) : 3;
    if ($roleId === 1 && $currentUserRoleId !== 1) {
        $_SESSION['roleError'] = "Security Warning: Only Super Admin can create another Super Admin account.";
        header("Location: ../view/ManageRoles.php");
        exit();
    }

    if (empty($empCode) || empty($email) || empty($password)) {
        $_SESSION['roleError'] = "Please fill in all required Admin credentials.";
        header("Location: ../view/ManageRoles.php");
        exit();
    }

    $passHash = kuberamHashPassword($password);
    $conn = $rbac->getConnection();

    // Check if code or email exists
    $checkStmt = $conn->prepare("SELECT `eId` FROM `employeeinfo` WHERE `eEmployeeCodeNumber` = ? OR `eEmailAddress` = ? LIMIT 1");
    $checkStmt->bind_param("ss", $empCode, $email);
    $checkStmt->execute();
    $resCheck = $checkStmt->get_result();
    if ($resCheck && $resCheck->num_rows > 0) {
        $_SESSION['roleError'] = "An employee with code '$empCode' or email '$email' already exists.";
        header("Location: ../view/ManageRoles.php");
        exit();
    }

    $empType = ($roleId == 1 || $roleId == 2) ? 1 : 3;
    $createdBy = $_SESSION['officeUserCode'];

    $insStmt = $conn->prepare("INSERT INTO `employeeinfo` 
        (`eEmployeeCodeNumber`, `eFirstName`, `eLastName`, `eEmailAddress`, `ePassword`, `eDptId`, `eDesignationId`, `eEmpType`, `role_id`, `onboarding_status`, `eEmployeeCodeNumberWhoAddEmployee`, `eEmployeeVerification`) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'COMPLETED', ?, 1)");
    $insStmt->bind_param("sssssiiiis", $empCode, $firstName, $lastName, $email, $passHash, $deptId, $desiId, $empType, $roleId, $createdBy);

    if ($insStmt->execute()) {
        // If per-user permission overrides were specified
        if (!empty($selectedPerms)) {
            $upIns = $conn->prepare("INSERT INTO `user_permissions` (`employee_code`, `permission_id`, `is_granted`) VALUES (?, ?, 1)");
            foreach ($selectedPerms as $pId) {
                $pInt = intval($pId);
                $upIns->bind_param("si", $empCode, $pInt);
                $upIns->execute();
            }
        }
        logAuditEvent('CREATE_ADMIN', "Created new Admin account $empCode ($email) with Role ID: $roleId");
        $_SESSION['roleSuccess'] = "Admin account $empCode ($firstName $lastName) created successfully.";
    } else {
        $_SESSION['roleError'] = "Failed to create Admin account. Please try again.";
    }

    header("Location: ../view/ManageRoles.php");
    exit();
}
?>
