<?php
require __DIR__ . '/site/vendor/autoload.php';
\Elgg\Application::start();
if (PHP_SAPI !== 'cli' || elgg_get_site_url() !== 'http://127.0.0.1:8087/') {
    exit(1);
}
$plugin = elgg_get_plugin_from_id('uservalidationbyemail');
if ($plugin?->isActive() && !$plugin->deactivate()) {
    throw new RuntimeException('Failed to configure local registration.');
}
elgg_save_config('allow_registration', true);
elgg_save_config('site_featured_menu_names', ['gamemate','gm-profile','activity','groups','members']);
