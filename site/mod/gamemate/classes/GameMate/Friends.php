<?php
namespace GameMate;

final class Friends {
    public static function blocked(int $a,int $b): bool {
        $table=_elgg_services()->db->prefix.'entity_relationships';
        return (bool)Hub::db()->fetchOne("SELECT 1 FROM $table WHERE relationship='gm_block' AND ((guid_one=? AND guid_two=?) OR (guid_one=? AND guid_two=?))",[$a,$b,$b,$a]);
    }

    public static function guard(\Elgg\Event $event) {
        $r=$event->getObject();
        if (in_array($r->relationship,['friend','friendrequest'],true) && self::blocked($r->guid_one,$r->guid_two)) return false;
    }

    public static function guardMail(\Elgg\Event $event) {
        if (self::blocked(elgg_get_logged_in_user_guid(),(int)get_input('recipient'))) return false;
    }

    public static function status(\ElggUser $me,\ElggUser $other): string {
        if ($me->hasRelationship($other->guid,'gm_block')) return 'blocked';
        if ($other->hasRelationship($me->guid,'gm_block')) return 'unavailable';
        if ($me->isFriendsWith($other->guid) && $other->isFriendsWith($me->guid)) return 'friends';
        if ($me->hasRelationship($other->guid,'friendrequest')) return 'sent';
        if ($other->hasRelationship($me->guid,'friendrequest')) return 'received';
        return 'discover';
    }

    public static function ids(int $id): array {
        $table=_elgg_services()->db->prefix.'entity_relationships';
        return array_map('intval',Hub::db()->fetchFirstColumn("SELECT a.guid_two FROM $table a JOIN $table b ON b.guid_one=a.guid_two AND b.guid_two=a.guid_one AND b.relationship='friend' WHERE a.guid_one=? AND a.relationship='friend'",[$id]));
    }

    public static function change(int $target,string $op): void {
        $me=elgg_get_logged_in_user_entity();
        $uid=$me->guid;
        $other=get_user($target);
        if (!$other || $other->isBanned() || $uid==$target) throw new \DomainException('Tài khoản không hợp lệ.');
        Hub::db()->transactional(function($db) use($target,$op,$me,$uid,$other){
            $table=_elgg_services()->db->prefix.'entities';
            $db->fetchFirstColumn("SELECT guid FROM $table WHERE guid IN (?,?) ORDER BY guid FOR UPDATE",[$uid,$target]);
            $state=self::status($me,$other);
            if (in_array($op,['pin','unpin'],true)) {
                if ($state!=='friends') throw new \DomainException('Chỉ ghim được bạn bè.');
                if ($op==='pin' && !$me->hasRelationship($target,'gm_favorite')) {
                    if (!$me->addRelationship($target,'gm_favorite')) throw new \DomainException('Không ghim được bạn.');
                } elseif ($op==='unpin') $me->removeRelationship($target,'gm_favorite');
                return;
            }
            if ($op==='block'||$op==='remove') {
                $me->removeRelationship($target,'gm_favorite');
                $other->removeRelationship($uid,'gm_favorite');
                $db->executeStatement('DELETE FROM '.Hub::table('invites').' WHERE (sender=? AND recipient=?) OR (recipient=? AND sender=?)',[$uid,$target,$uid,$target]);
            }
            if ($op==='block' && $state!=='blocked') {
                if (!$me->addRelationship($target,'gm_block')) throw new \DomainException('Không thể chặn người dùng.');
                foreach (['friend','friendrequest'] as $kind) {
                    $me->removeRelationship($target,$kind);
                    $other->removeRelationship($uid,$kind);
                }
                $db->executeStatement('DELETE FROM '.Hub::table('alerts')." WHERE kind IN ('buddy','buddy_ok','dm') AND ((actor=? AND recipient=?) OR (actor=? AND recipient=?))",[$uid,$target,$target,$uid]);
                return;
            }
            if ($op==='unblock' && $state==='blocked') {
                $me->removeRelationship($target,'gm_block');
                return;
            }
            if ($op==='invite' && $state==='discover') {
                if (!$me->addRelationship($target,'friendrequest')) throw new \DomainException('Không gửi được lời mời.');
                Live::notify($target,'buddy',$uid);
                return;
            }
            if ($op==='remove' && $state==='friends') {
                $me->removeFriend($target);
                $other->removeFriend($uid);
                return;
            }
            if (($op==='cancel' && $state==='sent') || ($state==='received' && in_array($op,['accept','decline'],true))) {
                [$from,$to]=$op==='cancel'?[$me,$other]:[$other,$me];
                $from->removeRelationship($to->guid,'friendrequest');
                $db->delete(Hub::table('alerts'),['recipient'=>$to->guid,'actor'=>$from->guid,'kind'=>'buddy']);
                if ($op==='accept') {
                    foreach ([[$me,$target],[$other,$uid]] as [$person,$id]) {
                        if (!$person->isFriendsWith($id) && !$person->addFriend($id)) throw new \DomainException('Không thể xác nhận kết bạn.');
                    }
                    Live::notify($target,'buddy_ok',$uid);
                }
                return;
            }
            throw new \DomainException('Trạng thái đã thay đổi. Hãy tải lại danh sách.');
        });
    }
}
