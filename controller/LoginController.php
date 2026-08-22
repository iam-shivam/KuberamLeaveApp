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