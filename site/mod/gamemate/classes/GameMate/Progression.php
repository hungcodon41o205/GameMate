<?php
namespace GameMate;

final class Progression {
    // Label, points, cap, badge threshold, badge
    public const RULES = [
        'gm_profile'=>['Hồ sơ game',20,12,2,'Đa hệ'],
        'gm_post'=>['Tin tuyển đội',10,10,3,'Thủ lĩnh'],
        'wall'=>['Bài cộng đồng',10,20,3,'Truyền lửa'],
        'reply'=>['Phản hồi',5,20,5,'Kết nối'],
        'team'=>['Đơn được duyệt',25,20,1,'Đồng đội'],
        'rating'=>['Đánh giá nhận từ 4 sao',15,20,3,'Uy tín'],
    ];

    public static function players(): array {
        $db=Hub::db();
        $scores=[];
        // Only count enabled objects shared with all signed-in players.
        $entities=_elgg_services()->db->prefix.'entities';
        $sql="SELECT owner_guid, subtype, COUNT(*) AS total FROM $entities
              WHERE type='object' AND enabled='yes' AND subtype IN ('gm_profile','gm_post')
              AND access_id IN (?,?) GROUP BY owner_guid, subtype";
        foreach ($db->fetchAllAssociative($sql,[ACCESS_LOGGED_IN,ACCESS_PUBLIC]) as $item) {
            $scores[$item['owner_guid']][$item['subtype']]=(int)$item['total'];
        }
        $sources=[
            'wall'=>['author',Hub::table('wall'),'parent IS NULL AND clan IS NULL AND moderated=0'],
            'reply'=>['author',Hub::table('wall'),'parent IS NOT NULL AND moderated=0 AND parent IN (SELECT id FROM '.Hub::table('wall').' WHERE moderated=0)'],
            'team'=>['applicant_guid',Team::table(),"status='accepted'"],
            'rating'=>['target',Hub::table('ratings'),'stars>=4'],
        ];
        foreach ($sources as $key=>[$field,$table,$where]) {
            foreach ($db->fetchAllKeyValue("SELECT $field, COUNT(*) FROM $table WHERE $where GROUP BY $field") as $id=>$n) {
                $scores[$id][$key]=(int)$n;
            }
        }
        $bonus=$db->fetchAllKeyValue('SELECT player,SUM(xp) FROM '.Hub::table('rewards').' GROUP BY player');
        $rows=[];
        foreach (elgg_get_entities(['type'=>'user','limit'=>false]) as $user) {
            if ($user->isBanned()) continue;
            $id=$user->guid;
            $counts=$scores[$id]??[];
            $xp=(int)($bonus[$id]??0);
            $badges=[];
            foreach (self::RULES as $key=>[, $points,$cap,$threshold,$badge]) {
                $n=$counts[$key]??0;
                $xp+=min($n,$cap)*$points;
                if ($n >= $threshold) $badges[]=$badge;
            }
            $rows[$id]=compact('user','counts','xp','badges');
        }
        return self::rank($rows);
    }

    public static function clans(array $players): array {
        $db=Hub::db();
        $rows=$db->fetchAllAssociativeIndexed('SELECT id,name,game,0 AS xp,0 AS members FROM '.Hub::table('clans'));
        foreach ($db->fetchAllAssociative('SELECT clan,player FROM '.Hub::table('clan_members')) as $member) {
            $id=$member['clan'];
            $player=$players[$member['player']]??null;
            if (!$player || !isset($rows[$id])) continue;
            $rows[$id]['xp']+=$player['xp'];
            $rows[$id]['members']++;
        }
        return self::rank($rows);
    }

    private static function rank(array $rows): array {
        ksort($rows);
        uasort($rows,fn($a,$b)=>$b['xp']<=>$a['xp']);
        $i=0;
        $last=-1;
        foreach ($rows as &$row) {
            ++$i;
            if ($last!==$row['xp']) $place=$i;
            $last=$row['xp'];
            $row['place']=$place;
            $row['level']=1+intdiv($last,100);
        }
        return $rows;
    }
}
