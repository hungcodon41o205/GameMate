<?php
use GameMate\Recruitment;
use GameMate\Team;

$post = get_entity((int) get_input('guid'));
if (!$post instanceof GameMate\Post) return elgg_error_response(elgg_echo('team:denied'));
try {
    $op = Recruitment::input('op');
    if (!in_array($op, ['quick','apply','withdraw','accept','reject','leave','remove'], true)) {
        throw new DomainException(elgg_echo('team:denied'));
    }
    if (in_array($op, ['remove','leave','reject'], true) && get_input('confirm') !== 'yes') {
        throw new DomainException(elgg_echo('team:confirm'));
    }
    Team::change($post, $op, (int) get_input('target'), Recruitment::input('position'), Recruitment::input('note'));
} catch (DomainException|InvalidArgumentException $e) {
    return elgg_error_response($e->getMessage(), $post->link());
}
if ($op==='quick') return elgg_ok_response('','Đã vào đội',elgg_generate_url('gamemate:lobby',['guid'=>$post->guid]));
return elgg_ok_response('', elgg_echo('team:ok:' . $op), $post->link());
