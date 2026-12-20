<?php
use GameMate\Recruitment as R;
try {
    $op=R::input('op');
    $url=GameMate\Library::change(R::input('scope'),(int)get_input('mid'),$op,R::input('to'));
    return elgg_ok_response('',$op==='forward'?'Đã chuyển tiếp':'Đã cập nhật',$url);
} catch (DomainException|InvalidArgumentException $e) {
    return elgg_error_response($e->getMessage());
}
