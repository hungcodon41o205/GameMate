<?php
namespace GameMate;

final class Activity {
    public static function date(int $ts): string {
        return (new \DateTimeImmutable('@'.$ts))->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'))->format('H:i · d/m/Y');
    }

    public static function create(string $game,string $mode,string $body,int $deadline,array $choices,int $capacity): int {
        $uid=elgg_get_logged_in_user_guid();
        $now=time();
        $body=trim($body);
        if (!$uid || !isset(Profiles::games()[$game]) || !in_array($mode,['poll','event'],true)
            || $body==='' || mb_strlen($body)>300 || $deadline<=$now || $deadline>$now+366*86400) {
            throw new \DomainException('Kiểm tra nội dung và chọn thời gian trong 12 tháng tới.');
        }
        if ($mode==='poll') {
            $choices=array_values(array_filter(array_map('trim',$choices),fn($s)=>$s!==''));
            if (count($choices)<2 || count($choices)>5 || count(array_unique(array_map(fn($s)=>mb_strtolower($s),$choices)))!==count($choices)
                || max(array_map('mb_strlen',$choices))>70) throw new \DomainException('Cần 2–5 phương án khác nhau, mỗi phương án tối đa 70 ký tự.');
            $capacity=0;
        } else {
            $choices=[];
            if ($capacity<2 || $capacity>100) throw new \DomainException('Sự kiện cần 2–100 chỗ, tính cả người tổ chức.');
        }
        return Hub::db()->transactional(function($db) use($game,$uid,$body,$now,$mode,$deadline,$choices,$capacity) {
            $db->insert(Hub::table('wall'),compact('game','body')+['author'=>$uid,'created_at'=>$now]);
            $entry=(int)$db->lastInsertId();
            $db->insert(Hub::table('activities'),compact('entry','mode','deadline','capacity')+['choices'=>json_encode($choices,JSON_THROW_ON_ERROR)]);
            if ($mode==='event') $db->insert(Hub::table('responses'),compact('entry')+['player'=>$uid,'selection'=>0]);
            return $entry;
        });
    }

    public static function change(int $entry,string $op,int $selection): string {
        $player=elgg_get_logged_in_user_guid();
        $acts=Hub::table('activities');
        $responses=Hub::table('responses');
        $wall=Hub::table('wall');
        return Hub::db()->transactional(function($db) use($entry,$op,$selection,$player,$acts,$responses,$wall) {
            $a=$db->fetchAssociative("SELECT a.*,w.author,w.game FROM $acts a JOIN $wall w ON w.id=a.entry WHERE a.entry=? AND w.moderated=0 FOR UPDATE",[$entry]);
            if (!$player || !$a || $a['closed'] || $a['deadline']<=time()) throw new \DomainException('Hoạt động đã đóng hoặc hết hạn.');
            $owner=(int)$a['author'];
            $event=$a['mode']==='event';
            $key=compact('entry','player');
            $people=array_map('intval',$db->fetchFirstColumn("SELECT player FROM $responses WHERE entry=? FOR UPDATE",[$entry]));
            $in=in_array($player,$people,true);
            if ($op==='close' && $owner===$player) {
                $db->update($acts,['closed'=>1],['entry'=>$entry]);
                foreach ($people as $to) Live::notify($to,$event?'event_cancel':'poll_end',$entry);
            } elseif ($op==='leave' && $in && (!$event || $owner!==$player)) {
                $db->delete($responses,$key);
                if ($event) $db->delete(Hub::table('alerts'),['kind'=>'event_join','context_id'=>$entry,'actor'=>$player,'recipient'=>$owner,'seen'=>0]);
            } elseif ($op==='join' && $event && !$in && !Friends::blocked($player,$owner)) {
                if (count($people)>=(int)$a['capacity']) throw new \DomainException('Sự kiện đã đủ người.');
                $db->insert($responses,$key+['selection'=>0]);
                Live::notify($owner,'event_join',$entry);
            } elseif ($op==='vote' && !$event && isset(json_decode($a['choices'],true)[$selection]) && !Friends::blocked($player,$owner)) {
                $db->executeStatement("INSERT INTO $responses(entry,player,selection) VALUES(?,?,?) ON DUPLICATE KEY UPDATE selection=VALUES(selection)",[$entry,$player,$selection]);
            } else throw new \DomainException('Không thể thực hiện thao tác này.');
            return $a['game'];
        });
    }

    public static function load(array $ids): array {
        if (!$ids) return [];
        $list=implode(',',array_map('intval',$ids));
        $db=Hub::db();
        $rows=$db->fetchAllAssociativeIndexed('SELECT * FROM '.Hub::table('activities')." WHERE entry IN ($list)");
        if ($rows) foreach ($db->fetchAllAssociative('SELECT * FROM '.Hub::table('responses')." WHERE entry IN ($list)") as $r) {
            $rows[$r['entry']]['votes'][$r['player']]=(int)$r['selection'];
        }
        return $rows;
    }

    public static function calendar(int $id,int $time,string $title): string {
        // Escape user text and fold on UTF-8 boundaries for iCalendar.
        $title=strtr($title,["\\"=>"\\\\","\r\n"=>"\\n","\n"=>"\\n","\r"=>"\\n",","=>"\\,",";"=>"\\;"]);
        $summary='SUMMARY:'.$title;
        $lines=['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//GameMate//Events//VI','BEGIN:VEVENT',
            'UID:gamemate-'.$id.'-'.$time.'@localhost','DTSTAMP:'.gmdate('Ymd\THis\Z'),
            'DTSTART:'.gmdate('Ymd\THis\Z',$time)];
        while (strlen($summary)>75) {
            $chunk=mb_strcut($summary,0,75,'UTF-8');
            $lines[]=$chunk;
            $summary=' '.substr($summary,strlen($chunk));
        }
        array_push($lines,$summary,'BEGIN:VALARM','TRIGGER:-PT15M','ACTION:DISPLAY','DESCRIPTION:GameMate','END:VALARM','END:VEVENT','END:VCALENDAR','');
        return 'data:text/calendar;charset=utf-8;base64,'.base64_encode(implode("\r\n",$lines));
    }

    public static function agenda(int $uid,bool $past): array {
        $acts=Hub::table('activities');
        $responses=Hub::table('responses');
        $wall=Hub::table('wall');
        $cmp=$past?'<=':'>';
        $order=$past?'DESC':'ASC';
        return Hub::db()->fetchAllAssociative("SELECT w.*,a.deadline FROM $acts a JOIN $responses r ON a.entry=r.entry JOIN $wall w ON w.id=a.entry WHERE r.player=? AND w.moderated=0 AND a.mode='event' AND a.closed=0 AND a.deadline $cmp ? ORDER BY a.deadline $order",[$uid,time()]);
    }
}
