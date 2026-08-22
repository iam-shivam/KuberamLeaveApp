<?php 
include_once("DbOperationModel.php");
require_once(__DIR__ . "/../view/includes/security.php");
?>
<?php
	
	class Login extends DbOperation
	{
		var $officeUserName;
		var $officeUserPass;
		var $check;
		var $officeUserIsFound;

		function setOfficeUserName($officeUserName)
		{
		  $this->officeUserName = $officeUserName;
		}
		function setOfficeUserPass($officeUserPass)
		{
		  $this->officeUserPass = $officeUserPass;
		}
		function getOfficeUserName()
		{
		  return $this->officeUserName;
		}
		function getOfficeUserPass()
		{
		  return $this->officeUserPass;
		}
		
		function dbUserQuery($officeUserName, $officeUserPass)
		{
			$this->check = 0;
			
			// Load user by username/code or email first (verification status must be active)
			$sql = "SELECT * FROM `employeeinfo` WHERE (`eEmployeeCodeNumber` = ? OR `eEmailAddress` = ?) AND `eEmployeeVerification` = 1 LIMIT 1";
			$result = $this->executePrepared($sql, "ss", [$officeUserName, $officeUserName]);
			
			if ($row = mysqli_fetch_array($result))
			{
				include_once(__DIR__ . "/../view/includes/security.php");
				
				// Verify password securely (handles legacy fallback as well)
				if (kuberamVerifyPassword($officeUserPass, $row['ePassword'])) {
					
					// Dynamic migration: if stored password is still plaintext, migrate to secure hash
					if (password_get_info($row['ePassword'])['algo'] === null) {
						$hashedPass = kuberamHashPassword($officeUserPass);
						$migSql = "UPDATE `employeeinfo` SET `ePassword` = ? WHERE `eEmployeeCodeNumber` = ?";
						$this->executePrepared($migSql, "ss", [$hashedPass, $row['eEmployeeCodeNumber']]);
						$row['ePassword'] = $hashedPass;
					}
					
					// Regenerate session ID to prevent fixation
					session_regenerate_id(true);

					$_SESSION['empType'] = intval($row['eEmpType']);
					$_SESSION['role_id'] = isset($row['role_id']) ? intval($row['role_id']) : (intval($row['eEmpType']) == 1 ? 1 : (intval($row['eEmpType']) == 2 ? 2 : 3));
					$_SESSION['onboarding_status'] = isset($row['onboarding_status']) ? $row['onboarding_status'] : 'COMPLETED';

					if ($row['eLastLogin'] === null || $officeUserPass === '123') {
						$_SESSION['requirePasswordChange'] = 1;
					}
					
					// Update last login timestamp
					$upSql = "UPDATE `employeeinfo` SET `eLastLogin` = NOW() WHERE `eEmployeeCodeNumber` = ?";
					$this->executePrepared($upSql, "s", [$row['eEmployeeCodeNumber']]);
					
					$this->officeUserIsFound = 1;
					$_SESSION['officeUserName'] = $row['eEmployeeCodeNumber'];
					$_SESSION['officeUserCode'] = $row['eEmployeeCodeNumber'];
					$_SESSION['officeUserPass'] = $row['ePassword'];
					$_SESSION['user_full_name'] = trim($row['eFirstName'] . ' ' . $row['eLastName']);
					$_SESSION['isLogin'] = 1;
					$this->check = 1;

					// Log audit event
					if (function_exists('logAuditEvent')) {
						logAuditEvent('USER_LOGIN', "User " . $row['eEmployeeCodeNumber'] . " logged in successfully.");
					}
				} else {
					if (function_exists('logAuditEvent')) {
						logAuditEvent('FAILED_LOGIN', "Failed login attempt for user identifier: " . htmlspecialchars($officeUserName));
					}
				}
			} else {
				if (function_exists('logAuditEvent')) {
					logAuditEvent('FAILED_LOGIN', "Failed login attempt for unknown user identifier: " . htmlspecialchars($officeUserName));
				}
			}

			if ($this->check == 0)
			{
				$this->officeUserIsFound = 0;
			}
		}
		
		function getPasswordByEmail($officeUserEmail)
		{
			$this->check = 0;
			
			$sql = "SELECT * FROM `employeeinfo` WHERE `eEmailAddress` = ?";
			$result = $this->executePrepared($sql, "s", [$officeUserEmail]);
 
			if ($row = mysqli_fetch_array($result))
			{
				$this->officeUserIsFound = 1;
				$_SESSION['officeUserName'] = $row['eEmployeeCodeNumber'];
				$_SESSION['officeUserPass'] = $row['ePassword'];
				$_SESSION['isLogin'] = 1;
				$this->check = 1;
			}
			if ($this->check == 0)
			{
				$this->officeUserIsFound = 0;
			}
		}
	}
?>