$ErrorActionPreference='Stop'
Set-Location $PSScriptRoot
$web=Get-Process -Id (Get-Content runtime/web.pid) -ErrorAction SilentlyContinue
if ($web -and $web.Path -eq (Resolve-Path runtime/php/php.exe).Path) { Stop-Process -Id $web.Id }
try {
    $env:MYSQL_PWD=(Get-Content .env -Raw | ConvertFrom-StringData).ROOT_PASSWORD
    runtime/maria/bin/mariadb-admin.exe --no-defaults '--host=127.0.0.1' -P3317 -uroot shutdown
} finally {Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue}
