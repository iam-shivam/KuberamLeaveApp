$ErrorActionPreference = 'Stop'

$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$runtimePath = Join-Path $projectRoot '.test-runtime'
$dataDir = Join-Path 'C:\tmp' ('olma-authz-db-' + [guid]::NewGuid().ToString('N'))
$mysqlBin = 'C:\xampp\mysql\bin'
$php = 'C:\xampp\php\php.exe'
$rootPassword = [guid]::NewGuid().ToString('N')
$testPassword = [guid]::NewGuid().ToString('N')
$mysqlProcess = $null
$phpProcess = $null
$runnerExit = 1

function Wait-Listener([int] $Port, [int] $Seconds) {
    $deadline = (Get-Date).AddSeconds($Seconds)
    do {
        if (Get-NetTCPConnection -State Listen -LocalPort $Port -ErrorAction SilentlyContinue) {
            return $true
        }
        Start-Sleep -Milliseconds 200
    } while ((Get-Date) -lt $deadline)
    return $false
}

try {
    if (Get-NetTCPConnection -State Listen -LocalPort 43306 -ErrorAction SilentlyContinue) {
        throw 'Port 43306 is already in use.'
    }
    if (Get-NetTCPConnection -State Listen -LocalPort 48080 -ErrorAction SilentlyContinue) {
        throw 'Port 48080 is already in use.'
    }

    New-Item -ItemType Directory -Path $dataDir -Force | Out-Null
    New-Item -ItemType Directory -Path (Join-Path $runtimePath 'sessions') -Force | Out-Null
    & (Join-Path $mysqlBin 'mysql_install_db.exe') "--datadir=$dataDir" "--password=$rootPassword" '--port=43306' '--silent'
    if ($LASTEXITCODE -ne 0) {
        throw 'Disposable MariaDB initialization failed.'
    }

    $mysqlOut = Join-Path $runtimePath 'mariadb.out.log'
    $mysqlErr = Join-Path $runtimePath 'mariadb.err.log'
    $mysqlArgs = @(
        '--no-defaults',
        '--basedir=C:\xampp\mysql',
        "--datadir=$dataDir",
        '--port=43306',
        '--bind-address=127.0.0.1',
        '--skip-name-resolve',
        "--pid-file=$(Join-Path $runtimePath 'mariadb.pid')",
        '--innodb-flush-log-at-trx-commit=1'
    )
    $mysqlProcess = Start-Process -FilePath (Join-Path $mysqlBin 'mysqld.exe') -ArgumentList $mysqlArgs -PassThru -WindowStyle Hidden -RedirectStandardOutput $mysqlOut -RedirectStandardError $mysqlErr
    if (-not (Wait-Listener 43306 20)) {
        throw ('Disposable MariaDB did not start. ' + (Get-Content -Raw -LiteralPath $mysqlErr -ErrorAction SilentlyContinue))
    }

    $bootstrapSql = "CREATE DATABASE ``leaveapp_authz_test`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER 'leaveapp_test_runner'@'127.0.0.1' IDENTIFIED BY '$testPassword'; GRANT ALL PRIVILEGES ON ``leaveapp_authz_test``.* TO 'leaveapp_test_runner'@'127.0.0.1'; FLUSH PRIVILEGES;"
    & (Join-Path $mysqlBin 'mysql.exe') '--protocol=tcp' '-h127.0.0.1' '-P43306' '-uroot' "-p$rootPassword" "--execute=$bootstrapSql"
    if ($LASTEXITCODE -ne 0) {
        throw 'Disposable database bootstrap failed.'
    }

    $env:APP_ENV = 'test'
    $env:DB_HOST = '127.0.0.1'
    $env:DB_PORT = '43306'
    $env:DB_NAME = 'leaveapp_authz_test'
    $env:DB_USER = 'leaveapp_test_runner'
    $env:DB_PASS = $testPassword
    $env:AUTHZ_TEST_BASE_URL = 'http://127.0.0.1:48080'
    $env:AUTHZ_TEST_SESSION_PATH = Join-Path $runtimePath 'sessions'
    $env:SMTP_ENABLED = '0'

    $phpOut = Join-Path $runtimePath 'php-server.out.log'
    $phpErr = Join-Path $runtimePath 'php-server.err.log'
    $phpProcess = Start-Process -FilePath $php -ArgumentList @('-d', "session.save_path=$($env:AUTHZ_TEST_SESSION_PATH)", '-S', '127.0.0.1:48080', '-t', $projectRoot) -WorkingDirectory $projectRoot -PassThru -WindowStyle Hidden -RedirectStandardOutput $phpOut -RedirectStandardError $phpErr
    if (-not (Wait-Listener 48080 15)) {
        throw ('PHP test server did not start. ' + (Get-Content -Raw -LiteralPath $phpErr -ErrorAction SilentlyContinue))
    }

    $runnerOutput = & $php (Join-Path $PSScriptRoot 'run_authorization_integration.php') 2>&1 | Out-String
    $runnerExit = $LASTEXITCODE
    Write-Output $runnerOutput
} finally {
    if ($phpProcess -and -not $phpProcess.HasExited) {
        Stop-Process -Id $phpProcess.Id -Force -ErrorAction SilentlyContinue
    }
    if ($mysqlProcess -and -not $mysqlProcess.HasExited) {
        & (Join-Path $mysqlBin 'mysqladmin.exe') '--protocol=tcp' '-h127.0.0.1' '-P43306' '-uroot' "-p$rootPassword" shutdown 2>$null | Out-Null
        Start-Sleep -Milliseconds 500
        if (-not $mysqlProcess.HasExited) {
            Stop-Process -Id $mysqlProcess.Id -Force -ErrorAction SilentlyContinue
        }
    }

    if (Test-Path -LiteralPath $runtimePath) {
        $resolvedRuntime = (Resolve-Path -LiteralPath $runtimePath).Path
        if ($resolvedRuntime -eq (Join-Path $projectRoot '.test-runtime')) {
            Remove-Item -LiteralPath $resolvedRuntime -Recurse -Force
        }
    }
    if (Test-Path -LiteralPath $dataDir) {
        $resolvedData = (Resolve-Path -LiteralPath $dataDir).Path
        if ($resolvedData.StartsWith('C:\tmp\olma-authz-db-', [System.StringComparison]::OrdinalIgnoreCase)) {
            Remove-Item -LiteralPath $resolvedData -Recurse -Force
        }
    }
}

exit $runnerExit
