<?php
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../site/vendor/autoload.php';
Elgg\Application::start();
$table=GameMate\Hub::table('voice');
GameMate\Hub::db()->executeStatement("CREATE TABLE IF NOT EXISTS $table (
 id CHAR(32) PRIMARY KEY, caller BIGINT UNSIGNED NOT NULL, callee BIGINT UNSIGNED NOT NULL,
 offer TEXT NOT NULL, answer TEXT NULL, expires BIGINT NOT NULL,
 seen_a BIGINT NOT NULL DEFAULT 0,seen_b BIGINT NOT NULL DEFAULT 0,
 INDEX(caller),INDEX(callee),INDEX(expires)
) ENGINE=InnoDB");
