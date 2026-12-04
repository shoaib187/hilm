<#
.SYNOPSIS
    Links HILM theme & plugins via directory junctions, creates MariaDB 11.4 database,
    installs Moodle 4.5 LTS via CLI, activates theme_hilm, and seeds HILM sample courses.
#>
param(
    [switch]$FreshInstall
)
$ErrorActionPreference = "Stop"

$Project  = "D:\Hilm Project\Project"
$Moodle   = "D:\HilmServer\moodle"
$Php      = "D:\HilmServer\xampp\php\php.exe"
$MariaCli = "D:\HilmServer\mariadb\bin\mariadb.exe"

Write-Host "1. Linking HILM theme & custom local plugins into D:\HilmServer\moodle..." -ForegroundColor Cyan
$links = @(
    @{ Dest = "$Moodle\theme\hilm";           Src = "$Project\theme\hilm" },
    @{ Dest = "$Moodle\local\hilm_batches";   Src = "$Project\local\hilm_batches" },
    @{ Dest = "$Moodle\local\hilm_parent";    Src = "$Project\local\hilm_parent" },
    @{ Dest = "$Moodle\local\hilm_donations"; Src = "$Project\local\hilm_donations" },
    @{ Dest = "$Moodle\local\hilm_ai";        Src = "$Project\local\hilm_ai" },
    @{ Dest = "$Moodle\local\hilm_button";    Src = "$Project\local\hilm_button" },
    @{ Dest = "$Moodle\local\hilm_input";     Src = "$Project\local\hilm_input" },
    @{ Dest = "$Moodle\local\hilm_pages";     Src = "$Project\local\hilm_pages" }
)
foreach ($l in $links) {
    if (Test-Path $l.Dest) { cmd /c rmdir "$($l.Dest)" 2>$null }
    cmd /c mklink /J "$($l.Dest)" "$($l.Src)" | Out-Null
}
Copy-Item "$Project\config\hilm-clean-urls.htaccess" "$Moodle\.htaccess" -Force
Write-Host "   [OK] All 8 HILM theme & plugin junctions linked + clean URL .htaccess deployed." -ForegroundColor Green

Write-Host "2. Ensuring MariaDB 11.4 is running..." -ForegroundColor Cyan
if (-not (Get-Process -Name "mariadbd" -ErrorAction SilentlyContinue)) {
    & "$Project\scripts\start-hilm-native.ps1"
    Start-Sleep -Seconds 3
}

if ($FreshInstall) {
    Write-Host "   [RESET] Dropping partial hilm_moodle DB & clearing config.php/moodledata..." -ForegroundColor Yellow
    & $MariaCli -u root -e "DROP DATABASE IF EXISTS hilm_moodle;"
    Remove-Item "$Moodle\config.php" -Force -ErrorAction SilentlyContinue
    Remove-Item "D:\HilmServer\moodledata\*" -Recurse -Force -ErrorAction SilentlyContinue
}

Write-Host "3. Creating hilm_moodle MariaDB database..." -ForegroundColor Cyan
$sql = "CREATE DATABASE IF NOT EXISTS hilm_moodle DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER IF NOT EXISTS 'hilm_admin'@'localhost' IDENTIFIED BY 'HilmDbPass2026!'; GRANT ALL PRIVILEGES ON hilm_moodle.* TO 'hilm_admin'@'localhost'; FLUSH PRIVILEGES;"
& $MariaCli -u root -e $sql
Write-Host "   [OK] Database hilm_moodle ready." -ForegroundColor Green

if (-not (Test-Path "$Moodle\config.php")) {
    Write-Host "4. Running Moodle 4.5 LTS CLI Installation (creating all tables + HILM plugins)..." -ForegroundColor Cyan
    & $Php "$Moodle\admin\cli\install.php" `
        --non-interactive `
        --agree-license `
        --lang=en `
        --wwwroot="http://localhost:8080" `
        --dataroot="D:\HilmServer\moodledata" `
        --dbtype=mariadb `
        --dbhost=localhost `
        --dbname=hilm_moodle `
        --dbuser=hilm_admin `
        --dbpass="HilmDbPass2026!" `
        --dbport=3306 `
        --fullname="Hilm Institute - Structured LMS" `
        --shortname="Hilm" `
        --adminuser=admin `
        --adminpass="HilmAdmin@2026!" `
        --adminemail="admin@hilminstitute.org"
}

Write-Host "5. Running Moodle upgrade & HILM seeder..." -ForegroundColor Cyan
& $Php "$Moodle\admin\cli\upgrade.php" --non-interactive
& $Php "$Project\scripts\seed-hilm-demo.php"

Write-Host "6. Registering Windows Auto-Start..." -ForegroundColor Cyan
& "$Project\scripts\register-native-autostart.ps1"

Write-Host "[SUCCESS] HILM Institute Moodle 4.5 LTS is LIVE at http://localhost:8080" -ForegroundColor Green
