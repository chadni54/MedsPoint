# Windows / Herd setup. Run from anywhere: .\scripts\setup.ps1

$ErrorActionPreference = "Stop"
$Root = Split-Path -Parent $PSScriptRoot

function Assert-Success([string]$Step) {
    if ($LASTEXITCODE -ne 0) { throw "$Step failed." }
}

Write-Host "==> Backend setup"
Set-Location "$Root\backend"
composer install
Assert-Success "composer install"

if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
    Write-Host "Created backend\.env. Set DB_PASSWORD, create the medspoint database, then run this script again."
    exit
}

php artisan migrate
Assert-Success "migrate"
if (-not (Test-Path public\storage)) { php artisan storage:link }
herd link medspoint-api

Write-Host "==> Frontend setup"
Set-Location "$Root\frontend"
npm install
Assert-Success "npm install"
if (-not (Test-Path .env)) { Copy-Item .env.example .env }

Write-Host "==> Done"
Write-Host "API:     http://medspoint-api.test/api/v1/health"
Write-Host "Website: cd frontend; npm run dev  ->  http://localhost:5174"
