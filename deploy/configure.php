<?php
if (PHP_SAPI !== 'cli') exit(1);
chdir(dirname(__DIR__));
require 'site/vendor/autoload.php';
\Elgg\Application::start();
elgg_save_config('allow_registration',true);
elgg_save_config('language','vi');
elgg_save_config('site_featured_menu_names',['gamemate','gm-profile','activity','groups','members']);
