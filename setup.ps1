$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
$env:GM_EXT="$PWD\runtime\php\ext"
$credentials = Get-Content .env -Raw | ConvertFrom-StringData
try {
    $env:MYSQL_PWD=$credentials.ROOT_PASSWORD
    $password=$credentials.DB_PASSWORD
    if ($password -notmatch '^[a-f0-9]{32}$') {throw 'Invalid database password'}
    "CREATE DATABASE IF NOT EXISTS gamemate CHARACTER SET utf8mb4; CREATE USER IF NOT EXISTS 'gamemate'@'127.0.0.1' IDENTIFIED BY '$password'; GRANT ALL ON gamemate.* TO 'gamemate'@'127.0.0.1';" | runtime/maria/bin/mariadb.exe --no-defaults '--host=127.0.0.1' -P3317 -uroot
    if ($LASTEXITCODE) {throw 'DB setup failed'}
    $env:DB_PASSWORD=$password
    $env:ADMIN_PASSWORD=$credentials.ADMIN_PASSWORD
    runtime/php/php.exe site/vendor/bin/elgg-cli install --config=install-config.php
} finally {
    Remove-Item Env:MYSQL_PWD,Env:DB_PASSWORD,Env:ADMIN_PASSWORD -ErrorAction SilentlyContinue
}
