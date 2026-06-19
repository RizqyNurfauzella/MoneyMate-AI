param(
    [string]$ProjectDir = "C:\Users\CYBORG 15\Data Rizqy\Project\FS - MoneyMateAI\MoneyMate-AI",
    [int]$BackendPort = 8000
)

$ErrorActionPreference = "Stop"

$dockerDir = "C:\Program Files\Docker\Docker\resources\bin"
$ngrokDir = "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\Ngrok.Ngrok_Microsoft.Winget.Source_8wekyb3d8bbwe"
$env:PATH = "$dockerDir;$ngrokDir;$env:PATH"

$logDir = Join-Path $ProjectDir ".runtime"
New-Item -ItemType Directory -Force -Path $logDir | Out-Null

function Write-StartupLog([string]$Message) {
    $timestamp = Get-Date -Format "yyyy-MM-dd HH:mm:ss"
    Add-Content -Path (Join-Path $logDir "startup.log") -Value "[$timestamp] $Message"
}

Write-StartupLog "Starting MoneyMate AI..."

if (-not (Get-Process "Docker Desktop" -ErrorAction SilentlyContinue)) {
    $dockerDesktop = "C:\Program Files\Docker\Docker\Docker Desktop.exe"
    if (Test-Path $dockerDesktop) {
        Start-Process -FilePath $dockerDesktop -WindowStyle Hidden
        Write-StartupLog "Docker Desktop launched."
    }
}

$dockerReady = $false
for ($i = 1; $i -le 60; $i++) {
    try {
        docker version | Out-Null
        $dockerReady = $true
        break
    } catch {
        Start-Sleep -Seconds 5
    }
}

if (-not $dockerReady) {
    Write-StartupLog "Docker did not become ready."
    throw "Docker did not become ready."
}

Push-Location $ProjectDir
try {
    docker compose up -d | Out-Null
    Write-StartupLog "Docker Compose services are running."
} finally {
    Pop-Location
}

$ngrokExe = Join-Path $ngrokDir "ngrok.exe"
if (-not (Test-Path $ngrokExe)) {
    Write-StartupLog "ngrok.exe not found at $ngrokExe"
    throw "ngrok.exe not found."
}

$existingTunnel = $null
try {
    $existingTunnel = Invoke-RestMethod "http://127.0.0.1:4040/api/tunnels" -TimeoutSec 3
} catch {
    $existingTunnel = $null
}

$hasBackendTunnel = $false
if ($existingTunnel) {
    $hasBackendTunnel = @($existingTunnel.tunnels | Where-Object { $_.config.addr -eq "http://localhost:$BackendPort" }).Count -gt 0
}

if (-not $hasBackendTunnel) {
    Get-Process ngrok -ErrorAction SilentlyContinue | Stop-Process -Force

    $outLog = Join-Path $logDir "ngrok.out.log"
    $errLog = Join-Path $logDir "ngrok.err.log"
    Remove-Item $outLog, $errLog -ErrorAction SilentlyContinue

    Start-Process -FilePath $ngrokExe `
        -ArgumentList @("http", "$BackendPort", "--log", "stdout") `
        -WindowStyle Hidden `
        -RedirectStandardOutput $outLog `
        -RedirectStandardError $errLog

    Write-StartupLog "ngrok launched for localhost:$BackendPort."
}

Start-Sleep -Seconds 5
try {
    $tunnels = Invoke-RestMethod "http://127.0.0.1:4040/api/tunnels" -TimeoutSec 5
    $url = ($tunnels.tunnels | Where-Object { $_.proto -eq "https" } | Select-Object -First 1).public_url
    if ($url) {
        Set-Content -Path (Join-Path $logDir "ngrok-url.txt") -Value $url
        Write-StartupLog "ngrok URL: $url"
    }
} catch {
    Write-StartupLog "Unable to read ngrok tunnel URL: $($_.Exception.Message)"
}

Write-StartupLog "MoneyMate AI startup finished."
