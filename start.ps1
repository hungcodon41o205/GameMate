$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
$env:GM_EXT="$PSScriptRoot\runtime\php\ext"
function Test-LocalPort($port) {
    $client = [Net.Sockets.TcpClient]::new()
    try { return $client.ConnectAsync('127.0.0.1',$port).Wait(300) -and $client.Connected } catch {return $false} finally {$client.Dispose()}
}
if (!(Test-LocalPort 3317)) {
    $db = Start-Process runtime/maria/bin/mariadbd.exe -ArgumentList ('--no-defaults --datadir="{0}" --bind-address=127.0.0.1 --port=3317 --console' -f (Resolve-Path runtime/mysql).Path) -WindowStyle Hidden -RedirectStandardError runtime/db.log -PassThru
    foreach ($i in 1..30) {
        if (Test-LocalPort 3317) {break}
        if ($db.HasExited) {throw 'See runtime/db.log'}
        Start-Sleep -Milliseconds 500
    }
}
if (!(Test-LocalPort 3317)) {throw 'Database unavailable'}
if (!(Test-LocalPort 8087)) {
    $web = Start-Process runtime/php/php.exe -ArgumentList '-S 127.0.0.1:8087 -t site router.php' -WindowStyle Hidden -RedirectStandardError runtime/web.log -PassThru
    $web.Id | Set-Content runtime/web.pid
}
