<#
.SYNOPSIS
    Removes the HILM Moodle LMS Windows Auto-Start registration (Scheduled Task and HKCU Run entry).
#>
$TaskName = "HilmMoodleLMS"
Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false -ErrorAction SilentlyContinue
Remove-ItemProperty -Path "HKCU:\Software\Microsoft\Windows\CurrentVersion\Run" -Name $TaskName -ErrorAction SilentlyContinue
Write-Host "[OK] Removed Windows Auto-Start entry: $TaskName" -ForegroundColor Yellow
