<?php
include_once("../model/DesignationModel.php");
include_once("../view/includes/security.php");

checkRoles([1]);
verifyCsrfToken();

if (isset($_POST['btnSubmit']))
{
	$dptId = isset($_POST["dptName"]) ? $_POST["dptName"] : (isset($_POST["cat"]) ? $_POST["cat"] : '');
	$desiName = isset($_POST["desiName"]) ? $_POST["desiName"] : (isset($_POST["desiDesignationName"]) ? $_POST["desiDesignationName"] : '');
	$userCodeWhoCreateDesi = $_SESSION['officeUserName'];
	
	$objDesignation = new Designation();
	$objDesignation->dbCreateDesiQuery($dptId,$desiName,$userCodeWhoCreateDesi);
	if($objDesignation->CreatedOrNot)
	{
		$_SESSION['msgForDesiCreate'] = 1;
		header("Location:../view/AddDesignation.php");
	}
	else
	{
		$_SESSION['msgForDesiCreate'] = 0;
		header("Location:../view/AddDesignation.php");
	}
}
?>