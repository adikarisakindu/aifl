$ErrorActionPreference = 'Stop'
$parts = @(
    'db/src/01_tables.sql',
    'db/src/02_functions.sql',
    'db/src/03_views.sql',
    'db/src/04_triggers.sql',
    'db/src/05_procedures.sql'
)
$header = "-- AI Freelance Platform coursework SQL`n-- Generated from db/src in dependency order.`n"
$body = $parts | ForEach-Object {
    if (-not (Test-Path $_)) { throw "Missing SQL source: $_" }
    "`n-- SOURCE: $_`n" + (Get-Content $_ -Raw)
}
Set-Content -Path 'db/coursework.sql' -Value ($header + ($body -join "`n")) -Encoding UTF8
Write-Output 'Generated db/coursework.sql'
