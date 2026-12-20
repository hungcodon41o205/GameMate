<?php
use GameMate\Spaces;
use GameMate\Recruitment;
$op=Recruitment::input('op');
$id=(int)get_input('ref');
$text=Recruitment::input('body');
try {
    if ($op==='channel') {
        $url=Spaces::channel($id,(int)get_input('channel_id'),$text,Recruitment::input('tier'),get_input('locked')==='yes');
    } elseif (in_array($op,['report','hide','restore','dismiss'],true)) {
        Spaces::report($id,$op,$text);
        $url=$op==='report'?GameMate\WallMarks::url(GameMate\Hub::db()->fetchAssociative('SELECT * FROM '.GameMate\Hub::table('wall').' WHERE id=?',[$id])):elgg_generate_url('gamemate:review');
    } else {
        $room=Spaces::group($op,$id,$text,(array)get_input('players',[]));
        $url=elgg_generate_url('gamemate:groups',['room'=>$room]).'#latest';
    }
    return elgg_ok_response('',$op==='report'?'Đã gửi báo cáo cho quản trị viên.':'',$url);
} catch (Doctrine\DBAL\Exception\UniqueConstraintViolationException $e) {
    return elgg_error_response('Tên kênh đã tồn tại hoặc bạn đã báo cáo nội dung này.');
} catch (DomainException|InvalidArgumentException $e) {
    return elgg_error_response($e->getMessage());
}
