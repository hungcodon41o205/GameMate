<?php
namespace GameMate;

final class Preferences {
    public const MODES=['online'=>'Trực tuyến','looking'=>'Đang tìm đội','away'=>'Tạm vắng','busy'=>'Không làm phiền','invisible'=>'Ẩn mình'];
    public const DURATIONS=[1800=>'30 phút',3600=>'1 giờ',14400=>'4 giờ',86400=>'24 giờ',0=>'Đến khi đổi'];
    public const AUDIENCES=['friends'=>'Chỉ bạn bè','all'=>'Mọi người đã đăng nhập','private'=>'Chỉ mình tôi'];
    public const TOPICS=['mentions'=>'Nhắc tên','messages'=>'Tin nhắn','friends'=>'Bạn bè','teams'=>'Đội chơi','community'=>'Cộng đồng','clans'=>'Quân đoàn','events'=>'Sự kiện & giải đấu'];
    private const KINDS=[
        'mentions'=>['tag_group','tag_clan','tag_wall'],
        'messages'=>['reply_group','reply_clan','reply_dm','dm','group_add','reminder'],
        'friends'=>['buddy','buddy_ok'],
        'teams'=>['apply','accept','reject','withdraw','cancel','leave','remove','close','team_inv','joined_team','countdown'],
        'community'=>['wall','comment','reaction','shared','wall_react','wall_watch','poll_end'],
        'clans'=>['clan_warn','clan_ban','clan_news','clan_inv','joined_clan','clan_ok','clan_no','request'],
        'events'=>['guild_due','guild_cancel','event_join','event_cancel','cup_join','cup_update'],
    ];

    public static function get(int $uid): array {
        $row=Hub::db()->fetchAssociative('SELECT * FROM '.Hub::table('preferences').' WHERE player=?',[$uid]);
        $defaults=['mode'=>'online','game'=>'','note'=>'','expires'=>0,'audience'=>'friends','muted'=>''];
        if (!$row) return $defaults;
        if ($row['expires'] && $row['expires']<=time()) $row=array_replace($row,array_intersect_key($defaults,array_flip(['mode','game','note','expires'])));
        return $row;
    }

    public static function save(string $mode,string $game,string $note,string $audience,int $seconds,array $muted,bool $keep=false): void {
        $player=elgg_get_logged_in_user_guid();
        if (!$player || !isset(self::MODES[$mode],self::AUDIENCES[$audience],self::DURATIONS[$seconds]) ||
            ($game!=='' && !isset(Profiles::games()[$game])) || mb_strlen($note)>100) {
            throw new \DomainException('Kiểm tra trạng thái, game, thời hạn và giới thiệu.');
        }
        $keys=array_filter(array_keys(self::TOPICS),fn($key)=>in_array($key,$muted,true));
        $table=Hub::table('preferences');
        $expires=$keep?self::get($player)['expires']:($seconds?time()+$seconds:0);
        Hub::db()->executeStatement("INSERT INTO $table(player,mode,game,note,audience,expires,muted) VALUES (?,?,?,?,?,?,?)
          ON DUPLICATE KEY UPDATE mode=VALUES(mode),game=VALUES(game),note=VALUES(note),audience=VALUES(audience),expires=VALUES(expires),muted=VALUES(muted)",
          [$player,$mode,$game,$note,$audience,$expires,implode(',',$keys)]);
    }

    public static function visible(array $ids,int $viewer): array {
        $ids=array_unique(array_filter(array_map('intval',$ids),fn($v)=>$v>0));
        if (!$ids || !$viewer) return [];
        $db=Hub::db();
        $live=Hub::table('presence');
        $prefs=Hub::table('preferences');
        $rel=_elgg_services()->db->prefix.'entity_relationships';
        $now=time();
        $list=implode(',',$ids);
        $friends=Friends::ids($viewer);
        $rows=$db->fetchAllAssociative("SELECT l.player,p.mode,p.game,p.note,p.expires,p.audience FROM $live l LEFT JOIN $prefs p ON p.player=l.player
            WHERE l.player IN ($list) AND l.active>? AND NOT EXISTS (SELECT 1 FROM $rel r WHERE r.relationship='gm_block' AND
            ((r.guid_one=l.player AND r.guid_two=?) OR (r.guid_one=? AND r.guid_two=l.player)))",[$now-45,$viewer,$viewer]);
        $out=[];
        foreach ($rows as $r) {
            $id=(int)$r['player'];
            $expired=$r['expires'] && $r['expires']<=$now;
            $mode=$expired?'online':($r['mode']??'online');
            if ($mode==='invisible') continue;
            $show=!$expired && ($viewer===$id || $r['audience']==='all' || ($r['audience']==='friends' && in_array($id,$friends,true)));
            $game=$show?($r['game']??''):'';
            $out[$id]=['mode'=>$mode,'label'=>self::MODES[$mode],'game'=>$game,'title'=>Profiles::games()[$game]['name']??'','note'=>$show?($r['note']??''):''];
        }
        return $out;
    }

    public static function kinds(string $topic): array {
        return self::KINDS[$topic]??[];
    }

    public static function count(int $uid,string $topic='',bool $bell=false): int {
        $args=[$uid];
        $where='';
        $kinds=self::kinds($topic);
        if ($bell) {
            $prefs=self::get($uid);
            if ($prefs['mode']==='busy') return 0;
            $kinds=[];
            foreach (explode(',',$prefs['muted']) as $key) $kinds=array_merge($kinds,self::kinds($key));
        }
        if ($kinds) {
            $where=' AND kind '.($bell?'NOT ':'').'IN ('.implode(',',array_fill(0,count($kinds),'?')).')';
            $args=array_merge($args,$kinds);
        }
        return (int)Hub::db()->fetchOne('SELECT COUNT(*) FROM '.Hub::table('alerts').' WHERE recipient=? AND seen=0'.$where,$args);
    }
}
