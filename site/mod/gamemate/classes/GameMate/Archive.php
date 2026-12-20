<?php
namespace GameMate;

final class Archive {
    public const TIMES=[0=>'Không nhắc',60=>'Sau 1 phút',900=>'Sau 15 phút',3600=>'Sau 1 giờ',86400=>'Sau 24 giờ'];
    public const SCOPES=['dm'=>'Tin riêng','group'=>'Nhóm bạn','clan'=>'Quân đoàn'];

    public static function link(string $scope,int $room,string $channel='all'): string {
        return elgg_generate_url('gamemate:archive',compact('scope','room','channel'));
    }

    public static function dispatch(): void {
        Guild::remind();
        $player=elgg_get_logged_in_user_guid();
        if (!$player) return;
        $db=Hub::db();
        $table=Hub::table('saved_messages');
        $now=time();
        $due=$db->fetchAllAssociative("SELECT * FROM $table WHERE player=? AND remind_at>0 AND remind_at<=? LIMIT 30",[$player,$now]);
        foreach ($due as $r) $db->transactional(function($db) use($table,$player,$now,$r){
            if (!$db->update($table,['remind_at'=>0],['id'=>$r['id'],'player'=>$player,'remind_at'=>$r['remind_at']])) return;
            if (!self::resolve($r['scope'],$r['mid'])) return;
            $db->insert(Hub::table('alerts'),['recipient'=>$player,'actor'=>$player,'post_guid'=>$player,'kind'=>'reminder','context_id'=>$r['id'],'created_at'=>$now]);
        });
    }

    public static function change(string $scope,int $mid,string $op,int $seconds): void {
        $player=elgg_get_logged_in_user_guid();
        $table=Hub::table('saved_messages');
        Hub::db()->transactional(function($db) use($table,$player,$scope,$mid,$op,$seconds) {
            $row=$db->fetchAssociative("SELECT * FROM $table WHERE player=? AND scope=? AND mid=? FOR UPDATE",[$player,$scope,$mid]);
            if ($row) $db->delete(Hub::table('alerts'),['recipient'=>$player,'kind'=>'reminder','context_id'=>$row['id']]);
            if ($op==='remove' && $row) {
                $db->delete($table,compact('player','scope','mid'));
                return;
            }
            if (!isset(self::TIMES[$seconds]) || !self::resolve($scope,$mid)) throw new \DomainException('Tin nhắn hoặc thời hạn không hợp lệ.');
            $now=time();
            $due=$seconds?$now+$seconds:0;
            if ($op==='save' && !$row) $db->insert($table,compact('player','scope','mid')+['created_at'=>$now,'remind_at'=>$due]);
            elseif ($op==='timer' && $row) $db->update($table,['remind_at'=>$due],compact('player','scope','mid'));
            else throw new \DomainException('Tin đã được lưu hoặc đã bị gỡ.');
        });
    }

    private static function direct(\ElggMessage $m,int $uid): ?array {
        $from=(int)$m->fromId;
        $to=(int)$m->toId;
        if ($m->owner_guid!=$uid || ($from!==$uid && $to!==$uid) || $m->gm_hidden || $m->gm_recalled) return null;
        $room=$from===$uid?$to:$from;
        return ['id'=>(int)$m->guid,'author'=>$from,'body'=>html_entity_decode(strip_tags($m->description),ENT_QUOTES,'UTF-8'),
            'created_at'=>(int)$m->time_created,'pinned'=>(bool)$m->gm_pin,'room'=>$room,'channel'=>'all'];
    }

    public static function resolve(string $scope,int $mid): ?array {
        $uid=elgg_get_logged_in_user_guid();
        if (!$uid || $mid<=0) return null;
        $db=Hub::db();
        if ($scope==='dm') {
            $m=get_entity($mid);
            if (!$m instanceof \ElggMessage || !($row=self::direct($m,$uid)) || Friends::blocked($uid,$row['room']) || !get_user($row['room'])) return null;
            return $row;
        }
        if ($scope==='group') {
            $row=$db->fetchAssociative('SELECT * FROM '.Hub::table('circle_chat').' WHERE id=?',[$mid]);
            return $row && Spaces::member($row['room'],$uid)?$row+['channel'=>'all','pinned'=>false]:null;
        }
        if ($scope==='clan') {
            $row=$db->fetchAssociative('SELECT t.*,t.clan AS room FROM '.Hub::table('clan_chat').' t WHERE id=? AND recalled=0 AND NOT EXISTS(SELECT 1 FROM '.Hub::table('room_hidden').' h WHERE h.mid=t.id AND h.player=?)',[$mid,$uid]);
            return $row && isset(Social::channels($row['room'],$uid)[$row['channel']])?$row:null;
        }
        return null;
    }

