<?php
echo elgg_view_page(elgg_echo('gm:join'), [
    'title' => false, 'sidebar' => false, 'filter' => false,
    'content' => '<section class="gm-panel gm-register"><div class="gm-label">GameMate</div><h1>'
        . elgg_echo('gm:join') . '</h1>' . elgg_view_form('register', [
            'class' => 'elgg-form-account', 'ajax' => true, 'sticky_enabled' => true,
            'sticky_ignored_fields' => ['password', 'password2'],
        ], ['friend_guid' => (int) get_input('friend_guid', 0), 'invitecode' => get_input('invitecode')])
        . elgg_view('help/register') . '<a href="' . elgg_normalize_url('login') . '">' . elgg_echo('gm:existing') . '</a></section>',
], 'walled_garden');
