[CmdletBinding()]
param(
    [string]$OutputDirectory
)

$ErrorActionPreference = 'Stop'
$OutputDirectory = if ($OutputDirectory) { $OutputDirectory } else { Join-Path $PSScriptRoot 'output' }
$repositoryRoot = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$resolvedOutput = [System.IO.Path]::GetFullPath($OutputDirectory)
$runtimeRoot = Join-Path $repositoryRoot '.staging-rehearsal-runtime'
$dataDirectory = Join-Path 'C:\tmp' ('olma-staging-rehearsal-' + [Guid]::NewGuid().ToString('N'))
$mysqlBin = 'C:\xampp\mysql\bin'
$mysqlPort = 43307
$databaseName = 'leaveapp_sanitized_staging'
$databaseUser = 'leaveapp_staging_builder'
$rootPassword = [Guid]::NewGuid().ToString('N')
$databasePassword = [Guid]::NewGuid().ToString('N')
$mysqlProcess = $null
$migrationResults = @()

if ($resolvedOutput -eq $repositoryRoot -or -not $resolvedOutput.StartsWith($repositoryRoot + [System.IO.Path]::DirectorySeparatorChar)) {
    throw 'OutputDirectory must be inside the repository and cannot be the repository root.'
}

function Wait-Listener([int]$Port, [int]$Seconds) {
    $deadline = (Get-Date).AddSeconds($Seconds)
    do {
        if (Get-NetTCPConnection -State Listen -LocalPort $Port -ErrorAction SilentlyContinue) {
            return $true
        }
        Start-Sleep -Milliseconds 200
    } while ((Get-Date) -lt $deadline)
    return $false
}

function Invoke-DatabaseSql([string]$Sql, [switch]$Root, [string]$TargetDatabase = $databaseName) {
    $arguments = @('--protocol=tcp', '-h127.0.0.1', "-P$mysqlPort")
    if ($Root) {
        $arguments += @('-uroot', "-p$rootPassword")
    }
    else {
        $arguments += @("-u$databaseUser", "-p$databasePassword", $TargetDatabase)
    }

    $output = $Sql | & (Join-Path $mysqlBin 'mysql.exe') @arguments 2>&1
    if ($LASTEXITCODE -ne 0) {
        throw ('Disposable database command failed: ' + ($output -join [Environment]::NewLine))
    }
    return @($output)
}

function Invoke-DatabaseFile([string]$Path) {
    $sql = Get-Content -Raw -LiteralPath $Path
    [void](Invoke-DatabaseSql -Sql $sql)
}

function Invoke-Migration([string]$Name, [string]$Path, [int]$Pass) {
    $started = Get-Date
    $status = 'PASS'
    $message = ''
    try {
        Invoke-DatabaseFile -Path $Path
    }
    catch {
        $status = 'FAIL'
        $message = 'Migration execution failed; inspect the private local error output.'
        throw
    }
    finally {
        $script:migrationResults += [ordered]@{
            migration = $Name
            pass = $Pass
            status = $status
            duration_ms = [int]((Get-Date) - $started).TotalMilliseconds
            warning = $message
        }
    }
}

