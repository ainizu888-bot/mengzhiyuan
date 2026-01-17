param(
  [string]$ProjectRoot = "",
  [ValidateSet("local","production")]
  [string]$Mode = "production"
)

$ErrorActionPreference = "Stop"

function Resolve-ProjectRoot([string]$root) {
  if ($root -and (Test-Path $root)) { return (Resolve-Path $root).Path }
  $scriptDir = Split-Path -Parent $PSCommandPath
  $candidate = Resolve-Path (Join-Path $scriptDir "..\\..") -ErrorAction SilentlyContinue
  if ($candidate) { return $candidate.Path }
  return $null
}

function Read-Env([string]$envPath) {
  $map = @{}
  $lines = Get-Content -Path $envPath -ErrorAction Stop
  foreach ($line in $lines) {
    $t = $line.Trim()
    if (-not $t) { continue }
    if ($t.StartsWith("#")) { continue }
    $idx = $t.IndexOf("=")
    if ($idx -lt 1) { continue }
    $k = $t.Substring(0, $idx).Trim()
    $v = $t.Substring($idx + 1)
    $map[$k] = $v
  }
  return $map
}

function Fail([string]$msg) {
  Write-Host ("[FAIL] " + $msg) -ForegroundColor Red
  $script:failCount++
}

function Warn([string]$msg) {
  Write-Host ("[WARN] " + $msg) -ForegroundColor Yellow
}

function Pass([string]$msg) {
  Write-Host ("[OK]   " + $msg) -ForegroundColor Green
}

$script:failCount = 0

$root = Resolve-ProjectRoot $ProjectRoot
if (-not $root) { throw "ProjectRoot not found. Pass -ProjectRoot <path>." }

$backendDir = Join-Path $root "backend"
if (-not (Test-Path $backendDir)) { throw "backend dir not found: $backendDir" }

$envPath = Join-Path $backendDir ".env"
if (-not (Test-Path $envPath)) {
  Fail "backend/.env not found (copy .env.production.example or run Init-Secrets.ps1)"
  exit 1
}
Pass "backend/.env exists"

$env = Read-Env $envPath

$appKey = [string]($env["APP_KEY"])
$jwtSecret = [string]($env["JWT_SECRET"])
$jwtSecret = [string]($env["JWT_SECRET"])

if ($Mode -eq "production")
{
  if (-not $appKey) { Fail "APP_KEY is missing" } else { Pass "APP_KEY is set" }
  if (-not $jwtSecret) { Fail "JWT_SECRET is missing" } else { Pass "JWT_SECRET is set" }
}
else
{
  if (-not $appKey) { Warn "APP_KEY is missing" } else { Pass "APP_KEY is set" }
  if (-not $jwtSecret) { Warn "JWT_SECRET is missing" } else { Pass "JWT_SECRET is set" }
}

$appEnv = [string]($env["APP_ENV"])
$appDebug = [string]($env["APP_DEBUG"])

if ($Mode -eq "production")
{
  if ($appEnv -ne "production") { Fail "APP_ENV must be production (current: $appEnv)" } else { Pass "APP_ENV=production" }
  if ($appDebug -ne "false") { Fail "APP_DEBUG must be false (current: $appDebug)" } else { Pass "APP_DEBUG=false" }

  $cors = [string]($env["CORS_ALLOWED_ORIGINS"])
  if (-not $cors) { Fail "CORS_ALLOWED_ORIGINS is missing" }
  elseif ($cors -eq "*") { Fail "CORS_ALLOWED_ORIGINS must not be *" }
  else { Pass "CORS_ALLOWED_ORIGINS is set" }

  $dbUser = [string]($env["DB_USERNAME"])
  if ($dbUser -eq "root") { Warn "DB_USERNAME is root (use least-privileged user in production)" }
}
else
{
  if (-not $appEnv) { Warn "APP_ENV is missing" } else { Pass "APP_ENV=$appEnv" }
  if (-not $appDebug) { Warn "APP_DEBUG is missing" } else { Pass "APP_DEBUG=$appDebug" }
}

if ($script:failCount -gt 0) {
  Write-Host ("Preflight failed: " + $script:failCount) -ForegroundColor Red
  exit 1
}

Write-Host "Preflight passed" -ForegroundColor Green
