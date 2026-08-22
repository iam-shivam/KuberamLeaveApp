<?php
/**
 * Kuberam Infotech - Safe Enterprise Bootstrap Seeder
 * Idempotent, non-destructive seeder that sets up Super Admin, Initial Admin,
 * Default Employee, and RBAC permissions with secure password hashing.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/../model/ConnectionModel.php');
require_once(__DIR__ . '/../view/includes/security.php');

// Local Super Admin Configuration
if (!defined('SUPER_ADMIN_NAME')) define('SUPER_ADMIN_NAME', 'Vinay Patel');
if (!defined('SUPER_ADMIN_EMAIL')) define('SUPER_ADMIN_EMAIL', 'vinaypatel.vp4141@gmail.com');
if (!defined('SUPER_ADMIN_PASSWORD')) define('SUPER_ADMIN_PASSWORD', '7359414155V&vinay');
if (!defined('SUPER_ADMIN_EMPLOYEE_CODE')) define('SUPER_ADMIN_EMPLOYEE_CODE', 'BOE0001');

// Initial Admin Configuration (Jay Mehta)
if (!defined('ADMIN_NAME')) define('ADMIN_NAME', 'Jay Mehta');
if (!defined('ADMIN_EMAIL')) define('ADMIN_EMAIL', 'jmehta721@gmail.com');
if (!defined('ADMIN_PASSWORD')) define('ADMIN_PASSWORD', '8155943833J&jay');
if (!defined('ADMIN_EMPLOYEE_CODE')) define('ADMIN_EMPLOYEE_CODE', 'BOE0002');

// Initial Test Employee Configuration (Shivam Makwana)
if (!defined('EMP_NAME')) define('EMP_NAME', 'Shivam Makwana');
if (!defined('EMP_EMAIL')) define('EMP_EMAIL', 'shivam.makwana@kuberaminfotech.com');
if (!defined('EMP_PASSWORD')) define('EMP_PASSWORD', 'Shivam@123');
if (!defined('EMP_EMPLOYEE_CODE')) define('EMP_EMPLOYEE_CODE', 'BOE0003');

function runSafeSeeder() {
    $connObj = new Connection();
    $con = $connObj->dbConnection();
    
    echo "Running Kuberam Infotech safe bootstrap seeder...\n";

    // 1. Run database migrations DDL if required
    $migFiles = [
        __DIR__ . '/migration_employee_rbac_onboarding.sql',
        __DIR__ . '/migration_centralized_leave_management.sql',
        __DIR__ . '/migration_leave_cancellation_documents.sql'
    ];
    foreach ($migFiles as $migFile) {
        if (file_exists($migFile)) {
            $sql = file_get_contents($migFile);
            if ($con->multi_query($sql)) {
                do {
                    if ($result = $con->store_result()) {
                        $result->free();
                    }
                } while ($con->more_results() && $con->next_result());
            }
        }
    }

    // Variables for bind_param
    $superCode = SUPER_ADMIN_EMPLOYEE_CODE;
    $superEmail = SUPER_ADMIN_EMAIL;
    $superPassHash = kuberamHashPassword(SUPER_ADMIN_PASSWORD);

    $adminCode = ADMIN_EMPLOYEE_CODE;
    $adminEmail = ADMIN_EMAIL;
    $adminPassHash = kuberamHashPassword(ADMIN_PASSWORD);

    $empCode = EMP_EMPLOYEE_CODE;
    $empEmail = EMP_EMAIL;
    $empPassHash = kuberamHashPassword(EMP_PASSWORD);

    // 2. Seed Super Admin (BOE0001)
    $stmt = $con->prepare("INSERT INTO `employeeinfo` 
        (`eEmployeeCodeNumber`, `eFirstName`, `eLastName`, `eEmailAddress`, `ePassword`, `eDptId`, `eDesignationId`, `eEmpType`, `role_id`, `onboarding_status`, `eEmployeeVerification`)
        VALUES (?, 'Vinay', 'Patel', ?, ?, 1, 1, 1, 1, 'COMPLETED', 1)
        ON DUPLICATE KEY UPDATE 
        `role_id` = 1, `onboarding_status` = 'COMPLETED', `ePassword` = IF(LENGTH(`ePassword`) < 50, VALUES(`ePassword`), `ePassword`)");
    $stmt->bind_param("sss", $superCode, $superEmail, $superPassHash);
    $stmt->execute();

    // 3. Seed Initial Admin (BOE0002)
    $stmt = $con->prepare("INSERT INTO `employeeinfo` 
        (`eEmployeeCodeNumber`, `eFirstName`, `eLastName`, `eEmailAddress`, `ePassword`, `eDptId`, `eDesignationId`, `eEmpType`, `role_id`, `onboarding_status`, `eEmployeeVerification`)
        VALUES (?, 'Jay', 'Mehta', ?, ?, 1, 1, 1, 2, 'COMPLETED', 1)
        ON DUPLICATE KEY UPDATE 
        `role_id` = 2, `onboarding_status` = 'COMPLETED', `ePassword` = IF(LENGTH(`ePassword`) < 50, VALUES(`ePassword`), `ePassword`)");
    $stmt->bind_param("sss", $adminCode, $adminEmail, $adminPassHash);
    $stmt->execute();

    // 4. Seed Test Employee with INCOMPLETE onboarding (BOE0003)
    $stmt = $con->prepare("INSERT INTO `employeeinfo` 
        (`eEmployeeCodeNumber`, `eFirstName`, `eLastName`, `eEmailAddress`, `ePassword`, `eDptId`, `eDesignationId`, `eEmpType`, `role_id`, `onboarding_status`, `eEmployeeVerification`)
        VALUES (?, 'Shivam', 'Makwana', ?, ?, 1, 2, 3, 3, 'INCOMPLETE', 1)
        ON DUPLICATE KEY UPDATE 
        `role_id` = 3, `ePassword` = IF(LENGTH(`ePassword`) < 50, VALUES(`ePassword`), `ePassword`)");
    $stmt->bind_param("sss", $empCode, $empEmail, $empPassHash);
    $stmt->execute();

    // Seed Leave Credits for BOE0003 if not present
    $con->query("INSERT IGNORE INTO `leave_credits` (`employee_code`, `leave_type_id`, `total_credited`, `used_days`, `current_balance`) VALUES 
        ('BOE0003', 1, 12.00, 0.00, 12.00),
        ('BOE0003', 2, 15.00, 0.00, 15.00),
        ('BOE0003', 3, 5.00, 0.00, 5.00)");

    echo "Seeding completed successfully! Standard production credentials & roles initialized.\n";
}

if (php_sapi_name() === 'cli') {
    runSafeSeeder();
} elseif (isset($_GET['action']) && $_GET['action'] === 'seed') {
    if (isset($_SESSION['officeUserCode']) && (isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1)) {
        runSafeSeeder();
    } else {
        http_response_code(403);
        die("Security Error: Public browser execution of database seeder is disabled in production.");
    }
} else {
    http_response_code(403);
    die("Security Error: Direct browser access to database seeder is denied.");
}
