param(
  [string]$LaragonRoot = "D:\\laragon",
  [int]$Port = 3306,
  [string]$DataDirName = "mysql-8.4",
  [string]$CharacterSet = "utf8mb4",
  [string]$Collation = "utf8mb4_unicode_ci",
  [string]$DatabaseName = "",
  [string]$ProjectRoot = "",
  [switch]$ApplyDatabaseStandard = $false
)

$ErrorActionPreference = "Stop"

[Console]::InputEncoding = [System.Text.UTF8Encoding]::new()
[Console]::OutputEncoding = [System.Text.UTF8Encoding]::new()

function Resolve-ProjectRoot([string]$root) {
  if ($root -and (Test-Path $root)) { return $root }
  $scriptDir = Split-Path -Parent $PSCommandPath
  $candidate = Resolve-Path (Join-Path $scriptDir "..\\..") -ErrorAction SilentlyContinue
  if ($candidate) { return $candidate.Path }
  return $null
}

function Try-DetectDatabaseName([string]$projectRoot) {
  if (-not $projectRoot) { return $null }
  $envPath = Join-Path $projectRoot "backend\\.env"
  if (-not (Test-Path $envPath)) { return $null }
  $lines = Get-Content $envPath -ErrorAction SilentlyContinue
  foreach ($line in $lines) {
    $t = $line.Trim()
    if (-not $t) { continue }
    if ($t.StartsWith("#")) { continue }
    if ($t.StartsWith("DB_DATABASE=")) { return $t.Substring(12).Trim() }
  }
  return $null
}

function Resolve-LaragonRoot([string]$root) {
  if ($root -and (Test-Path $root)) { return $root }
  if (Test-Path "D:\\laragon") { return "D:\\laragon" }
  if (Test-Path "C:\\laragon") { return "C:\\laragon" }
  return $null
}

function Get-ProfileMysqlVersion([string]$root) {
  $profilePath = Join-Path $root "usr\\profile\\default.ini"
  if (-not (Test-Path $profilePath)) { return $null }
  $lines = Get-Content $profilePath
  $inMysql = $false
  foreach ($line in $lines) {
    if ($line.Trim() -eq "[mysql]") { $inMysql = $true; continue }
    if ($inMysql -and $line.Trim().StartsWith("[")) { $inMysql = $false; continue }
    if ($inMysql -and $line.Trim().StartsWith("Version=")) {
      return $line.Trim().Substring(8).Trim()
    }
  }
  return $null
}

function Get-MysqlBaseDir([string]$root, [string]$mysqlVersion) {
  $mysqlRoot = Join-Path $root "bin\\mysql"
  if (-not (Test-Path $mysqlRoot)) { return $null }
  if ($mysqlVersion) {
    $candidate = Join-Path $mysqlRoot $mysqlVersion
    if (Test-Path $candidate) { return $candidate }
  }
  $fallback = Get-ChildItem $mysqlRoot -Directory | Sort-Object Name -Descending | Select-Object -First 1
  if (-not $fallback) { return $null }
  return $fallback.FullName
}

function Stop-MysqldIfRunning {
  $procs = Get-Process -Name "mysqld" -ErrorAction SilentlyContinue
  if ($procs) {
    $procs | ForEach-Object { Stop-Process -Id $_.Id -Force }
    Start-Sleep -Seconds 1
  }
}

function Ensure-Writable([string]$path) {
  if (-not (Test-Path $path)) { return }
  $items = Get-ChildItem -Path $path -Recurse -Force -ErrorAction SilentlyContinue
  foreach ($i in $items) {
    if ($i.Attributes -band [System.IO.FileAttributes]::ReadOnly) {
      $i.Attributes = ($i.Attributes -bxor [System.IO.FileAttributes]::ReadOnly)
    }
  }
  $root = Get-Item -Path $path -Force -ErrorAction SilentlyContinue
  if ($root -and ($root.Attributes -band [System.IO.FileAttributes]::ReadOnly)) {
    $root.Attributes = ($root.Attributes -bxor [System.IO.FileAttributes]::ReadOnly)
  }
}

function Ensure-Initialized([string]$mysqldExe, [string]$baseDir, [string]$dataDir, [int]$port) {
  $mysqlSystemDir = Join-Path $dataDir "mysql"
  if (Test-Path $mysqlSystemDir) { return }

  if (-not (Test-Path $dataDir)) {
    New-Item -ItemType Directory -Force -Path $dataDir | Out-Null
  }
  Ensure-Writable $dataDir

  & $mysqldExe `
    "--no-defaults" `
    "--initialize-insecure" `
    "--basedir=$baseDir" `
    "--datadir=$dataDir" `
    "--port=$port" `
    "--lc-messages-dir=$baseDir\\share"
}

