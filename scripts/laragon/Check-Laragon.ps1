param(
  [string]$LaragonRoot = "D:\\laragon",
  [string]$PreferredPhpMinor = "8.3",
  [int]$MySqlPort = 3306
)

$ErrorActionPreference = "Stop"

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

$laragonExe = Join-Path $resolvedRoot "laragon.exe"
if (-not (Test-Path $laragonExe)) {
  throw "laragon.exe not found in: $resolvedRoot"
}

$laragonPhp = Get-LaragonPhpBin $resolvedRoot
$laragonComposer = Get-LaragonComposerBin $resolvedRoot
$laragonNode = Get-LaragonNodeBin $resolvedRoot

if ($laragonPhp) { $env:PATH = "$laragonPhp;$env:PATH" }
if ($laragonComposer) { $env:PATH = "$laragonComposer;$env:PATH" }
if ($laragonNode) { $env:PATH = "$laragonNode;$env:PATH" }

Write-Host "Laragon root: $resolvedRoot" -ForegroundColor Cyan
Write-Host "laragon.exe: $laragonExe" -ForegroundColor Cyan
Write-Host "PHP bin: $laragonPhp" -ForegroundColor Cyan
Write-Host "Composer bin: $laragonComposer" -ForegroundColor Cyan
Write-Host "Node bin: $laragonNode" -ForegroundColor Cyan

Write-Host ""
Write-Host "== Tool versions ==" -ForegroundColor Cyan
php -v | Select-Object -First 2
composer -V
node -v
npm -v

Write-Host ""
Write-Host "== Common service processes (may be empty if not started) ==" -ForegroundColor Cyan
@("mysqld","nginx","redis-server","mailpit") | ForEach-Object {
  $p = Get-Process -Name $_ -ErrorAction SilentlyContinue
  if ($p) {
    "{0}: RUNNING ({1})" -f $_, ($p.Id -join ",")
  } else {
    "{0}: NOT RUNNING" -f $_
  }
}

Write-Host ""
Write-Host "== MySQL connectivity check ==" -ForegroundColor Cyan
try {
  $mysql = Get-Command mysql -ErrorAction Stop
  & $mysql.Source "--no-defaults" "--protocol=tcp" "--host=127.0.0.1" "--port=$MySqlPort" "--user=root" "-e" "SELECT 1;" | Out-Null
  if ($LASTEXITCODE -ne 0) { throw "mysql exit=$LASTEXITCODE" }
  Write-Host "MySQL TCP login: OK" -ForegroundColor Green
} catch {
  Write-Host "MySQL TCP login: FAILED (run scripts/laragon/Apply-MySQL-Standard.ps1 or Fix-MySQL.ps1)" -ForegroundColor Yellow
}
