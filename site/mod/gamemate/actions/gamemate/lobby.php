<?php
use GameMate\Lobby;
use GameMate\Recruitment;
$post=get_entity((int)get_input('post'));
if (!$post instanceof GameMate\Post || !Lobby::allowed($post)) return elgg_error_response('Bạn không thuộc đội này.');
try {
    Lobby::update($post,Recruitment::input('op'),Recruitment::input('role'));
    return elgg_ok_response('','',elgg_generate_url('gamemate:lobby',['guid'=>$post->guid]));
} catch (DomainException|InvalidArgumentException $e) {
    return elgg_error_response($e->getMessage());
}