function Ensure-RootTcpAccess([string]$mysqldExe, [string]$mysqlExe, [string]$myIni, [string]$baseDir, [int]$port) {
  Start-Process -WindowStyle Hidden -FilePath $mysqldExe -ArgumentList @(
    "--defaults-file=$myIni",
    "--skip-grant-tables",
    "--enable-named-pipe",
    "--socket=MySQL"
  )
  $ready = $false
  for ($i = 0; $i -lt 30; $i++) {
    Start-Sleep -Milliseconds 500
    & $mysqlExe "--no-defaults" "--default-character-set=$CharacterSet" "--protocol=pipe" "--socket=MySQL" "--user=root" "-e" "SELECT 1;" | Out-Null
    if ($LASTEXITCODE -eq 0) {
      $ready = $true
      break
    }
  }
  if (-not $ready) { throw "skip-grant-tables mysqld not ready for named-pipe connections" }

  & $mysqlExe "--no-defaults" "--default-character-set=$CharacterSet" "--protocol=pipe" "--socket=MySQL" "--user=root" "-e" @"
FLUSH PRIVILEGES;
CREATE USER IF NOT EXISTS 'root'@'127.0.0.1' IDENTIFIED BY '';
GRANT ALL PRIVILEGES ON *.* TO 'root'@'127.0.0.1' WITH GRANT OPTION;
CREATE USER IF NOT EXISTS 'root'@'::1' IDENTIFIED BY '';
GRANT ALL PRIVILEGES ON *.* TO 'root'@'::1' WITH GRANT OPTION;
FLUSH PRIVILEGES;
"@
  if ($LASTEXITCODE -ne 0) { throw "Failed to apply privilege fix via skip-grant-tables (exit=$LASTEXITCODE)" }
}

function Apply-DatabaseCharset([string]$mysqlExe, [int]$port, [string]$dbName, [string]$characterSet, [string]$collation) {
  if (-not $dbName) { throw "DatabaseName is required when ApplyDatabaseStandard is set" }

  Write-Host "== Apply database charset: $dbName ($characterSet / $collation) ==" -ForegroundColor Cyan
  & $mysqlExe "--no-defaults" "--default-character-set=$characterSet" "--protocol=tcp" "--host=127.0.0.1" "--port=$port" "--user=root" "-e" "ALTER DATABASE $dbName CHARACTER SET $characterSet COLLATE $collation;"
  if ($LASTEXITCODE -ne 0) { throw "ALTER DATABASE failed (exit=$LASTEXITCODE)" }

  $tables = & $mysqlExe "--no-defaults" "--default-character-set=$characterSet" "--batch" "--skip-column-names" "--protocol=tcp" "--host=127.0.0.1" "--port=$port" "--user=root" "-e" "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = '$dbName' AND TABLE_TYPE='BASE TABLE';"
  if ($LASTEXITCODE -ne 0) { throw "Query tables failed (exit=$LASTEXITCODE)" }

  foreach ($t in $tables) {
    $tableName = ($t | Out-String).Trim()
    if (-not $tableName) { continue }
    Write-Host "Convert table: $tableName" -ForegroundColor DarkCyan
    & $mysqlExe "--no-defaults" "--default-character-set=$characterSet" "--protocol=tcp" "--host=127.0.0.1" "--port=$port" "--user=root" "-e" "ALTER TABLE $dbName.$tableName CONVERT TO CHARACTER SET $characterSet COLLATE $collation;"
    if ($LASTEXITCODE -ne 0) { throw "ALTER TABLE CONVERT failed: $tableName (exit=$LASTEXITCODE)" }
  }
}

$resolvedRoot = Resolve-LaragonRoot $LaragonRoot
if (-not $resolvedRoot) {
  throw "Laragon root not found. Tried: $LaragonRoot, D:\\laragon, C:\\laragon"
}

$resolvedProjectRoot = Resolve-ProjectRoot $ProjectRoot
if ($ApplyDatabaseStandard -and (-not $DatabaseName)) {
  $detectedDb = Try-DetectDatabaseName $resolvedProjectRoot
  if ($detectedDb) { $DatabaseName = $detectedDb }
}

$mysqlVersion = Get-ProfileMysqlVersion $resolvedRoot
$mysqlBaseDir = Get-MysqlBaseDir $resolvedRoot $mysqlVersion
if (-not $mysqlBaseDir) {
  throw "MySQL base dir not found under: $resolvedRoot\\bin\\mysql"
}

