<?php
use GameMate\Lobby;
use GameMate\Social;
$post=elgg_entity_gatekeeper((int)$vars['guid'],'object','gm_post');
if (!Lobby::allowed($post)) throw new \Elgg\Exceptions\Http\GatekeeperException('Phòng chỉ mở cho đội đã duyệt và chưa kết thúc.');
elgg_require_css('gamemate/squad');
elgg_import_esm('gamemate/lobby');
$uid=elgg_get_logged_in_user_guid();
$s=Lobby::state($post);
$me=$s['slots'][$uid]??null;
if (!$me) throw new \Elgg\Exceptions\Http\GatekeeperException();
$esc=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$started=$s['deadline']<=time();
$size=$s['game']['size'];
$reserved=max(0,$size-$s['open']-count($s['slots']));
ob_start();
?>
<section class="sq-room" data-lobby="<?= $post->guid ?>" data-version="<?= md5(json_encode([$s,$started])) ?>" data-seconds="<?= max(0,$s['deadline']-time()) ?>">
<a href="<?= $post->link() ?>">← Chi tiết tin tuyển</a>
<header style="background-image:linear-gradient(90deg,#080f21f5,#10132775),url('<?= Social::cover($post->game_key) ?>')">
<div><div class="gm-label">PHÒNG CHỜ / <?= $esc($s['game']['name']) ?></div><h1><?= $esc($post->title) ?></h1>
<span><?= $post->localTime()->format('H:i · d/m/Y') ?> UTC+7</span></div>
<div class="sq-clock"><?= $started?'Đã đến giờ chơi':($s['launch']?'Vào trận sau':'Còn lại theo lịch') ?><b>--:--:--</b></div>
</header>
<div class="sq-title"><h2>Đội hình · <?= $size-$s['open'] ?>/<?= $size ?></h2><strong><?= $s['ready'] ?>/<?= count($s['slots']) ?> tài khoản sẵn sàng</strong></div>
<div class="sq-slots" style="--team:<?= $size ?>">
<?php foreach ($s['slots'] as $id=>$slot): $u=get_user($id); ?>
<article class="<?= $slot['ready']?'ready':'' ?>">
<small><?= $id==$post->owner_guid?'★ Chủ đội':'Thành viên' ?><?= $id===$uid?' · Bạn':'' ?></small>
<?php if ($u): ?><img src="<?= $esc($u->getIconURL('medium')) ?>" alt=""><a href="<?= $esc($u->getURL()) ?>"><i data-online="<?= $id ?>" class="gm-dot"></i><?= $esc($u->getDisplayName()) ?></a><?php endif ?>
<span><?= $esc($slot['role']) ?></span><b><?= $slot['ready']?'✓ Sẵn sàng':'Chưa sẵn sàng' ?></b>
</article>
<?php endforeach ?>
<?php for ($i=0;$i<$reserved;$i++): ?><article><b>✓ Có sẵn</b><small>Không gắn tài khoản</small></article><?php endfor ?>
<?php for ($i=0;$i<$s['open'];$i++): ?><article><b>＋ Vị trí trống</b><small><?= $post->active()?'Đang tuyển':'Đã đóng tuyển' ?></small></article><?php endfor ?>
</div>
<?php if ($started): ?><div class="sq-controls">Đã đến giờ chơi. Mở <?= $esc($s['game']['name']) ?> và vào đội cùng đồng đội.</div>
<?php else: ?>
<div class="sq-controls">
<?= elgg_view_form('gamemate/lobby',[],['post'=>$post,'me'=>$me,'roles'=>$s['game']['roles']]) ?>
<?php if ($post->mine()) echo elgg_view_form('gamemate/lobby',[],['post'=>$post,'launch'=>$s['launch'],'full'=>$s['full']]); ?>
</div>
<p>Chủ đội có thể đếm ngược sớm khi đã đủ người và mọi tài khoản sẵn sàng. Lưu lại vị trí hoặc hủy sẵn sàng sẽ dừng đếm ngược.</p>
<?php endif ?>
<?php if ($post->mine() && !$started && $s['open'] && $post->gm_state==='open') echo elgg_view('gamemate/invite',['scope'=>'team','ref'=>$post->guid,'slots'=>$s['slots'],'post'=>$post]); ?>
<?= elgg_view('gamemate/lobbychat',['owner'=>$post->mine()]) ?>
</section>
<?php
echo elgg_view_page('Phòng chờ',['content'=>ob_get_clean(),'filter'=>false,'sidebar'=>false,'title'=>false]);
