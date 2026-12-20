<?php
namespace GameMate;

final class Arena {
    public const TRACK=[10=>[25,''],30=>[45,''],60=>[60,'aurora'],100=>[85,''],160=>[120,''],250=>[180,'mythic']];

    private static function check(bool $ok,string $reason='Thao tác không hợp lệ.'): void {
        if (!$ok) throw new \DomainException($reason);
    }

    public static function season(int $uid,int $now): array {
        $date=(new \DateTimeImmutable('@'.$now))->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'));
        $start=$date->modify('first day of this month')->setTime(0,0);
        $end=$start->modify('+1 month');
        $xp=(int)Hub::db()->fetchOne('SELECT SUM(xp) FROM '.Hub::table('rewards').' WHERE player=? AND created_at>=? AND created_at<?',[$uid,$start->getTimestamp(),$end->getTimestamp()]);
        return ['key'=>$start->format('Y-m'),'xp'=>$xp,'end'=>$end->format('d/m/Y'),'label'=>$date->format('m/Y')];
    }

    public static function claim(string $month,int $level): void {
        $player=elgg_get_logged_in_user_guid();
        Hub::db()->transactional(function($db) use($month,$level,$player) {
            $db->fetchOne('SELECT guid FROM '._elgg_services()->db->prefix.'entities WHERE guid=? FOR UPDATE',[$player]);
            $now=time();
            $season=self::season($player,$now);
            self::check($season['key']===$month && isset(self::TRACK[$level]) && $season['xp']>=$level,'Chưa đạt mốc hoặc mùa đã kết thúc.');
            $code="pass:$month:$level";
            $rows=Rewards::inventory($player)['rows'];
            self::check(!isset($rows[$code]),'Bạn đã nhận mốc này.');
            [$coins,$item]=self::TRACK[$level];
            $base=['player'=>$player,'created_at'=>$now];
            $db->insert(Hub::table('rewards'),$base+compact('code','coins'));
            if ($item && !isset($rows[$item])) $db->insert(Hub::table('rewards'),$base+['code'=>$item]);
        });
    }

    public static function publish(string $game,string $body,bool $clip,int $slots,int $starts,string $rules): int {
        self::check(isset(Profiles::games()[$game]) && trim($body)!=='' && mb_strlen($body)<=120,'Kiểm tra game và tiêu đề.');
        if ($clip) self::check(Media::attached(),'Chọn video Highlight.');
        else self::check(in_array($slots,[2,4,8],true) && $starts>time() && mb_strlen($rules)<=500,'Chọn ngày giờ tương lai và số đội hợp lệ.');
        return Hub::db()->transactional(function($db) use($game,$body,$clip,$slots,$starts,$rules) {
            $db->insert(Hub::table('wall'),compact('game','body')+['author'=>elgg_get_logged_in_user_guid(),'created_at'=>time()]);
            $entry=(int)$db->lastInsertId();
            if ($clip) Media::store('clip',$entry);
            else $db->insert(Hub::table('cups'),compact('entry','slots','starts','rules')+['bracket'=>'[]']);
            return $entry;
        });
    }

    public static function removeClip(int $entry): void {
        Hub::db()->transactional(function($db) use($entry) {
            $wall=Hub::table('wall');
            $row=$db->fetchAssociative("SELECT author,moderated FROM $wall WHERE id=? FOR UPDATE",[$entry]);
            self::check($row && !$row['moderated'] && $row['author']==elgg_get_logged_in_user_guid() && Media::type('clip',$entry),'Chỉ tác giả được gỡ video đang hiển thị.');
            $db->delete(Hub::table('media'),['scope'=>'clip','ref'=>$entry]);
            $db->delete(Hub::table('clip_votes'),compact('entry'));
            $db->update($wall,['body'=>'[Tác giả đã gỡ video]'],['id'=>$entry]);
        });
    }

