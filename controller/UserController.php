<?php include("../model/UserModel.php")?>
<?php

	if (isset($_POST['btnUserInfoUpdate']))
	{
		$officeUserCode = $_SESSION['officeUserName'];
		$userPersonalPhoneNumber = $_POST["userPersonalPhoneNumber"];
		$userPresentAddress = $_POST["userPresentAddress"];
		$userPassword = $_POST["userPassword"];
		
		//echo "<br/> User code : ".$officeUserCode."<br/> Personal Number : ".$userPersonalPhoneNumber."<br/> Present Address : ".$userPresentAddress."<br/> Password : ".$userPassword;
		
		$objUser = new User();
		$objUser->dbUserInfoUpdate($officeUserCode,$userPersonalPhoneNumber,$userPresentAddress,$userPassword);
		
		if($objUser->CreatedOrNot)
		{
			$_SESSION['UserInfoUpdated'] = 1;
			//echo $objUser->CreatedOrNot;
			header("Location:../view/UserProfile.php");
		}
		else
		{
			$_SESSION['UserInfoUpdated'] = 0;
			//echo $objUser->CreatedOrNot;
			header("Location:../view/UserProfile.php");
		}
	}
	
	if (isset($_POST['btnFirstPasswordChange']))
	{
		$officeUserCode = $_SESSION['officeUserName'];
		$newPassword = $_POST["newPassword"];
		
		$objUser = new User();
		// Retrieve current user present address & phone to keep them intact
		$resultForUser = $objUser->getUserInformation();
		$userData = mysqli_fetch_array($resultForUser);
		$userPersonalPhoneNumber = $userData['ePhoneNumberPersonal'];
		$userPresentAddress = $userData['ePresentAddress'];
		
		$objUser->dbUserInfoUpdate($officeUserCode, $userPersonalPhoneNumber, $userPresentAddress, $newPassword);
		
		if($objUser->CreatedOrNot)
		{
			unset($_SESSION['requirePasswordChange']);
			$_SESSION['msg'] = 1;
			header("Location:../view/LeaveApplication.php");
		}
		else
		{
			$_SESSION['msg'] = 0;
			header("Location:../view/changePassword.php");
		}
	}
?>