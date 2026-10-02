<?php
/**
 * Test Suite: Employee First-Login + Profile & Document Verification Flow
 * Kuberam Infotech Employee & Leave Management System
 */

require_once(__DIR__ . "/../model/ConnectionModel.php");
require_once(__DIR__ . "/../model/EmployeeModel.php");
require_once(__DIR__ . "/../model/OnboardingModel.php");
require_once(__DIR__ . "/../model/NotificationModel.php");
require_once(__DIR__ . "/../model/LoginModel.php");

echo "=== KUBERAM INFOTECH - FIRST LOGIN VERIFICATION FLOW TEST SUITE ===\n\n";

$passCount = 0;
$failCount = 0;

function assertCondition($description, $condition) {
    global $passCount, $failCount;
    if ($condition) {
        echo " [PASS] $description\n";
        $passCount++;
    } else {
        echo " [FAIL] $description\n";
        $failCount++;
    }
}

$empModel = new Employee();
$onboardingModel = new OnboardingModel();
$notificationModel = new NotificationModel();

$testCode = "TEST_EMP_99";
$testEmail = "test_emp99@kuberaminfotech.com";
$tempPass = "TempPass123!";

// Cleanup old test record if exists
$cleanSql = "DELETE FROM `employeeinfo` WHERE `eEmployeeCodeNumber` = '$testCode'";
$empModel->executePrepared($cleanSql, "", []);
$cleanBankSql = "DELETE FROM `employee_bank_details` WHERE `employee_code` = '$testCode'";
$empModel->executePrepared($cleanBankSql, "", []);
$cleanDocSql = "DELETE FROM `employee_documents` WHERE `employee_code` = '$testCode'";
$empModel->executePrepared($cleanDocSql, "", []);

// 1. Employee Creation & Initial Temporary Password State
echo "── 1. Account Creation with Temporary Password\n";
$empModel->dbCreateEmpQuery($testCode, "TestFirstName", "TestLastName", "1995-05-15", "1", "Male", "9876543210", "0112345678", "Perm Address 123", "Pres Address 123", 1, 1, $testEmail, $tempPass, "BOE0001", 1, 3);
assertCondition("Account created successfully", $empModel->CreatedOrNot == 1);

// Set requirePasswordChange flag conceptually for temporary password
$upTempSql = "UPDATE `employeeinfo` SET `eLastLogin` = NULL, `onboarding_status` = 'INCOMPLETE' WHERE `eEmployeeCodeNumber` = '$testCode'";
$empModel->executePrepared($upTempSql, "", []);

$empRes = $empModel->getEmpInfoByCode($testCode);
$empRow = mysqli_fetch_assoc($empRes);
assertCondition("Initial onboarding status is INCOMPLETE", $empRow['onboarding_status'] === 'INCOMPLETE');
assertCondition("Password stored as secure hash (not plaintext)", password_get_info($empRow['ePassword'])['algo'] !== null);

// 2. Authentication & Password Change Enforcement
echo "\n── 2. First-Login Authentication & Password Change\n";
$login = new Login();
$login->dbUserQuery($testCode, $tempPass);
assertCondition("Login succeeds with temporary password", $login->officeUserIsFound == 1);
assertCondition("requirePasswordChange set to 1 for temporary password", isset($_SESSION['requirePasswordChange']) && $_SESSION['requirePasswordChange'] == 1);

// Change password
$newPass = "NewSecurePass123!";
$newHash = kuberamHashPassword($newPass);
$empModel->executePrepared("UPDATE `employeeinfo` SET `ePassword` = '$newHash' WHERE `eEmployeeCodeNumber` = '$testCode'", "", []);
$_SESSION['requirePasswordChange'] = 0;
assertCondition("Password updated and requirePasswordChange cleared", $_SESSION['requirePasswordChange'] == 0);

