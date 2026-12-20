<?php
namespace GameMate;

final class Lobby {
    public static function allowed(Post $post): bool {
        if (!elgg_is_logged_in() || $post->gm_state==='cancelled' || Hub::end($post)<=time()) return false;
        return $post->mine() || (bool)Hub::db()->fetchOne('SELECT 1 FROM '.Team::table()." WHERE post_guid=? AND applicant_guid=? AND status='accepted'",[$post->guid,elgg_get_logged_in_user_guid()]);
    }

    public static function messages(Post $post,int $last=0): ?array {
        if (!self::allowed($post)) return null;
        $table=Hub::table('lobby_chat');
        $db=Hub::db();
        if ($last && !$db->fetchOne("SELECT id FROM $table WHERE post=? AND id>? LIMIT 1",[$post->guid,$last])) return null;
        $rows=$db->fetchAllAssociative("SELECT id,author,body,created_at FROM $table WHERE post=? ORDER BY id DESC LIMIT 60",[$post->guid]);
        foreach ($rows as &$row) {
            $u=get_user($row['author']);
            $row['name']=$u?->getDisplayName()??'Game thủ';
            $row['avatar']=$u?->getIconURL('small');
            $row['captain']=$row['author']==$post->owner_guid;
        }
        return array_reverse($rows);
    }

    public static function state(Post $post): array {
        $game=Profiles::games()[$post->game_key];
        $owner=(int)$post->owner_guid;
        $slots=[$owner=>Profiles::get($owner,$post->game_key)?->role_key?:'Flex'];
        foreach (Team::roster($post) as $r) $slots[(int)$r['applicant_guid']]=$r['position_key'];
        $rows=Hub::db()->fetchAllAssociativeIndexed('SELECT player,role_key,ready,launch FROM '.Hub::table('lobby').' WHERE post=?',[$post->guid]);
        $ready=0;
        foreach ($slots as $player=>$role) {
            $yes=(bool)($rows[$player]['ready']??false);
            if ($yes) ++$ready;
            $slots[$player]=['role'=>$rows[$player]['role_key']??$role,'ready'=>$yes];
        }
        $open=Team::remaining($post);
        $launch=(int)($rows[$owner]['launch']??0);
        $start=(int)$post->starts_at;
        $deadline=$launch?min($launch,$start):$start;
        $full=!$open && $ready===count($slots);
        return compact('slots','ready','open','launch','deadline','full','game');
    }

    public static function update(Post $post,string $op,string $role): void {
        Team::locked($post,function($db,$meta) use($post,$op,$role){
            $uid=elgg_get_logged_in_user_guid();
            $state=self::state($post);
            if ($meta['gm_state']==='cancelled' || !isset($state['slots'][$uid]) || $state['deadline']<=time()) throw new \DomainException('Bạn không thể thay đổi phòng này.');
            $key=['post'=>$post->guid,'player'=>$uid];
            $table=Hub::table('lobby');
            if ($op==='launch') {
                if (!$post->mine() || !$state['full'] || $state['launch']) throw new \DomainException('Chỉ chủ đội được bắt đầu khi đủ người và mọi tài khoản đã sẵn sàng.');
                $db->update($table,['launch'=>time()+10],$key);
                foreach (array_keys($state['slots']) as $id) if ($id!==$uid) Live::notify($id,'countdown',$post->guid,$post->guid);
                return;
            }
            if ($op==='stop' && $post->mine()) {
                $db->update($table,['launch'=>0],$key);
                return;
            }
            if (!in_array($op,['choose','ready','wait'],true) || !in_array($role,$state['game']['roles'],true)) throw new \DomainException('Chọn vị trí phù hợp với game.');
            $ready=(int)($op==='ready');
            $db->executeStatement("INSERT INTO $table(post,player,role_key,ready) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE role_key=VALUES(role_key),ready=VALUES(ready)",[$post->guid,$uid,$role,$ready]);
            if (!$ready || $state['slots'][$uid]['role']!==$role) $db->update($table,['launch'=>0],['post'=>$post->guid]);
        });
    }
}
