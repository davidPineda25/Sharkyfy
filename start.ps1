# Starts the API and the storefront. Press Ctrl + C to stop both.
$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot 'scripts/laragon.ps1')
$php = (Get-Command php -CommandType Application | Select-Object -First 1).Source
$api = Start-Process $php -ArgumentList 'artisan', 'serve', '--port=8000' -WorkingDirectory (Join-Path $PSScriptRoot 'Backend/laravel') -PassThru -NoNewWindow
try {
    Push-Location (Join-Path $PSScriptRoot 'Frontend/vue-project')
    Write-Host 'Store: http://localhost:5173' -ForegroundColor Green
    & npm run dev
}
finally {
    Pop-Location
    if (-not $api.HasExited) {
        # On Windows "artisan serve" starts a child process that has to stop too.
        if ($env:OS -eq 'Windows_NT') { & taskkill /PID $api.Id /T /F | Out-Null } else { Stop-Process -Id $api.Id }
    }
}