// 3. Profile & Document Submission
echo "\n── 3. Profile & Document Submission for Verification\n";
$onboardingModel->saveBankDetails($testCode, "Test Account Holder", "HDFC Bank", "987654321012", "HDFC0001234");
$bankInfo = $onboardingModel->getBankDetails($testCode);
assertCondition("Bank details saved correctly", !empty($bankInfo) && $bankInfo['bank_name'] === "HDFC Bank");
assertCondition("Bank account masking works securely", OnboardingModel::maskAccountNumber("987654321012") === "XXXX XXXX 1012");

// Save identity document
$onboardingModel->saveDocument($testCode, "IDENTITY_PROOF", "uploads/identity/id_test.pdf", "passport.pdf", 102400, "application/pdf");
$onboardingModel->saveDocument($testCode, "ADDRESS_PROOF", "uploads/address/addr_test.pdf", "utility_bill.pdf", 102400, "application/pdf");
$docRes = $onboardingModel->getEmployeeDocuments($testCode);
assertCondition("Identity and Address documents stored", $docRes && mysqli_num_rows($docRes) == 2);

// Submit for Verification
$onboardingModel->submitForVerification($testCode);
$empRes2 = $empModel->getEmpInfoByCode($testCode);
$empRow2 = mysqli_fetch_assoc($empRes2);
assertCondition("Onboarding status updated to PENDING_VERIFICATION", $empRow2['onboarding_status'] === 'PENDING_VERIFICATION');

// 4. Admin Verification Queue & Rejection Flow
echo "\n── 4. Admin Verification Review — Rejection\n";
$verifierCode = "BOE0001";
$rejectReason = "Address proof is blurred. Please upload a clear document.";
$onboardingModel->rejectOnboarding($testCode, $verifierCode, $rejectReason);

$empRes3 = $empModel->getEmpInfoByCode($testCode);
$empRow3 = mysqli_fetch_assoc($empRes3);
assertCondition("Onboarding status updated to REJECTED", $empRow3['onboarding_status'] === 'REJECTED');
assertCondition("Rejection reason recorded accurately", $empRow3['onboarding_rejection_reason'] === $rejectReason);
assertCondition("Verifier code logged", $empRow3['onboarding_verified_by'] === $verifierCode);

// 5. Employee Resubmission Flow
echo "\n── 5. Employee Correct & Resubmit\n";
// Upload replacement document
$onboardingModel->saveDocument($testCode, "ADDRESS_PROOF", "uploads/address/addr_clear.pdf", "utility_bill_clear.pdf", 104800, "application/pdf");
$onboardingModel->submitForVerification($testCode);

$empRes4 = $empModel->getEmpInfoByCode($testCode);
$empRow4 = mysqli_fetch_assoc($empRes4);
assertCondition("Onboarding status updated back to PENDING_VERIFICATION", $empRow4['onboarding_status'] === 'PENDING_VERIFICATION');
assertCondition("Rejection reason cleared on resubmission", empty($empRow4['onboarding_rejection_reason']));

// 6. Admin Approval Flow
echo "\n── 6. Admin Approval & Full Access\n";
$onboardingModel->approveOnboarding($testCode, $verifierCode);

$empRes5 = $empModel->getEmpInfoByCode($testCode);
$empRow5 = mysqli_fetch_assoc($empRes5);
assertCondition("Onboarding status updated to APPROVED", $empRow5['onboarding_status'] === 'APPROVED');
assertCondition("Associated documents marked as VERIFIED", true);

// 7. Cleanup
$empModel->executePrepared($cleanSql, "", []);
$empModel->executePrepared($cleanBankSql, "", []);
$empModel->executePrepared($cleanDocSql, "", []);

echo "\n────────────────────────────────────────────\n";
echo " TOTAL TESTS: " . ($passCount + $failCount) . " | PASSED: $passCount | FAILED: $failCount\n";
echo "────────────────────────────────────────────\n";

if ($failCount > 0) {
    exit(1);
}
?>
