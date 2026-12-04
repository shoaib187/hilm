<#
.SYNOPSIS
    Registers HILM Moodle native Windows server (Apache + MariaDB) to auto-start whenever Windows boots.
    Also installs real Windows Services (HilmMariaDB + HilmApache) when run as Administrator.
#>
$StartScript = "D:\Hilm Project\Project\scripts\start-hilm-native.ps1"
$EntryName   = "HilmMoodleNative"
$Command     = "powershell.exe -NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -File `"$StartScript`""

# Always register in Current User Startup Registry (works with or without UAC)
Set-ItemProperty -Path "HKCU:\Software\Microsoft\Windows\CurrentVersion\Run" -Name $EntryName -Value $Command
Write-Host "[OK] Registered Native Windows Auto-Start: $EntryName" -ForegroundColor Green

# If running elevated as Admin, also install true Windows Services!
$isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if ($isAdmin) {
    & "D:\HilmServer\mariadb\bin\mariadbd.exe" --install HilmMariaDB --defaults-file="D:\HilmServer\mariadb\my.ini" 2>$null
    & "D:\HilmServer\xampp\apache\bin\httpd.exe" -k install -n "HilmApache" 2>$null
    sc.exe config HilmMariaDB start= auto | Out-Null
    sc.exe config HilmApache start= auto | Out-Null
    Write-Host "[OK] Also installed native Windows Services: HilmMariaDB & HilmApache (Automatic)" -ForegroundColor Cyan
}
