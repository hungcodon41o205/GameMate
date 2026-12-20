<?php
$title = elgg_echo(elgg_get_session()->has('last_forward_from') ? 'login:continue' : 'login');
echo elgg_view_page($title, [
    'title' => false, 'sidebar' => false, 'filter' => false,
    'content' => '<div class="gm-login">' . elgg_view('gamemate/hero', ['login' => true])
        . '<div class="gm-panel">' . elgg_view('core/account/login_box', ['title' => $title]) . '</div></div>',
], 'walled_garden');
