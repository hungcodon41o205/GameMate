<?php
use GameMate\Archive;
use GameMate\Recruitment;
try {
    $op=Recruitment::input('op');
    $mid=(int)get_input('mid');
    $seconds=Recruitment::input('seconds');
    Archive::change(Recruitment::input('scope'),$mid,$op,ctype_digit($seconds)?(int)$seconds:-1);
    return elgg_ok_response('',['save'=>'Đã lưu riêng','timer'=>'Đã cập nhật lời nhắc','remove'=>'Đã bỏ lưu'][$op],elgg_generate_url('gamemate:archive'));
} catch (DomainException|InvalidArgumentException $e) {
    return elgg_error_response($e->getMessage());
}
