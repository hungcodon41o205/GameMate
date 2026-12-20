<?php
use GameMate\Friends;
use GameMate\Recruitment;
try {
    $target=(int)get_input('target');
    $op=Recruitment::input('op');
    Friends::change($target,$op);
    $tab=match($op) {
        'invite'=>'sent','block'=>'blocked','decline'=>'received','accept'=>'friends',default=>'discover',
    };
    $messages=['block'=>'Đã chặn liên hệ.','unblock'=>'Đã bỏ chặn.','remove'=>'Đã hủy kết bạn.','accept'=>'Hai bạn đã kết bạn.','decline'=>'Đã từ chối lời mời.','cancel'=>'Đã rút lời mời.','invite'=>'Đã gửi lời mời.'];
    return elgg_ok_response('',$messages[$op],elgg_generate_url('gamemate:friends',['tab'=>$tab]));
} catch (DomainException|InvalidArgumentException $e) {
    return elgg_error_response($e->getMessage());
}
