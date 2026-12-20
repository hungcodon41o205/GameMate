<?php
use GameMate\Recruitment;
try {
    $op=Recruitment::input('op');
    $url=GameMate\Invites::change($op,Recruitment::input('scope'),(int)get_input('ref'),(int)get_input('target'),(int)get_input('key'),Recruitment::input('role'));
    return elgg_ok_response('',['send'=>'Đã gửi lời mời','accept'=>'Đã tham gia','revoke'=>'Đã thu hồi','reject'=>'Đã từ chối'][$op],$url);
} catch (DomainException|InvalidArgumentException $e) {
    return elgg_error_response($e->getMessage());
}
