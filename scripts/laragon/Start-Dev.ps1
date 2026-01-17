param(
  [string]$LaragonRoot = "D:\\laragon",
  [string]$PreferredPhpMinor = "8.3",
  [string]$BackendHost = "127.0.0.1",
  [int]$BackendPort = 8000,
  [string]$FrontendHost = "127.0.0.1",
  [int]$FrontendPort = 5173
)

$ErrorActionPreference = "Stop"

$repoRoot = Split-Path -Parent (Split-Path -Parent $PSScriptRoot)
$backendPath = Join-Path $repoRoot "backend"
$frontendPath = Join-Path $repoRoot "frontend"
$runDir = Join-Path $repoRoot ".run"
$backendPidFile = Join-Path $runDir "backend.pid"
$frontendPidFile = Join-Path $runDir "frontend.pid"

New-Item -ItemType Directory -Force -Path $runDir | Out-Null

function Resolve-LaragonRoot([string]$root) {
  if ($root -and (Test-Path $root)) { return $root }
  if (Test-Path "D:\\laragon") { return "D:\\laragon" }
  if (Test-Path "C:\\laragon") { return "C:\\laragon" }
  return $null
}

function Get-LaragonPhpBin([string]$root) {
  $phpRoot = Join-Path $root "bin\\php"
  if (-not (Test-Path $phpRoot)) { return $null }
  $dirs = Get-ChildItem $phpRoot -Directory
  if (-not $dirs) { return $null }

  $preferred = $dirs | Where-Object { $_.Name -like "php-$PreferredPhpMinor*" } | Sort-Object Name -Descending | Select-Object -First 1
  if ($preferred) { return $preferred.FullName }

  $fallback = $dirs | Where-Object { $_.Name -like "php-8.2*" } | Sort-Object Name -Descending | Select-Object -First 1
  if ($fallback) { return $fallback.FullName }

  $fallback = $dirs | Where-Object { $_.Name -like "php-8.1*" } | Sort-Object Name -Descending | Select-Object -First 1
  if ($fallback) { return $fallback.FullName }

  $candidate = $dirs | Sort-Object Name -Descending | Select-Object -First 1
  return $candidate.FullName
}

function Get-LaragonComposerBin([string]$root) {
  $composerRoot = Join-Path $root "bin\\composer"
  if (-not (Test-Path $composerRoot)) { return $null }
  return $composerRoot
}

function Get-LaragonNodeBin([string]$root) {
  $nodeRoot = Join-Path $root "bin\\nodejs"
  if (-not (Test-Path $nodeRoot)) { return $null }
  $candidate = Get-ChildItem $nodeRoot -Directory | Sort-Object Name -Descending | Select-Object -First 1
  if (-not $candidate) { return $null }
  return $candidate.FullName
}

$resolvedRoot = Resolve-LaragonRoot $LaragonRoot
if (-not $resolvedRoot) {
  throw "Laragon root not found. Tried: $LaragonRoot, D:\\laragon, C:\\laragon"
}

$laragonPhp = Get-LaragonPhpBin $resolvedRoot
$laragonComposer = Get-LaragonComposerBin $resolvedRoot
$laragonNode = Get-LaragonNodeBin $resolvedRoot

if ($laragonPhp) {
  $env:PATH = "$laragonPhp;$env:PATH"
}
if ($laragonComposer) {
  $env:PATH = "$laragonComposer;$env:PATH"
}
if ($laragonNode) {
  $env:PATH = "$laragonNode;$env:PATH"
}

Write-Host "Repo: $repoRoot" -ForegroundColor Cyan
Write-Host "Laragon: $resolvedRoot" -ForegroundColor Cyan
Write-Host "Backend: http://$BackendHost`:$BackendPort" -ForegroundColor Cyan
Write-Host "Frontend: http://$FrontendHost`:$FrontendPort" -ForegroundColor Cyan

Write-Host "== Backend dependencies ==" -ForegroundColor Cyan
Push-Location $backendPath
try {
  if (-not (Test-Path "vendor")) {
    composer install
  }
  php artisan migrate --force
  php artisan db:seed --force
} finally {
  Pop-Location
}

Write-Host "== Start backend (artisan serve) ==" -ForegroundColor Cyan
$backendProc = Start-Process -PassThru -WindowStyle Hidden -FilePath "php" -ArgumentList @(
  "artisan", "serve", "--host=$BackendHost", "--port=$BackendPort"
) -WorkingDirectory $backendPath
$backendProc.Id | Set-Content -Encoding ASCII $backendPidFile

Write-Host "== Frontend dependencies ==" -ForegroundColor Cyan
Push-Location $frontendPath
try {
  if (-not (Test-Path "node_modules")) {
    npm install
  }
} finally {
  Pop-Location
}

Write-Host "== Start frontend (vite dev) ==" -ForegroundColor Cyan
$frontendProc = Start-Process -PassThru -WindowStyle Hidden -FilePath "npm" -ArgumentList @(
  "run", "dev", "--", "--host", $FrontendHost, "--port", "$FrontendPort"
) -WorkingDirectory $frontendPath
$frontendProc.Id | Set-Content -Encoding ASCII $frontendPidFile

Write-Host "Started backend pid=$($backendProc.Id), frontend pid=$($frontendProc.Id)" -ForegroundColor Green
Write-Host "Next: open http://$FrontendHost`:$FrontendPort" -ForegroundColor Green
