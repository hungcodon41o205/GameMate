<?php
namespace GameMate;

final class ChatMarks {
    const ICONS=['like'=>'👍','fire'=>'🔥','heart'=>'❤️','laugh'=>'😂','gg'=>'🎮','wow'=>'😮','sad'=>'😢','ok'=>'✅'];

    // Pass only rows already visible in this conversation.
    public static function batch(string $scope,int $room,string $channel,array $rows): array {
        $uid=elgg_get_logged_in_user_guid();
        $prefix=$scope==='dm'?'dm:'.min($uid,$room).':'.max($uid,$room):"$scope:$room:$channel";
        $keys=[];
        foreach($rows as $row) {
            if ($scope==='dm') $keys[$row->guid]=$prefix.':'.($row->gm_inbox?:$row->guid);
            else $keys[$row['id']]=$prefix.':'.$row['id'];
        }
        $data=self::read(array_values($keys));
        return array_map(fn($key)=>$data[$key]??[],$keys);
    }

    private static function read(array $keys): array {
        $db=Hub::db();
        $data=[];
        foreach(array_chunk($keys,200) as $args){
            $in=implode(',',array_fill(0,count($args),'?'));
            foreach($db->fetchAllAssociative('SELECT space,COUNT(*) n FROM '.Hub::table('discussion')." WHERE space IN ($in) GROUP BY space",$args) as $r)
                $data[$r['space']]['count']=$r['n'];
            foreach($db->fetchAllAssociative('SELECT space,emoji,player FROM '.Hub::table('chat_marks')." WHERE space IN ($in) ORDER BY player",$args) as $r)
                $data[$r['space']]['marks'][$r['emoji']][$r['player']]=get_user($r['player'])?->getDisplayName()?:'Game thủ';
        }
        return $data;
    }

    public static function set(string $scope,int $id,string $emoji,bool $on): array {
        if(!in_array($scope,['dm','clan','group'],true) || $id<=0 || !isset(self::ICONS[$emoji])) throw new \DomainException('Cảm xúc không hợp lệ.');
        $ctx=Forum::context($scope,0,'all',$id);
        if($on && !$ctx['write']) throw new \DomainException('Kênh chỉ đọc.');
        $space=$ctx['space'];
        $player=$ctx['uid'];
        $db=Hub::db();
        $table=Hub::table('chat_marks');
        if ($on) $db->executeStatement("INSERT INTO $table(space,player,emoji) VALUES(?,?,?) ON DUPLICATE KEY UPDATE emoji=VALUES(emoji)",[$space,$player,$emoji]);
        else $db->delete($table,compact('space','player','emoji'));
        return self::read([$space])[$space]??[];
    }
}
