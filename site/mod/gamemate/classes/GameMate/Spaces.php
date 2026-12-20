<?php
namespace GameMate;

final class Spaces {
    private const TAG='~(?<![\pL\pN_@])@([\pL\pN_][\pL\pN_.-]{0,62}[\pL\pN_-]|[\pL\pN_])~u';

    public static function rich(string $text): string {
        return preg_replace_callback(self::TAG,static function($m) {
            $u=elgg_get_user_by_username($m[1]);
            return $u && !$u->isBanned()?'<a class="sp-tag" href="'.htmlspecialchars($u->getURL()).'">'.$m[0].'</a>':$m[0];
        },htmlspecialchars($text,ENT_QUOTES,'UTF-8'),10);
    }

    public static function mention(string $body,string $kind,int $id,int $room=0,string $channel=''): void {
        preg_match_all(self::TAG,$body,$matches);
        $uid=elgg_get_logged_in_user_guid();
        foreach (array_slice(array_unique(array_map('mb_strtolower',$matches[1])),0,10) as $name) {
            $user=elgg_get_user_by_username($name);
            if (!$user || $user->isBanned() || $uid==$user->guid || Friends::blocked($uid,$user->guid)) continue;
            if ($kind==='tag_clan' && !isset(Social::channels($room,$user->guid)[$channel])) continue;
            if ($kind==='tag_group' && !self::member($room,$user->guid)) continue;
            if ($kind==='tag_clan' && Guild::subscribed("clan:$room:$channel",$user->guid)) continue;
            if ($kind==='tag_group' && Guild::subscribed("group:$room:all",$user->guid)) continue;
            Live::notify($user->guid,$kind,$id);
        }
    }

    public static function channel(int $clan,int $id,string $name,string $tier,bool $locked): string {
        if (!$name || mb_strlen($name)>36 || !isset((['all'=>'all']+Social::TIERS)[$tier])) throw new \DomainException('Kiểm tra tên và quyền đọc kênh.');
        $uid=elgg_get_logged_in_user_guid();
        $db=Hub::db();
        if (!$db->fetchOne('SELECT 1 FROM '.Hub::table('clans').' WHERE id=? AND owner=?',[$clan,$uid])) throw new \DomainException('Chỉ chủ quân đoàn được quản lý kênh.');
        $table=Hub::table('channels');
        $data=compact('name','tier')+['readonly_mode'=>(int)$locked];
        if ($id) {
            if (!$db->fetchOne("SELECT 1 FROM $table WHERE id=? AND clan=?",[$id,$clan])) throw new \DomainException('Kênh không tồn tại.');
            $db->update($table,$data,compact('id','clan'));
        } else {
            $db->insert($table,$data+compact('clan'));
            $id=(int)$db->lastInsertId();
        }
        Guild::audit($clan,'Cấu hình kênh · '.$name.' · '.$tier.($locked?' · Chỉ đọc':''));
        return Social::clanUrl($clan,'x'.base_convert($id,10,36));
    }

    public static function writable(int $clan,int $uid,string $channel): bool {
        if (!isset(Social::channels($clan,$uid)[$channel])) return false;
        if ($channel==='news') return Command::rights($clan,$uid)['manage'] || Forum::can($clan,$uid,'publish');
        if (!str_starts_with($channel,'x') || Forum::can($clan,$uid,'publish')) return true;
        $db=Hub::db();
        return (bool)$db->fetchOne('SELECT 1 FROM '.Hub::table('channels').' h JOIN '.Hub::table('clans').' c ON c.id=h.clan JOIN '.Hub::table('clan_members').' m ON m.clan=c.id WHERE h.id=? AND c.id=? AND m.player=? AND (h.readonly_mode=0 OR c.owner=m.player OR m.deputy=1)',[base_convert(substr($channel,1),36,10),$clan,$uid]);
    }

    public static function member(int $room,int $player): bool {
        return (bool)Hub::db()->fetchOne('SELECT 1 FROM '.Hub::table('circle_members').' WHERE room=? AND player=?',[$room,$player]);
    }

