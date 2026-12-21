<?php
elgg_require_css('gamemate/chatmarks');
elgg_import_esm('gamemate/chatmarks');
elgg_require_css('gamemate/archive');
elgg_import_esm('gamemate/seek');
use GameMate\Hub;
use GameMate\Media;
use GameMate\Spaces;
elgg_require_css('gamemate/spaces');
elgg_import_esm('gamemate/pulse');
use GameMate\Social;
use GameMate\Profiles;
$id=(int)$vars['id'];
$db=Hub::db();
$uid=elgg_get_logged_in_user_guid();
$members=Hub::table('clan_members');
$clans=Hub::table('clans');
$chat=Hub::table('clan_chat');
header('Cache-Control: private, no-store');
$group=$db->fetchAssociative("SELECT c.*,m.deputy FROM $clans c JOIN $members m ON m.clan=c.id WHERE c.id=? AND m.player=?",[$id,$uid]);
if (!$group) throw new \Elgg\Exceptions\Http\GatekeeperException('Chỉ thành viên được vào phòng quân đoàn.');
$game=$group['game'];
$aliases=GameMate\Command::aliases($id);
$owner=(int)$group['owner'];
$channels=Social::channels($id,$uid);
$channel=GameMate\Recruitment::input('channel')?:'all';
if (!isset($channels[$channel])) throw new \Elgg\Exceptions\Http\GatekeeperException('Kênh này dành cho tier khác.');
$writable=Spaces::writable($id,$uid,$channel);
$manager=$uid===$owner || $group['deputy'];
$deputies=array_map('intval',$db->fetchFirstColumn("SELECT player FROM $members WHERE clan=? AND deputy=1",[$id]));
$args=['game'=>$game,'target'=>$id];
$esc=fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$tiers=['lead'=>'Chủ quân đoàn']+Social::TIERS;
$roster=[];
foreach ($db->fetchAllKeyValue("SELECT player,tier FROM $members WHERE clan=? ORDER BY player",[$id]) as $player=>$tier) {
    $roster[$player==$owner?'lead':$tier][]=(int)$player;
}
$hidden=Hub::table('room_hidden');
$pin=$db->fetchAssociative("SELECT id,body FROM $chat t WHERE clan=? AND channel=? AND pinned=1 AND NOT EXISTS (SELECT 1 FROM $hidden WHERE player=? AND mid=t.id) ORDER BY id DESC LIMIT 1",[$id,$channel,$uid]);
$before=max(0,(int)get_input('before'));
$rows=$db->fetchAllAssociative("SELECT t.* FROM $chat t JOIN $members m ON m.clan=t.clan AND m.player=? WHERE t.clan=? AND t.channel=? AND NOT EXISTS (SELECT 1 FROM $hidden WHERE player=m.player AND mid=t.id) AND (?=0 OR t.id<?) ORDER BY t.id DESC LIMIT 61",[$uid,$id,$channel,$before,$before]);
$older=count($rows)>60;
$rows=array_reverse(array_slice($rows,0,60));
$rx=GameMate\ChatMarks::batch('clan',$id,$channel,$rows);
elgg_import_esm('gamemate/clan');
ob_start();
?>
<div class="gm-clan">
<a href="<?= elgg_generate_url('gamemate:chat') ?>">Trò chuyện</a> · 
<a href="<?= Social::url($game) ?>#clan-<?= $id ?>">← <?= $esc(Profiles::games()[$game]['name']) ?></a>
<header class="gm-mast" style="background-image:linear-gradient(90deg,#080d1bef,#10152870),url('<?= Media::type('banner',$id)?Media::url('banner',$id):Social::cover($game) ?>')"><img alt="" width="64" height="64" src="<?= Media::type('avatar',$id)?Media::url('avatar',$id):Social::icon($game) ?>"><h1><?= $esc($group['name']) ?></h1><a href="#roster">Thành viên · <?= array_sum(array_map('count',$roster)) ?></a></header>
<nav class="gm-guild-nav"><a href="<?= GameMate\Command::url($id) ?>">Trung tâm quân đoàn</a><a href="<?= GameMate\Forum::link('events',$id) ?>">Lịch sự kiện</a>
<?php if($owner===$uid || GameMate\Forum::can($id,$uid,'audit')): ?><a href="<?= GameMate\Forum::link('audit',$id) ?>">Nhật ký quản trị</a><?php endif ?></nav>
<?php if ($group['notice']!==''): ?><section class="gm-pin"><strong>📌 Thông báo ghim</strong><p><?= $esc($group['notice']) ?></p></section><?php endif ?>
<?php if ($owner===$uid): ?>
<a class="arc-link" href="<?= GameMate\Forum::link('roles',$id) ?>">Vai trò và quyền hạn ↗</a>
<details class="nx-box gm-config"><summary>Tùy chỉnh quân đoàn</summary><?= elgg_view_form('gamemate/clan',['action'=>elgg_normalize_url('action/gamemate/social'),'enctype'=>'multipart/form-data'],compact('group','id')) ?></details>
<?php endif ?>
<?php if ($manager && $group['recruiting']) echo elgg_view('gamemate/invite',['scope'=>'clan','ref'=>$id]); ?>
<?php if ($owner===$uid): ?>
<details class="nx-box sp-config"><summary>Quản lý kênh quân đoàn</summary>
<?= elgg_view_form('gamemate/spaces',[],['op'=>'channel','ref'=>$id]) ?>
<?php foreach ($db->fetchAllAssociative('SELECT * FROM '.Hub::table('channels').' WHERE clan=?',[$id]) as $custom): ?>
<details><summary>Chỉnh sửa # <?= $esc($custom['name']) ?></summary><?= elgg_view_form('gamemate/spaces',[],['op'=>'channel','ref'=>$id,'custom'=>$custom]) ?></details>
<?php endforeach ?></details>
<?php endif ?>
<div class="social-grid">
<section class="nx-box chat-room" data-draft="<?= $uid ?>:clan:<?= $id ?>:<?= $channel ?>" data-clan-id="<?= $id ?>" data-channel="<?= $channel ?>">
<nav class="gm-channels" aria-label="Kênh quân đoàn"><?php foreach ($channels as $key=>$label): ?><a class="<?= $channel===$key?'active':'' ?>" href="<?= Social::clanUrl($id,$key) ?>"># <?= $esc($label) ?></a><?php endforeach ?></nav>
<h3><?= $channel==='all'?'Chat chung · Tất cả tier':$esc($channels[$channel]) ?></h3>
<a class="arc-link" href="<?= GameMate\Forum::link('clan',$id,$channel) ?>">Bình chọn</a><?= elgg_view('gamemate/silence',['scope'=>'clan','room'=>$id,'channel'=>$channel]) ?><a class="arc-link" href="<?= htmlspecialchars(GameMate\Archive::link('clan',$id,$channel)) ?>">Tìm tin</a><?php if ($pin): ?><a class="gm-bookmark" href="?channel=<?= $channel ?>&amp;before=<?= (int)$pin['id']+1 ?>#msg-<?= (int)$pin['id'] ?>">📌 <?= $esc(elgg_get_excerpt($pin['body'],70)) ?></a><?php endif ?>
<?php if ($before): ?><a href="<?= Social::clanUrl($id,$channel) ?>">Về tin mới nhất ↓</a><?php endif ?>
<div class="chat-history" aria-live="polite" data-archive="<?= $before ?>" data-empty="Chưa có tin nhắn. Hãy chào cả đội!">
<?php if ($older): ?><a href="?channel=<?= $channel ?>&amp;before=<?= (int)$rows[0]['id'] ?>">Xem tin cũ hơn</a><?php endif ?>
<?php foreach ($rows as $row): $author=get_user((int)$row['author']); ?>
<?php echo elgg_view('gamemate/bubble',['sent'=>(int)$row['created_at'],'sender'=>(int)$row['author'],
'rx'=>$rx[$row['id']]??[],'id'=>(int)$row['id'],'room'=>$id,'out'=>$uid==(int)$row['author'],'author'=>$aliases[$row['author']]??$author?->getDisplayName()??'Thành viên',
'text'=>$row['body'],'quote'=>$row['quote'],'unread'=>false,'recalled'=>$row['recalled'],'edited'=>$row['edited'],
'writable'=>$writable,'pin'=>$manager&&!$row['recalled'],'pinned'=>$row['pinned'],'edit'=>$writable && $uid==(int)$row['author']&&!$row['recalled'],
'time'=>(new DateTimeImmutable('@'.$row['created_at']))->setTimezone(GameMate\Recruitment::zone())->format('H:i · d/m/Y'),
]); ?>
<?php endforeach ?>
</div>
<?= elgg_view('gamemate/taglist',['ids'=>array_merge(...array_values($roster))]) ?>
<div class="gm-writing"  aria-live="polite"></div>
<?php if ($writable): ?>
<?= Social::form('clan_chat',$args+['channel'=>$channel],'Gửi',$channel==='all'?'Nhắn cho cả quân đoàn…':'Nhắn trong kênh hoặc @tài_khoản…',2000) ?>
<?php else: ?><p>Kênh chỉ đọc · Chỉ quản lý được gửi tin.</p><?php endif ?>
</section>
<aside class="nx-box" id="roster">
<h3><?= $manager?'Quản lý thành viên':'Thành viên' ?></h3>
<?php if ($manager || GameMate\Forum::can($id,$uid,"approve")): foreach ($db->fetchFirstColumn('SELECT player FROM '.Hub::table('clan_requests').' WHERE clan=? ORDER BY created_at',[$id]) as $applicant): ?>
<div class="gm-pending">Đơn mới · <?= $esc(get_user($applicant)?->getDisplayName()) ?>
<?= Social::form('approve',$args+['player'=>$applicant],'Duyệt') ?><?= Social::form('reject',$args+['player'=>$applicant],'Từ chối') ?></div>
<?php endforeach; endif ?>
<?php foreach ($tiers as $tier=>$label): if (empty($roster[$tier])) continue; ?>
<h4><?= $label ?> · <?= count($roster[$tier]) ?></h4>
<?php foreach ($roster[$tier] as $player): $u=get_user($player); if (!$u) continue; ?>
<div class="gm-player"><a href="<?= $esc($u->getURL()) ?>"><img class="nx-avatar" src="<?= $esc($u->getIconURL('small')) ?>" alt=""> <i class="gm-dot" data-online="<?= $player ?>"></i><?= $esc($aliases[$player]??$u->getDisplayName()) ?></a><?php if(isset($aliases[$player])): ?><small>@<?= $esc($u->username) ?></small><?php endif ?>
<?php foreach(GameMate\Forum::roles($id,$player) as $role): [$icon,$color]=GameMate\Guild::BADGES[$role['badge']]; ?><small style="color:<?= $color ?>"><?= $icon ?> <?= $esc($role['label']) ?></small><?php endforeach ?>
<?php $deputy=in_array($player,$deputies,true); if ($deputy): ?><small> · Phó đoàn</small><?php endif ?>
<?php if ($owner===$uid && $player!==$owner): ?>
<details class="gx-member"><summary aria-label="Quản lý <?= $esc($u->getDisplayName()) ?>"><?= elgg_view_icon('cog') ?> Quản lý</summary>
<?= Social::form('tier',$args+['player'=>$player,'current'=>$tier],'Lưu') ?>
<details><summary>Phân quyền</summary><?= Social::form($deputy?'demote':'promote',$args+['player'=>$player],$deputy?'Gỡ quyền phó đoàn':'Bổ nhiệm phó đoàn') ?></details>
<details><summary>Mời ra khỏi quân đoàn</summary><?= Social::form('kick',$args+['player'=>$player],'Xác nhận mời ra') ?></details></details>
<?php endif ?>
</div>
<?php endforeach; endforeach ?>
</aside>
</div></div>
<?php
echo elgg_view_page($esc($group['name']),['title'=>false,'content'=>ob_get_clean(),'sidebar'=>false,'filter'=>false]);
