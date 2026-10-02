<?php
require_once(__DIR__ . "/../model/LoginModel.php");

if (isset($_POST['btnSubmit']))
{
    $officeUserCode = trim($_POST["officeUserCode"]);
    $officeUserPass = trim($_POST["officeUserPass"]);
    
    $objLogin = new Login();
    $objLogin->dbUserQuery($officeUserCode, $officeUserPass);

    if ($objLogin->officeUserIsFound)
    {
        $_SESSION['last_activity'] = time();

        // Determine if identity proof is pending (Passport / PAN / Driving License / Voter ID / Aadhaar)
        require_once(__DIR__ . "/../model/OnboardingModel.php");
        $onboardingModel = new OnboardingModel();
        $identityDocsRes = $onboardingModel->getEmployeeDocuments($_SESSION['officeUserCode'], 'IDENTITY_PROOF');
        $aadhaarDocsRes = $onboardingModel->getEmployeeDocuments($_SESSION['officeUserCode'], 'AADHAAR');
        $hasIdProof = ($identityDocsRes && mysqli_num_rows($identityDocsRes) > 0);
        $hasAadhaar = ($aadhaarDocsRes && mysqli_num_rows($aadhaarDocsRes) > 0);
        $_SESSION['pendingIdentityDocs'] = ($hasIdProof || $hasAadhaar) ? false : true;

        if (isset($_SESSION['requirePasswordChange']) && $_SESSION['requirePasswordChange'] == 1) {
            header("Location: ../view/changePassword.php");
            exit();
        } elseif (isset($_SESSION['onboarding_status']) && $_SESSION['onboarding_status'] === 'INCOMPLETE') {
            header("Location: ../view/Onboarding.php");
            exit();
        } else {
            header("Location: ../view/LeaveApplication.php");
            exit();
        }
    }
    else
    {
        $_SESSION["LoginError"] = 1;
        header("Location: ../index.php");
        exit();
    }
}
?>