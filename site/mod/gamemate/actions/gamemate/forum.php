<?php
use GameMate\Forum;
use GameMate\Recruitment as R;
$params=['scope'=>R::input('scope'),'room'=>(int)get_input('room'),'channel'=>R::input('channel'),'root'=>(int)get_input('root')];
try {
    $values=get_input('items',[]);
    if (!is_array($values) || array_filter($values,fn($v)=>!is_string($v))) throw new DomainException('Dữ liệu không hợp lệ.');
    Forum::run($params,R::input('op'),(int)get_input('id'),R::input('body'),$values,(int)get_input('choice',-1),R::input('extra'));
    $url=elgg_generate_url('gamemate:forum',$params);
    if (!$params['root'] && in_array(R::input('op'),['subscribe','unsubscribe'],true)) $url=Forum::context(...$params)['back'];
    return elgg_ok_response('','Đã cập nhật',$url);
} catch (DomainException|InvalidArgumentException $e) {
    return elgg_error_response($e->getMessage());
}
