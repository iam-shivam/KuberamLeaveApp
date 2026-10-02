<?php include_once("DbOperationModel.php");?>
<?php
	
	class LeaveApplication extends DbOperation
	{
		//This variable discribes that, this user is exist in database or not .
		var $CreatedOrNot;
		var $check = 0;

		private function getEmployeeScopeCondition($actorEmployeeCode, $requiredPermission, $employeeColumn)
		{
			require_once(__DIR__ . '/RbacModel.php');
			$rbac = new RbacModel();
			$employeeCodes = $rbac->getScopedEmployeeCodes((string) $actorEmployeeCode, $requiredPermission);

			if ($employeeCodes === null) {
				return ['condition' => '1 = 1', 'types' => '', 'params' => []];
			}
			if (empty($employeeCodes)) {
				return ['condition' => '1 = 0', 'types' => '', 'params' => []];
			}

			$placeholders = implode(', ', array_fill(0, count($employeeCodes), '?'));
			return [
				'condition' => $employeeColumn . ' IN (' . $placeholders . ')',
				'types' => str_repeat('s', count($employeeCodes)),
				'params' => $employeeCodes,
			];
		}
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
		
		function getLeaveForRecomandation($actorEmployeeCode = '')
		{
			$scope = $this->getEmployeeScopeCondition($actorEmployeeCode, 'leave.recommend', 'liv.lEmployeeCodeNumberWhoApply');
			$sql = "SELECT liv.*, ld.lType, emp.eFirstName, emp.eLastName
			        FROM employeeleaveapplicationdetails liv 
			        INNER JOIN employeeinfo emp ON liv.lEmployeeCodeNumberWhoApply = emp.eEmployeeCodeNumber 
			        INNER JOIN leavedetails ld ON liv.lLeaveId = ld.lId 
			        WHERE liv.lIsRecomanded = 0 AND liv.lIsApproved = 0
			          AND " . $scope['condition'] . "
			        ORDER BY liv.lId ASC";
			return $this->executePrepared($sql, $scope['types'], $scope['params']);
		}

		function getForRecomandationNumber($actorEmployeeCode = '')
		{
			$scope = $this->getEmployeeScopeCondition($actorEmployeeCode, 'leave.recommend', 'liv.lEmployeeCodeNumberWhoApply');
			$sql = "SELECT COUNT(liv.lIsRecomanded) AS recommendation_count
			        FROM employeeleaveapplicationdetails liv
			        WHERE liv.lIsRecomanded = 0 AND liv.lIsApproved = 0
			          AND " . $scope['condition'];
			return $this->executePrepared($sql, $scope['types'], $scope['params']);
		}
		
		function getRecomand($livId,$livRecomandBy)
		{
			$conn = $this->getConnection();
			$sql = "UPDATE employeeleaveapplicationdetails
			        SET lIsRecomanded = 1, lWhoRecomand = ?
			        WHERE lId = ? AND lIsApproved = 0 AND lIsRecomanded = 0
			        AND lEmployeeCodeNumberWhoApply <> ?";
			$stmt = mysqli_prepare($conn, $sql);
			mysqli_stmt_bind_param($stmt, "sis", $livRecomandBy, $livId, $livRecomandBy);
			$result = mysqli_stmt_execute($stmt);
			$this->CreatedOrNot = $result && mysqli_stmt_affected_rows($stmt) === 1 ? 1 : 0;
			$this->check = $this->CreatedOrNot;
			mysqli_stmt_close($stmt);
			mysqli_close($conn);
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
		
		function getRecomandedApplication($actorEmployeeCode = '')
		{
			$scope = $this->getEmployeeScopeCondition($actorEmployeeCode, 'leave.approve', 'liv.lEmployeeCodeNumberWhoApply');
			$sql = "SELECT liv.*, ld.lType, emp.eFirstName, emp.eLastName
			        FROM employeeleaveapplicationdetails liv 
			        INNER JOIN employeeinfo emp ON liv.lEmployeeCodeNumberWhoApply = emp.eEmployeeCodeNumber 
			        INNER JOIN leavedetails ld ON liv.lLeaveId = ld.lId 
			        WHERE liv.lIsRecomanded = 1 AND liv.lIsApproved = 0
			          AND " . $scope['condition'] . "
			        ORDER BY liv.lId ASC";
			return $this->executePrepared($sql, $scope['types'], $scope['params']);
		}

		function getRecomandationNumber($actorEmployeeCode = '')
		{
			$scope = $this->getEmployeeScopeCondition($actorEmployeeCode, 'leave.approve', 'liv.lEmployeeCodeNumberWhoApply');
			$sql = "SELECT COUNT(liv.lIsRecomanded) AS recommendation_count
			        FROM employeeleaveapplicationdetails liv
			        WHERE liv.lIsRecomanded = 1 AND liv.lIsApproved = 0
			          AND " . $scope['condition'];
			return $this->executePrepared($sql, $scope['types'], $scope['params']);
		}
		
		function getApproved($livId,$livApprovedBy)
		{
			require_once(__DIR__ . '/LeaveDecisionService.php');
			$decisionService = new LeaveDecisionService();
			$result = $decisionService->approveFinal($livId, $livApprovedBy);
			$this->CreatedOrNot = !empty($result['success']) ? 1 : 0;
			$this->check = $this->CreatedOrNot;
			if ($this->CreatedOrNot) {
				$_SESSION['livApplicationId'] = $livId;
			}
			return $result;
		}
		
		function notApproved($livId, $rejectedBy)
		{
			$conn = $this->getConnection();
			$sql = "UPDATE employeeleaveapplicationdetails
			        SET lIsApproved = -1, lIsRecomanded = -1, lWhoApproved = ?
			        WHERE lId = ? AND lIsApproved = 0 AND lIsRecomanded = 1
			        AND lEmployeeCodeNumberWhoApply <> ?";
			$stmt = mysqli_prepare($conn, $sql);
			mysqli_stmt_bind_param($stmt, "sis", $rejectedBy, $livId, $rejectedBy);
			$result = mysqli_stmt_execute($stmt);
			$this->CreatedOrNot = $result && mysqli_stmt_affected_rows($stmt) === 1 ? 1 : 0;
			$this->check = $this->CreatedOrNot;
			mysqli_stmt_close($stmt);
			mysqli_close($conn);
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
		public function cancelLeaveApplication($applicationId, $userCode, $reason = '', $canCancelOthers = false)
		{
			require_once(__DIR__ . '/LeaveDecisionService.php');
			$decisionService = new LeaveDecisionService();
			return $decisionService->cancel($applicationId, $userCode, $reason, $canCancelOthers);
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
				$conds[] = "(eld.`lIsApproved` = -1 OR eld.`lIsRecomanded` = -1)";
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
