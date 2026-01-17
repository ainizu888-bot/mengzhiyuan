param(
  [string]$artifact_name = "frontend-dist",
  [string]$target_env = "local",
  [string]$config_file = "backend\\.env",
  [string]$backend_host = "127.0.0.1",
  [int]$backend_port = 8000,
  [string]$frontend_host = "127.0.0.1",
  [int]$frontend_port = 5173
)

$ErrorActionPreference = "Stop"

$repoRoot = Split-Path -Parent $PSScriptRoot
$backendPath = Join-Path $repoRoot "backend"
$frontendPath = Join-Path $repoRoot "frontend"
$configPath = Join-Path $repoRoot $config_file

Write-Host "Deploy artifact: $artifact_name" -ForegroundColor Cyan
Write-Host "Target env: $target_env" -ForegroundColor Cyan
Write-Host "Config file: $configPath" -ForegroundColor Cyan

if (-not (Test-Path $configPath)) {
  throw "Config file not found: $configPath"
}

Write-Host "== Build frontend ==" -ForegroundColor Cyan
Push-Location $frontendPath
try {
  npm run build
} finally {
  Pop-Location
}

Write-Host "== Prepare backend ==" -ForegroundColor Cyan
Push-Location $backendPath
try {
  php artisan migrate --force
  php artisan db:seed --force
} finally {
  Pop-Location
}

Write-Host "== Start backend (artisan serve) ==" -ForegroundColor Cyan
$backendUrl = "http://$backend_host`:$backend_port"
$frontendUrl = "http://$frontend_host`:$frontend_port"

Start-Process -WindowStyle Hidden -FilePath "powershell" -ArgumentList @(
  "-NoProfile",
  "-ExecutionPolicy", "Bypass",
  "-Command",
  "cd `"$backendPath`"; php artisan serve --host=$backend_host --port=$backend_port"
)

Write-Host "== Start frontend (vite preview) ==" -ForegroundColor Cyan
Start-Process -WindowStyle Hidden -FilePath "powershell" -ArgumentList @(
  "-NoProfile",
  "-ExecutionPolicy", "Bypass",
  "-Command",
  "cd `"$frontendPath`"; npm run preview -- --host $frontend_host --port $frontend_port"
)

Write-Host "== Health check ==" -ForegroundColor Cyan
Start-Sleep -Seconds 2
$health = Invoke-RestMethod "$backendUrl/api/health"
if ($health.code -ne 0) {
  throw "Health check failed: code=$($health.code) msg=$($health.msg)"
}

Write-Host "Backend health: OK ($backendUrl/api/health)" -ForegroundColor Green
Write-Host "Frontend: $frontendUrl" -ForegroundColor Green
