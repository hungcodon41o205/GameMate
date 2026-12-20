$ErrorActionPreference = 'Stop'
$base = 'http://127.0.0.1:8087'
$guest = Invoke-WebRequest "$base/gamemate/find" -SkipHttpErrorCheck
Write-Output "Guest $($guest.StatusCode) $($guest.BaseResponse.RequestMessage.RequestUri.AbsolutePath)"
if ($guest.BaseResponse.RequestMessage.RequestUri.AbsolutePath -ne '/login' -or $guest.Content.Contains('gm-finder')) {throw 'Guest access'}
$page = Invoke-WebRequest "$base/login" -SessionVariable session
$body = @{username='gmadmin'; password=((Get-Content .env | Where-Object {$_ -like 'ADMIN_PASSWORD=*'}) -split '=',2)[1]}
foreach ($key in '__elgg_ts','__elgg_token') {
    $field = $page.InputFields | Where-Object name -eq $key | Select-Object -First 1
    if (!$field.value) {throw "Missing $key"}
    $body[$key] = $field.value
}
$login = Invoke-WebRequest "$base/action/login" -WebSession $session -Method Post -Body $body
foreach ($game in 'valorant','lol') {
    $result = Invoke-WebRequest "$base/gamemate/find?game=$game" -WebSession $session
    if (!$result.Content.Contains('gm-finder') -or !$result.Content.Contains('elgg-menu-item-gamemate')) {throw "Missing menu or page $($result.BaseResponse.RequestMessage.RequestUri.AbsolutePath)"}
    Write-Output "$game $($result.StatusCode) OK"
}
