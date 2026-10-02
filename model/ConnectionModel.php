<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

require_once(__DIR__ . '/../config/database.php');

class Connection
{
	var $con;

	function dbConnection()
	{
		try {
			$con = mysqli_init();
			if (!$con) {
				throw new RuntimeException('Unable to initialize the database client.');
			}

			mysqli_options($con, MYSQLI_OPT_CONNECT_TIMEOUT, 5);
			$connected = @mysqli_real_connect($con, DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
			if (!$connected) {
				throw new RuntimeException('Database connection failed with code ' . mysqli_connect_errno() . '.');
			}

			if (!mysqli_set_charset($con, 'utf8mb4')) {
				throw new RuntimeException('Unable to configure the database connection character set.');
			}
		} catch (Throwable $e) {
			error_log('Database connection unavailable: ' . $e->getMessage());
			throw new RuntimeException('Database connection is unavailable.', 0, $e);
		}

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
