<?php
use GameMate\Hub;
use GameMate\Social;
use GameMate\Recruitment;
try {
    $op=Recruitment::input('op');
    $text=Recruitment::input('body');
    $id=(int)get_input('target');
    $uid=elgg_get_logged_in_user_guid();
    if (in_array($op,['chat','alias','seen'],true)) {
        if (GameMate\Friends::blocked($uid,$id)) throw new DomainException('Không thể liên hệ với tài khoản này.');
        $player=get_user($id);
        if (!$player || $player->isBanned() || $uid===$id) throw new DomainException('Chọn người nhận hợp lệ.');
        $url=elgg_generate_url('gamemate:chat',['peer'=>$id]);
        if ($op==='seen') {
            $message=get_entity((int)get_input('mid'));
            if (!$message instanceof ElggMessage || (int)$message->owner_guid!==$uid || (int)$message->fromId!==$id || (int)$message->toId!==$uid) throw new DomainException('Tin nhắn không hợp lệ.');
            Hub::db()->update(Hub::table('alerts'),['seen'=>1],['recipient'=>$uid,'kind'=>'dm','context_id'=>$message->guid]);
            $message->readYet=1;
            $message->save();
        } elseif ($op==='alias') {
            if (mb_strlen($text)>32) throw new DomainException('Biệt danh tối đa 32 ký tự.');
            $table=Hub::table('aliases');
            if ($text==='') Hub::db()->delete($table,['owner'=>$uid,'player'=>$id]);
            else Hub::db()->executeStatement("INSERT INTO $table(owner,player,nickname) VALUES(?,?,?) ON DUPLICATE KEY UPDATE nickname=VALUES(nickname)",[$uid,$id,$text]);
        } else {
            GameMate\Direct::send($id,$text,(int)get_input('reply'));
        }
    } else {
        $game=Recruitment::input('game');
        Social::wall($game,$op,$id,$text,(int)get_input('player'),Recruitment::input('tier'),(int)get_input('reply'),Recruitment::input('channel')?:'all');
        $url=Social::url($game);
        if (in_array($op,['join','withdraw'],true)) $url.='#clan-'.$id;
        if ($op==='reply') $url=Social::url($game,['thread'=>$id,'focus'=>1]).'#thread-'.$id;
        if (in_array($op,['tier','kick','promote','demote','clan_chat','settings','approve','reject'],true)) $url=Social::clanUrl($id,$op==='clan_chat'?(Recruitment::input('channel')?:'all'):'all').(in_array($op,['tier','kick','promote','demote','approve','reject'],true)?'#roster':'');
    }
    return elgg_ok_response('', '', $url);
} catch (Doctrine\DBAL\Exception\UniqueConstraintViolationException $e) {
    return elgg_error_response('Tên quân đoàn hoặc thành viên đã tồn tại.');
} catch (DomainException|InvalidArgumentException $e) {
    return elgg_error_response($e->getMessage());
}