try {
    if (Get-NetTCPConnection -State Listen -LocalPort $mysqlPort -ErrorAction SilentlyContinue) {
        throw "Port $mysqlPort is already in use."
    }

    New-Item -ItemType Directory -Path $dataDirectory -Force | Out-Null
    New-Item -ItemType Directory -Path $runtimeRoot -Force | Out-Null
    New-Item -ItemType Directory -Path $resolvedOutput -Force | Out-Null

    & (Join-Path $mysqlBin 'mysql_install_db.exe') "--datadir=$dataDirectory" "--password=$rootPassword" "--port=$mysqlPort" '--silent'
    if ($LASTEXITCODE -ne 0) {
        throw 'Disposable MariaDB initialization failed.'
    }

    $mysqlOutput = Join-Path $runtimeRoot 'mariadb.out.log'
    $mysqlError = Join-Path $runtimeRoot 'mariadb.err.log'
    $mysqlArguments = @(
        '--no-defaults',
        '--basedir=C:\xampp\mysql',
        "--datadir=$dataDirectory",
        "--port=$mysqlPort",
        '--bind-address=127.0.0.1',
        '--skip-name-resolve',
        "--pid-file=$(Join-Path $runtimeRoot 'mariadb.pid')",
        '--innodb-flush-log-at-trx-commit=1'
    )
    $mysqlProcess = Start-Process -FilePath (Join-Path $mysqlBin 'mysqld.exe') -ArgumentList $mysqlArguments -PassThru -WindowStyle Hidden -RedirectStandardOutput $mysqlOutput -RedirectStandardError $mysqlError
    if (-not (Wait-Listener $mysqlPort 20)) {
        throw 'Disposable MariaDB did not start.'
    }

    $bootstrapSql = "CREATE DATABASE ``$databaseName`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER '$databaseUser'@'127.0.0.1' IDENTIFIED BY '$databasePassword'; GRANT ALL PRIVILEGES ON ``$databaseName``.* TO '$databaseUser'@'127.0.0.1'; FLUSH PRIVILEGES;"
    [void](Invoke-DatabaseSql -Sql $bootstrapSql -Root)

    Invoke-DatabaseFile -Path (Join-Path $repositoryRoot 'tests\integration\authorization_schema.sql')
    Invoke-DatabaseFile -Path (Join-Path $repositoryRoot 'tests\integration\authorization_fixtures.sql')

    $removeTargetSchema = @'
ALTER TABLE `employeeleaveapplicationdetails`
  DROP INDEX `uq_leave_submission_key`,
  DROP COLUMN `lSubmissionKey`,
  DROP COLUMN `lCancelReason`,
  DROP COLUMN `lCancelDate`,
  DROP COLUMN `lCancelledBy`,
  DROP COLUMN `lDocumentPath`;
'@
    [void](Invoke-DatabaseSql -Sql $removeTargetSchema)

    $migrationOrder = @(
        [ordered]@{ name = 'migration_leave_cancellation_documents.sql'; path = 'database\migration_leave_cancellation_documents.sql' },
        [ordered]@{ name = 'migration_atomic_leave_submission.sql'; path = 'database\migration_atomic_leave_submission.sql' },
        [ordered]@{ name = 'migration_reporting_manager_scope.sql'; path = 'database\migration_reporting_manager_scope.sql' }
    )
    foreach ($migration in $migrationOrder) {
        $migrationPath = Join-Path $repositoryRoot $migration.path
        Invoke-Migration -Name $migration.name -Path $migrationPath -Pass 1
        Invoke-Migration -Name $migration.name -Path $migrationPath -Pass 2
    }

    Invoke-DatabaseFile -Path (Join-Path $repositoryRoot 'tests\integration\authorization_reporting_scope_fixtures.sql')
    [void](Invoke-DatabaseSql -Sql "DELETE FROM ``system_settings`` WHERE ``setting_key`` LIKE 'smtp_%' OR ``setting_key`` IN ('from_email', 'from_name');")

    $syntheticPassword = [Environment]::GetEnvironmentVariable('STAGING_SYNTHETIC_PASSWORD')
    $credentialsInitialized = -not [string]::IsNullOrWhiteSpace($syntheticPassword)
    if ($credentialsInitialized) {
        $env:OLMA_STAGING_PASSWORD_INPUT = $syntheticPassword
        try {
            $passwordHash = & 'C:\xampp\php\php.exe' -r 'echo password_hash((string) getenv("OLMA_STAGING_PASSWORD_INPUT"), PASSWORD_DEFAULT);'
            if ($LASTEXITCODE -ne 0 -or [string]::IsNullOrWhiteSpace($passwordHash)) {
                throw 'Unable to hash the staging-only credential.'
            }
            $escapedHash = $passwordHash.Replace("'", "''")
            [void](Invoke-DatabaseSql -Sql "UPDATE ``employeeinfo`` SET ``ePassword`` = '$escapedHash', ``eLastLogin`` = NULL;")
        }
        finally {
            Remove-Item Env:OLMA_STAGING_PASSWORD_INPUT -ErrorAction SilentlyContinue
        }
    }

    $preflightSql = Get-Content -Raw -LiteralPath (Join-Path $repositoryRoot 'deployment\hostinger\schema-preflight.sql')
    $preflightOutput = Invoke-DatabaseSql -Sql $preflightSql
    $preflightPath = Join-Path $resolvedOutput 'sanitized-staging-preflight.txt'
    Set-Content -LiteralPath $preflightPath -Value $preflightOutput -Encoding utf8

    $dumpPath = Join-Path $resolvedOutput 'sanitized-staging-clone.sql'
    $dumpArguments = @(
        '--protocol=tcp', '-h127.0.0.1', "-P$mysqlPort", "-u$databaseUser", "-p$databasePassword",
        '--single-transaction', '--skip-comments', '--default-character-set=utf8mb4',
        '--skip-routines', '--skip-triggers', $databaseName
    )
    $dumpError = Join-Path $runtimeRoot 'mysqldump.err.log'
    $dumpProcess = Start-Process -FilePath (Join-Path $mysqlBin 'mysqldump.exe') -ArgumentList $dumpArguments -NoNewWindow -Wait -PassThru -RedirectStandardOutput $dumpPath -RedirectStandardError $dumpError
    if ($dumpProcess.ExitCode -ne 0) {
        throw 'Sanitized staging dump failed.'
    }

    $checksum = (Get-FileHash -LiteralPath $dumpPath -Algorithm SHA256).Hash.ToLowerInvariant()
    Set-Content -LiteralPath "$dumpPath.sha256" -Value "$checksum  sanitized-staging-clone.sql" -Encoding ascii

    $restoreDatabaseName = 'leaveapp_sanitized_restore_check'
    [void](Invoke-DatabaseSql -Root -Sql "CREATE DATABASE ``$restoreDatabaseName`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL PRIVILEGES ON ``$restoreDatabaseName``.* TO '$databaseUser'@'127.0.0.1'; FLUSH PRIVILEGES;")
    $dumpSql = Get-Content -Raw -LiteralPath $dumpPath
    [void](Invoke-DatabaseSql -Sql $dumpSql -TargetDatabase $restoreDatabaseName)
    $aggregateSql = @'
SELECT CONCAT('tables=', COUNT(*)) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()
UNION ALL SELECT CONCAT('employees=', COUNT(*)) FROM employeeinfo
UNION ALL SELECT CONCAT('applications=', COUNT(*)) FROM employeeleaveapplicationdetails
UNION ALL SELECT CONCAT('credits=', COUNT(*)) FROM leave_credits
UNION ALL SELECT CONCAT('ledger=', COUNT(*)) FROM leave_ledger
UNION ALL SELECT CONCAT('audit=', COUNT(*)) FROM audit_logs
UNION ALL SELECT CONCAT('notifications=', COUNT(*)) FROM system_notifications;
'@
    $sourceAggregates = @(Invoke-DatabaseSql -Sql $aggregateSql)
    $restoredAggregates = @(Invoke-DatabaseSql -Sql $aggregateSql -TargetDatabase $restoreDatabaseName)
    $restoreRehearsalPassed = (($sourceAggregates -join "`n") -eq ($restoredAggregates -join "`n"))
    [void](Invoke-DatabaseSql -Root -Sql "DROP DATABASE ``$restoreDatabaseName``;")
    if (-not $restoreRehearsalPassed) {
        throw 'Sanitized staging restore aggregate verification failed.'
    }

    $metadata = [ordered]@{
        generated_utc = (Get-Date).ToUniversalTime().ToString('o')
        source = 'Synthetic guarded integration schema and fixtures only'
        contains_production_data = $false
        contains_uploaded_files = $false
        credentials_initialized = $credentialsInitialized
        sanitized_restore_rehearsal = 'PASS'
        sanitized_restore_aggregate_checks = $restoredAggregates
        migration_order = @($migrationOrder.name)
        migration_rehearsal = $migrationResults
        sha256 = $checksum
    }
    $metadata | ConvertTo-Json -Depth 5 | Set-Content -LiteralPath (Join-Path $resolvedOutput 'sanitized-staging-clone.metadata.json') -Encoding utf8

    Write-Host "Sanitized staging clone: $dumpPath"
    Write-Host "SHA256: $checksum"
    Write-Host ("Synthetic credentials initialized: {0}" -f $(if ($credentialsInitialized) { 'YES' } else { 'NO' }))
}
finally {
    if ($mysqlProcess -and -not $mysqlProcess.HasExited) {
        & (Join-Path $mysqlBin 'mysqladmin.exe') '--protocol=tcp' '-h127.0.0.1' "-P$mysqlPort" '-uroot' "-p$rootPassword" shutdown 2>$null | Out-Null
        Start-Sleep -Milliseconds 500
        if (-not $mysqlProcess.HasExited) {
            Stop-Process -Id $mysqlProcess.Id -Force -ErrorAction SilentlyContinue
        }
    }

    if (Test-Path -LiteralPath $runtimeRoot) {
        $resolvedRuntime = (Resolve-Path -LiteralPath $runtimeRoot).Path
        if ($resolvedRuntime -eq (Join-Path $repositoryRoot '.staging-rehearsal-runtime')) {
            Remove-Item -LiteralPath $resolvedRuntime -Recurse -Force
        }
    }
    if (Test-Path -LiteralPath $dataDirectory) {
        $resolvedData = (Resolve-Path -LiteralPath $dataDirectory).Path
        if ($resolvedData.StartsWith('C:\tmp\olma-staging-rehearsal-', [System.StringComparison]::OrdinalIgnoreCase)) {
            Remove-Item -LiteralPath $resolvedData -Recurse -Force
        }
    }
}
