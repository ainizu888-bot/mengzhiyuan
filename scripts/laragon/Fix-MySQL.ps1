param(
  [string]$LaragonRoot = "D:\\laragon",
  [int]$Port = 3306,
  [string]$DataDirName = "mysql-8.4"
)

$ErrorActionPreference = "Stop"

function Resolve-LaragonRoot([string]$root) {
  if ($root -and (Test-Path $root)) { return $root }
  if (Test-Path "D:\\laragon") { return "D:\\laragon" }
  if (Test-Path "C:\\laragon") { return "C:\\laragon" }
  return $null
}

function Get-LaragonMysqlBaseDir([string]$root) {
  $mysqlRoot = Join-Path $root "bin\\mysql"
  if (-not (Test-Path $mysqlRoot)) { return $null }
  $candidate = Get-ChildItem $mysqlRoot -Directory | Sort-Object Name -Descending | Select-Object -First 1
  if (-not $candidate) { return $null }
  return $candidate.FullName
}

$resolvedRoot = Resolve-LaragonRoot $LaragonRoot
if (-not $resolvedRoot) {
  throw "Laragon root not found. Tried: $LaragonRoot, D:\\laragon, C:\\laragon"
}

$mysqlBaseDir = Get-LaragonMysqlBaseDir $resolvedRoot
if (-not $mysqlBaseDir) {
  throw "MySQL base dir not found under: $resolvedRoot\\bin\\mysql"
}

$mysqldExe = Join-Path $mysqlBaseDir "bin\\mysqld.exe"
$mysqlAdminExe = Join-Path $mysqlBaseDir "bin\\mysqladmin.exe"
$myIniPath = Join-Path $mysqlBaseDir "my.ini"
$dataDir = Join-Path $resolvedRoot ("data\\" + $DataDirName)

if (-not (Test-Path $mysqldExe)) { throw "mysqld.exe not found: $mysqldExe" }
if (-not (Test-Path $mysqlAdminExe)) { throw "mysqladmin.exe not found: $mysqlAdminExe" }

Write-Host "Laragon: $resolvedRoot" -ForegroundColor Cyan
Write-Host "MySQL base: $mysqlBaseDir" -ForegroundColor Cyan
Write-Host "Data dir: $dataDir" -ForegroundColor Cyan
Write-Host "Port: $Port" -ForegroundColor Cyan

Write-Host "== Stop mysqld if running ==" -ForegroundColor Cyan
$p = Get-Process -Name "mysqld" -ErrorAction SilentlyContinue
if ($p) {
  Stop-Process -Id $p.Id -Force
  Start-Sleep -Seconds 1
}

$ts = Get-Date -Format "yyyyMMdd-HHmmss"

if (Test-Path $myIniPath) {
  Copy-Item -Force $myIniPath ($myIniPath + ".bak-" + $ts)
}

if (Test-Path $dataDir) {
  Rename-Item -Path $dataDir -NewName ($DataDirName + ".bak-" + $ts)
}

if (Test-Path $dataDir) {
  Remove-Item -Recurse -Force $dataDir
}
New-Item -ItemType Directory -Force -Path $dataDir | Out-Null

$myIniContent = @"
[client]
port=$Port

[mysqld]
basedir=$($mysqlBaseDir -replace '\\','/')
datadir=$($dataDir -replace '\\','/')
port=$Port
secure-file-priv=""""
explicit_defaults_for_timestamp=1

[mysqldump]
quick
"@

Set-Content -Encoding ASCII -Path $myIniPath -Value $myIniContent

Write-Host "== Initialize data directory (insecure root) ==" -ForegroundColor Cyan
& $mysqldExe `
  "--no-defaults" `
  "--initialize-insecure" `
  "--basedir=$mysqlBaseDir" `
  "--datadir=$dataDir" `
  "--port=$Port" `
  "--lc-messages-dir=$mysqlBaseDir\\share"

Write-Host "== Start mysqld ==" -ForegroundColor Cyan
Start-Process -WindowStyle Hidden -FilePath $mysqldExe -ArgumentList @(
  "--no-defaults",
  "--basedir=$mysqlBaseDir",
  "--datadir=$dataDir",
  "--port=$Port",
  "--lc-messages-dir=$mysqlBaseDir\\share"
)

Write-Host "== Wait and health check ==" -ForegroundColor Cyan
Start-Sleep -Seconds 3

$p2 = Get-Process -Name "mysqld" -ErrorAction SilentlyContinue
if (-not $p2) {
  throw "mysqld not running. Check log: $resolvedRoot\\data\\$DataDirName\\mysqld.log"
}

$ok = $false
try {
  & $mysqlAdminExe "--no-defaults" "--protocol=tcp" "--host=127.0.0.1" "--port=$Port" "--user=root" "ping" | Out-Null
  $ok = $true
} catch {
  $ok = $false
}

if (-not $ok) {
  throw "MySQL did not respond to mysqladmin ping on port $Port."
}

Write-Host "MySQL started successfully (port $Port)." -ForegroundColor Green
