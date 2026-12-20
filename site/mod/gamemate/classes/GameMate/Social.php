<?php
namespace GameMate;

final class Social {
    public const TIERS=['elite'=>'Tier S · Tinh anh','main'=>'Tier A · Chính thức','reserve'=>'Tier B · Dự bị','new'=>'Tân binh'];

    public static function channels(int $id,int $uid): array {
        $member=Hub::db()->fetchAssociative('SELECT c.owner,m.deputy,m.tier FROM '.Hub::table('clan_members').' m JOIN '.Hub::table('clans').' c ON c.id=m.clan WHERE m.clan=? AND m.player=?',[$id,$uid]);
        if (!$member) return [];
        $custom=[];
        foreach (Hub::db()->fetchAllAssociative('SELECT * FROM '.Hub::table('channels').' WHERE clan=? ORDER BY id',[$id]) as $c) {
            if ((int)$member['owner']===$uid || $member['deputy'] || $c['tier']==='all' || $c['tier']===$member['tier']) {
                $custom['x'.base_convert($c['id'],10,36)]=$c['name'];
            }
        }
        return $custom+['all'=>'Chat chung','news'=>'📣 Thông báo'] + ((int)$member['owner']===$uid || $member['deputy'] ? self::TIERS : array_intersect_key(self::TIERS,[$member['tier']=>true]));
    }

    public static function clanUrl(int $id,string $channel='all'): string {
        return elgg_generate_url('gamemate:clan',['id'=>$id]+($channel==='all'?[]:['channel'=>$channel]));
    }

    public static function icon(string $game): string {
        $file=match($game) {
            'dota2'=>'dota2-badge.jpeg',
            'apex','overwatch','siege'=>$game.'-badge.png',
            default=>$game.'-icon.png',
        };
        return elgg_normalize_url('mod/gamemate/graphics/'.rawurlencode($file));
    }

    public static function cover(string $game): string {
        return elgg_normalize_url('mod/gamemate/graphics/'.rawurlencode($game).'-banner.jpeg');
    }

    public static function url(string $game, array $params=[]): string {
        return elgg_generate_url('gamemate:community',['game'=>$game]+$params);
    }

    public static function form(string $op, array $values, string $button, string $placeholder='', int $limit=0): string {
        return elgg_view_form('gamemate/social',['enctype'=>'multipart/form-data'],compact('op','values','button','placeholder','limit'));
    }

