<?php
use GameMate\Preferences;
use GameMate\Recruitment;
use GameMate\Hub;
try {
    $op=Recruitment::input('op');
    if ($op==='seen') {
        $topic=Recruitment::input('topic');
        $kinds=Preferences::kinds($topic);
        if (!$kinds) throw new DomainException('Loại thông báo không hợp lệ.');
        Hub::db()->executeStatement('UPDATE '.Hub::table('alerts').' SET seen=1 WHERE recipient=? AND kind IN ('.implode(',',array_fill(0,count($kinds),'?')).')',array_merge([elgg_get_logged_in_user_guid()],$kinds));
        return elgg_ok_response('','Đã đọc mục này.',elgg_generate_url('gamemate:hub',['tab'=>'alerts','topic'=>$topic]));
    }
    if ($op==='reset') {
        $p=Preferences::get(elgg_get_logged_in_user_guid());
        Preferences::save('online','','',$p['audience'],0,explode(',',$p['muted']));
    } elseif ($op==='save') {
        $duration=Recruitment::input('duration');
        $seconds=$duration==='keep'?0:(ctype_digit($duration)?(int)$duration:-1);
        Preferences::save(Recruitment::input('mode'),Recruitment::input('game'),Recruitment::input('note'),Recruitment::input('audience'),$seconds,(array)get_input('muted',[]),$duration==='keep');
    } else throw new DomainException('Thao tác không hợp lệ.');
    return elgg_ok_response('','Đã lưu tùy chọn.',elgg_generate_url('gamemate:preferences'));
} catch (DomainException|InvalidArgumentException $e) {
    return elgg_error_response($e->getMessage());
}