    public static function vote(int $entry,bool $add): void {
        $player=elgg_get_logged_in_user_guid();
        Hub::db()->transactional(function($db) use($entry,$player,$add) {
            $author=(int)$db->fetchOne('SELECT author FROM '.Hub::table('wall').' WHERE id=? AND moderated=0 FOR UPDATE',[$entry]);
            self::check($author && $author!==$player && Media::type('clip',$entry) && (!$add || !Friends::blocked($author,$player)),'Không thể bình chọn video này.');
            $table=Hub::table('clip_votes');
            if ($add) $db->executeStatement("INSERT INTO $table(entry,player) VALUES(?,?) ON DUPLICATE KEY UPDATE player=VALUES(player)",[$entry,$player]);
            else $db->delete($table,compact('entry','player'));
        });
    }

    public static function get(int $entry,bool $lock=false): array {
        $wall=Hub::table('wall');
        $cups=Hub::table('cups');
        $cup=Hub::db()->fetchAssociative("SELECT w.*,c.* FROM $cups c JOIN $wall w ON w.id=c.entry WHERE c.entry=? AND w.moderated=0".($lock?' FOR UPDATE':''),[$entry]);
        self::check((bool)$cup,'Giải đấu không còn hiển thị.');
        $cup['teams']=Hub::db()->fetchAllAssociativeIndexed('SELECT captain,name,roster FROM '.Hub::table('squads').' WHERE entry=? ORDER BY name',[$entry]);
        $cup['rounds']=json_decode($cup['bracket'],true,512,JSON_THROW_ON_ERROR);
        return $cup;
    }

    public static function change(int $entry,string $op,array $v): void {
        Hub::db()->transactional(function($db) use($entry,$op,$v) {
            $cup=self::get($entry,true);
            $captain=elgg_get_logged_in_user_guid();
            $teams=$cup['teams'];
            $rounds=$cup['rounds'];
            $state=$cup['state'];
            $table=Hub::table('squads');
            $open=$state==='open';
            if ($op==='join') {
                $name=trim($v['name']);
                $roster=trim($v['roster']);
                self::check($open && time()<$cup['starts'] && count($teams)<$cup['slots'] && !isset($teams[$captain]),'Đã hết hạn, đủ đội hoặc bạn đã đăng ký.');
                self::check($name!=='' && mb_strlen($name)<=48 && $roster!=='' && mb_strlen($roster)<=350,'Điền tên và danh sách thành viên.');
                $db->insert($table,compact('entry','captain','name','roster'));
                Live::notify((int)$cup['author'],'cup_join',$entry);
                return;
            }
            if ($op==='leave') {
                self::check($open && isset($teams[$captain]));
                $db->delete($table,compact('entry','captain'));
                return;
            }
            self::check($captain===(int)$cup['author'] && in_array($state,['open','playing'],true),'Chỉ ban tổ chức được quản lý giải đang mở.');
            if ($op==='start') {
                self::check($open && count($teams)==$cup['slots'],'Chưa đủ đội để chia cặp.');
                $keys=array_keys($teams);
                shuffle($keys);
                $rounds[]=array_chunk($keys,2);
                $state='playing';
            } elseif ($op==='score') {
                $r=count($rounds)-1;
                $m=$v['match'];
                self::check($state==='playing' && $v['round']===$r && isset($rounds[$r][$m]) && count($rounds[$r][$m])===2,'Trận đã chốt hoặc không tồn tại.');
                $x=$v['left'];$y=$v['right'];
                self::check($x>=0 && $y>=0 && $x<=99 && $y<=99 && $x!==$y,'Tỷ số từ 0 đến 99, không được hòa.');
                $rounds[$r][$m][]=$x;
                $rounds[$r][$m][]=$y;
                $winners=[];
                foreach ($rounds[$r] as $pair) if (count($pair)===4) $winners[]=$pair[$pair[2]>$pair[3]?0:1];
                if (count($winners)===count($rounds[$r])) {
                    if (count($winners)===1) $state='finished';
                    else $rounds[]=array_chunk($winners,2);
                }
            } elseif ($op==='cancel') $state='cancelled';
            else throw new \DomainException('Thao tác không hợp lệ.');
            $db->update(Hub::table('cups'),['state'=>$state,'bracket'=>json_encode($rounds)],compact('entry'));
            foreach (array_keys($teams) as $to) Live::notify((int)$to,'cup_update',$entry);
        });
    }
}
