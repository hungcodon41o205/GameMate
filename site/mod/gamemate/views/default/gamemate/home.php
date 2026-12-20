<?php
elgg_require_css('gamemate/catalog');
use GameMate\Hub;
$u=elgg_get_logged_in_user_entity();
$hub=fn($tab)=>elgg_generate_url('gamemate:hub',['tab'=>$tab]);
$find=elgg_generate_url('gamemate:find');
$esc=fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$nav=[
 ['house','Trang chủ',elgg_get_site_url()],['trophy','Xếp hạng',elgg_generate_url('gamemate:ranks')],['users','Quân đoàn',elgg_generate_url('gamemate:community')],['gamepad','Tìm đồng đội',$find],
 ['users','Đội của tôi',elgg_generate_url('gamemate:teams')],['calendar','Lịch chơi',$hub('schedule')],
 ['trophy','Battle Pass & Giải đấu',elgg_generate_url('gamemate:arena')],
 ['user','Trạng thái & thông báo',elgg_generate_url('gamemate:preferences')],
 ['gift','Nhiệm vụ & Cửa hàng',elgg_generate_url('gamemate:rewards')],
 ['user-plus','Bạn bè',elgg_generate_url('gamemate:friends')],['star','Đội phù hợp',$hub('suggestions')],['user','Hồ sơ game thủ',elgg_generate_url('gamemate:profile')],
];
$feed=$u ? GameMate\Recruitment::search(array_fill_keys(['game','rank','role','date','from','until','mic','mine'],''),0):[];
?>
<div class="nx-home">
 <aside class="nx-side nx-box">
  <h4>Khám phá</h4>
  <?php foreach ($nav as [$icon,$label,$link]): ?><a href="<?= $link ?>"><?= elgg_view_icon($icon) ?><?= $label ?></a><?php endforeach ?>
  <h4>Cộng đồng</h4>
  <?php foreach (['activity'=>'Bảng tin','thewire/all'=>'Bài viết ngắn','groups/all'=>'Nhóm game','members'=>'Thành viên','discussion/all'=>'Thảo luận'] as $path=>$label): ?><a href="<?= elgg_normalize_url($path) ?>"><span>#</span><?= $label ?></a><?php endforeach ?>
  <?php if ($u): ?>
   <h4>Tài khoản</h4>
   <a href="<?= $esc($u->getURL()) ?>"><img class="nx-avatar" src="<?= $esc($u->getIconURL('small')) ?>" alt=""><?= $esc($u->getDisplayName()) ?></a>
   <a href="<?= elgg_normalize_url('settings/user/'.rawurlencode($u->username)) ?>"><?= elgg_view_icon('gear') ?>Cài đặt</a>
  <?php endif ?>
 </aside>
 <main class="nx-stream">
  <nav class="nx-tabs"><a aria-current="page" href="<?= elgg_get_site_url() ?>">Dành cho bạn</a><a href="<?= elgg_normalize_url('activity') ?>">Hoạt động</a><a href="<?= $find ?>">Tuyển đội</a><a href="<?= elgg_normalize_url('groups/all') ?>">Nhóm</a></nav>
  <div class="nx-hero">
   <?= elgg_view('gamemate/arena') ?>
   <div><small>GAMEMATE // LFG</small><h1>Tìm đồng đội.<br>Chơi cùng nhau.</h1>
   <a class="nx-cta" href="<?= $u?$find:elgg_normalize_url('register') ?>"><?= $u?'Tìm đội ngay':'Tạo tài khoản' ?> →</a></div>
  </div>
  <?php if ($u): ?>
  <section class="nx-box nx-compose"><h3><?= elgg_view_icon('pen') ?> Chia sẻ với cộng đồng</h3><?= elgg_view_form('gamemate/compose', ['action'=>elgg_normalize_url('action/gamemate/feed'),'enctype'=>'multipart/form-data']) ?></section>
  <?php endif ?>
  <h3 class="nx-heading">Bài viết mới</h3>
  <div class="nx-box nx-wire"><?= elgg_list_entities(['type'=>'object','subtype'=>'thewire','wheres'=>[[GameMate\Threads::class,'roots']],'limit'=>6,'no_results'=>'Chưa có bài viết. Hãy là người đầu tiên chia sẻ!','pagination'=>false]) ?></div>
  <a class="nx-all" href="<?= elgg_normalize_url('thewire/all') ?>">Xem tất cả bài viết →</a>
 </main>
 <aside class="nx-right">
  <section class="nx-box"><h3>Trò chơi</h3>
   <?php foreach (GameMate\Profiles::games() as $key=>$g): ?>
   <a class="nx-item nx-game-link" href="<?= GameMate\Social::url($key) ?>"><img class="xp-thumb" width="44" height="32" alt="" src="<?= htmlspecialchars(\GameMate\Social::icon($key)) ?>"><strong><?= $g['name'] ?></strong><span aria-hidden="true">›</span></a>
   <?php endforeach ?>
  </section>
  <?php if ($u): ?>
  <section class="nx-box"><h3>Đang tuyển</h3>
   <?php foreach (array_slice($feed,0,4) as $p): ?><a class="nx-item" href="<?= $p->link() ?>"><?= $esc($p->title) ?><span><?= $p->localTime()->format('H:i') ?></span></a><?php endforeach ?>
   <?php if (!$feed): ?><p>Chưa có đội đang tuyển.</p><?php endif ?>
   <a href="<?= elgg_generate_url('gamemate:add') ?>">＋ Đăng tin tuyển đồng đội</a>
  </section>
  <section class="nx-box"><h3>Lịch sắp tới</h3>
   <?php $schedule=Hub::schedule(false,3); foreach ($schedule as $p): ?><a class="nx-item" href="<?= $p->link() ?>"><?= $esc($p->title) ?><span><?= $p->localTime()->format('d/m H:i') ?></span></a><?php endforeach ?>
   <?php if (!$schedule): ?><p>Bạn chưa có lịch chơi.</p><?php endif ?>
   <a href="<?= $hub('schedule') ?>">Xem lịch →</a>
  </section>
  <?php endif ?>
  <section class="nx-box"><h3>Thành viên mới</h3>
   <?php foreach (elgg_get_entities(['type'=>'user','limit'=>5]) as $member): ?><a class="nx-item" href="<?= $esc($member->getURL()) ?>"><img class="nx-avatar" src="<?= $esc($member->getIconURL('small')) ?>" alt=""><?= $esc($member->getDisplayName()) ?></a><?php endforeach ?>
  </section>
 </aside>
</div>
