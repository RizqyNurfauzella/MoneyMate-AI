$ErrorActionPreference = "Stop"

$projectDir = "C:\Users\CYBORG 15\Data Rizqy\Project\FS - MoneyMateAI\MoneyMate-AI"
$script = Join-Path $projectDir "scripts\start-moneymate.ps1"
$taskName = "MoneyMateAI Auto Start"

if (-not (Test-Path $script)) {
    throw "Startup script not found: $script"
}

$action = New-ScheduledTaskAction `
    -Execute "powershell.exe" `
    -Argument "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File `"$script`""

$trigger = New-ScheduledTaskTrigger -AtLogOn
$settings = New-ScheduledTaskSettingsSet `
    -AllowStartIfOnBatteries `
    -DontStopIfGoingOnBatteries `
    -StartWhenAvailable `
    -RestartCount 3 `
    -RestartInterval (New-TimeSpan -Minutes 1)

Register-ScheduledTask `
    -TaskName $taskName `
    -Action $action `
    -Trigger $trigger `
    -Settings $settings `
    -Description "Starts MoneyMate AI Docker services and ngrok tunnel at Windows logon." `
    -Force | Out-Null

Write-Output "Installed scheduled task: $taskName"
