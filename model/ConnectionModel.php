<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

// Load Database Configuration from robust candidate paths
$possibleConfigPaths = [
	__DIR__ . '/../config/database.php',
	__DIR__ . '/config/database.php',
	(isset($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] . '/config/database.php' : '')
];

foreach ($possibleConfigPaths as $configPath) {
	if (!empty($configPath) && file_exists($configPath)) {
		require_once($configPath);
		break;
	}
}

// Production Hostinger Fallbacks (guarantees connection even if config file is absent)
if (!defined('DB_HOST')) define('DB_HOST', '127.0.0.1');
if (!defined('DB_USER')) define('DB_USER', 'u641883492_vinaypatel');
if (!defined('DB_PASS')) define('DB_PASS', 'Vinay_5569@4141');
if (!defined('DB_NAME')) define('DB_NAME', 'u641883492_leaveapp');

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