    public static function wall(string $game, string $op, int $id, string $text, int $player=0, string $tier="", int $reply=0, string $channel="all",?array $copy=null): void {
        $db=Hub::db();
        $uid=elgg_get_logged_in_user_guid();
        $clans=Hub::table('clans');
        $members=Hub::table('clan_members');
        $wall=Hub::table('wall');
        if (!isset(Profiles::games()[$game])) throw new \DomainException('Game không hợp lệ.');
        $db->transactional(function() use ($db,$uid,$clans,$members,$wall,$op,$id,$game,$text,$player,$tier,$reply,$channel,$copy) {
            $row=['game'=>$game,'author'=>$uid,'created_at'=>time(),'body'=>$text];
            if (in_array($op,['write','reply','recruit','create'],true) && ($text==='' || mb_strlen($text)>1500)) {
                throw new \DomainException('Nhập nội dung từ 1 đến 1.500 ký tự.');
            }
            if ($op==='write' || $op==='reply') {
                if ($op==='reply') {
                    $parent=$db->fetchOne("SELECT id FROM $wall WHERE game=? AND id=? AND moderated=0 AND parent IS NULL",[$game,$id]);
                    if (!$parent) throw new \DomainException('Bài viết không còn tồn tại.');
                    $row['parent']=$id;
                }
                if ($op==='write') {
                    $tag=Recruitment::input('tag');
                    if (isset(WallMarks::TAGS[$tag])) {
                        $row['body']="#$tag ".$text;
                        if (mb_strlen($row['body'])>1500) throw new \DomainException('Bài quá dài khi thêm thẻ chủ đề.');
                    }
                }
                $db->insert($wall,$row);
                Spaces::mention($text,'tag_wall',(int)$db->lastInsertId());
                if ($op==='reply') WallMarks::notifyFollowers($id,$uid);
                if ($op==='reply') Live::notify((int)$db->fetchOne("SELECT author FROM $wall WHERE id=?",[$id]),'wall',$id);
                return;
            }
            if ($op==='create') {
                if (mb_strlen($text)>48) throw new \DomainException('Tên quân đoàn tối đa 48 ký tự.');
                $db->insert($clans,['game'=>$game,'owner'=>$uid,'name'=>$text]);
                $db->insert($members,['clan'=>$db->lastInsertId(),'player'=>$uid]);
                return;
            }
            $group=$db->fetchAssociative("SELECT * FROM $clans WHERE id=? AND game=? FOR UPDATE",[$id,$game]);
            if (!$group) throw new \DomainException('Không tìm thấy quân đoàn.');
            $verbs=['approve'=>'Duyệt đơn','reject'=>'Từ chối đơn','promote'=>'Bổ nhiệm phó đoàn','demote'=>'Gỡ phó đoàn','kick'=>'Mời ra','tier'=>'Đổi tier','settings'=>'Cập nhật cài đặt','open'=>'Mở tuyển','close'=>'Đóng tuyển'];
            if(isset($verbs[$op])) Guild::audit($id,$verbs[$op].($player?' · '.get_user($player)?->getDisplayName():'').($tier?' · '.$tier:''));
            $owner=(int)$group['owner']===$uid;
            $membership=['clan'=>$id,'player'=>$uid];
            $requests=Hub::table('clan_requests');
            if ($op==='join') Command::eligible($id,$uid);
            if ($op==='approve') Command::eligible($id,$player);
            if ($owner && $op==='settings') {
                if (mb_strlen($text)>500) throw new \DomainException('Thông báo tối đa 500 ký tự.');
                $db->update($clans,['notice'=>$text,'approval'=>(int)($tier==='review')],['id'=>$id]);
                Media::store('avatar',$id,'avatar');
                Media::store('banner',$id,'banner');
                return;
            }
            if ($owner && in_array($op,['promote','demote'],true)) {
                if ($player===$uid || !$db->update($members,['deputy'=>(int)($op==='promote')],['clan'=>$id,'player'=>$player])) throw new \DomainException('Thành viên không hợp lệ.');
                return;
            }
            $deputy=$db->fetchOne("SELECT deputy FROM $members WHERE clan=? AND player=?",[$id,$uid]);
            if (($owner || $deputy || Forum::can($id,$uid,"approve")) && in_array($op,['approve','reject'],true)) {
                if ($player===$uid || !$db->delete($requests,['clan'=>$id,'player'=>$player])) throw new \DomainException('Đơn không còn tồn tại.');
                Live::notify($player,$op==='approve'?'clan_ok':'clan_no',$id);
                $db->delete(Hub::table('invites'),['scope'=>'clan','ref'=>$id,'recipient'=>$player]);
                if ($op==='approve') $db->insert($members,['clan'=>$id,'player'=>$player]);
                return;
            }
            if ($op==='withdraw') {
                $db->delete($requests,$membership);
                return;
            }
            if ($op==='clan_chat') {
                if (!Spaces::writable($id,$uid,$channel)) {
                    throw new \DomainException('Bạn không thể gửi tin vào kênh này.');
                }
                $quote='';
                if ($reply) {
                    $original=$db->fetchAssociative("SELECT author,body FROM ".Hub::table('clan_chat')." WHERE id=? AND clan=? AND channel=? AND recalled=0",[$reply,$id,$channel]);
                    if (!$original) throw new \DomainException('Tin nhắn không thuộc phòng này.');
                    $quote=mb_substr(get_user($original['author'])?->getDisplayName().' · '.$original['body'],0,200);
                }
                if ($text==='' && Media::attached()) $text='📷 Ảnh';
                if ($text==='' || mb_strlen($text)>2000+($copy===null?0:mb_strlen("↪ Đã chuyển tiếp\n"))) throw new \DomainException('Tin nhắn cần từ 1 đến 2.000 ký tự.');
                $db->insert(Hub::table('clan_chat'),['clan'=>$id,'channel'=>$channel,'author'=>$uid,'body'=>$text,'quote'=>$quote,'parent_id'=>$reply,'created_at'=>time()]);
                $mid=(int)$db->lastInsertId();
                Media::store('room',$mid,'media',$copy);
                if ($channel==='news') {
                    foreach ($db->fetchFirstColumn("SELECT player FROM $members WHERE clan=?",[$id]) as $to)
                        if (!Guild::subscribed("clan:$id:news",$to) && !Friends::blocked($uid,$to)) Live::notify($to,'clan_news',$id);
                    Guild::audit($id,'Đăng thông báo #'.$mid);
                } elseif ($copy===null) Spaces::mention($text,'tag_clan',$mid,$id,$channel);
            } elseif ($owner && in_array($op,['tier','kick'],true)) {
                if ($player===$uid || !$db->fetchOne("SELECT 1 FROM $members WHERE clan=? AND player=?",[$id,$player])) {
                    throw new \DomainException('Chọn thành viên khác trong quân đoàn.');
                }
                $target=['clan'=>$id,'player'=>$player];
                if ($op==='kick') $db->delete($members,$target);
                elseif (isset(self::TIERS[$tier])) $db->update($members,['tier'=>$tier],$target);
                else throw new \DomainException('Tier không hợp lệ.');
            } elseif ($op==='join' && $group['recruiting']) {
                if ($db->fetchOne("SELECT 1 FROM $members WHERE clan=? AND player=?",[$id,$uid])) throw new \DomainException('Bạn đã là thành viên.');
                if ($group['approval']) {
                    $db->insert($requests,$membership+['created_at'=>time()]);
                    Live::notify((int)$group['owner'],'request',$id);
                }
                else {
                    $db->delete($requests,$membership);
                    $db->delete(Hub::table('invites'),['scope'=>'clan','ref'=>$id,'recipient'=>$uid]);
                    $db->insert($members,$membership);
                }
            } elseif ($op==='leave' && !$owner) {
                $db->delete($members,$membership);
            } elseif ($op==='recruit' && $owner && $group['recruiting']) {
                $db->insert($wall,$row+['clan'=>$id]);
            } elseif ($owner && in_array($op,['open','close'],true)) {
                if ($op!=='open') $db->delete(Hub::table('invites'),['scope'=>'clan','ref'=>$id]);
                $db->update($clans,['recruiting'=>(int)($op==='open')],['id'=>$id]);
            } else {
                throw new \DomainException('Bạn không thể thực hiện thao tác này.');
            }
        });
    }
}
