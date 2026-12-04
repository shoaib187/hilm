<#
.SYNOPSIS
    Starts HILM Institute Moodle 4.5 LTS natively on Windows (MariaDB 11.4 + Apache 2.4 on http://localhost:8080).
    Zero Docker, zero Linux/WSL. Called automatically at Windows logon.
#>
$ErrorActionPreference = "Continue"
$ServerRoot = "D:\HilmServer"
$MariaExe   = "$ServerRoot\mariadb\bin\mariadbd.exe"
$MariaIni   = "$ServerRoot\mariadb\my.ini"
$ApacheExe  = "$ServerRoot\xampp\apache\bin\httpd.exe"
$LogFile    = "$ServerRoot\hilm-autostart.log"

function Write-Log($msg) {
    $ts = Get-Date -Format "yyyy-MM-dd HH:mm:ss"
    "[$ts] $msg" | Out-File -FilePath $LogFile -Append -Encoding UTF8
}

Write-Log "Starting HILM Native Moodle Services..."

# 1. Start MariaDB 11.4 if not already running
if (-not (Get-Process -Name "mariadbd" -ErrorAction SilentlyContinue)) {
    Start-Process -FilePath $MariaExe -ArgumentList "--defaults-file=`"$MariaIni`"" -WindowStyle Hidden
    Start-Sleep -Seconds 3
    Write-Log "MariaDB 11.4 started on port 3306."
}

# 2. Start Apache 2.4 if not already running
if (-not (Get-Process -Name "httpd" -ErrorAction SilentlyContinue)) {
    Start-Process -FilePath $ApacheExe -WindowStyle Hidden
    Start-Sleep -Seconds 2
    Write-Log "Apache 2.4 started on http://localhost:8080."
}
