<?php
namespace GameMate;

final class Command {
    const TIMES=[3600=>'1 giờ',86400=>'1 ngày',604800=>'7 ngày',2592000=>'30 ngày'];
    public static function url(int $clan,string $tab='stats',string $token=''): string {
        return elgg_generate_url('gamemate:command',compact('clan','tab','token'));
    }
    public static function check($ok,string $why='Bạn không có quyền thực hiện thao tác này.'): void {
        if (!$ok) throw new \DomainException($why);
    }
    public static function eligible(int $clan,int $player): void {
        self::check(!Hub::db()->fetchOne('SELECT 1 FROM '.Hub::table('penalties').' WHERE clan=? AND player=? AND expires>? AND lifted=0',[$clan,$player,time()]),'Tài khoản đang bị cấm trong quân đoàn này.');
    }
    public static function rights(int $clan,int $uid): array {
        $row=Hub::db()->fetchAssociative('SELECT c.name,c.owner,c.game,c.recruiting,m.alias_name,m.deputy FROM '.Hub::table('clans').' c JOIN '.Hub::table('clan_members').' m ON c.id=m.clan WHERE c.id=? AND m.player=?',[$clan,$uid]);
        self::check($row);
        $owner=$uid==(int)$row['owner'];
        $manage=$owner || $row['deputy'];
        return $row+['lead'=>$owner,'manage'=>$manage,'links'=>$manage || Forum::can($clan,$uid,'links'),'discipline'=>$manage || Forum::can($clan,$uid,'discipline')];
    }
    public static function pass(int $clan,string $token,bool $lock=false): array {
        $entry=Hub::db()->fetchAssociative('SELECT * FROM '.Hub::table('passes').' WHERE clan=? AND token=?'.($lock?' FOR UPDATE':''),[$clan,$token]);
        self::check($entry && hash_equals($entry['token'],$token) && !$entry['revoked'] && $entry['expires']>time() && $entry['uses']<$entry['quota'],'Liên kết không còn hiệu lực hoặc đã hết lượt.');
        return $entry;
    }
    public static function aliases(int $clan): array {
        return Hub::db()->fetchAllKeyValue('SELECT player,alias_name FROM '.Hub::table('clan_members')." WHERE clan=? AND alias_name<>''",[$clan]);
    }
    public static function run(int $clan,string $op,int $target=0,string $text='',int $seconds=0,int $quota=0): string {
        $uid=elgg_get_logged_in_user_guid();
        self::check($uid);
        return Hub::db()->transactional(function($db)use($uid,$clan,$op,$target,$text,$seconds,$quota){
            $members=Hub::table('clan_members');
            $passes=Hub::table('passes');
            $pen=Hub::table('penalties');
            $now=time();
            $group=$db->fetchAssociative('SELECT * FROM '.Hub::table('clans').' WHERE id=? FOR UPDATE',[$clan]);
            self::check($group);
            if ($op==='redeem'){
                $entry=self::pass($clan,$text,true);
                self::eligible($clan,$uid);
                self::check($group['recruiting'] && !Social::channels($clan,$uid),'Quân đoàn đã đóng tuyển hoặc bạn đã là thành viên.');
                $key=['clan'=>$clan,'player'=>$uid];
                $db->insert($members,$key);
                $db->delete(Hub::table('clan_requests'),$key);
                $db->delete(Hub::table('invites'),['scope'=>'clan','ref'=>$clan,'recipient'=>$uid]);
                $db->update($passes,['uses'=>$entry['uses']+1],['id'=>$entry['id']]);
                Guild::audit($clan,'Gia nhập bằng liên kết #'.$entry['id']);
                Live::notify($group['owner'],'joined_clan',$clan);
                return Social::clanUrl($clan);
            }
            $access=self::rights($clan,$uid);
            if ($op==='create' || $op==='revoke') {
                self::check($access['links']);
                if($op==='create'){
                    self::check($group['recruiting'] && isset(self::TIMES[$seconds]) && $quota>=1 && $quota<=100,'Cần mở tuyển, chọn thời hạn và nhập 1–100 lượt.');
                    $db->insert($passes,compact('clan','quota')+['token'=>bin2hex(random_bytes(20)),'expires'=>$now+$seconds]);
                    Guild::audit($clan,'Tạo liên kết #'.$db->lastInsertId().' · '.$quota.' lượt');
                } else {
                    self::check($db->update($passes,['revoked'=>1],['id'=>$target,'clan'=>$clan,'revoked'=>0]));
                    Guild::audit($clan,'Thu hồi liên kết #'.$target);
                }
                return self::url($clan,'links');
            }
            if ($op==='lift'){
                self::check($access['discipline'] && $db->executeStatement("UPDATE $pen SET lifted=1 WHERE id=? AND clan=? AND expires>? AND lifted=0",[$target,$clan,$now]));
                Guild::audit($clan,'Gỡ cấm #'.$target);
                return self::url($clan,'safety');
            }
            $member=$db->fetchAssociative("SELECT * FROM $members WHERE clan=? AND player=?",[$clan,$target]);
            self::check($member);
            $name=get_user($target)->getDisplayName();
            if ($op==='alias'){
                self::check($target===$uid || $access['lead'] || ($access['manage'] && $target!=$group['owner'] && !$member['deputy']));
                self::check(mb_strlen($text)<=32 && !preg_match('/[\x00-\x1f]/u',$text),'Biệt danh tối đa 32 ký tự.');
                $db->update($members,['alias_name'=>$text],['clan'=>$clan,'player'=>$target]);
                Guild::audit($clan,'Đổi biệt danh · '.$name);
                return self::url($clan,'people');
            }
            self::check(in_array($op,['warn','ban'],true) && $access['discipline'] && $target!==$uid && $target!=$group['owner'] && ($access['lead'] || (!$member['deputy'] && !Forum::can($clan,$target,'discipline'))));
            self::check(trim($text)!=='' && mb_strlen($text)<=250,'Nhập lý do từ 1 đến 250 ký tự.');
            $ban=$op==='ban';
            self::check(!$ban || isset(self::TIMES[$seconds]));
            $db->insert($pen,['clan'=>$clan,'player'=>$target,'actor'=>$uid,'created'=>$now,'reason'=>$text,'expires'=>$ban?$now+$seconds:0]);
            if ($ban) {
                $db->delete($members,['clan'=>$clan,'player'=>$target]);
                $db->delete(Hub::table('invites'),['scope'=>'clan','ref'=>$clan,'recipient'=>$target]);
                $db->delete(Hub::table('clan_requests'),['clan'=>$clan,'player'=>$target]);
                $db->executeStatement('DELETE FROM '.Hub::table('rsvp').' WHERE player=? AND meeting IN (SELECT id FROM '.Hub::table('agenda').' WHERE clan=?)',[$target,$clan]);
            }
            Guild::audit($clan,($ban?'Cấm '.self::TIMES[$seconds]:'Cảnh cáo').' · '.$name);
            Live::notify($target,$ban?'clan_ban':'clan_warn',$clan);
            return self::url($clan,'safety');
        });
    }
}