$mysqldExe = Join-Path $mysqlBaseDir "bin\\mysqld.exe"
$mysqlAdminExe = Join-Path $mysqlBaseDir "bin\\mysqladmin.exe"
$myIniPath = Join-Path $mysqlBaseDir "my.ini"
$dataDir = Join-Path $resolvedRoot ("data\\" + $DataDirName)

if (-not (Test-Path $mysqldExe)) { throw "mysqld.exe not found: $mysqldExe" }
if (-not (Test-Path $mysqlAdminExe)) { throw "mysqladmin.exe not found: $mysqlAdminExe" }

$baseDirSlash = ($mysqlBaseDir -replace '\\','/')
$dataDirSlash = ($dataDir -replace '\\','/')

Write-Host "Laragon: $resolvedRoot" -ForegroundColor Cyan
Write-Host "MySQL version: $mysqlVersion" -ForegroundColor Cyan
Write-Host "MySQL base: $mysqlBaseDir" -ForegroundColor Cyan
Write-Host "Data dir: $dataDir" -ForegroundColor Cyan
Write-Host "Port: $Port" -ForegroundColor Cyan

Stop-MysqldIfRunning
Ensure-Initialized $mysqldExe $mysqlBaseDir $dataDir $Port
Ensure-Writable $dataDir

if (Test-Path $myIniPath) {
  $ts = Get-Date -Format "yyyyMMdd-HHmmss"
  Copy-Item -Force $myIniPath ($myIniPath + ".bak-" + $ts)
}

$myIniContent = @"
[client]
port=$Port
default-character-set=$CharacterSet

[mysqld]
basedir=$baseDirSlash
datadir=$dataDirSlash
port=$Port
lc-messages-dir=$baseDirSlash/share
secure-file-priv=
explicit_defaults_for_timestamp=1
skip_name_resolve=1
character-set-server=$CharacterSet
collation-server=$Collation
sql_mode=NO_ENGINE_SUBSTITUTION

[mysqldump]
quick
"@

Set-Content -Encoding Ascii -Path $myIniPath -Value $myIniContent

Write-Host "== Start mysqld using my.ini ==" -ForegroundColor Cyan
Stop-MysqldIfRunning
Start-Process -WindowStyle Hidden -FilePath $mysqldExe -ArgumentList "--defaults-file=$myIniPath"
Start-Sleep -Seconds 2

$p = Get-Process -Name "mysqld" -ErrorAction SilentlyContinue
if (-not $p) {
  throw "mysqld not running after start. Check: $resolvedRoot\\data\\$DataDirName\\mysqld.log"
}

Write-Host "== mysqladmin ping ==" -ForegroundColor Cyan
$mysqlExe = Join-Path $mysqlBaseDir "bin\\mysql.exe"
if (-not (Test-Path $mysqlExe)) { throw "mysql.exe not found: $mysqlExe" }

try {
  & $mysqlExe "--no-defaults" "--default-character-set=$CharacterSet" "--protocol=tcp" "--host=127.0.0.1" "--port=$Port" "--user=root" "-e" "SELECT 1;" | Out-Null
  if ($LASTEXITCODE -ne 0) { throw "mysql exit=$LASTEXITCODE" }
} catch {
  Write-Host "MySQL TCP login check: FAILED, applying privilege fix" -ForegroundColor Yellow
  Stop-MysqldIfRunning
  Ensure-RootTcpAccess $mysqldExe $mysqlExe $myIniPath $mysqlBaseDir $Port
  Stop-MysqldIfRunning
  Start-Process -WindowStyle Hidden -FilePath $mysqldExe -ArgumentList "--defaults-file=$myIniPath"
  Start-Sleep -Seconds 2
  & $mysqlExe "--no-defaults" "--default-character-set=$CharacterSet" "--protocol=tcp" "--host=127.0.0.1" "--port=$Port" "--user=root" "-e" "SELECT 1;" | Out-Null
  if ($LASTEXITCODE -ne 0) { throw "MySQL TCP login check still failing (exit=$LASTEXITCODE)" }
}

Write-Host "MySQL TCP login check: OK" -ForegroundColor Green

if ($ApplyDatabaseStandard) {
  Apply-DatabaseCharset $mysqlExe $Port $DatabaseName $CharacterSet $Collation
}

Write-Host "MySQL is healthy and can be started by my.ini. You can now use Laragon UI to start/stop MySQL." -ForegroundColor Green
