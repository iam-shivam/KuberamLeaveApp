<?php
include_once("../model/EmployeeModel.php");
include_once("../view/includes/security.php");

// Centralized Admin-only verification
checkRoles([1]);
verifyCsrfToken();

if (isset($_POST['btnSubmit']))
{
	$empCodeName = $_POST["empCodeNum"];
	$empFirstName = $_POST["empFirstName"];
	$empLastName = $_POST["empLastName"];
	
	// Defaulting personal info fields to be updated by the employee later
	$empDoB = null;
	$empBloodGroup = null;
	$empGender = '';
	$empPhoneNumPersonal = '';
	$empPhoneNumOffice = '';
	$empParmanentAddress = '';
	$empPresentAddress = '';
	
	$empDptId = $_POST["cat"];
	$empDesiId = $_POST["subcat"];
	$empEmailAddress = $_POST["empEmailAddress"];
	$empLoginPass = $_POST["empLoginPass"];
	$userCodeWhoCreateEmp = $_SESSION['officeUserName'];
	$empVerification = 1; // Active immediately so temporary login works
	$empType = 3;
	
	$objEmployee = new Employee();
	$objEmployee->dbCreateEmpQuery($empCodeName,$empFirstName,$empLastName,$empDoB,$empBloodGroup,$empGender,$empPhoneNumPersonal,$empPhoneNumOffice,$empParmanentAddress,$empPresentAddress,$empDptId,$empDesiId,$empEmailAddress,$empLoginPass,$userCodeWhoCreateEmp,$empVerification,$empType);
	if($objEmployee->CreatedOrNot)
	{
		// Check if email notifications are enabled in system settings
		include_once("../model/SystemSettingModel.php");
		$objSetting = new SystemSetting();
		$emailEnabled = ($objSetting->getSetting('email_notifications_enabled', '1') == '1');

		$emailSent = false;
		if ($emailEnabled && file_exists("../model/vendorSwiftMailerModel.php")) {
			include_once("../model/vendorSwiftMailerModel.php");
			$objMailer = new Mailer();
			$emailSent = $objMailer->sendWelcomeEmail($empEmailAddress, $empFirstName . " " . $empLastName, $empCodeName, $empLoginPass);
		}

		if (!$emailEnabled) {
			$_SESSION['msgForEmpCreate'] = 3; // Success but email notifications are disabled
		} else {
			$_SESSION['msgForEmpCreate'] = $emailSent ? 1 : 2; // 1 = Success with email, 2 = Success but email failed
		}
		$_SESSION['msgEmpEmailSent'] = $empEmailAddress;
		header("Location:../view/AddEmployee.php");
	}
	else
	{
		$_SESSION['msgForEmpCreate'] = 0;
		header("Location:../view/AddEmployee.php");
	}
}

if (isset($_POST['btnVerify']))
{
	$empWhoVerifytheEmployee = $_SESSION['officeUserName'];
	$empUserId = $_POST['btnVerify'];
	
	$objEmployee = new Employee();
	$verificationStatus = $objEmployee->dbEmpStatus($empUserId);
	
	$empVerification = 0;
	while ($row = mysqli_fetch_array($verificationStatus))
	{
		if($row['eEmployeeVerification'] == 1)
		{
			$empVerification = 0;
		}
		else
		{
			$empVerification = 1;
		}
	}
	
	// Admin Deactivation Protection logic
	include_once("../model/ConnectionModel.php");
	$objConnection = new Connection();
	$objConnection->dbConnection();
	$con = $objConnection->con;
	$safeTargetId = intval($empUserId);
	$targetSql = "SELECT eEmployeeCodeNumber, eEmpType FROM employeeinfo WHERE eId = $safeTargetId";
	$targetRes = mysqli_query($con, $targetSql);
	$targetData = mysqli_fetch_assoc($targetRes);
	$objConnection->dbCloseConnection();

	if ($targetData) {
		// Rule: Cannot deactivate another Admin or self
		if ($empVerification == 0 && $targetData['eEmpType'] == 1) {
			http_response_code(403);
			die("Security Error: Administrators cannot deactivate other Administrators or themselves.");
		}
		if ($empVerification == 0 && $targetData['eEmployeeCodeNumber'] === $_SESSION['officeUserCode']) {
			http_response_code(403);
			die("Security Error: Administrators cannot deactivate themselves.");
		}
	}
	
	$objEmployeeForVerify = new Employee();
	$objEmployeeForVerify->dbVerifyEmployee($empWhoVerifytheEmployee,$empUserId,$empVerification);
	
	header("Location:../view/ListEmployee.php");
}

if (isset($_POST['btnCoordinator']))
{
	$empWhoVerifytheEmployee = $_SESSION['officeUserName'];
	$empUserId = $_POST['btnCoordinator'];
	
	// Admin Protection check before changing coordinator role (role demotion/promotion protection)
	include_once("../model/ConnectionModel.php");
	$objConnection = new Connection();
	$objConnection->dbConnection();
	$con = $objConnection->con;
	$safeTargetId = intval($empUserId);
	$targetSql = "SELECT eEmployeeCodeNumber, eEmpType FROM employeeinfo WHERE eId = $safeTargetId";
	$targetRes = mysqli_query($con, $targetSql);
	$targetData = mysqli_fetch_assoc($targetRes);
	$objConnection->dbCloseConnection();
	
	if ($targetData && $targetData['eEmpType'] == 1) {
		http_response_code(403);
		die("Security Error: Cannot modify the role of an Administrator.");
	}

	$objEmployee = new Employee();
	$empTypeResult = $objEmployee->dbEmpCoordinetorType($empUserId);
	
	$empType = 3;
	while ($row = mysqli_fetch_array($empTypeResult))
	{
		if($row['eEmpType'] == 3)
		{
			$empType = 2;
		}
		else
		{
			$empType = 3;
		}
	}
	
	$objEmployeeForVerify = new Employee();
	$objEmployeeForVerify->dbEmpTypeUpdate($empWhoVerifytheEmployee,$empUserId,$empType);
	
	header("Location:../view/ListEmployee.php");
}
?>