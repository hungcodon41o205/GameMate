<?php
namespace GameMate;

final class Conversation {
    public static function change(int $id,int $room,string $op,string $body): string {
        if (!in_array($op,['edit','recall','hide','pin'],true)) throw new \DomainException('Thao tác không hợp lệ.');
        if ($op==='edit' && ($body==='' || mb_strlen($body)>2000)) throw new \DomainException('Nội dung từ 1 đến 2.000 ký tự.');
        $uid=elgg_get_logged_in_user_guid();
        $db=Hub::db();
        return $db->transactional(function() use($db,$id,$room,$uid,$op,$body){
            if ($room) {
                $chat=Hub::table('clan_chat');
                $members=Hub::table('clan_members');
                $groups=Hub::table('clans');
                $row=$db->fetchAssociative("SELECT t.*,c.owner,m.deputy FROM $chat t JOIN $members m ON m.clan=t.clan AND m.player=? JOIN $groups c ON c.id=t.clan WHERE t.clan=? AND t.id=? FOR UPDATE",[$uid,$room,$id]);
                if (!$row || !isset(Social::channels($room,$uid)[$row['channel']])) throw new \DomainException('Không có quyền xem tin này.');
                if ($op==='edit' && !Spaces::writable($room,$uid,$row['channel'])) throw new \DomainException('Kênh chỉ đọc.');
                $where=['id'=>$id,'clan'=>$room];
                if ($op==='hide') {
                    $db->executeStatement('INSERT IGNORE INTO '.Hub::table('room_hidden').' (player,mid) VALUES(?,?)',[$uid,$id]);
                } elseif ($row['recalled']) throw new \DomainException('Tin đã được thu hồi.');
                elseif ($op==='pin' && ((int)$row['owner']===$uid || $row['deputy'])) {
                    $db->update($chat,['pinned'=>(int)!$row['pinned']],$where);
                    Guild::audit($room,($row['pinned']?'Bỏ ghim':'Ghim').' tin #'.$id);
                } elseif ($op==='edit' && (int)$row['author']===$uid) {
                    $db->update($chat,['body'=>$body,'edited'=>1],$where);
                    $db->update($chat,['quote'=>mb_substr($body,0,200)],['clan'=>$room,'parent_id'=>$id,'recalled'=>0]);
                } elseif ($op==='recall' && (int)$row['author']===$uid) {
                    $db->update($chat,['body'=>'Tin nhắn đã thu hồi','quote'=>'','recalled'=>1,'pinned'=>0],$where);
                    $db->update($chat,['quote'=>'Tin nhắn đã thu hồi'],['clan'=>$room,'parent_id'=>$id,'recalled'=>0]);
                    $db->delete(Hub::table('media'),['scope'=>'room','ref'=>$id]);
                } else throw new \DomainException('Bạn không có quyền thực hiện thao tác này.');
                return Social::clanUrl($room,$row['channel']);
            }
            $m=get_entity($id);
            if (!$m instanceof \ElggMessage || (int)$m->owner_guid!==$uid || $m->gm_hidden) throw new \DomainException('Không tìm thấy tin của bạn.');
            $out=(int)$m->fromId===$uid;
            $peer=(int)($out?$m->toId:$m->fromId);
            if ($op==='hide') {
                if (!$m->delete(true,true)) throw new \DomainException('Không thể xóa bản tin của bạn.');
                $db->delete(Hub::table('media'),['scope'=>'dm','ref'=>$id]);
            } elseif ($m->gm_recalled) throw new \DomainException('Tin đã được thu hồi.');
            elseif ($op==='pin') {
                $m->gm_pin=(int)!$m->gm_pin;
                $m->save();
            } elseif ($out && $m->gm_inbox) {
                elgg_call(ELGG_IGNORE_ACCESS,function() use($m,$peer,$uid,$body,$op,$db){
                    $copies=[$m];
                    $copy=get_entity((int)$m->gm_inbox);
                    if ($copy instanceof \ElggMessage && (int)$copy->owner_guid===$peer && (int)$copy->fromId===$uid && (int)$copy->toId===$peer) $copies[]=$copy;
                    $text=$op==='edit'?$body:'Tin nhắn đã thu hồi';
                    foreach ($copies as $message) {
                        $message->description=$text;
                        $message->title=elgg_get_excerpt($text,55);
                        if ($op==='edit') $message->gm_edited=1;
                        else {
                            $message->gm_recalled=1;
                            $message->gm_quote='';
                            $message->gm_pin=0;
                            $db->delete(Hub::table('media'),['scope'=>'dm','ref'=>$message->guid]);
                        }
                        $message->save();
                    }
                    foreach (elgg_get_entities(['type'=>'object','subtype'=>'messages','owner_guids'=>[$uid,$peer],'limit'=>false,'metadata_name_value_pairs'=>['gm_parent'=>$m->gm_inbox]]) as $reply) {
                        if ($reply->gm_recalled) continue;
                        $reply->gm_quote=mb_substr($text,0,200);
                        $reply->save();
                    }
                });
            } else throw new \DomainException('Chỉ có thể sửa hoặc thu hồi tin do bạn gửi trong GameMate.');
            return elgg_generate_url('gamemate:chat',['peer'=>$peer]);
        });
    }
}
