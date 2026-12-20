<?php
namespace GameMate;

final class Live {
    public const LABELS=[
        'clan_warn'=>'đã gửi cảnh cáo quân đoàn','clan_ban'=>'đã tạm cấm bạn trong quân đoàn','clan_news'=>'đã đăng thông báo quân đoàn',
        'guild_due'=>'có sự kiện quân đoàn sắp bắt đầu','guild_cancel'=>'đã hủy một sự kiện quân đoàn',
        'reply_group'=>'đã trả lời trong luồng nhóm bạn','reply_clan'=>'đã trả lời trong luồng quân đoàn','reply_dm'=>'đã trả lời trong luồng tin riêng',
        'reminder'=>'có lời nhắc về tin nhắn đã lưu',
        'cup_join'=>'đã đăng ký đội vào giải của bạn','cup_update'=>'đã cập nhật giải đấu của bạn',
        'tag_wall'=>'đã nhắc đến bạn trong cộng đồng','tag_clan'=>'đã nhắc đến bạn trong quân đoàn',
        'tag_group'=>'đã nhắc đến bạn trong nhóm','group_add'=>'đã thêm bạn vào nhóm trò chuyện',
        'event_join'=>'đã đăng ký sự kiện của bạn','event_cancel'=>'đã hủy sự kiện','poll_end'=>'đã chốt bình chọn',
        'wall_react'=>'đã thả cảm xúc trong cộng đồng','wall_watch'=>'đã bình luận trong bài bạn theo dõi',
        'team_inv'=>'mời bạn vào đội','clan_inv'=>'mời bạn vào quân đoàn',
        'joined_team'=>'đã vào đội của bạn','joined_clan'=>'đã vào quân đoàn của bạn',
        'buddy'=>'đã gửi lời mời kết bạn','buddy_ok'=>'đã chấp nhận lời mời kết bạn',
        'countdown'=>'đã bắt đầu đếm ngược trong phòng chờ',
        'dm'=>'đã nhắn tin cho bạn','wall'=>'đã trả lời bài trong cộng đồng','comment'=>'đã bình luận bài viết',
        'reaction'=>'đã bày tỏ cảm xúc','shared'=>'đã chia sẻ bài của bạn','request'=>'đã xin vào quân đoàn',
        'clan_ok'=>'đã duyệt đơn gia nhập','clan_no'=>'đã từ chối đơn gia nhập',
    ];

    public static function notify(int $to,string $kind,int $context,int $entity=0): void {
        $uid=elgg_get_logged_in_user_guid();
        if (!$uid || !$to || $uid===$to) return;
        if ($kind==='dm' && Guild::subscribed('dm:'.min($uid,$to).':'.max($uid,$to),$to)) return;
        $db=Hub::db();
        $table=Hub::table('alerts');
        $data=['recipient'=>$to,'actor'=>$uid,'kind'=>$kind,'context_id'=>$context];
        if (in_array($kind,['reaction','request','wall_react','wall_watch'],true)) $db->delete($table,$data+['seen'=>0]);
        $db->insert($table,$data+['post_guid'=>$entity?:$uid,'created_at'=>time()]);
    }

    public static function onComment(\Elgg\Event $event): void {
        $rel=$event->getObject();
        if ($rel->relationship!=='parent') return;
        $post=get_entity($rel->guid_two);
        if ($post instanceof \ElggWire && get_entity($rel->guid_one) instanceof \ElggWire) {
            self::notify($post->owner_guid,'comment',$post->guid,$post->guid);
        }
    }

    public static function offline(\Elgg\Event $event): void {
        $user=$event->getObject();
        if ($user instanceof \ElggUser) Hub::db()->delete(Hub::table('presence'),['player'=>$user->guid]);
    }

    public static function link(array $row): string {
        $id=(int)$row['context_id'];
        $kind=$row['kind'];
        if (str_starts_with($kind,'reply_')) return elgg_generate_url('gamemate:forum',['scope'=>substr($kind,6),'root'=>$id]);
        if (in_array($kind,['guild_due','guild_cancel'],true)) return elgg_generate_url('gamemate:forum',['scope'=>'events','room'=>$id]);
        if ($kind==='clan_news') return Social::clanUrl($id,'news');
        if (in_array($kind,['clan_warn','clan_ban'],true)) return Command::url($id,'mine');
        if ($kind==='reminder') return elgg_generate_url('gamemate:archive',['saved'=>$id]);
        if (in_array($kind,['cup_join','cup_update'],true)) return elgg_generate_url('gamemate:arena',['tab'=>'cups','cup'=>$id]);
        if (in_array($kind,['team_inv','clan_inv'],true)) return elgg_generate_url('gamemate:friends',['tab'=>'invites']);
        if ($kind==='joined_team') return elgg_generate_url('gamemate:lobby',['guid'=>$row['context_id']]);
        if ($kind==='joined_clan') return elgg_generate_url('gamemate:clan',['id'=>$row['context_id']]);
        if ($kind==='buddy') return elgg_generate_url('gamemate:friends',['tab'=>'received']);
        if ($kind==='buddy_ok') return elgg_generate_url('gamemate:friends');
        if ($kind==='countdown') return elgg_generate_url('gamemate:lobby',['guid'=>$id]);
        if ($kind==='dm') return elgg_generate_url('gamemate:chat',['peer'=>$row['actor']]);
        if ($kind==='tag_group'||$kind==='group_add') return Spaces::member($id,(int)$row['recipient'])?elgg_generate_url('gamemate:groups',['room'=>$id]):'';
        if ($kind==='tag_clan') {
            $m=Hub::db()->fetchAssociative('SELECT clan,channel FROM '.Hub::table('clan_chat').' WHERE id=? AND recalled=0',[$id]);
            return $m && isset(Social::channels($m['clan'],$row['recipient'])[$m['channel']])?Social::clanUrl($m['clan'],$m['channel']).'&before='.($id+1).'#msg-'.$id:'';
        }
        if (in_array($kind,['tag_wall','wall_react','wall_watch','event_join','event_cancel','poll_end'],true)) {
            $entry=Hub::db()->fetchAssociative('SELECT id,parent,game FROM '.Hub::table('wall').' WHERE id=?',[$id]);
            return $entry ? WallMarks::url($entry) : '';
        }
        if ($kind==='wall') {
            $game=Hub::db()->fetchOne('SELECT game FROM '.Hub::table('wall').' WHERE id=?',[$id]);
            if ($game) {
                $count=Hub::db()->fetchOne('SELECT COUNT(*) FROM '.Hub::table('wall').' WHERE game=? AND parent IS NULL AND id>?',[$game,$id]);
                return Social::url($game,['thread'=>$id,'focus'=>1]).'#thread-'.$id;
            }
        }
        if (in_array($kind,['clan_ok','request','clan_no'],true)) {
            $game=Hub::db()->fetchOne('SELECT game FROM '.Hub::table('clans').' WHERE id=?',[$id]);
            if (!$game) return '';
            if (Hub::db()->fetchOne('SELECT 1 FROM '.Hub::table('clan_members').' WHERE clan=? AND player=?',[$id,$row['recipient']])) return Social::clanUrl($id).'#roster';
            return Social::url($game).'#clan-'.$id;
        }
        $entity=get_entity((int)$row['post_guid']);
        return $entity instanceof Post ? $entity->link() : ($entity instanceof \ElggWire ? $entity->getURL() : '');
    }
}
