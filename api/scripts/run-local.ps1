# Run Laravel development server (requires PHP 8.2+ on PATH)
$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')

$wingetPhp = Get-ChildItem "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\PHP.PHP.8.3*\php.exe" -ErrorAction SilentlyContinue | Select-Object -First 1
if ($wingetPhp -and -not (Get-Command php -ErrorAction SilentlyContinue)) {
    $env:Path = "$($wingetPhp.DirectoryName);$env:Path"
}

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    Write-Error "PHP not found on PATH. Install PHP 8.2+ (e.g. winget install PHP.PHP.8.3) and enable mbstring in php.ini. See LOCAL-RUN.md"
}

$ver = php -r "echo PHP_VERSION;"
[version]$v = $ver
if ($v -lt [version]'8.2.0') {
    Write-Error "PHP $ver is too old. Laravel 11 needs PHP 8.2+. See LOCAL-RUN.md (XAMPP 8.0 will not work)."
}

Write-Host "Using PHP $ver"
Write-Host "Starting http://127.0.0.1:8000 (Ctrl+C to stop)"
php artisan serve --host=127.0.0.1 --port=8000
