$ErrorActionPreference = "Stop"

$repoRoot = Split-Path -Parent (Split-Path -Parent $PSScriptRoot)
$runDir = Join-Path $repoRoot ".run"
$backendPidFile = Join-Path $runDir "backend.pid"
$frontendPidFile = Join-Path $runDir "frontend.pid"

function Stop-ByPidFile([string]$pidFile) {
  if (-not (Test-Path $pidFile)) { return }
  $pid = (Get-Content $pidFile -ErrorAction SilentlyContinue | Select-Object -First 1)
  if (-not $pid) { return }
  $pidInt = [int]$pid
  $proc = Get-Process -Id $pidInt -ErrorAction SilentlyContinue
  if ($proc) {
    Stop-Process -Id $pidInt -Force
  }
  Remove-Item $pidFile -Force -ErrorAction SilentlyContinue
}

Stop-ByPidFile $frontendPidFile
Stop-ByPidFile $backendPidFile

Write-Host "Stopped dev processes (if running)." -ForegroundColor Green

