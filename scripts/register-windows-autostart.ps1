<#
.SYNOPSIS
    Registers HILM Moodle LMS to start automatically whenever Windows starts/logs on.
    Uses Windows Task Scheduler when elevated, or Current-User Windows Startup (HKCU Run) otherwise.
#>
$ProjectRoot = Split-Path -Parent $PSScriptRoot
$StartScript = Join-Path $ProjectRoot "scripts\start-hilm-moodle.ps1"
$TaskName = "HilmMoodleLMS"
$Command = "powershell.exe -NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -File `"$StartScript`""

$registered = $false

# 1. Try Windows Scheduled Task (works when elevated).
try {
    $action = New-ScheduledTaskAction -Execute "powershell.exe" -Argument "-NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -File `"$StartScript`""
    $trigger = New-ScheduledTaskTrigger -AtLogOn
    $settings = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable -RestartCount 3 -RestartInterval (New-TimeSpan -Minutes 1)
    Register-ScheduledTask -TaskName $TaskName -Action $action -Trigger $trigger -Settings $settings -Description "Automatically starts HILM Institute Moodle 4.5 + PostgreSQL LMS at Windows startup (http://localhost:8080)." -Force -ErrorAction Stop | Out-Null
    Write-Host "[OK] Registered Windows Scheduled Task: $TaskName" -ForegroundColor Green
    $registered = $true
} catch {
    # 2. Fallback: Register in Current User Windows Auto-Start Registry (no UAC needed, runs on every Windows logon).
    $runKey = "HKCU:\Software\Microsoft\Windows\CurrentVersion\Run"
    Set-ItemProperty -Path $runKey -Name $TaskName -Value $Command -ErrorAction Stop
    Write-Host "[OK] Registered Windows Startup Entry (HKCU Run): $TaskName" -ForegroundColor Green
    $registered = $true
}

if ($registered) {
    Write-Host "     Whenever Windows starts, HILM Moodle will automatically boot at http://localhost:8080" -ForegroundColor Cyan
}
