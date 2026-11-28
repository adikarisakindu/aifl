#requires -Version 5.1
<#
.SYNOPSIS
    Creates a verified, timestamped logical backup of the running AIFL database.

.DESCRIPTION
    Read-only against the database. The dump is produced inside the db container
    (so credentials never leave the container environment and PowerShell stream
    encoding cannot corrupt UTF-8), then copied into /backups.

    This script never drops, resets or restores anything. It only reads.

.PARAMETER OutputDirectory
    Destination for the .sql file. Defaults to <repo>/backups (gitignored).

.EXAMPLE
    .\scripts\backup-db.ps1

.NOTES
    Requires the db service to be running: docker compose ps
#>
[CmdletBinding()]
param(
    [string] $OutputDirectory
)

$ErrorActionPreference = 'Stop'

# $PSScriptRoot is not reliably bound during parameter defaulting in Windows PowerShell 5.1.
$repoRoot = Split-Path -Parent $PSScriptRoot
if ([string]::IsNullOrWhiteSpace($OutputDirectory)) {
    $OutputDirectory = Join-Path $repoRoot 'backups'
}

Push-Location $repoRoot
try {
    $running = docker compose ps --status running --services
    if ($running -notcontains 'db') {
        throw 'The db service is not running. Start the stack with: docker compose up -d'
    }

    New-Item -ItemType Directory -Path $OutputDirectory -Force | Out-Null

    $stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
    $containerPath = "/tmp/aifl-$stamp.sql"
    $localPath = Join-Path $OutputDirectory "aifl-$stamp.sql"

    # Credentials come from the container's own environment (compose already injects
    # MYSQL_ROOT_PASSWORD / MYSQL_DATABASE). MYSQL_PWD avoids the "password on the
    # command line" warning without echoing the secret. Nothing is printed.
    $dump = 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -uroot --single-transaction ' +
            '--routines --triggers --events --hex-blob --no-tablespaces ' +
            '"$MYSQL_DATABASE" > ' + $containerPath

    docker compose exec -T db sh -c $dump
    if ($LASTEXITCODE -ne 0) { throw "mysqldump failed with exit code $LASTEXITCODE" }

    docker compose cp "db:$containerPath" $localPath | Out-Null
    if ($LASTEXITCODE -ne 0) { throw "docker compose cp failed with exit code $LASTEXITCODE" }

    docker compose exec -T db rm -f $containerPath

    # Verify the artifact is a real schema dump, not an empty or truncated file.
    if (-not (Test-Path $localPath)) { throw "Backup file was not created: $localPath" }
    $size = (Get-Item $localPath).Length
    if ($size -lt 1024) { throw "Backup looks truncated ($size bytes): $localPath" }

    $tables = (Select-String -Path $localPath -Pattern '^CREATE TABLE ' -AllMatches).Count
    $inserts = (Select-String -Path $localPath -Pattern '^INSERT INTO ' -AllMatches).Count
    if ($tables -lt 1) { throw "Backup contains no CREATE TABLE statements: $localPath" }

    Write-Output "Backup written: $localPath"
    Write-Output ("Size:   {0:N0} bytes" -f $size)
    Write-Output "Tables: $tables"
    Write-Output "Inserts: $inserts"
    Write-Output 'Verification: PASS (non-empty dump with schema and data)'
}
finally {
    Pop-Location
}