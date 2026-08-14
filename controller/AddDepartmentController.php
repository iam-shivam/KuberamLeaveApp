<?php
include_once("../model/DepartmentModel.php");
include_once("../view/includes/security.php");

checkRoles([1]);
verifyCsrfToken();

if (isset($_POST['btnSubmit']))
{
	$dptName = $_POST["dptName"];
	$userCodeWhoCreateDpt = $_SESSION['officeUserName'];
	
	$objDepartment = new Department();
	$objDepartment->dbCreateDptQuery($dptName,$userCodeWhoCreateDpt);
	if($objDepartment->CreatedOrNot)
	{
		$_SESSION['msgForDptCreate'] = 1;
		header("Location:../view/AddDepartment.php");
	}
	else
	{
		$_SESSION['msgForDptCreate'] = 0;
		header("Location:../view/AddDepartment.php");
	}
}
?>