<#
.SYNOPSIS
    Stops HILM Institute native Windows Moodle services (Apache 2.4 & MariaDB 11.4).
#>
Stop-Process -Name "httpd" -Force -ErrorAction SilentlyContinue
Stop-Process -Name "mariadbd" -Force -ErrorAction SilentlyContinue
Write-Host "[OK] Stopped HILM Moodle native services (Apache & MariaDB)." -ForegroundColor Yellow
