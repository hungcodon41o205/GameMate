<?php
if (PHP_SAPI !== 'cli') exit(1);
function requiredSetting(string $key): string {
    $value=getenv($key);
    if ($value===false || $value==='') throw new RuntimeException("Missing $key");
    return $value;
}
$root=dirname(__DIR__);
$host=requiredSetting('GM_HOST');
if (!filter_var($host,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)) throw new RuntimeException('Invalid hostname');
$email=requiredSetting('GM_ADMIN_EMAIL');
if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Invalid email');
return [
    'displayname'=>'GameMate Admin', 'username'=>'gmadmin',
    'email'=>$email, 'password'=>requiredSetting('GM_ADMIN_PASSWORD'),
    'dbhost'=>requiredSetting('GM_DB_HOST'), 'dbport'=>'3306',
    'dbuser'=>requiredSetting('GM_DB_USER'), 'dbpassword'=>requiredSetting('GM_DB_PASSWORD'),
    'dbname'=>requiredSetting('GM_DB_NAME'), 'dbprefix'=>'elgg_',
    'sitename'=>'GameMate', 'siteemail'=>$email,
    'wwwroot'=>"https://$host/", 'dataroot'=>$root.'/elgg-data/',
    'timezone'=>'Asia/Ho_Chi_Minh',
];
