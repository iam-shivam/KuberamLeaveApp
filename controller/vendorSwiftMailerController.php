<?php include("../model/LoginModel.php");?>
<?php
	$_SESSION['isLogin'] = 0;
  
	$objLoginModel = new Login();
	$objLoginModel->getPasswordByEmail($_POST['officeUserEmail']);
  
	if( $_SESSION['isLogin'] )
	{
		include_once("../model/SystemSettingModel.php");
		$objSetting = new SystemSetting();
		$emailEnabled = ($objSetting->getSetting('email_notifications_enabled', '1') == '1');

		if (!$emailEnabled) {
			$_SESSION['msg'] = 3; // Email notifications are disabled
			header("Location:../view/recoverPassword.php");
			exit();
		}

		if (file_exists("../model/vendorSwiftMailerModel.php")) {
			include_once("../model/vendorSwiftMailerModel.php");
			$objMailer = new Mailer();
			$result = $objMailer->sendMessage($_POST['officeUserEmail'], $_SESSION['officeUserPass']);
			if($result)
			{
				$_SESSION['msg'] = 1;
				header("Location:../view/recoverPassword.php");
			}
			else
			{
				$_SESSION['msg'] = 2; // Email failed to send
				header("Location:../view/recoverPassword.php");
			}
		}
		else
		{
			$_SESSION['msg'] = 2; // Model file missing
			header("Location:../view/recoverPassword.php");
		}
	}
	else
	{
		header("Location:../view/sorry.php");
	}
?>