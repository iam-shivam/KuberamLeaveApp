[CmdletBinding()]
param(
    [string]$OutputDirectory
)

$ErrorActionPreference = 'Stop'
$OutputDirectory = if ($OutputDirectory) { $OutputDirectory } else { Join-Path $PSScriptRoot 'output' }
$repositoryRoot = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$resolvedOutput = [System.IO.Path]::GetFullPath($OutputDirectory)
$stagingRoot = Join-Path ([System.IO.Path]::GetTempPath()) ('leaveapp-package-' + [Guid]::NewGuid().ToString('N'))
$packageRoot = Join-Path $stagingRoot 'online-leave-staging'
$archivePath = Join-Path $resolvedOutput 'online-leave-staging.zip'
$checksumPath = "$archivePath.sha256"

if ($resolvedOutput -eq $repositoryRoot -or $resolvedOutput.StartsWith($repositoryRoot + [System.IO.Path]::DirectorySeparatorChar) -eq $false) {
    throw 'OutputDirectory must be inside the repository and cannot be the repository root.'
}

try {
    New-Item -ItemType Directory -Path $packageRoot -Force | Out-Null
    New-Item -ItemType Directory -Path $resolvedOutput -Force | Out-Null

    Copy-Item -LiteralPath (Join-Path $repositoryRoot '.htaccess') -Destination $packageRoot
    Copy-Item -LiteralPath (Join-Path $repositoryRoot 'index.php') -Destination $packageRoot

    foreach ($directory in @('assets', 'config', 'controller', 'model', 'view', 'vendor')) {
        Copy-Item -LiteralPath (Join-Path $repositoryRoot $directory) -Destination $packageRoot -Recurse
    }

    foreach ($directory in @('logs', 'uploads', 'uploads\aadhaar', 'uploads\leave_documents')) {
        New-Item -ItemType Directory -Path (Join-Path $packageRoot $directory) -Force | Out-Null
    }
    Copy-Item -LiteralPath (Join-Path $repositoryRoot 'logs\.htaccess') -Destination (Join-Path $packageRoot 'logs')
    Copy-Item -LiteralPath (Join-Path $repositoryRoot 'uploads\.htaccess') -Destination (Join-Path $packageRoot 'uploads')

    $forbiddenEntries = Get-ChildItem -LiteralPath $packageRoot -Recurse -Force | Where-Object {
        $relative = $_.FullName.Substring($packageRoot.Length).TrimStart('\')
        $relative -match '^(database|deployment|documentation|tests|\.git)([\\/]|$)' -or
        $_.Name -match '^\.env' -or
        $_.Extension -in @('.sql', '.bak', '.log')
    }
    if ($forbiddenEntries) {
        throw ('Forbidden package entries: ' + (($forbiddenEntries.FullName) -join ', '))
    }

    $unexpectedUploadFiles = Get-ChildItem -LiteralPath (Join-Path $packageRoot 'uploads') -Recurse -File -Force |
        Where-Object { $_.Name -ne '.htaccess' }
    if ($unexpectedUploadFiles) {
        throw 'The package contains uploaded employee or leave documents.'
    }

    $unexpectedLogFiles = Get-ChildItem -LiteralPath (Join-Path $packageRoot 'logs') -Recurse -File -Force |
        Where-Object { $_.Name -ne '.htaccess' }
    if ($unexpectedLogFiles) {
        throw 'The package contains application logs.'
    }

    Add-Type -AssemblyName System.IO.Compression.FileSystem
    if (Test-Path -LiteralPath $archivePath) {
        Remove-Item -LiteralPath $archivePath -Force
    }
    [System.IO.Compression.ZipFile]::CreateFromDirectory($packageRoot, $archivePath, [System.IO.Compression.CompressionLevel]::Optimal, $false)

    $checksum = (Get-FileHash -LiteralPath $archivePath -Algorithm SHA256).Hash.ToLowerInvariant()
    Set-Content -LiteralPath $checksumPath -Value "$checksum  online-leave-staging.zip" -Encoding ascii

    Write-Host "Created: $archivePath"
    Write-Host "SHA256:  $checksum"
}
finally {
    if (Test-Path -LiteralPath $stagingRoot) {
        $resolvedStagingRoot = (Resolve-Path -LiteralPath $stagingRoot).Path
        $tempRoot = [System.IO.Path]::GetFullPath([System.IO.Path]::GetTempPath()).TrimEnd('\')
        if ($resolvedStagingRoot.StartsWith($tempRoot + '\leaveapp-package-')) {
            Remove-Item -LiteralPath $resolvedStagingRoot -Recurse -Force
        }
    }
}
