<?php
use GameMate\Hub;
use GameMate\Recruitment;
use GameMate\Media;
try {
    $op=Recruitment::input('op');
    $uid=elgg_get_logged_in_user_guid();
    $id=(int)get_input('id');
    if ($op==='open') {
        $table=Hub::table('alerts');
        $row=Hub::db()->fetchAssociative("SELECT * FROM $table WHERE id=? AND recipient=?",[$id,$uid]);
        if (!$row) throw new DomainException('Không tìm thấy thông báo.');
        Hub::db()->update($table,['seen'=>1],['recipient'=>$uid,'id'=>$id]);
        $url=GameMate\Live::link($row)?:elgg_generate_url('gamemate:hub',['tab'=>'alerts']);
    } elseif ($op==='cover') {
        if (!Media::attached()) throw new DomainException('Chọn ảnh bìa.');
        Media::store('cover',$uid);
        $url=elgg_get_logged_in_user_entity()->getURL();
    } else {
        $url=GameMate\Conversation::change($id,(int)get_input('room'),$op,Recruitment::input('body'));
    }
    return elgg_ok_response('','',$url);
} catch (DomainException|InvalidArgumentException $e) {
    return elgg_error_response($e->getMessage());
}
