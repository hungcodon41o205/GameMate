<?php
namespace GameMate;

final class Guild {
    const BADGES=['cyan'=>['◆','#65edff'],'violet'=>['✦','#c6a6ff'],'amber'=>['★','#ffcc78'],'green'=>['✚','#7df5bb'],'pink'=>['♥','#ff96c3']];
    public static function audit(int $clan,string $detail): void {
        Hub::db()->insert(Hub::table('audit'),['clan'=>$clan,'actor'=>elgg_get_logged_in_user_guid(),'detail'=>mb_substr($detail,0,400),'created'=>time()]);
    }
    public static function subscribed(string $space,int $uid): bool {
        return (bool)Hub::db()->fetchOne('SELECT 1 FROM '.Hub::table('subscriptions').' WHERE space=? AND player=?',[$space,$uid]);
    }
    public static function reply(array $ctx): void {
        extract($ctx);
        $db=Hub::db();
        $base=substr($space,0,strrpos($space,':'));
        foreach($db->fetchAllAssociative('SELECT * FROM '.Hub::table('subscriptions').' WHERE space=?',[$space]) as $row){
            $to=(int)$row['player'];
            if ($to===$uid || self::subscribed($base,$to) || Friends::blocked($to,$uid)) continue;
            if ($scope==='group' && !Spaces::member($room,$to)) continue;
            if ($scope==='clan' && (!isset(Social::channels($room,$to)[$channel]) || $db->fetchOne('SELECT 1 FROM '.Hub::table('room_hidden').' WHERE mid=? AND player=?',[$root,$to]))) continue;
            if ($scope==='dm' && !elgg_call(ELGG_IGNORE_ACCESS,static function()use($row,$to){
                $m=get_entity($row['root']);
                return $m instanceof \ElggMessage && $m->owner_guid==$to && !$m->gm_hidden && !$m->gm_recalled;
            })) continue;
            Live::notify($to,'reply_'.$scope,$row['root']);
        }
    }
    public static function event(array $ctx,string $op,int $id,string $body,string $when): void {
        extract($ctx);
        $db=Hub::db();
        $agenda=Hub::table('agenda');
        $rsvp=Hub::table('rsvp');
        $manage=$owner || Forum::can($room,$uid,'events');
        if ($op==='plan' && $manage) {
            $d=\DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$when,new \DateTimeZone('Asia/Ho_Chi_Minh'));
            if (!$d || $d->format('Y-m-d\TH:i')!==$when || $d->getTimestamp()<=time() || trim($body)==='' || mb_strlen($body)>120)
                throw new \DomainException('Nhập tên sự kiện và chọn giờ trong tương lai.');
            $db->insert($agenda,['clan'=>$room,'title'=>$body,'author'=>$uid,'starts'=>$d->getTimestamp()]);
            self::audit($room,'Lên lịch · '.$body.' · '.$d->format('H:i d/m/Y'));
            return;
        }
        $event=$db->fetchAssociative("SELECT * FROM $agenda WHERE clan=? AND id=? FOR UPDATE",[$room,$id]);
        if (!$event || $event['cancelled'] || $event['starts']<=time()) throw new \DomainException('Sự kiện không còn mở.');
        $key=['meeting'=>$id,'player'=>$uid];
        if ($op==='cancel' && $manage) {
            $db->update($agenda,['cancelled'=>1],['id'=>$id]);
            self::audit($room,'Hủy sự kiện · '.$event['title']);
            foreach($db->fetchFirstColumn("SELECT player FROM $rsvp WHERE meeting=?",[$id]) as $to)
                if (Social::channels($room,$to)) Live::notify($to,'guild_cancel',$room);
        } elseif ($op==='join') {
            if (!$db->fetchOne("SELECT 1 FROM $rsvp WHERE meeting=? AND player=?",[$id,$uid])) $db->insert($rsvp,$key);
        } elseif ($op==='leave') $db->delete($rsvp,$key);
        else throw new \DomainException('Bạn không có quyền quản lý sự kiện.');
    }
    public static function remind(): void {
        $uid=elgg_get_logged_in_user_guid();
        if (!$uid) return;
        $db=Hub::db();
        $r=Hub::table('rsvp');
        $a=Hub::table('agenda');
        $m=Hub::table('clan_members');
        $now=time();
        $db->transactional(function()use($db,$uid,$r,$a,$m,$now){
            foreach($db->fetchAllAssociative("SELECT a.id,a.clan FROM $r r JOIN $a a ON a.id=r.meeting JOIN $m m ON m.clan=a.clan AND m.player=r.player WHERE r.player=? AND r.reminded=0 AND a.cancelled=0 AND a.starts>? AND a.starts<=? FOR UPDATE",[$uid,$now,$now+900]) as $row){
                if ($db->update($r,['reminded'=>1],['meeting'=>$row['id'],'player'=>$uid,'reminded'=>0]))
                    $db->insert(Hub::table('alerts'),['recipient'=>$uid,'actor'=>$uid,'kind'=>'guild_due','context_id'=>$row['clan'],'post_guid'=>$uid,'created_at'=>$now]);
            }
        });
    }
}
