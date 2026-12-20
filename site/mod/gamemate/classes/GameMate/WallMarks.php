<?php
namespace GameMate;

final class WallMarks {
    public const ICONS=['like'=>'👍','heart'=>'❤️','fire'=>'🔥','laugh'=>'😂','wow'=>'😮','gg'=>'🎮'];
    public const LABELS=['like'=>'Thích','heart'=>'Yêu thích','fire'=>'Quá cháy','laugh'=>'Hài hước','wow'=>'Bất ngờ','gg'=>'Chơi hay'];
    public const FILTERS=['all'=>'Mới nhất','event'=>'Sự kiện','poll'=>'Bình chọn','popular'=>'Nổi bật','saved'=>'Đã lưu','watch'=>'Theo dõi','mine'=>'Bài của tôi'];

    public static function url(array $entry): string {
        $id=(int)($entry['parent']??$entry['id']);
        return Social::url($entry['game'],['thread'=>$id,'focus'=>1]).'#'.($entry['parent']?'reply-'.$entry['id']:'thread-'.$id);
    }

    public const TAGS=['ask'=>'Hỏi đáp','tactics'=>'Chiến thuật','team'=>'Tuyển đội','clip'=>'Highlight','fun'=>'Giải trí'];
    public static function posts(string $game,string $filter,string $q,int $offset,int $focus,string $tag=''): array {
        $wall=Hub::table('wall');
        $marks=Hub::table('wall_marks');
        $uid=elgg_get_logged_in_user_guid();
        $sql="SELECT w.* FROM $wall w WHERE w.game=? AND w.parent IS NULL AND w.moderated=0";
        $args=[$game];
        if ($focus) return Hub::db()->fetchAllAssociative($sql.' AND w.id=?',[$game,$focus]);
        if (isset(self::TAGS[$tag])) {
            $sql.=" AND w.body LIKE ?";
            $args[]='#'.$tag.' %';
        }
        if (in_array($filter,['poll','event'],true)) {
            $sql.=' AND EXISTS(SELECT 1 FROM '.Hub::table('activities').' a WHERE a.entry=w.id AND a.mode=?)';
            $args[]=$filter;
        }
        if ($filter==='mine') {
            $sql.=' AND w.author=?';
            $args[]=$uid;
        }
        if (in_array($filter,['saved','watch'],true)) {
            $sql.=" AND EXISTS(SELECT 1 FROM $marks m WHERE m.entry=w.id AND m.player=? AND m.kind=?)";
            array_push($args,$uid,$filter);
        }
        if ($q!=='') {
            $sql.=" AND (LOCATE(?,w.body)>0 OR EXISTS(SELECT 1 FROM $wall r WHERE r.parent=w.id AND r.moderated=0 AND LOCATE(?,r.body)>0))";
            array_push($args,$q,$q);
        }
        $order=$filter==='popular'?"(SELECT COUNT(*) FROM $marks m WHERE m.entry=w.id AND m.kind NOT IN ('saved','watch')) + (SELECT COUNT(*) FROM $wall r WHERE r.parent=w.id AND r.moderated=0) DESC,":'';
        return Hub::db()->fetchAllAssociative("$sql ORDER BY $order w.id DESC LIMIT 16 OFFSET $offset",$args);
    }

    public static function read(array $ids): array {
        if (!$ids) return [];
        $uid=elgg_get_logged_in_user_guid();
        $marks=Hub::table('wall_marks');
        $list=implode(',',array_map('intval',$ids));
        $out=[];
        foreach (Hub::db()->fetchAllAssociative("SELECT entry,kind,player FROM $marks WHERE entry IN ($list) AND (player=? OR kind NOT IN ('saved','watch')) ORDER BY created_at",[$uid]) as $row) {
            $out[$row['entry']][$row['kind']][]=(int)$row['player'];
        }
        return $out;
    }

    public static function change(int $id,string $kind,bool $set): array {
        $uid=elgg_get_logged_in_user_guid();
        $marks=Hub::table('wall_marks');
        $personal=in_array($kind,['saved','watch'],true);
        if (!$uid || (!$personal && !isset(self::ICONS[$kind]))) throw new \DomainException('Thao tác không hợp lệ.');
        return Hub::db()->transactional(function($db) use($uid,$marks,$personal,$kind,$set,$id) {
            $entry=$db->fetchAssociative('SELECT * FROM '.Hub::table('wall').' WHERE id=? FOR UPDATE',[$id]);
            if (!$entry || $entry['moderated'] || ($entry['parent'] && $db->fetchOne('SELECT moderated FROM '.Hub::table('wall').' WHERE id=?',[$entry['parent']])) || ($personal && $entry['parent'])) throw new \DomainException('Không tìm thấy bài viết.');
            $key=['entry'=>$id,'player'=>$uid,'kind'=>$kind];
            $author=(int)$entry['author'];
            if ($set) {
                if (!$personal && Friends::blocked($uid,$author)) throw new \DomainException('Không thể tương tác với tài khoản này.');
                if (!$db->fetchOne("SELECT 1 FROM $marks WHERE entry=? AND player=? AND kind=?",array_values($key))) {
                    $db->insert($marks,$key+['created_at'=>time()]);
                    if (!$personal) Live::notify($author,'wall_react',$id);
                }
            } else {
                $db->delete($marks,$key);
                if (!$personal && !$db->fetchOne("SELECT 1 FROM $marks WHERE entry=? AND player=? AND kind NOT IN ('saved','watch')",[$id,$uid])) {
                    $db->delete(Hub::table('alerts'),['recipient'=>$author,'actor'=>$uid,'kind'=>'wall_react','context_id'=>$id,'seen'=>0]);
                }
            }
            return $entry;
        });
    }

    public static function notifyFollowers(int $id,int $actor): void {
        $marks=Hub::table('wall_marks');
        $wall=Hub::table('wall');
        foreach (Hub::db()->fetchFirstColumn("SELECT m.player FROM $marks m JOIN $wall w ON w.id=m.entry WHERE m.entry=? AND m.kind='watch' AND m.player<>w.author AND m.player<>?",[$id,$actor]) as $to) {
            if (!Friends::blocked($actor,(int)$to)) Live::notify((int)$to,'wall_watch',$id);
        }
    }
}
