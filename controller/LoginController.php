<?php include("../model/LoginModel.php")?>
<?php

	if (isset($_POST['btnSubmit']))
	{
		$officeUserCode = $_POST["officeUserCode"];
		$officeUserPass = $_POST["officeUserPass"];
		
		$objLogin = new Login();
		//object declaretion for using Login class. Login class is in LoginModel.php file
		$objLogin->dbUserQuery($officeUserCode,$officeUserPass);
		if($objLogin->officeUserIsFound)
		{
			if (isset($_SESSION['requirePasswordChange']) && $_SESSION['requirePasswordChange'] == 1) {
				header("Location:../view/changePassword.php");
			} else {
				header("Location:../view/LeaveApplication.php");
			}
		}
		else
		{
			//echo $objLogin->officeUserIsFound;
			$_SESSION["LoginError"] = 1;
			header("Location:../index.php");
		}
	}
?>