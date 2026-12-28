$ErrorActionPreference = 'Stop'

# Resolve php.exe from PATH or WinGet package location
$phpCmd = Get-Command php -ErrorAction SilentlyContinue
if ($phpCmd) {
    $phpExe = $phpCmd.Source
} else {
    $wingetPhp = Get-ChildItem -Path "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\PHP.PHP.8.3*" -Filter "php.exe" -Recurse -ErrorAction SilentlyContinue |
        Select-Object -First 1 -ExpandProperty FullName
    if ($wingetPhp) {
        $phpExe = $wingetPhp
    } else {
        Write-Error "PHP 8.3 was not found. Install it with: winget install PHP.PHP.8.3"
        exit 1
    }
}

# Free port 8000 if an earlier PHP dev server is still running
$existing = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue |
    Select-Object -First 1
if ($existing) {
    $proc = Get-Process -Id $existing.OwningProcess -ErrorAction SilentlyContinue
    if ($proc -and $proc.ProcessName -eq 'php') {
        Stop-Process -Id $proc.Id -Force -ErrorAction SilentlyContinue
        Start-Sleep -Milliseconds 300
    }
}

Write-Host "Starting Granthalaya Central Library at http://localhost:8000 ..." -ForegroundColor Green
Write-Host "Press Ctrl+C in this terminal to stop the server." -ForegroundColor Yellow

Start-Process "http://localhost:8000"
& $phpExe -S localhost:8000 -t $PSScriptRoot
