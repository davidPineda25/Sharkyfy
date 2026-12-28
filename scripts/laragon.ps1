# Lets a terminal use the PHP, Composer and Node that come with Laragon when they are not in PATH.
$laragonRoots = @((Get-Process laragon -ErrorAction SilentlyContinue | Select-Object -First 1 -ExpandProperty Path | Split-Path), 'C:\laragon', 'D:\laragon') |
    Where-Object { $_ -and (Test-Path $_) }
$laragonTools = [ordered]@{ php = 'bin\php\php-*'; composer = 'bin\composer'; npm = 'bin\nodejs\node-*' }

foreach ($tool in $laragonTools.Keys) {
    if (Get-Command $tool -ErrorAction SilentlyContinue) { continue }
    $folder = $laragonRoots |
        ForEach-Object { Get-Item (Join-Path $_ $laragonTools[$tool]) -ErrorAction SilentlyContinue } |
        Sort-Object { if ($_.Name -match '\d+\.\d+(\.\d+)?') { [version]$Matches[0] } else { [version]'0.0' } } |
        Select-Object -Last 1
    if ($folder) { $env:PATH = $folder.FullName + [IO.Path]::PathSeparator + $env:PATH }
}
