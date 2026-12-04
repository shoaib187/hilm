<#
.SYNOPSIS
    Installs & starts HILM Moodle Theme + Plugins and registers Windows Auto-Start so
    http://localhost:8080 is always ready whenever you start your PC.
.EXAMPLE
    cd "D:\Hilm Project\Project"
    .\scripts\install-plugins.ps1
#>
param(
    [string]$MoodleRoot = "",
    [switch]$SkipAutoStart
)

$ProjectRoot = if ($PSScriptRoot) { Split-Path -Parent $PSScriptRoot } else { (Get-Location).Path }

if (-not (Test-Path "$ProjectRoot\theme\hilm")) {
    Write-Host "Please run this script from D:\Hilm Project\Project:" -ForegroundColor Yellow
    Write-Host '  cd "D:\Hilm Project\Project"' -ForegroundColor Cyan
    Write-Host '  .\scripts\install-plugins.ps1' -ForegroundColor Cyan
    exit 1
}

if ([string]::IsNullOrWhiteSpace($MoodleRoot)) {
    # Ensure Docker is installed.
    if (-not (Get-Command docker -ErrorAction SilentlyContinue) -and -not (Test-Path "C:\Program Files\Docker\Docker\resources\bin\docker.exe")) {
        Write-Host "Docker Desktop is required to run Moodle + PostgreSQL locally." -ForegroundColor Yellow
        if (Get-Command winget -ErrorAction SilentlyContinue) {
            Write-Host "Installing Docker Desktop via winget..." -ForegroundColor Cyan
            winget install -e --id Docker.DockerDesktop --accept-package-agreements --accept-source-agreements
            Write-Host "Docker Desktop installed! Please sign out/reboot if prompted, start Docker Desktop, then re-run .\scripts\install-plugins.ps1" -ForegroundColor Green
            exit 0
        } else {
            Write-Host "Please install Docker Desktop from https://www.docker.com/products/docker-desktop/" -ForegroundColor Red
            exit 1
        }
    }

    # Register Windows Auto-Start Task so Moodle launches on every boot.
    if (-not $SkipAutoStart) {
        & "$ProjectRoot\scripts\register-windows-autostart.ps1"
    }

    # Launch HILM Moodle now.
    Write-Host "Starting HILM Moodle + PostgreSQL 16..." -ForegroundColor Cyan
    & "$ProjectRoot\scripts\start-hilm-moodle.ps1"
    Write-Host ""
    Write-Host "HILM Institute Moodle LMS is ready at: http://localhost:8080" -ForegroundColor Green
    Write-Host "Admin Login: admin / HilmAdmin@2026!" -ForegroundColor Cyan
    exit 0
}

Write-Host "Copying HILM theme and local plugins to $MoodleRoot ..." -ForegroundColor Cyan
Copy-Item -Recurse -Force "$ProjectRoot\theme\hilm" "$MoodleRoot\theme\"
foreach ($plugin in @("hilm_batches", "hilm_parent", "hilm_donations", "hilm_ai")) {
    Copy-Item -Recurse -Force "$ProjectRoot\local\$plugin" "$MoodleRoot\local\"
}
Write-Host "Copy complete! Visit Site Administration -> Notifications in Moodle to finish plugin installation." -ForegroundColor Green
