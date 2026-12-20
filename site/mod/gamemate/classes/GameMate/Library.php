<?php
namespace GameMate;

final class Library {
    public const TABS=['media'=>'Kho ảnh','pinned'=>'Tin ghim','unread'=>'Chưa đọc'];
    public static function url(string $scope,int $room,string $channel,string $tab='media',int $mid=0,int $pg=0): string {
        return elgg_generate_url('gamemate:library',compact('scope','room','channel','tab','mid','pg'));
    }
    public static function message(string $scope,int $mid): array {
        $row=Archive::resolve($scope,$mid);
        if (!$row) throw new \DomainException('Tin nhắn không còn khả dụng.');
        return $row;
    }
    public static function allowed(string $scope,int $room): bool {
        $uid=elgg_get_logged_in_user_guid();
        if ($scope==='dm') return true;
        if ($scope==='group') return Hub::db()->fetchOne('SELECT owner FROM '.Hub::table('circles').' WHERE id=?',[$room])==$uid;
        return (bool)Hub::db()->fetchOne('SELECT 1 FROM '.Hub::table('clans').' c JOIN '.Hub::table('clan_members').' m ON c.id=m.clan WHERE c.id=? AND m.player=? AND (c.owner=m.player OR m.deputy=1)',[$room,$uid]);
    }
    public static function unread(string $scope,int $room,string $channel): array {
        $player=elgg_get_logged_in_user_guid();
        $ids=Hub::db()->fetchFirstColumn('SELECT mid FROM '.Hub::table('unread_marks').' WHERE player=? AND scope=? AND room=? AND channel=? ORDER BY created DESC,mid DESC',[$player,$scope,$room,$channel]);
        $rows=[];
        foreach($ids as $id) {
            $row=Archive::resolve($scope,$id);
            if ($row && $row['room']==$room && $row['channel']===$channel) $rows[$id]=$row;
        }
        return $rows;
    }
    public static function destinations(): array {
        $uid=elgg_get_logged_in_user_guid();
        $db=Hub::db();
        $result=[];
        foreach(Friends::ids($uid) as $id) {
            $u=get_user($id);
            if ($u && !$u->isBanned() && !Friends::blocked($uid,$id)) $result["dm:$id:all"]='Bạn bè · '.$u->getDisplayName();
        }
        foreach($db->fetchAllKeyValue('SELECT c.id,c.name FROM '.Hub::table('circles').' c JOIN '.Hub::table('circle_members').' m ON m.room=c.id WHERE m.player=?',[$uid]) as $id=>$name)
            $result["group:$id:all"]='Nhóm · '.$name;
        foreach($db->fetchAllKeyValue('SELECT c.id,c.name FROM '.Hub::table('clans').' c JOIN '.Hub::table('clan_members').' m ON m.clan=c.id WHERE m.player=?',[$uid]) as $id=>$name)
            foreach(Social::channels($id,$uid) as $ch=>$title)
                if(Spaces::writable($id,$uid,$ch)) $result["clan:$id:$ch"]=$name.' · #'.$title;
        return $result;
    }
    public static function change(string $scope,int $mid,string $op,string $to=''): string {
        $player=elgg_get_logged_in_user_guid();
        $db=Hub::db();
        $row=self::message($scope,$mid);
        $room=(int)$row['room'];
        $channel=$row['channel'];
        if ($op==='forward') {
            if (!isset(self::destinations()[$to]) || $to==="$scope:$room:$channel") throw new \DomainException('Chọn một nơi nhận khác mà bạn có quyền gửi.');
            [$kind,$target,$ch]=explode(':',$to);
            $copy=$db->fetchAssociative('SELECT mime,payload FROM '.Hub::table('media').' WHERE scope=? AND ref=?',[$scope==='clan'?'room':$scope,$mid])?:[];
            $prefix="↪ Đã chuyển tiếp\n";
            $text=str_starts_with($row['body'],$prefix)?$row['body']:$prefix.$row['body'];
            if ($kind==='dm') Direct::send($target,$text,0,$copy);
            elseif ($kind==='group') Spaces::group('send',$target,$text,[],$copy);
            else {
                $game=$db->fetchOne('SELECT game FROM '.Hub::table('clans').' WHERE id=?',[$target]);
                Social::wall($game,'clan_chat',$target,$text,0,'',0,$ch,$copy);
            }
            return Forum::context($kind,(int)$target,$ch,0)['back'];
        }
        if ($op==='pin' || $op==='unpin') {
            if (!self::allowed($scope,$room)) throw new \DomainException('Không có quyền quản lý ghim.');
            $want=$op==='pin';
            if ($scope==='group') $db->update(Hub::table('circle_chat'),['pinned'=>(int)$want],['id'=>$mid,'room'=>$room]);
            elseif ((bool)$row['pinned']!==$want) Conversation::change($mid,$scope==='dm'?0:$room,'pin','');
            return self::url($scope,$room,$channel,'pinned');
        }
        $table=Hub::table('unread_marks');
        if ($op==='mark') $db->executeStatement("INSERT INTO $table(player,scope,mid,room,channel,created) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE created=VALUES(created)",[$player,$scope,$mid,$room,$channel,time()]);
        elseif ($op==='read') $db->delete($table,compact('player','scope','mid'));
        else throw new \DomainException('Thao tác không hợp lệ.');
        return self::url($scope,$room,$channel,'unread');
    }
}
