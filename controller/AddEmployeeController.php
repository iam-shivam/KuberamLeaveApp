<?php
include_once("../model/EmployeeModel.php");
include_once("../view/includes/security.php");

verifyCsrfToken();

if (isset($_POST['btnSubmit']))
{
	checkPermission('employee.create');

	$empCodeName = trim($_POST["empCodeNum"]);
	$empFirstName = trim($_POST["empFirstName"]);
	$empLastName = trim($_POST["empLastName"]);
	
	$empDoB = null;
	$empBloodGroup = null;
	$empGender = '';
	$empPhoneNumPersonal = '';
	$empPhoneNumOffice = '';
	$empParmanentAddress = '';
	$empPresentAddress = '';
	
	$empDptId = intval($_POST["cat"]);
	$empDesiId = intval($_POST["subcat"]);
	$empEmailAddress = trim($_POST["empEmailAddress"]);
	$empLoginPass = trim($_POST["empLoginPass"]);
	$userCodeWhoCreateEmp = $_SESSION['officeUserCode'];
	$empVerification = 1;
	$empType = 3; // Standard Employee role
	
	$objEmployee = new Employee();
	$objEmployee->dbCreateEmpQuery($empCodeName,$empFirstName,$empLastName,$empDoB,$empBloodGroup,$empGender,$empPhoneNumPersonal,$empPhoneNumOffice,$empParmanentAddress,$empPresentAddress,$empDptId,$empDesiId,$empEmailAddress,$empLoginPass,$userCodeWhoCreateEmp,$empVerification,$empType);
	if ($objEmployee->CreatedOrNot)
	{
		logAuditEvent('CREATE_EMPLOYEE', "Created employee account $empCodeName ($empEmailAddress).");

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
			$_SESSION['msgForEmpCreate'] = 3;
		} else {
			$_SESSION['msgForEmpCreate'] = $emailSent ? 1 : 2;
		}
		$_SESSION['msgEmpEmailSent'] = $empEmailAddress;
		header("Location:../view/AddEmployee.php");
		exit();
	}
	else
	{
		$_SESSION['msgForEmpCreate'] = 0;
		header("Location:../view/AddEmployee.php");
		exit();
	}
}

if (isset($_POST['btnVerify']))
{
	checkPermission('employee.delete');

	$empWhoVerifytheEmployee = $_SESSION['officeUserCode'];
	$empUserId = intval($_POST['btnVerify']);
	
	// Admin Deactivation Protection logic
	include_once("../model/ConnectionModel.php");
	$objConnection = new Connection();
	$con = $objConnection->dbConnection();
	$targetSql = "SELECT eEmployeeCodeNumber, eEmpType, role_id FROM employeeinfo WHERE eId = $empUserId";
	$targetRes = mysqli_query($con, $targetSql);
	$targetData = mysqli_fetch_assoc($targetRes);
	$objConnection->dbCloseConnection();

	if ($targetData) {
		// Rule: Cannot deactivate Super Admin, other Administrators or self
		if ($targetData['role_id'] == 1 || $targetData['eEmpType'] == 1) {
			http_response_code(403);
			die("Security Error: Administrators cannot deactivate other Administrators or Super Admin accounts.");
		}
		if ($targetData['eEmployeeCodeNumber'] === $_SESSION['officeUserCode']) {
			http_response_code(403);
			die("Security Error: Administrators cannot deactivate themselves.");
		}
	}
	
	$objEmployee = new Employee();
	$verificationStatus = $objEmployee->dbEmpStatus($empUserId);
	
	$empVerification = 0;
	while ($row = mysqli_fetch_array($verificationStatus))
	{
		$empVerification = ($row['eEmployeeVerification'] == 1) ? 0 : 1;
	}
	
	$objEmployeeForVerify = new Employee();
	$objEmployeeForVerify->dbVerifyEmployee($empWhoVerifytheEmployee,$empUserId,$empVerification);
	logAuditEvent('TOGGLE_EMPLOYEE_STATUS', "Toggled status for employee ID $empUserId to $empVerification.");
	
	header("Location:../view/ListEmployee.php");
	exit();
}

if (isset($_POST['btnCoordinator']))
{
	checkPermission('employee.edit');

	$empWhoVerifytheEmployee = $_SESSION['officeUserCode'];
	$empUserId = intval($_POST['btnCoordinator']);
	
	include_once("../model/ConnectionModel.php");
	$objConnection = new Connection();
	$con = $objConnection->dbConnection();
	$targetSql = "SELECT eEmployeeCodeNumber, eEmpType, role_id FROM employeeinfo WHERE eId = $empUserId";
	$targetRes = mysqli_query($con, $targetSql);
	$targetData = mysqli_fetch_assoc($targetRes);
	$objConnection->dbCloseConnection();
	
	if ($targetData && ($targetData['role_id'] == 1 || $targetData['eEmpType'] == 1)) {
		http_response_code(403);
		die("Security Error: Cannot modify the role of an Administrator or Super Admin.");
	}

	$objEmployee = new Employee();
	$empTypeResult = $objEmployee->dbEmpCoordinetorType($empUserId);
	
	$empType = 3;
	while ($row = mysqli_fetch_array($empTypeResult))
	{
		$empType = ($row['eEmpType'] == 3) ? 2 : 3;
	}
	
	$objEmployeeForVerify = new Employee();
	$objEmployeeForVerify->dbEmpTypeUpdate($empWhoVerifytheEmployee,$empUserId,$empType);
	logAuditEvent('TOGGLE_COORDINATOR_ROLE', "Updated coordinator role for employee ID $empUserId to $empType.");
	
	header("Location:../view/ListEmployee.php");
	exit();
}
?>