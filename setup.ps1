# Prepares Sharkyfy on Windows. Run it once from the project folder:
#   powershell -ExecutionPolicy Bypass -File .\setup.ps1
$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot
. (Join-Path $root 'scripts/laragon.ps1')

function Need($command, $hint) {
    if (-not (Get-Command $command -ErrorAction SilentlyContinue)) { throw "$command was not found. $hint" }
}
function Run([scriptblock]$block) {
    & $block
    if ($LASTEXITCODE -ne 0) { throw "This command failed: $block" }
}

Need php 'Install PHP 8.2 or newer and add it to PATH.'
& php -r 'exit(PHP_VERSION_ID < 80200 ? 1 : 0);'
if ($LASTEXITCODE -ne 0) { throw 'Sharkyfy needs PHP 8.2 or newer. In Laragon: Menu > PHP > Version.' }
Need composer 'Install Composer from https://getcomposer.org'
Need npm 'Install Node.js 22.12 or newer from https://nodejs.org'

$loaded = (& php -m) -join "`n"
$missing = 'curl', 'fileinfo', 'mbstring', 'openssl', 'pdo_mysql' | Where-Object { $loaded -notmatch "(?mi)^$_\s*$" }
if ($missing) {
    throw "Enable these PHP extensions in php.ini (remove the ; before each one): $($missing -join ', '). Run 'php --ini' to see where the file is."
}

Write-Host 'Backend...' -ForegroundColor Cyan
Set-Location (Join-Path $root 'Backend/laravel')
Run { composer install --no-interaction }
if ((Test-Path .env) -and (Select-String -Path .env -Pattern '^DB_CONNECTION=sqlite' -Quiet)) {
    Move-Item .env .env.backup -Force
    Write-Host 'The old .env used SQLite. It is now .env.backup and a new one points to MySQL.' -ForegroundColor Yellow
}
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    Run { php artisan key:generate }
}
# Creates the database too when it does not exist.
& php artisan migrate --seed --force
if ($LASTEXITCODE -ne 0) {
    throw 'The database could not be prepared. Check that MySQL is running (Laragon > Start All) and that the DB_ values in Backend/laravel/.env match it.'
}
if (-not (Test-Path public/storage)) { Run { php artisan storage:link } }

Write-Host 'Frontend...' -ForegroundColor Cyan
Set-Location (Join-Path $root 'Frontend/vue-project')
Run { npm ci }

Set-Location $root
Write-Host 'Ready. Start the store with: powershell -ExecutionPolicy Bypass -File .\start.ps1' -ForegroundColor Green
