<?php
elgg_require_css('gamemate/chatmarks');
elgg_import_esm('gamemate/chatmarks');
elgg_require_css('gamemate/archive');
elgg_import_esm('gamemate/seek');
use GameMate\Hub;
use GameMate\Spaces;
elgg_require_css('gamemate/spaces');
$uid=elgg_get_logged_in_user_guid();
$db=Hub::db();
$groups=Hub::table('circles');
$members=Hub::table('circle_members');
$chat=Hub::table('circle_chat');
$rooms=$db->fetchAllAssociativeIndexed("SELECT g.id,g.name,g.owner FROM $groups g JOIN $members m ON g.id=m.room WHERE m.player=? ORDER BY g.id DESC",[$uid]);
$id=(int)get_input('room');
if ($id && !isset($rooms[$id])) throw new \Elgg\Exceptions\Http\GatekeeperException('Bạn không thuộc nhóm này.');
$id=$id?:array_key_first($rooms);
$friends=GameMate\Friends::ids($uid);
$esc=fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$form=fn($op,$more=[])=>elgg_view_form('gamemate/spaces',$op==='send'?['enctype'=>'multipart/form-data']:[],['op'=>$op,'ref'=>$id]+$more);
ob_start();
?>
<div class="sp-layout">
<aside class="nx-box"><a href="<?= elgg_generate_url('gamemate:chat') ?>">← Tin nhắn riêng</a><h2>Nhóm bạn bè</h2>
<details class="sp-config" <?= !$id?'open':'' ?>><summary>＋ Tạo nhóm</summary>
<?php if ($friends): echo $form('create',compact('friends')); else: ?><a href="<?= elgg_generate_url('gamemate:friends') ?>">Kết bạn để tạo nhóm →</a><?php endif ?></details>
<?php foreach ($rooms as $key=>$g): ?><a class="sp-link <?= $key==$id?'on':'' ?>" href="?room=<?= $key ?>"># <?= $esc($g['name']) ?></a><?php endforeach ?>
</aside>
<?php if ($id):
$ids=array_map('intval',$db->fetchFirstColumn("SELECT player FROM $members WHERE room=? ORDER BY player",[$id]));
$own=$rooms[$id]['owner']==$uid;
$at=max(0,(int)get_input('at'));
$rows=$db->fetchAllAssociative("SELECT * FROM $chat WHERE room=? AND (?=0 OR id<=?) ORDER BY id DESC LIMIT 100",[$id,$at,$at]);
?>
<section class="nx-box sp-room" data-draft="<?= $uid ?>:group:<?= $id ?>" <?= $at?"":"data-group=\"$id\"" ?> data-last="<?= $rows[0]['id']??0 ?>">
<small>TRÒ CHUYỆN NHÓM · <?= count($ids) ?> THÀNH VIÊN</small>
<h2><?= $esc($rooms[$id]['name']) ?></h2>
<div class="gm-group-options"><a class="arc-link" href="<?= GameMate\Forum::link('group',$id) ?>">Bình chọn</a><?= elgg_view('gamemate/silence',['scope'=>'group','room'=>$id]) ?><a class="arc-link" href="<?= htmlspecialchars(GameMate\Archive::link('group',$id)) ?>">Tìm tin</a><?php if($at): ?><a href="?room=<?= $id ?>">Về tin mới nhất</a><?php endif ?></div><div class="sp-log" role="log">
<?= elgg_view('gamemate/group-log',compact('rows')) ?></div>
<?= elgg_view('gamemate/taglist',compact('ids')) ?>
<div class="gm-writing" aria-live="polite"></div><div id="latest"><?= $form('send') ?></div>
</section>
<aside class="nx-box"><h3>Thành viên</h3>
<?php foreach ($ids as $player): $u=get_user($player); if (!$u) continue; ?>
<div class="sp-member"><img src="<?= $esc($u->getIconURL('small')) ?>" alt=""><div><a href="<?= $esc($u->getURL()) ?>"><?= $esc($u->getDisplayName()) ?></a><small>@<?= $esc($u->username) ?></small></div>
<?php if ($player==$rooms[$id]['owner']): ?><small>Chủ nhóm</small><?php elseif ($own): echo $form('kick',compact('player')); endif ?></div>
<?php endforeach ?>
<?php if (!$own): echo $form('leave'); elseif ($available=array_diff($friends,$ids)): ?><details class="sp-config"><summary>＋ Thêm bạn</summary><?= $form('add',['friends'=>$available]) ?></details><?php endif ?>
</aside>
<?php else: ?><section class="nx-box"><h2>Tạo nhóm chơi cùng bạn bè</h2><p>Đặt tên, chọn bạn và gửi tin nhắn đầu tiên.</p></section><?php endif ?>
</div>
<?php echo elgg_view_page('Nhóm bạn bè',['content'=>ob_get_clean(),'title'=>false,'sidebar'=>false,'filter'=>false]);
