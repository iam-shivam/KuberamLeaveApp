<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

// Load Database Configuration
$configFile = __DIR__ . '/../config/database.php';
if (file_exists($configFile)) {
	require_once($configFile);
}

if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');
if (!defined('DB_NAME')) define('DB_NAME', 'leaveapp');

class Connection
{
	var $con;

	function dbConnection()
	{
		$serverName = DB_HOST;
		$userName = DB_USER;
		$password = DB_PASS;
		$dbName = DB_NAME;

		try {
			$con = mysqli_connect($serverName, $userName, $password, $dbName);
		} catch (Throwable $e) {
			die('Could not connect to database (' . $serverName . '): ' . $e->getMessage());
		}

		if (!$con) {
			die('Could not connect: ' . mysqli_connect_error());
		}

		mysqli_set_charset($con, "utf8");
		$this->con = $con;
		return $con;
	}

	function dbCloseConnection()
	{
		if ($this->con) {
			mysqli_close($this->con);
		}
	}
}
?>