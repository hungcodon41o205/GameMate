<?php
$post = get_entity((int) get_input('guid'));
if (!$post instanceof GameMate\Post || !$post->mine() || !$post->active() || get_input('confirm') !== 'yes') {
    return elgg_error_response(elgg_echo('lfg:denied'));
}
try {
    GameMate\Team::change($post, 'close');
} catch (DomainException $e) {
    return elgg_error_response($e->getMessage());
}
return elgg_ok_response('', elgg_echo('lfg:closed'), elgg_generate_url('gamemate:find'));

