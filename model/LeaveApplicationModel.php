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
		
		function applyForLeave($livEmpCode,$livDate,$livLeaveId,$livEmpAddress,$livEmpFrom,$livEmpTo,$livTotalLeaveDays,$livTotalLeaveDaysRemain,$livEmpReason,$livAltEmpCode,$livIsApproved,$livIsRecomanded,$livDocPath = null)
		{
			$this->check=0;
			$sql = "INSERT INTO employeeleaveapplicationdetails 
			        (lEmployeeCodeNumberWhoApply, lApplyDate, lLeaveId, lEmployeeImargencyAddress, lLeaveFromDate, lLeaveToDate, lTotalLeaveDays, lTotalLeaveDaysRemain, lLeaveReason, lAlternativeEmployeeCardNumber, lIsApproved, lIsRecomanded, lDocumentPath) 
			        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
			$result = $this->executePrepared($sql, "ssisssidsiiis", [
				$livEmpCode, $livDate, $livLeaveId, $livEmpAddress, $livEmpFrom, $livEmpTo, $livTotalLeaveDays, $livTotalLeaveDaysRemain, $livEmpReason, $livAltEmpCode, $livIsApproved, $livIsRecomanded, $livDocPath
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
			$sql = "SELECT emp.eFirstName, emp.eLastName, dpt.dptName, desi.desiDesignationName, ld.lType, eld.lEmployeeCodeNumberWhoApply, eld.lApplyDate, eld.lLeaveId, eld.lEmployeeImargencyAddress, eld.lAlternativeEmployeeCardNumber, eld.lTotalLeaveDays, eld.lLeaveFromDate, eld.lLeaveToDate, eld.lLeaveReason, eld.lIsApproved, eld.lIsRecomanded, eld.lDocumentPath, emp.ePhoneNumberPersonal, emp.ePhoneNumberOffice 
			        FROM employeeleaveapplicationdetails eld 
			        INNER JOIN employeeinfo emp ON eld.lEmployeeCodeNumberWhoApply = emp.eEmployeeCodeNumber 
			        INNER JOIN employeedepartment dpt ON dpt.dptId = emp.eDptId 
			        INNER JOIN employeedesignation desi ON desi.desiId = emp.eDesignationId 
			        INNER JOIN leavedetails ld ON ld.lId = eld.lLeaveId 
			        WHERE eld.lId = ?";
			return $this->executePrepared($sql, "i", [$empId]);
		}

		/**
		 * Transaction-safe Leave Application Cancellation
		 */
		public function cancelLeaveApplication($applicationId, $userCode, $reason = '')
		{
			$conn = $this->getConnection();
			$appId = intval($applicationId);
			$safeCanceller = mysqli_real_escape_string($conn, $userCode);
			$safeReason = mysqli_real_escape_string($conn, $reason);

			// Fetch application details
			$sql = "SELECT * FROM `employeeleaveapplicationdetails` WHERE `lId` = $appId LIMIT 1";
			$res = mysqli_query($conn, $sql);
			if (!$res || mysqli_num_rows($res) == 0) {
				return ['success' => false, 'message' => 'Leave application not found.'];
			}

			$appRow = mysqli_fetch_assoc($res);
			$applicantCode = $appRow['lEmployeeCodeNumberWhoApply'];
			$leaveTypeId = intval($appRow['lLeaveId']);
			$days = floatval($appRow['lTotalLeaveDays']);
			$currentStatus = intval($appRow['lIsApproved']);

			// Double cancellation check
			if ($currentStatus === -2) {
				return ['success' => false, 'message' => 'This leave application has already been cancelled.'];
			}

			// Rejection check
			if ($currentStatus === -1) {
				return ['success' => false, 'message' => 'Cannot cancel a rejected leave application.'];
			}

			// Transaction safety
			mysqli_begin_transaction($conn);

			try {
				// If status was APPROVED (1), restore deducted balance
				if ($currentStatus === 1) {
					$objCredit = new LeaveCreditModel();
					$restored = $objCredit->restoreOnCancellation($applicantCode, $leaveTypeId, $days, $appId, $safeCanceller);
					if (!$restored) {
						throw new Exception("Failed to restore leave balance on cancellation.");
					}
				}

				// Update application status to CANCELLED (-2)
				$upSql = "UPDATE `employeeleaveapplicationdetails` 
				          SET `lIsApproved` = -2, `lIsRecomanded` = -2, `lCancelledBy` = '$safeCanceller', `lCancelDate` = NOW(), `lCancelReason` = '$safeReason' 
				          WHERE `lId` = $appId";
				if (!mysqli_query($conn, $upSql)) {
					throw new Exception("Failed to update application status to CANCELLED.");
				}

				// Write to audit log if not already written by restoreOnCancellation
				if ($currentStatus !== 1) {
					$ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
					$auditSql = "INSERT INTO `leave_balance_audit` (`action`, `created_by`, `target_employee`, `leave_type_id`, `details`, `ip_address`)
					             VALUES ('LEAVE_CANCELLED', '$safeCanceller', '$applicantCode', $leaveTypeId, 'Pending Application Ref #$appId cancelled by $safeCanceller. Reason: $safeReason', '$ip')";
					mysqli_query($conn, $auditSql);
				}

				mysqli_commit($conn);
				return ['success' => true, 'message' => 'Leave application cancelled successfully.'];
			} catch (Exception $e) {
				mysqli_rollback($conn);
				return ['success' => false, 'message' => $e->getMessage()];
			}
		}

		/**
		 * Fetch filtered leave history for a specific employee
		 */
		public function getFilteredUserApplications($userCode, $statusFilter = 'ALL')
		{
			$conn = $this->getConnection();
			$safeCode = mysqli_real_escape_string($conn, $userCode);
			$conds = ["eld.`lEmployeeCodeNumberWhoApply` = '$safeCode'"];

			if ($statusFilter === 'PENDING') {
				$conds[] = "(eld.`lIsApproved` = 0 OR eld.`lIsApproved` IS NULL) AND (eld.`lIsRecomanded` != -1)";
			} elseif ($statusFilter === 'APPROVED') {
				$conds[] = "eld.`lIsApproved` = 1";
			} elseif ($statusFilter === 'REJECTED') {
				$conds[] = "eld.`lIsApproved` = -1 OR eld.`lIsRecomanded` = -1";
			} elseif ($statusFilter === 'CANCELLED') {
				$conds[] = "eld.`lIsApproved` = -2";
			}

			$sql = "SELECT eld.*, COALESCE(lt.leave_name, ld.lType) as `leave_name`, COALESCE(lt.leave_code, 'LV') as `leave_code`
			        FROM `employeeleaveapplicationdetails` eld 
			        LEFT JOIN `leave_types` lt ON eld.`lLeaveId` = lt.`id`
			        LEFT JOIN `leavedetails` ld ON eld.`lLeaveId` = ld.`lId`
			        WHERE " . implode(" AND ", $conds) . "
			        ORDER BY eld.`lId` DESC";
			return mysqli_query($conn, $sql);
		}
	}
	
?>