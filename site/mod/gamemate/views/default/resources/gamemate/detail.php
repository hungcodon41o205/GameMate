<?php
$post = elgg_entity_gatekeeper((int) $vars['guid'], 'object', 'gm_post');
$content = elgg_view('gamemate/post', ['post' => $post, 'detail' => true]);
if ($post->gm_state !== 'cancelled') {
    $content .= elgg_view('gamemate/lineup',['post'=>$post]);
    $content .= elgg_view('gamemate/team', ['post' => $post]);
    if ($post->mine() && $post->starts_at > time()) {
        $content .= elgg_view_form('gamemate/hub',[],['op'=>'cancel','guid'=>$post->guid]);
    }
}
if ($post->mine() && $post->active()) {
    $content .= elgg_view_form('gamemate/post/close', [], ['post' => $post]);
}
$content .= elgg_view('gamemate/reviews', ['post'=>$post]);
echo elgg_view_page(elgg_echo('lfg:detail'), ['content' => $content, 'sidebar' => false, 'filter' => false]);

