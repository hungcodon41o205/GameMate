<?php
$id = (int) ($vars['guid'] ?? 0);
$post = $id ? elgg_entity_gatekeeper($id, 'object', 'gm_post') : null;
if ($post && (!$post->mine() || !$post->active())) {
    throw new \Elgg\Exceptions\Http\GatekeeperException(elgg_echo('lfg:denied'));
}
$title = elgg_echo($post ? 'lfg:edit' : 'lfg:add');
echo elgg_view_page($title, [
    'content' => elgg_view_form('gamemate/post/save', ['ajax' => true], ['post' => $post]),
    'sidebar' => false, 'filter' => false,
]);
