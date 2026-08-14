<?php include_once("DbOperationModel.php");?>
<?php
	
	class LeaveApplication extends DbOperation
	{
		//This variable discribes that, this user is exist in database or not .
		var $CreatedOrNot;
		var $check = 0;
		//-----------------------Method for Create a new LeaveApplication		
		function getSingleEmpInfo($empCodeName)
		{
			$sql = "SELECT emp.eEmployeeCodeNumber, emp.eFirstName, emp.eLastName, dpt.dptName, desi.desiDesignationName 
			        FROM employeeinfo emp 
			        INNER JOIN employeedepartment dpt ON emp.eDptId = dpt.dptId 
			        INNER JOIN employeedesignation desi ON emp.eDesignationId = desi.desiId 
			        WHERE emp.eEmployeeCodeNumber = ?";
			return $this->executePrepared($sql, "s", [$empCodeName]);
		}
		
		function getLeaveType()
		{
			$sql = "SELECT * FROM leavedetails";
			return $this->executePrepared($sql);
		}
		
		function applyForLeave($livEmpCode,$livDate,$livLeaveId,$livEmpAddress,$livEmpFrom,$livEmpTo,$livTotalLeaveDays,$livTotalLeaveDaysRemain,$livEmpReason,$livAltEmpCode,$livIsApproved,$livIsRecomanded)
		{
			$this->check=0;
			$sql = "INSERT INTO employeeleaveapplicationdetails 
			        (lEmployeeCodeNumberWhoApply, lApplyDate, lLeaveId, lEmployeeImargencyAddress, lLeaveFromDate, lLeaveToDate, lTotalLeaveDays, lTotalLeaveDaysRemain, lLeaveReason, lAlternativeEmployeeCardNumber, lIsApproved, lIsRecomanded) 
			        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
			$result = $this->executePrepared($sql, "ssisssidsiii", [
				$livEmpCode, $livDate, $livLeaveId, $livEmpAddress, $livEmpFrom, $livEmpTo, $livTotalLeaveDays, $livTotalLeaveDaysRemain, $livEmpReason, $livAltEmpCode, $livIsApproved, $livIsRecomanded
			]);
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
		
		function getLeaveForRecomandation()
		{
			$sql = "SELECT ld.lType, emp.eFirstName, liv.lEmployeeCodeNumberWhoApply, emp.eLastName, liv.lId, liv.lApplyDate, liv.lTotalLeaveDays, liv.lLeaveFromDate, liv.lLeaveToDate, liv.lTotalLeaveDaysRemain 
			        FROM employeeleaveapplicationdetails liv 
			        INNER JOIN employeeinfo emp ON liv.lEmployeeCodeNumberWhoApply = emp.eEmployeeCodeNumber 
			        INNER JOIN leavedetails ld ON liv.lLeaveId = ld.lId 
			        WHERE lIsRecomanded = 0";
			return $this->executePrepared($sql);
		}
		
		function getRecomand($livId,$livRecomandBy)
		{
			$this->check=0;
			$sql = "UPDATE employeeleaveapplicationdetails SET lIsRecomanded = 1, lWhoRecomand = ? WHERE lId = ?";
			$result = $this->executePrepared($sql, "si", [$livRecomandBy, $livId]);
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
		
		function getEditForRecomand($livApplicationUserId,$livRecomandBy)
		{
			$this->check=0;
			$sql = "UPDATE employeeleaveapplicationdetails SET lIsRecomanded = 1, lWhoRecomand = ? WHERE lId = ?";
			$result = $this->executePrepared($sql, "si", [$livRecomandBy, $livApplicationUserId]);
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
		
		function getRecomandedApplication()
		{
			$sql = "SELECT ld.lType, emp.eFirstName, emp.eLastName, liv.lId, liv.lApplyDate, liv.lTotalLeaveDays, liv.lLeaveFromDate, liv.lLeaveToDate, liv.lTotalLeaveDaysRemain 
			        FROM employeeleaveapplicationdetails liv 
			        INNER JOIN employeeinfo emp ON liv.lEmployeeCodeNumberWhoApply = emp.eEmployeeCodeNumber 
			        INNER JOIN leavedetails ld ON liv.lLeaveId = ld.lId 
			        WHERE lIsRecomanded = 1 AND lIsApproved = 0";
			return $this->executePrepared($sql);
		}
		
		function getApproved($livId,$livApprovedBy)
		{
			$this->check=0;
			$_SESSION['livApplicationId'] = $livId;
			$sql = "UPDATE employeeleaveapplicationdetails SET lIsApproved = 1, lWhoApproved = ? WHERE lId = ?";
			$result = $this->executePrepared($sql, "si", [$livApprovedBy, $livId]);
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
		
		function notApproved($livId)
		{
			$this->check=0;
			$sql = "DELETE FROM employeeleaveapplicationdetails WHERE lId = ?";
			$result = $this->executePrepared($sql, "i", [$livId]);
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
		
		function leaveDue($applicantUserCodeNumber,$livLeaveId)
		{
			$sqlRemain = "SELECT lTotalLeaveDaysRemain FROM employeeleaveapplicationdetails 
			              WHERE lEmployeeCodeNumberWhoApply = ? AND lLeaveId = ? AND lIsApproved = 1 
			              ORDER BY lId DESC LIMIT 1";
			$result = $this->executePrepared($sqlRemain, "si", [$applicantUserCodeNumber, $livLeaveId]);
			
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
		
		function leaveRequest($applicantUserId,$livLeaveId)
		{
			$sql = "SELECT lTotalLeaveDays FROM employeeleaveapplicationdetails 
			        WHERE lId = ? AND lLeaveId = ? 
			        AND ( lIsApproved = 0 AND ( lIsRecomanded = 0 OR lIsRecomanded = 1 ))";
			$result = $this->executePrepared($sql, "ii", [$applicantUserId, $livLeaveId]);
			
			$leaveForApply = 0;
			if($row = mysqli_fetch_array($result))
			{
				$leaveForApply = $row['lTotalLeaveDays'];
			}
			return $leaveForApply;
		}
		
		function getUserCodeName($applicantUserId)
		{
			$sql = "SELECT lEmployeeCodeNumberWhoApply FROM employeeleaveapplicationdetails WHERE lId = ?";
			$result = $this->executePrepared($sql, "i", [$applicantUserId]);
			$userCodeNumber = "";
			if($row = mysqli_fetch_array($result))
			{
				$userCodeNumber = $row['lEmployeeCodeNumberWhoApply'];
			}
			return $userCodeNumber;
		}
		
		function getAllleaveHistory($applicantUserCodeNumber)
		{
			$sql = "SELECT lId, lLeaveId, lApplyDate, lLeaveFromDate, lLeaveToDate, lTotalLeaveDays, lIsApproved, lIsRecomanded
			        FROM employeeleaveapplicationdetails
			        WHERE lEmployeeCodeNumberWhoApply = ?
			        ORDER BY lId DESC";
			return $this->executePrepared($sql, "s", [$applicantUserCodeNumber]);
		}

		/**
		 * Withdraw (delete) a pending leave application.
		 * Only deletes if the application belongs to $employeeCode and has not yet been
		 * recommended or approved, so already-processed applications cannot be withdrawn.
		 */
		function withdrawLeave($leaveId, $employeeCode)
		{
			$this->check = 0;
			$sql = "DELETE FROM employeeleaveapplicationdetails
			        WHERE lId = ? AND lEmployeeCodeNumberWhoApply = ?
			        AND lIsApproved = 0 AND lIsRecomanded = 0";
			$result = $this->executePrepared($sql, "is", [$leaveId, $employeeCode]);
			if ($result) {
				$this->CreatedOrNot = 1;
				$this->check = 1;
			}
			if ($this->check == 0) {
				$this->CreatedOrNot = 0;
			}
		}
		
		function lastTotalAndReaminLeaveDays($livUserId)
		{
			$sql = "SELECT lTotalLeaveDays, lTotalLeaveDaysRemain FROM employeeleaveapplicationdetails WHERE lId = ?";
			return $this->executePrepared($sql, "i", [$livUserId]);
		}
		
		function getApplicantLeaveTypeAndCode($livUserId)
		{
			$sql = "SELECT lLeaveId, lEmployeeCodeNumberWhoApply FROM employeeleaveapplicationdetails WHERE lId = ?";
			return $this->executePrepared($sql, "i", [$livUserId]);
		}
		
		function updateOnesApplicattion($livUserId,$livUserLeaveFrom,$livUserLeaveTo,$livUserLeaveType,$lTotalLeaveDays,$lTotalLeaveDaysRemain,$livApplicationUpdateBy)
		{
			$this->check=0;
			$sql = "UPDATE employeeleaveapplicationdetails 
			        SET lLeaveFromDate = ?, lLeaveToDate = ?, lLeaveId = ?, lTotalLeaveDays = ?, lTotalLeaveDaysRemain = ?, lWhoEdit = ? 
			        WHERE lId = ?";
			$result = $this->executePrepared($sql, "ssiddsi", [
				$livUserLeaveFrom, $livUserLeaveTo, $livUserLeaveType, $lTotalLeaveDays, $lTotalLeaveDaysRemain, $livApplicationUpdateBy, $livUserId
			]);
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
		
		function AppliedEmpInfo($empId)
		{
			$sql = "SELECT emp.eFirstName, emp.eLastName, dpt.dptName, desi.desiDesignationName, ld.lType, eld.lEmployeeCodeNumberWhoApply, eld.lApplyDate, eld.lLeaveId, eld.lEmployeeImargencyAddress, eld.lAlternativeEmployeeCardNumber, eld.lTotalLeaveDays, eld.lLeaveFromDate, eld.lLeaveToDate, eld.lLeaveReason, emp.ePhoneNumberPersonal, emp.ePhoneNumberOffice 
			        FROM employeeleaveapplicationdetails eld 
			        INNER JOIN employeeinfo emp ON eld.lEmployeeCodeNumberWhoApply = emp.eEmployeeCodeNumber 
			        INNER JOIN employeedepartment dpt ON dpt.dptId = emp.eDptId 
			        INNER JOIN employeedesignation desi ON desi.desiId = emp.eDesignationId 
			        INNER JOIN leavedetails ld ON ld.lId = eld.lLeaveId 
			        WHERE eld.lIsApproved = 1 AND eld.lId = ?";
			return $this->executePrepared($sql, "i", [$empId]);
		}
		
		function AppliedEmpAlternativeEmpDetailsInfo($empId)
		{
			$sql = "SELECT emp.eFirstName, emp.eLastName, dpt.dptName, desi.desiDesignationName 
			        FROM employeeinfo emp 
			        INNER JOIN employeedepartment dpt ON dpt.dptId = emp.eDptId 
			        INNER JOIN employeedesignation desi ON desi.desiId = emp.eDesignationId 
			        WHERE emp.eEmployeeCodeNumber = (SELECT lAlternativeEmployeeCardNumber FROM employeeleaveapplicationdetails WHERE lId = ?)";
			return $this->executePrepared($sql, "i", [$empId]);
		}
		
		function empLastApplicationId($livEmpCode)
		{
			$sql = "SELECT lID FROM employeeleaveapplicationdetails WHERE lEmployeeCodeNumberWhoApply = ? ORDER BY lID DESC LIMIT 1";
			return $this->executePrepared($sql, "s", [$livEmpCode]);
		}
		
		function empLastApplicationInfo($empId)
		{
			$sql = "SELECT emp.eFirstName, emp.eLastName, dpt.dptName, desi.desiDesignationName, ld.lType, eld.lEmployeeCodeNumberWhoApply, eld.lApplyDate, eld.lLeaveId, eld.lEmployeeImargencyAddress, eld.lAlternativeEmployeeCardNumber, eld.lTotalLeaveDays, eld.lLeaveFromDate, eld.lLeaveToDate, eld.lLeaveReason, emp.ePhoneNumberPersonal, emp.ePhoneNumberOffice 
			        FROM employeeleaveapplicationdetails eld 
			        INNER JOIN employeeinfo emp ON eld.lEmployeeCodeNumberWhoApply = emp.eEmployeeCodeNumber 
			        INNER JOIN employeedepartment dpt ON dpt.dptId = emp.eDptId 
			        INNER JOIN employeedesignation desi ON desi.desiId = emp.eDesignationId 
			        INNER JOIN leavedetails ld ON ld.lId = eld.lLeaveId 
			        WHERE eld.lId = ?";
			return $this->executePrepared($sql, "i", [$empId]);
		}
		
		//unnecessery for main concept of Leave Application END
	}
	
?>