    public static function name(string $scope,int $room,string $channel): string {
        $uid=elgg_get_logged_in_user_guid();
        $db=Hub::db();
        if ($scope==='dm' && $room!==$uid && !Friends::blocked($room,$uid) && ($u=get_user($room)) && !$u->isBanned()) return $u->getDisplayName();
        if ($scope==='group' && Spaces::member($room,$uid)) return (string)$db->fetchOne('SELECT name FROM '.Hub::table('circles').' WHERE id=?',[$room]);
        if ($scope==='clan' && isset(Social::channels($room,$uid)[$channel])) return $db->fetchOne('SELECT name FROM '.Hub::table('clans').' WHERE id=?',[$room]).' · #'.Social::channels($room,$uid)[$channel];
        throw new \Elgg\Exceptions\Http\GatekeeperException('Bạn không có quyền xem hội thoại này.');
    }

    public static function jump(string $scope,array $row): string {
        $room=$row['room'];
        $id=(int)$row['id'];
        if ($scope==='dm') return elgg_generate_url('gamemate:chat',['peer'=>$room]).'#msg-'.$id;
        if ($scope==='clan') return Social::clanUrl($room,$row['channel']).'&before='.($id+1).'#msg-'.$id;
        return elgg_generate_url('gamemate:groups',['room'=>$room,'at'=>$id]).'#group-msg-'.$id;
    }

    public static function search(string $scope,int $room,string $channel,string $q,string $who,int $from,int $until,string $type,int $offset): array {
        self::name($scope,$room,$channel);
        $uid=elgg_get_logged_in_user_guid();
        $db=Hub::db();
        $results=[];
        if ($scope==='dm') {
            $messages=elgg_get_entities(['type'=>'object','subtype'=>'messages','owner_guid'=>$uid,'limit'=>false]);
            foreach ($messages as $m) {
                $r=self::direct($m,$uid);
                if (!$r || $r['room']!==$room || $r['created_at']<$from || $r['created_at']>=$until) continue;
                if ($q!=='' && mb_stripos($r['body'],$q)===false) continue;
                if (($who==='me' && $r['author']!==$uid)||($who==='others' && $r['author']===$uid)) continue;
                if ($type==='pinned' && !$r['pinned']) continue;
                if ($type==='media' && !Media::type('dm',$r['id'])) continue;
                if ($offset-->0) continue;
                $results[]=$r;
                if (count($results)>=13) break;
            }
            return $results;
        }
        $clan=$scope==='clan';
        $table=Hub::table($clan?'clan_chat':'circle_chat');
        $where=$clan?'t.clan=? AND t.channel=? AND t.recalled=0 AND NOT EXISTS (SELECT 1 FROM '.Hub::table('room_hidden').' h WHERE h.mid=t.id AND h.player=?)':'t.room=?';
        $args=$clan?[$room,$channel,$uid]:[$room];
        if ($who==='me'||$who==='others') {
            $where.=$who==='me'?' AND t.author=?':' AND t.author<>?';
            $args[]=$uid;
        }
        if ($type==='pinned') $where.=' AND t.pinned=1';
        if ($type==='media') $where.=" AND EXISTS(SELECT 1 FROM ".Hub::table('media')." f WHERE f.ref=t.id AND f.scope='".($clan?'room':'group')."')";
        return $db->fetchAllAssociative("SELECT t.*,".($clan?'t.clan AS room':"'all' AS channel")." FROM $table t WHERE $where AND t.created_at>=? AND t.created_at<? AND LOCATE(?,t.body)>0 ORDER BY t.id DESC LIMIT 13 OFFSET $offset",array_merge($args,[$from,$until,$q]));
    }
}
