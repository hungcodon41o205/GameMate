<?php
use GameMate\Hub;
use GameMate\Lobby;
$p=get_entity((int)get_input('post'));
$body=GameMate\Recruitment::input('body');
if (!$p instanceof GameMate\Post || !Lobby::allowed($p)) return elgg_error_response('Bạn không thuộc phòng này.');
if (get_input('mode')==='pin') {
    if (!$p->mine() || mb_strlen($body)>500) return elgg_error_response('Chỉ chủ đội được ghim chiến thuật tối đa 500 ký tự.');
    $table=Hub::table('tactics');
    Hub::db()->executeStatement("INSERT INTO $table (post,body) VALUES (?,?) ON DUPLICATE KEY UPDATE body=VALUES(body)",[$p->guid,$body]);
    return elgg_ok_response(['tactic'=>$body]);
}
if (trim($body)==='' || mb_strlen($body)>500) return elgg_error_response('Nhập từ 1 đến 500 ký tự.');
Hub::db()->insert(Hub::table('lobby_chat'),['post'=>$p->guid,'author'=>elgg_get_logged_in_user_guid(),'body'=>$body,'created_at'=>time()]);
return elgg_ok_response(['chat'=>Lobby::messages($p)]);
