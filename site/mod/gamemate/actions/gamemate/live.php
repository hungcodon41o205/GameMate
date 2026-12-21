<?php
use GameMate\Hub;
$db=Hub::db();
$table=Hub::table('presence');
$uid=elgg_get_logged_in_user_guid();
$peer=(int)get_input('peer');
if (get_input('voice')) {
    return elgg_ok_response(require __DIR__.'/voice-handler.php');
}
if (random_int(1,100)===1) $db->executeStatement('DELETE FROM '.Hub::table('voice').' WHERE expires<=?',[time()]);
$ring=$db->fetchOne('SELECT id FROM '.Hub::table('voice').' WHERE callee=? AND answer IS NULL AND expires>? LIMIT 1',[$uid,time()]);
$clan=(int)get_input('clan');
$tier=GameMate\Recruitment::input('channel')?:'all';
if ($clan && !isset(GameMate\Social::channels($clan,$uid)[$tier])) return elgg_error_response('Không có quyền.');
$circle=(int)get_input('circle');
if ($circle && !GameMate\Spaces::member($circle,$uid)) return elgg_ok_response(['group'=>['denied'=>true]]);
$channel=$circle?"g$circle":($clan?"c$clan:$tier":($peer?"u$peer":''));
$now=time();
$typing=$channel && get_input('typing')==='1';
$db->executeStatement("INSERT INTO $table(player,active,typing,until_time) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE active=VALUES(active),until_time=IF(VALUES(typing)<>'' OR typing=?,VALUES(until_time),until_time),typing=IF(VALUES(typing)<>'' OR typing=?,VALUES(typing),typing)",[$uid,$now,$typing?$channel:'',$typing?$now+5:0,$channel,$channel]);
$ids=array_slice(array_unique(array_filter(array_map('intval',explode(',',(string)get_input('ids'))))),0,150);
$blocked=$db->fetchFirstColumn("SELECT IF(guid_one=?,guid_two,guid_one) FROM "._elgg_services()->db->prefix."entity_relationships WHERE relationship='gm_block' AND (guid_one=? OR guid_two=?)",[$uid,$uid,$uid]);
$ids=array_diff($ids,$blocked);
if ($peer && in_array($peer,$blocked)) $peer=0;
$presence=GameMate\Preferences::visible($ids,$uid);
$online=array_keys($presence);
$names=[];
if ($circle) {
    $members=Hub::table('circle_members');
    $writers=$db->fetchFirstColumn("SELECT p.player FROM $table p JOIN $members m ON m.player=p.player AND m.room=? WHERE p.typing=? AND p.until_time>? AND p.player<>? LIMIT 3",[$circle,$channel,$now,$uid]);
    foreach(array_keys(GameMate\Preferences::visible(array_diff($writers,$blocked),$uid)) as $player) $names[]=get_user($player)?->getDisplayName();
} elseif ($clan) {
    $members=Hub::table('clan_members');
    $writers=$db->fetchFirstColumn("SELECT p.player FROM $table p JOIN $members m ON m.player=p.player AND m.clan=? WHERE p.typing=? AND p.until_time>? AND p.player<>? LIMIT 3",[$clan,$channel,$now,$uid]);
    foreach (array_keys(GameMate\Preferences::visible($writers,$uid)) as $player) $names[]=get_user($player)?->getDisplayName();
} elseif ($peer && GameMate\Preferences::visible([$peer],$uid) && $db->fetchOne("SELECT player FROM $table WHERE player=? AND typing=? AND until_time>?",[$peer,"u$uid",$now])) $names[]='Bạn trò chuyện';
$version=null;
if ($lobby=(int)get_input('lobby')) {
    $post=get_entity($lobby);
    if ($post instanceof GameMate\Post && GameMate\Lobby::allowed($post)) {
        $state=GameMate\Lobby::state($post);
        $tactic=(string)$db->fetchOne('SELECT body FROM '.Hub::table('tactics').' WHERE post=?',[$lobby]);
        $chat=GameMate\Lobby::messages($post,(int)get_input('last'));
        $version=md5(json_encode([$state,$state['deadline']<=time()]));
    } else $version='denied';
}
$group=null;
if ($circle=(int)get_input('circle')) {
    if (!GameMate\Spaces::member($circle,$uid)) $group=['denied'=>true];
    else {
        $messages=Hub::table('circle_chat');
        $snapshot=$db->fetchAllAssociative("SELECT id,room,pinned FROM $messages WHERE room=? ORDER BY id DESC LIMIT 100",[$circle]);
        $rx=GameMate\ChatMarks::batch('group',$circle,'all',$snapshot);
        $stamp=md5(json_encode([$snapshot,$rx]));
        if ($stamp!==get_input('stamp')) {
            $rows=$db->fetchAllAssociative("SELECT * FROM $messages WHERE room=? ORDER BY id DESC LIMIT 100",[$circle]);
            $group=['stamp'=>$stamp,'last'=>$rows[0]['id']??0,'html'=>elgg_view('gamemate/group-log',compact('rows','rx'))];
        }
    }
}
return elgg_ok_response(['ring'=>$ring?:null,'presence'=>$presence,'group'=>$group,'tactic'=>$tactic??null,'chat'=>$chat??null,'version'=>$version,'online'=>$online,'typing'=>$names,'unread'=>Hub::unread()]);
