<?php include_once("DbOperationModel.php");?>
<?php
	
	class Employee extends DbOperation
	{
		//This variable discribes that, this user is exist in database or not .
		var $CreatedOrNot;
		var $check = 0;
		//-----------------------Method for Create a new Employee
		function dbCreateEmpQuery($empCodeName,$empFirstName,$empLastName,$empDoB,$empBloodGroup,$empGender,$empPhoneNumPersonal,$empPhoneNumOffice,$empParmanentAddress,$empPresentAddress,$empDptId,$empDesiId,$empEmailAddress,$empLoginPass,$userCodeWhoCreateEmp,$empVerification,$empType)
		{
			$this->check=0;
			include_once(__DIR__ . "/../view/includes/security.php");
			$hashedPassword = kuberamHashPassword($empLoginPass);
			
			$sql = "INSERT INTO `employeeinfo` (`eEmployeeCodeNumber`,`eFirstName`,`eLastName`,`eDateOfBirth`,`eBloodGroup`,`eGender`,`ePhoneNumberPersonal`,`ePhoneNumberOffice`,`eParmanentAddress`,`ePresentAddress`,`eDptId`,`eDesignationId`,`eEmailAddress`,`ePassword`,`eEmployeeCodeNumberWhoAddEmployee`,`eEmployeeVerification`,`eEmpType`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
			$result = $this->executePrepared($sql, "ssssssssssiisssii", [
				$empCodeName, $empFirstName, $empLastName, $empDoB, $empBloodGroup, $empGender, $empPhoneNumPersonal, $empPhoneNumOffice, $empParmanentAddress, $empPresentAddress, $empDptId, $empDesiId, $empEmailAddress, $hashedPassword, $userCodeWhoCreateEmp, $empVerification, $empType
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
		
		function getAllDptDesi()
		{
			$objDbOperation = new DbOperation();
			$this->check=0;
			
			$columnsName = "*";							//database column name
			$tablesName = "employeedepartment"; 		//database table name
			$conditions = "order by dptName";			// conditions, what we want to apply
			$result = $objDbOperation->dbEmpSelect($columnsName,$tablesName,$conditions);
			//var_dump($result);
			return $result;
		}
		
		function getSingleDptDesi($cat)
		{
			$objDbOperation = new DbOperation();
			$this->check=0;
			
			$columnsName = "*";	//database column name
			$tablesName = "employeedesignation"; 													//database table name
			$conditions = "desiDptId=".$cat." order by desiDesignationName";	// conditions, what we want to apply
			$result = $objDbOperation->dbSelect($columnsName,$tablesName,$conditions);
			//var_dump($result);
			return $result;
		}
		
		function getAllDesi()
		{
			$objDbOperation = new DbOperation();
			$this->check=0;
			
			$columnsName = "*";										//database column name
			$tablesName = "employeedesignation"; 					//database table name
			$conditions = "1 order by desiDesignationName";			// conditions, what we want to apply
			$result = $objDbOperation->dbSelect($columnsName,$tablesName,$conditions);
			//var_dump($result);
			return $result;
		}
		
		function getSingleEmployee()
		{
			$objDbOperation = new DbOperation();
			$this->check=0;
			
			$columnsName = "emp.eEmployeeCodeNumber,emp.eFirstName,emp.eLastName,dpt.dptName,desi.desiDesignationName";
			//database column name
			$tablesName = "employeeinfo emp INNER JOIN employeedepartment dpt ON emp.eDptId = dpt.dptId INNER JOIN employeedesignation desi ON emp.eDesignationId = desi.desiId";
			//database table name
			$conditions = "ORDER BY emp.eId DESC LIMIT 1";
			// conditions, what we want to apply
			$result = $objDbOperation->dbJoinSingleSelect($columnsName,$tablesName,$conditions);
			
			//SELECT fields FROM table ORDER BY id DESC LIMIT 1;
			
			return $result;
		}		
		
		function getAllEmp()
		{
			$objDbOperation = new DbOperation();
			$this->check=0;
			
			$columnsName = "emp.eEmpType,emp.eId,emp.eDptId,emp.eEmployeeVerification,emp.eEmployeeCodeNumber,emp.eFirstName,emp.eLastName,IFNULL(dpt.dptName, 'Management / Unassigned') AS dptName,IFNULL(desi.desiDesignationName, 'Administrator / Executive') AS desiDesignationName,emp.onboarding_status,emp.eEmailAddress,emp.ePhoneNumberPersonal,emp.ePhoneNumberOffice";
			//database column name
			$tablesName = "employeeinfo emp LEFT JOIN employeedepartment dpt ON emp.eDptId = dpt.dptId LEFT JOIN employeedesignation desi ON emp.eDesignationId = desi.desiId";
			//database table name
			$conditions = "ORDER BY emp.eId ASC";
			// conditions, what we want to apply
			$result = $objDbOperation->dbJoinSingleSelect($columnsName,$tablesName,$conditions);

			return $result;
		}
		
		function getAllEmpBloodInfo()
		{
			$objDbOperation = new DbOperation();
			$this->check=0;
			
			$columnsName = "emp.eBloodGroup,emp.eEmployeeCodeNumber,emp.eFirstName,emp.eLastName,bld.bName,emp.ePhoneNumberPersonal,emp.ePhoneNumberOffice,dpt.dptName,desi.desiDesignationName";
			//database column name
			$tablesName = "employeeinfo emp INNER JOIN employeedepartment dpt ON emp.eDptId = dpt.dptId INNER JOIN employeedesignation desi ON emp.eDesignationId = desi.desiId INNER JOIN employeeblood bld ON emp.eBloodGroup = bld.bId";
			//database table name
			$conditions = "ORDER BY emp.eId ASC";
			// conditions, what we want to apply
			$result = $objDbOperation->dbJoinSingleSelect($columnsName,$tablesName,$conditions);

			return $result;
		}
		
		function getSingleEmpBloodInfo($cat)
		{
			$objDbOperation = new DbOperation();
			$this->check=0;
			
			$columnsName = "emp.eBloodGroup,emp.eEmployeeCodeNumber,emp.eFirstName,emp.eLastName,bld.bName,emp.ePhoneNumberPersonal,emp.ePhoneNumberOffice,dpt.dptName,desi.desiDesignationName";
			//database column name
			$tablesName = "employeeinfo emp INNER JOIN employeedepartment dpt ON emp.eDptId = dpt.dptId INNER JOIN employeedesignation desi ON emp.eDesignationId = desi.desiId INNER JOIN employeeblood bld ON emp.eBloodGroup = bld.bId";
			//database table name
			$conditions = "bld.bId=".$cat." ORDER BY emp.eId ASC";
			// conditions, what we want to apply
			$result = $objDbOperation->dbSelect($columnsName,$tablesName,$conditions);
			//var_dump($result);
			return $result;
		}		
		
		function getEmpBloodInfo()
		{
			$objDbOperation = new DbOperation();
			$this->check=0;
			
			$columnsName = "*";
			//database column name
			$tablesName = "employeeblood";
			//database table name
			$conditions = "1";
			// conditions, what we want to apply
			$result = $objDbOperation->dbSelect($columnsName,$tablesName,$conditions);

			return $result;
		}
		
		function allBloodInfo()
		{
			$objDbOperation = new DbOperation();
			$this->check=0;
			
			$columnsName = "*";	//database column name
			$tablesName = "employeeblood"; 													//database table name
			$conditions = "1";	// conditions, what we want to apply
			$result = $objDbOperation->dbSelect($columnsName,$tablesName,$conditions);
			//var_dump($result);
			return $result;
		}
		
		function getAllDptInfo()
		{
			$objDbOperation = new DbOperation();
			$this->check=0;
			
			$columnsName = "*";
			//database column name
			$tablesName = "employeedepartment";
			//database table name
			$conditions = "1";
			// conditions, what we want to apply
			$result = $objDbOperation->dbSelect($columnsName,$tablesName,$conditions);

			return $result;
		}
		
		function getSingleEmpDptInfo($cat)
		{
			$objDbOperation = new DbOperation();
			$this->check=0;
			
			$columnsName = "emp.eEmpType,emp.eId,emp.eDptId,emp.eEmployeeVerification,emp.eEmployeeCodeNumber,emp.eFirstName,emp.eLastName,dpt.dptName,desi.desiDesignationName";
			//database column name
			$tablesName = "employeeinfo emp INNER JOIN employeedepartment dpt ON emp.eDptId = dpt.dptId INNER JOIN employeedesignation desi ON emp.eDesignationId = desi.desiId";
			//database table name
			$conditions = "dpt.dptId=".$cat." ORDER BY emp.eId ASC";
			// conditions, what we want to apply
			$result = $objDbOperation->dbSelect($columnsName,$tablesName,$conditions);
			//var_dump($result);
			return $result;
		}
		
		function dbEmpStatus($empUserId)
		{
			$sql = "SELECT eEmployeeVerification FROM employeeinfo WHERE eId = ?";
			return $this->executePrepared($sql, "i", [$empUserId]);
		}
		
		function dbEmpCoordinetorType($empUserId)
		{
			$sql = "SELECT eEmpType FROM employeeinfo WHERE eId = ?";
			return $this->executePrepared($sql, "i", [$empUserId]);
		}
		
		function dbVerifyEmployee($empWhoVerifytheEmployee,$empUserId,$empVerification)
		{
			$this->check=0;
			$sql = "UPDATE employeeinfo SET eEmployeeVerification = ?, eWhoVerifytheEmployee = ? WHERE eId = ?";
			$result = $this->executePrepared($sql, "isi", [$empVerification, $empWhoVerifytheEmployee, $empUserId]);
			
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
		
		function dbEmpTypeUpdate($empWhoVerifytheEmployee,$empUserId,$empType)
		{
			$this->check=0;
			$sql = "UPDATE employeeinfo SET eEmpType = ?, eWhoVerifytheEmployee = ? WHERE eId = ?";
			$result = $this->executePrepared($sql, "isi", [$empType, $empWhoVerifytheEmployee, $empUserId]);
			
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
		
		function getAllleaveHistoryForOneUser($applicantUserCodeNumber)
		{
			$sql = "SELECT lLeaveFromDate,lLeaveToDate,lTotalLeaveDays 
			        FROM employeeleaveapplicationdetails 
			        WHERE lEmployeeCodeNumberWhoApply = ? AND lIsApproved = 1";
			return $this->executePrepared($sql, "s", [$applicantUserCodeNumber]);
		}
		
		function getEmpInfoByCode($empCode)
		{
			$sql = "SELECT emp.*, IFNULL(dpt.dptName, 'Management / Unassigned') AS dptName, IFNULL(desi.desiDesignationName, 'Administrator / Executive') AS desiDesignationName
				        FROM employeeinfo emp
				        LEFT JOIN employeedepartment dpt ON emp.eDptId = dpt.dptId
				        LEFT JOIN employeedesignation desi ON emp.eDesignationId = desi.desiId
			        WHERE emp.eEmployeeCodeNumber = ? LIMIT 1";
			return $this->executePrepared($sql, "s", [$empCode]);
		}

		public function updateReportingManager($targetEmployeeId, $managerEmployeeId, $actingEmployeeCode)
		{
			$targetEmployeeId = filter_var($targetEmployeeId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			$managerEmployeeId = ($managerEmployeeId === null || $managerEmployeeId === '')
				? null
				: filter_var($managerEmployeeId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			$actingEmployeeCode = trim((string) $actingEmployeeCode);

			if ($targetEmployeeId === false || $managerEmployeeId === false || $actingEmployeeCode === '') {
				return ['success' => false, 'reason' => 'invalid_assignment'];
			}

			require_once(__DIR__ . '/RbacModel.php');
			$rbac = new RbacModel();
			if (!$rbac->hasPermission($actingEmployeeCode, 'employee.edit')) {
				return ['success' => false, 'reason' => 'permission_denied'];
			}

			$conn = $this->getConnection();
			mysqli_begin_transaction($conn);

			try {
				$targetStmt = mysqli_prepare(
					$conn,
					"SELECT target.`eId`, target.`eEmployeeCodeNumber`, target.`eEmployeeVerification`,
					        target.`reporting_manager_employee_code`, previous_manager.`eId` AS `reporting_manager_employee_id`
					 FROM `employeeinfo` target
					 LEFT JOIN `employeeinfo` previous_manager
					   ON previous_manager.`eEmployeeCodeNumber` = target.`reporting_manager_employee_code`
					 WHERE target.`eId` = ? LIMIT 1 FOR UPDATE"
				);
				mysqli_stmt_bind_param($targetStmt, "i", $targetEmployeeId);
				mysqli_stmt_execute($targetStmt);
				$targetResult = mysqli_stmt_get_result($targetStmt);
				$target = $targetResult ? mysqli_fetch_assoc($targetResult) : null;
				mysqli_stmt_close($targetStmt);

				if (!$target) {
					throw new RuntimeException('target_not_found');
				}

				$managerEmployeeCode = null;
				if ($managerEmployeeId !== null) {
					if (intval($target['eId']) === intval($managerEmployeeId)) {
						throw new RuntimeException('self_manager');
					}

					$managerStmt = mysqli_prepare(
						$conn,
						"SELECT `eId`, `eEmployeeCodeNumber`, `eEmployeeVerification` FROM `employeeinfo` WHERE `eId` = ? LIMIT 1 FOR UPDATE"
					);
					mysqli_stmt_bind_param($managerStmt, "i", $managerEmployeeId);
					mysqli_stmt_execute($managerStmt);
					$managerResult = mysqli_stmt_get_result($managerStmt);
					$manager = $managerResult ? mysqli_fetch_assoc($managerResult) : null;
					mysqli_stmt_close($managerStmt);

					if (!$manager) {
						throw new RuntimeException('manager_not_found');
					}
					if (intval($manager['eEmployeeVerification']) !== 1) {
						throw new RuntimeException('manager_inactive');
					}
					if (intval($target['eEmployeeVerification']) !== 1) {
						throw new RuntimeException('target_inactive');
					}
					$managerEmployeeCode = $manager['eEmployeeCodeNumber'];
				}

				$previousManagerId = $target['reporting_manager_employee_id'] === null
					? null
					: intval($target['reporting_manager_employee_id']);
				$updateStmt = mysqli_prepare(
					$conn,
					"UPDATE `employeeinfo` SET `reporting_manager_employee_code` = ? WHERE `eId` = ?"
				);
				mysqli_stmt_bind_param($updateStmt, "si", $managerEmployeeCode, $targetEmployeeId);
				mysqli_stmt_execute($updateStmt);
				mysqli_stmt_close($updateStmt);

				$previousLabel = $previousManagerId === null ? 'NULL' : (string) $previousManagerId;
				$newLabel = $managerEmployeeId === null ? 'NULL' : (string) $managerEmployeeId;
				$description = "Reporting manager changed for employee {$target['eEmployeeCodeNumber']}: {$previousLabel} -> {$newLabel}.";
				$ipAddress = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
				$auditStmt = mysqli_prepare(
					$conn,
					"INSERT INTO `audit_logs` (`user_code`, `action`, `description`, `ip_address`, `created_at`)
					 VALUES (?, 'REPORTING_MANAGER_CHANGED', ?, ?, NOW())"
				);
				mysqli_stmt_bind_param($auditStmt, "sss", $actingEmployeeCode, $description, $ipAddress);
				mysqli_stmt_execute($auditStmt);
				mysqli_stmt_close($auditStmt);

				mysqli_commit($conn);
				mysqli_close($conn);
				return [
					'success' => true,
					'previous_manager_employee_id' => $previousManagerId,
					'new_manager_employee_id' => $managerEmployeeId,
				];
			} catch (Throwable $e) {
				mysqli_rollback($conn);
				mysqli_close($conn);
				return ['success' => false, 'reason' => $e->getMessage()];
			}
		}

	}
	
?>
