<?php include_once("DbOperationModel.php");?>
<?php
	
	class Login extends DbOperation
	{
		//This variable discribes that, this user is exist in database or not .
		var $officeUserName;
		var $officeUserPass;
		var $check;
		var $officeUserIsFound;
		//-----------------------Set Function
		function setOfficeUserName($officeUserName)
		{
		  $this->officeUserName = $officeUserName;
		}
		function setOfficeUserPass($officeUserPass)
		{
		  $this->officeUserPass = $officeUserPass;
		}
		//-----------------------Get Function
		function getOfficeUserName()
		{
		  return $this->officeUserName;
		}
		function getOfficeUserPass()
		{
		  return $this->officeUserPass;
		}
		
		//-----------------------Method for varify userName and password
		function dbUserQuery($officeUserName,$officeUserPass)
		{
			$this->check=0;
			
			// Load user by username/code or email first (verification status must be active)
			$sql = "SELECT * FROM `employeeinfo` WHERE (`eEmployeeCodeNumber` = ? OR `eEmailAddress` = ?) AND `eEmployeeVerification` = 1 LIMIT 1";
			$result = $this->executePrepared($sql, "ss", [$officeUserName, $officeUserName]);
			
			if($row = mysqli_fetch_array($result))
			{
				include_once(__DIR__ . "/../view/includes/security.php");
				
				// Verify password securely (handles legacy fallback as well)
				if (kuberamVerifyPassword($officeUserPass, $row['ePassword'])) {
					
					// Dynamic migration: if stored password is still plaintext, migrate to secure hash
					if (password_get_info($row['ePassword'])['algo'] === null) {
						$hashedPass = kuberamHashPassword($officeUserPass);
						$migSql = "UPDATE `employeeinfo` SET `ePassword` = ? WHERE `eEmployeeCodeNumber` = ?";
						$this->executePrepared($migSql, "ss", [$hashedPass, $row['eEmployeeCodeNumber']]);
						$row['ePassword'] = $hashedPass; // update in memory
					}
					
					// Regenerate session ID to prevent fixation
					session_regenerate_id(true);

					$_SESSION['empType'] = $row['eEmpType'];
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
					$_SESSION['isLogin'] = 1;
					$this->check = 1;				
				}
			}
			//This if statement will execute For invalid officeUserName or officeUserPass
			if($this->check==0)
			{
				$this->officeUserIsFound=0;
			}
		}
		
		//-----------------------Method for recovering password
		function getPasswordByEmail($officeUserEmail)
		{
			$this->check=0;
			
			$sql = "SELECT * FROM `employeeinfo` WHERE `eEmailAddress` = ?";
			$result = $this->executePrepared($sql, "s", [$officeUserEmail]);
 
			if($row = mysqli_fetch_array($result))
			{
				$this->officeUserIsFound=1;
				$_SESSION['officeUserName'] = $row['eEmployeeCodeNumber'];
				$_SESSION['officeUserPass'] = $row['ePassword'];
				$_SESSION['isLogin'] = 1;
				$this->check = 1;
			}
			//This if statement will execute For invalid officeUserName or officeUserPass
			if($this->check==0)
			{
				$this->officeUserIsFound=0;
			}
		}
		
	}
	
?>