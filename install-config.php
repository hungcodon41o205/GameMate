<?php
return [
    'displayname' => 'GameMate Admin', 'username' => 'gmadmin',
    'email' => 'admin@gamemate.test', 'password' => getenv('ADMIN_PASSWORD'),
    'dbhost' => '127.0.0.1', 'dbport' => '3317', 'dbuser' => 'gamemate',
    'dbpassword' => getenv('DB_PASSWORD'), 'dbname' => 'gamemate', 'dbprefix' => 'elgg_',
    'sitename' => 'GameMate', 'siteemail' => 'admin@gamemate.test',
    'wwwroot' => 'http://127.0.0.1:8087/', 'dataroot' => str_replace(chr(92), '/', __DIR__) . '/elgg-data/',
    'timezone' => 'Asia/Ho_Chi_Minh',
];
