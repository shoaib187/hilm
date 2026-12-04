<#
.SYNOPSIS
    Boot-time startup script for HILM Institute Moodle LMS.
    Called automatically at Windows startup by the HilmMoodleLMS Windows Startup Entry.
#>
$ErrorActionPreference = "Continue"
$ProjectRoot = Split-Path -Parent $PSScriptRoot
$LogFile = Join-Path $ProjectRoot "scripts\autostart.log"

function Write-Log($msg) {
    $ts = Get-Date -Format "yyyy-MM-dd HH:mm:ss"
    "[$ts] $msg" | Out-File -FilePath $LogFile -Append -Encoding UTF8
}

Write-Log "=== Starting HILM Moodle Auto-Start ==="

$dockerExe = "C:\Program Files\Docker\Docker\Docker Desktop.exe"
if (-not (Get-Command docker -ErrorAction SilentlyContinue) -and (Test-Path "C:\Program Files\Docker\Docker\resources\bin\docker.exe")) {
    $env:PATH += ";C:\Program Files\Docker\Docker\resources\bin"
}

$ready = $false
for ($i = 0; $i -lt 30; $i++) {
    $null = docker info 2>&1
    if ($LASTEXITCODE -eq 0) {
        $ready = $true
        break
    }
    if ($i -eq 0 -and (Test-Path $dockerExe)) {
        Write-Log "Launching Docker Desktop..."
        Start-Process -FilePath $dockerExe -WindowStyle Minimized
    }
    Start-Sleep -Seconds 5
}

if (-not $ready) {
    Write-Log "ERROR: Docker Engine did not become ready within 150 seconds."
    exit 1
}

Write-Log "Running docker compose up -d in $ProjectRoot"
Push-Location $ProjectRoot
docker compose up -d 2>&1 | Out-File -FilePath $LogFile -Append -Encoding UTF8
Pop-Location
Write-Log "HILM Moodle LMS is running at http://localhost:8080"
