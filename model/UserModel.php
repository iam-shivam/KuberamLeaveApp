<?php include_once("DbOperationModel.php");?>
<?php
	
	class User extends DbOperation
	{
		//This variable discribes that, this user is exist in database or not .
		var $CreatedOrNot;
		var $check = 0;
		//-----------------------Method for Create a new Department
		
		function getUserInformation()
		{
			$sql = "SELECT emp.ePassword,emp.eEmailAddress,emp.ePhoneNumberOffice,emp.ePhoneNumberPersonal,emp.ePresentAddress,emp.eParmanentAddress,emp.eEmployeeCodeNumber,emp.eFirstName,emp.eLastName,emp.eDateOfBirth,emp.eGender,emp.eBloodGroup,bld.bName,dpt.dptName,desi.desiDesignationName 
			        FROM employeeinfo emp 
			        LEFT JOIN employeedepartment dpt ON emp.eDptId = dpt.dptId 
			        LEFT JOIN employeedesignation desi ON emp.eDesignationId = desi.desiId 
			        LEFT JOIN employeeblood bld ON emp.eBloodGroup = bld.bId 
			        WHERE `eEmployeeCodeNumber` = ?";
			return $this->executePrepared($sql, "s", [$_SESSION['officeUserName']]);
		}
		
		function dbUserInfoUpdate($officeUserCode,$userPersonalPhoneNumber,$userPresentAddress,$userPassword)
		{
			$this->check=0;
			include_once(__DIR__ . "/../view/includes/security.php");
			
			// Detect if password is already hashed, if not hash it
			if (password_get_info($userPassword)['algo'] === 0) {
				$hashedPassword = kuberamHashPassword($userPassword);
			} else {
				$hashedPassword = $userPassword;
			}

			$sql = "UPDATE employeeinfo SET ePhoneNumberPersonal = ?, ePresentAddress = ?, ePassword = ? WHERE eEmployeeCodeNumber = ?";
			$result = $this->executePrepared($sql, "ssss", [$userPersonalPhoneNumber, $userPresentAddress, $hashedPassword, $officeUserCode]);
			
			if($result)
			{
				$this->CreatedOrNot = 1;
				$this->check = 1;				
			}
			if($this->check==0)
			{
				$this->CreatedOrNot=0;
			}
		}
		
		function leaveDue($livLeaveId)
		{
			$sqlRemain = "SELECT lTotalLeaveDaysRemain FROM employeeleaveapplicationdetails 
			              WHERE lEmployeeCodeNumberWhoApply = ? AND lLeaveId = ? AND lIsApproved = 1 
			              ORDER BY lId DESC LIMIT 1";
			$result = $this->executePrepared($sqlRemain, "si", [$_SESSION['officeUserName'], $livLeaveId]);
		
			if ($row = mysqli_fetch_array($result))
			{
				return $row['lTotalLeaveDaysRemain'];
			}
			else
			{
				$sqlTotal = "SELECT lTotalDays FROM leavedetails WHERE lId = ?";
				$resultTotal = $this->executePrepared($sqlTotal, "i", [$livLeaveId]);
				if ($rowTotal = mysqli_fetch_array($resultTotal)) {
					return $rowTotal['lTotalDays'];
				}
				return 0;
			}
		}
		
		function leaveRequest($livLeaveId)
		{
			$sql = "SELECT lTotalLeaveDays FROM employeeleaveapplicationdetails 
			        WHERE lEmployeeCodeNumberWhoApply = ? AND lLeaveId = ? 
			        AND ( lIsApproved = 0 AND ( lIsRecomanded = 0 OR lIsRecomanded = 1 ))";
			$result = $this->executePrepared($sql, "si", [$_SESSION['officeUserName'], $livLeaveId]);
			
			$leaveForApply = 0;
			if($row = mysqli_fetch_array($result))
			{
				$leaveForApply = $row['lTotalLeaveDays'];
			}
			return $leaveForApply;
		}
		
		function getAllleaveHistory()
		{
			$sql = "SELECT lLeaveFromDate,lLeaveToDate,lTotalLeaveDays 
			        FROM employeeleaveapplicationdetails 
			        WHERE lEmployeeCodeNumberWhoApply = ? AND lIsApproved = 1";
			return $this->executePrepared($sql, "s", [$_SESSION['officeUserName']]);
		}
		
	}
	
?>