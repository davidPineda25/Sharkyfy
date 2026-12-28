# Prepares Sharkyfy on Windows. Run it once from the project folder:
#   powershell -ExecutionPolicy Bypass -File .\setup.ps1
$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot

function Need($command, $hint) {
    if (-not (Get-Command $command -ErrorAction SilentlyContinue)) { throw "$command was not found. $hint" }
}
function Run([scriptblock]$block) {
    & $block
    if ($LASTEXITCODE -ne 0) { throw "This command failed: $block" }
}

Need php 'Install PHP 8.2 or newer and add it to PATH.'
Need composer 'Install Composer from https://getcomposer.org'
Need npm 'Install Node.js 22.12 or newer from https://nodejs.org'

$loaded = (& php -m) -join "`n"
$missing = 'curl', 'fileinfo', 'mbstring', 'openssl', 'pdo_sqlite' | Where-Object { $loaded -notmatch "(?mi)^$_\s*$" }
if ($missing) {
    throw "Enable these PHP extensions in php.ini (remove the ; before each one): $($missing -join ', '). Run 'php --ini' to see where the file is."
}

Write-Host 'Backend...' -ForegroundColor Cyan
Set-Location (Join-Path $root 'Backend/laravel')
Run { composer install --no-interaction }
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    Run { php artisan key:generate }
}
if (-not (Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File | Out-Null }
Run { php artisan migrate --seed --force }
if (-not (Test-Path public/storage)) { Run { php artisan storage:link } }

Write-Host 'Frontend...' -ForegroundColor Cyan
Set-Location (Join-Path $root 'Frontend/vue-project')
Run { npm ci }

Set-Location $root
Write-Host 'Ready. Start the store with: powershell -ExecutionPolicy Bypass -File .\start.ps1' -ForegroundColor Green
