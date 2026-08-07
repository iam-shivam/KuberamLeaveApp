
<?php
	
	if (session_status() === PHP_SESSION_NONE) {
		session_start();
	}
	
	//Programming Naming Convention Standard = Camel Case 
	//-----------------------------
	
	//Class Name Standard = UpperCamelCase
	//Methods/Functions Name Standard = lowerCamelCase
	//Variables Name Standard = lowerCamelCase
	//---------------------------------------------------------------
	class Connection
	{
		
		var $con;
		
		function dbConnection()
		{
			$serverName = "localhost";
			$userName = "root";
			$password = "";
			
			try {
				$con = @mysqli_connect($serverName, $userName, $password);
			} catch (Throwable $e) {
				$con = false;
			}
			
			if (!$con) {
				$password = "root";
				try {
					$con = mysqli_connect($serverName, $userName, $password);
				} catch (Throwable $e) {
					die('Could not connect: ' . mysqli_connect_error());
				}
			}
			
			mysqli_select_db($con, "leaveapp");
			$this->con=$con;
		}
		
		function dbCloseConnection()
		{	 
			mysqli_close($this->con);
		}
		
	}
	
?>