$ErrorActionPreference = "Stop"

$repoRoot = Split-Path -Parent $PSScriptRoot
$backend = Join-Path $repoRoot "backend"
$frontend = Join-Path $repoRoot "frontend"

Write-Host "== Backend Tests ==" -ForegroundColor Cyan
Push-Location $backend
try {
  composer test
  Write-Host "Backend tests: PASS" -ForegroundColor Green
} finally {
  Pop-Location
}

Write-Host ""
Write-Host "== Backend Lint ==" -ForegroundColor Cyan
Push-Location $backend
try {
  composer lint
  Write-Host "Backend lint: PASS" -ForegroundColor Green
} finally {
  Pop-Location
}

Write-Host ""
Write-Host "== Frontend Build ==" -ForegroundColor Cyan
Push-Location $frontend
try {
  npm run build
  Write-Host "Frontend build: PASS" -ForegroundColor Green
} finally {
  Pop-Location
}

Write-Host ""
Write-Host "Next: open docs folder and fill in the acceptance template." -ForegroundColor Yellow

