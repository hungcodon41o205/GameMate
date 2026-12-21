<?php
elgg_require_css('gamemate/chatmarks');
elgg_import_esm('gamemate/chatmarks');
elgg_require_css('gamemate/archive');
elgg_import_esm('gamemate/seek');
use GameMate\Hub;
use GameMate\Social;
elgg_import_esm('gamemate/chat');
elgg_import_esm('gamemate/pulse');
$uid=elgg_get_logged_in_user_guid();
$aliases=Hub::db()->fetchAllKeyValue('SELECT player,nickname FROM '.Hub::table('aliases').' WHERE owner=?',[$uid]);
$people=[];
$threads=[];
$messages=elgg_get_entities(['type'=>'object','subtype'=>'messages','owner_guid'=>$uid,'limit'=>false]);
foreach ($messages as $m) {
    if ($m->gm_hidden) continue;
    $from=(int)$m->fromId;
    $to=(int)$m->toId;
    if ($from!==$uid && $to!==$uid) continue;
    $other=$from===$uid?$to:$from;
    if ($other!==$uid) $threads[$other][]=$m;
}
foreach (elgg_get_entities(['type'=>'user','limit'=>false]) as $u) {
    if ($u->guid!==$uid && !$u->isBanned() && !GameMate\Friends::blocked($uid,$u->guid)) $people[$u->guid]=$u;
}
$ordered=array_unique(array_merge(array_keys($threads),array_keys($people)));
$ordered=array_values(array_intersect($ordered,array_keys($people)));
$peer=(int)get_input('peer');
if ($peer && GameMate\Friends::blocked($uid,$peer)) throw new \Elgg\Exceptions\Http\GatekeeperException('Không thể trò chuyện với tài khoản này.');
if (get_input('list')==='1') $peer=0;
elseif (!isset($people[$peer])) $peer=$ordered[0]??0;
$esc=fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$name=fn($id)=>$esc($aliases[$id]??$people[$id]->getDisplayName());
ob_start();
?>
<div class="social-chat <?= $peer?'gm-open-room':'gm-contacts' ?>">
 <aside class="nx-box">
 <a class="nx-cta" href="<?= elgg_generate_url('gamemate:groups') ?>">Trò chuyện nhóm →</a>
 <?php $rooms=Hub::db()->fetchAllAssociative('SELECT c.id,c.name,c.game FROM '.Hub::table('clans').' c JOIN '.Hub::table('clan_members').' m ON m.clan=c.id WHERE m.player=? ORDER BY c.name',[$uid]); ?>
 <?php if ($rooms): ?><h3>Chat quân đoàn</h3>
 <?php foreach ($rooms as $room): ?>
 <a class="nx-item" href="<?= Social::clanUrl($room['id']) ?>"><img src="<?= Social::icon($room['game']) ?>" width="26" height="26" alt=""><?= $esc($room['name']) ?></a>
 <?php endforeach ?><hr><?php endif ?>
 <div class="nx-title"><h3>Trò chuyện riêng</h3><a href="<?= elgg_generate_url('gamemate:friends') ?>">Bạn bè →</a></div>
 <input type="search" placeholder="Tìm bạn bè…" aria-label="Tìm bạn bè" id="chat-filter">
 <?php foreach($ordered as $id): ?>
 <a class="nx-item" data-peer="<?= $esc($people[$id]->getDisplayName()) ?>" href="<?= elgg_generate_url('gamemate:chat',['peer'=>$id]) ?>" <?= $id===$peer?'aria-current="page"':'' ?>>
 <img src="<?= $esc($people[$id]->getIconURL('small')) ?>" class="nx-avatar" alt="">
 <div><i class="gm-dot" data-online="<?= $id ?>"></i><?= $name($id) ?><small><?= isset($threads[$id])?$esc(elgg_get_excerpt(strip_tags($threads[$id][0]->description),26)):'@'.$esc($people[$id]->username) ?></small></div></a>
 <?php endforeach ?>
 </aside>
 <?php if ($peer): $user=$people[$peer]; ?>
 <section class="nx-box chat-room" data-draft="<?= $uid ?>:dm:<?= $peer ?>" data-peer-id="<?= $peer ?>">
 <header class="dm-person">
 <a class="gm-back" aria-label="Danh sách trò chuyện" href="?list=1"><?= elgg_view_icon('arrow-left') ?></a>
 <a class="dm-identity" href="<?= $esc($user->getURL()) ?>"><img class="nx-avatar" src="<?= $esc($user->getIconURL('small')) ?>" alt=""><span><strong><?= $name($peer) ?></strong><i class="gm-dot" data-label data-online="<?= $peer ?>">Đang kiểm tra…</i></span></a>
 <?php $friendState=\GameMate\Friends::status(elgg_get_logged_in_user_entity(),$user); if ($friendState==='friends'): ?>
 <button type="button" id="gm-call" aria-label="Gọi thoại" title="Gọi thoại"><?= elgg_view_icon('phone') ?></button>
 <?php else: ?>
 <button type="button" id="gm-call-info" aria-label="Kết bạn để gọi thoại" title="Kết bạn để gọi thoại" data-url="<?= $esc(elgg_generate_url('gamemate:friends',['tab'=>$friendState,'q'=>$user->username])) ?>"><?= elgg_view_icon('phone') ?></button>
 <?php endif ?>
 <button type="button" aria-label="Công cụ trò chuyện" aria-expanded="false" aria-controls="dm-tools" id="dm-options"><?= elgg_view_icon('ellipsis-h') ?></button>
 </header>
 <div id="dm-tools" class="gm-room-tools" hidden>
 <span class="pf-note" hidden data-activity="<?= $peer ?>"></span>
 <a class="arc-link" href="<?= elgg_normalize_url('messages/inbox/'.elgg_get_logged_in_user_entity()->username) ?>"><?= elgg_view_icon('inbox') ?> Hộp thư</a>
 <a class="arc-link" href="<?= GameMate\Forum::link('dm',$peer) ?>"><?= elgg_view_icon('chart-bar') ?> Bình chọn</a><?= elgg_view('gamemate/silence',['scope'=>'dm','room'=>$peer]) ?><a class="arc-link" href="<?= htmlspecialchars(GameMate\Archive::link('dm',$peer)) ?>"><?= elgg_view_icon('search') ?> Tìm tin</a><details><summary title="Đặt biệt danh riêng"><?= elgg_view_icon('pen') ?> Biệt danh</summary><?= Social::form('alias',['target'=>$peer],'Lưu','Để trống để xóa biệt danh',32) ?></details>
 </div>
 <?php foreach ($threads[$peer]??[] as $pinned): if ($pinned->gm_pin): ?><a class="gm-bookmark" href="#msg-<?= $pinned->guid ?>">📌 <?= $esc(elgg_get_excerpt(strip_tags($pinned->description),55)) ?></a><?php break; endif; endforeach ?>
 <div class="chat-history"  aria-live="polite" data-empty="Chưa có tin nhắn. Gửi lời chào đến <?= $name($peer) ?>!">
 <?php $rx=GameMate\ChatMarks::batch('dm',$peer,'all',$threads[$peer]??[]);
 foreach(array_reverse($threads[$peer]??[]) as $message): ?>
 <?php
 $out=(int)$message->fromId===$uid;
 $recalled=(bool)$message->gm_recalled;
 echo elgg_view('gamemate/bubble',['sent'=>(int)$message->time_created,'sender'=>(int)$message->fromId,
 'rx'=>$rx[$message->guid]??[],'out'=>$out,'recalled'=>$recalled,'id'=>$message->guid,'room'=>0,'author'=>'','quote'=>$message->gm_quote,
 'text'=>html_entity_decode(strip_tags($message->description),ENT_QUOTES,'UTF-8'),'unread'=>!$out&&!$message->readYet,
 'edited'=>$message->gm_edited,'pin'=>!$recalled,'pinned'=>$message->gm_pin,'edit'=>$out&&!$recalled&&$message->gm_inbox,
 'time'=>(new DateTimeImmutable('@'.$message->time_created))->setTimezone(GameMate\Recruitment::zone())->format('H:i · d/m/Y').($out?(GameMate\Direct::seen($message)?' · Đã xem':' · Đã gửi'):''),
 ]); ?>
 <?php endforeach ?>
 </div>
 <div class="gm-writing" aria-live="polite"></div>
 <?= Social::form('chat',['target'=>$peer],'Gửi','Nhắn tin cho '.$name($peer),2000) ?>
 </section>
 <?php endif ?>
</div>
<?php
echo elgg_view_page('Trò chuyện',['title'=>false,'content'=>ob_get_clean(),'sidebar'=>false,'filter'=>false]);
