param(
  [string]$ProjectRoot = "",
  [string]$BackendDir = "",
  [switch]$Rotate = $false,
  [switch]$Force = $false
)

$ErrorActionPreference = "Stop"

function Resolve-ProjectRoot([string]$root) {
  if ($root -and (Test-Path $root)) { return (Resolve-Path $root).Path }
  $scriptDir = Split-Path -Parent $PSCommandPath
  $candidate = Resolve-Path (Join-Path $scriptDir "..\\..") -ErrorAction SilentlyContinue
  if ($candidate) { return $candidate.Path }
  return $null
}

function Resolve-BackendDir([string]$projectRoot, [string]$backendDir) {
  if ($backendDir -and (Test-Path $backendDir)) { return (Resolve-Path $backendDir).Path }
  $candidate = Join-Path $projectRoot "backend"
  if (Test-Path $candidate) { return (Resolve-Path $candidate).Path }
  return $null
}

function Find-PhpExe {
  $laragonPhp = "D:\\laragon\\bin\\php"
  if (Test-Path $laragonPhp) {
    $php = Get-ChildItem -Path $laragonPhp -Recurse -Filter "php.exe" -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($php) { return $php.FullName }
  }
  $cmd = Get-Command php -ErrorAction SilentlyContinue
  if ($cmd) { return $cmd.Source }
  return $null
}

function Ensure-EnvFile([string]$backendDir) {
  $envPath = Join-Path $backendDir ".env"
  if (Test-Path $envPath) { return $envPath }

  $example = Join-Path $backendDir ".env.example"
  if (-not (Test-Path $example)) { throw ".env.example not found: $example" }

  Copy-Item -Force $example $envPath
  return $envPath
}

function Run-Artisan([string]$phpExe, [string[]]$artisanArgs) {
  & $phpExe "artisan" @artisanArgs
  if ($LASTEXITCODE -ne 0) { throw "artisan failed (exit=$LASTEXITCODE): $($artisanArgs -join ' ')" }
}

$resolvedProjectRoot = Resolve-ProjectRoot $ProjectRoot
if (-not $resolvedProjectRoot) { throw "ProjectRoot not found. Pass -ProjectRoot <path>." }

$resolvedBackendDir = Resolve-BackendDir $resolvedProjectRoot $BackendDir
if (-not $resolvedBackendDir) { throw "BackendDir not found. Tried: $BackendDir and $resolvedProjectRoot\\backend" }

$phpExe = Find-PhpExe
if (-not $phpExe) { throw "php.exe not found. Install PHP or set Laragon path." }

$envPath = Ensure-EnvFile $resolvedBackendDir

Push-Location $resolvedBackendDir
try {
  if ($Rotate -and (-not $Force)) {
    throw "Rotate will change APP_KEY/JWT_SECRET and invalidate existing tokens. Re-run with -Rotate -Force to confirm."
  }

  if ($Rotate) {
    Run-Artisan $phpExe @("key:generate","--force","--no-interaction")
    Run-Artisan $phpExe @("jwt:secret","--force","--no-interaction")
  } else {
    Run-Artisan $phpExe @("key:generate","--no-interaction")
    Run-Artisan $phpExe @("jwt:secret","--no-interaction")
  }

  Write-Host "Secrets ready: $envPath" -ForegroundColor Green
} finally {
  Pop-Location
}