    public static function group(string $op,int $room,string $body,array $targets,?array $copy=null): int {
        $uid=elgg_get_logged_in_user_guid();
        $rooms=Hub::table('circles');
        $members=Hub::table('circle_members');
        return Hub::db()->transactional(function($db) use($uid,$op,$room,$body,$targets,$rooms,$members,$copy){
            if ($op==='create') {
                if ($body===''||mb_strlen($body)>50) throw new \DomainException('Tên nhóm cần từ 1 đến 50 ký tự.');
                $db->insert($rooms,['name'=>$body,'owner'=>$uid]);
                $room=(int)$db->lastInsertId();
                $db->insert($members,['player'=>$uid,'room'=>$room]);
            }
            $owner=(int)$db->fetchOne("SELECT owner FROM $rooms WHERE id=? FOR UPDATE",[$room]);
            if (!$owner || !self::member($room,$uid)) throw new \DomainException('Bạn không thuộc nhóm này.');
            if ($op==='send') {
                if ($body==='' && Media::attached()) $body='📷 Ảnh';
                if ($body==='' || mb_strlen($body)>2000+($copy===null?0:mb_strlen("↪ Đã chuyển tiếp\n"))) throw new \DomainException('Tin nhắn cần từ 1 đến 2.000 ký tự.');
                $db->insert(Hub::table('circle_chat'),compact('room','body')+['author'=>$uid,'created_at'=>time()]);
                Media::store('group',(int)$db->lastInsertId(),'media',$copy);
                if ($copy===null) self::mention($body,'tag_group',$room,$room);
            } elseif ($op==='leave' && $owner!==$uid) {
                $db->delete($members,['room'=>$room,'player'=>$uid]);
                return 0;
            } elseif ($owner===$uid && in_array($op,['create','add'],true)) {
                $friends=Friends::ids($uid);
                if (!$targets) throw new \DomainException('Chọn ít nhất một người bạn.');
                foreach (array_unique(array_map('intval',$targets)) as $player) {
                    if (!in_array($player,$friends,true)||Friends::blocked($uid,$player)||self::member($room,$player)) throw new \DomainException('Chỉ thêm được bạn bè chưa ở trong nhóm.');
                    $db->insert($members,compact('room','player'));
                    Live::notify($player,'group_add',$room);
                }
            } elseif ($op==='kick' && $owner===$uid && ($target=(int)($targets[0]??0)) && $target!==$owner) {
                $db->delete($members,['room'=>$room,'player'=>$target]);
            } else throw new \DomainException('Không có quyền quản lý nhóm.');
            return $room;
        });
    }

    public static function report(int $entry,string $op,string $reason): void {
        $uid=elgg_get_logged_in_user_guid();
        $wall=Hub::table('wall');
        $reports=Hub::table('reports');
        Hub::db()->transactional(function($db) use($uid,$wall,$reports,$entry,$op,$reason) {
            $row=$db->fetchAssociative("SELECT * FROM $wall WHERE id=? FOR UPDATE",[$entry]);
            if (!$row) throw new \DomainException('Không tìm thấy bài.');
            if ($op==='report') {
                if ($row['moderated'] || $row['author']==$uid || !$reason || mb_strlen($reason)>300) throw new \DomainException('Kiểm tra nội dung báo cáo.');
                $db->insert($reports,compact('entry','reason')+['reporter'=>$uid,'created_at'=>time()]);
                return;
            }
            if (!elgg_is_admin_logged_in() || !in_array($op,['hide','restore','dismiss'],true)) throw new \DomainException('Chỉ quản trị viên được xét báo cáo.');
            $state=['hide'=>'hidden','restore'=>'restored','dismiss'=>'dismissed'][$op];
            $changed=$db->update($reports,['state'=>$state,'reviewer'=>$uid,'reviewed'=>time()],['entry'=>$entry,'state'=>$op==='restore'?'hidden':'pending']);
            if (!$changed) throw new \DomainException('Báo cáo đã được xử lý.');
            if ($op!=='dismiss') $db->update($wall,['moderated'=>(int)($op==='hide')],['id'=>$entry]);
        });
    }
}
