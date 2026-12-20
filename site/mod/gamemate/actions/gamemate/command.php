<?php
use GameMate\Recruitment as R;
try{
    $op=R::input('op');
    if ($op==='ban' && R::input('confirm')!=='yes') throw new DomainException('Hãy xác nhận lệnh cấm.');
    $url=GameMate\Command::run((int)get_input('clan'),$op,(int)get_input('target'),R::input('body'),(int)get_input('seconds'),(int)get_input('quota'));
    return elgg_ok_response('','Đã cập nhật',$url);
}catch(DomainException|InvalidArgumentException $ex){return elgg_error_response($ex->getMessage());}
