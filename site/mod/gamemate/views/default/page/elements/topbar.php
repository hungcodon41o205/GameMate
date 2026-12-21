<?php
elgg_require_css('gamemate/preferences');
elgg_require_css('gamemate/notifications');
elgg_require_css('gamemate/mobile');
elgg_require_css('gamemate/interactions');
elgg_require_css('gamemate/controls');
elgg_import_esm('gamemate/interactions');
$u = elgg_get_logged_in_user_entity();
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$hub = fn($tab)=>elgg_generate_url('gamemate:hub',['tab'=>$tab]);
$esc = fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
elgg_import_esm('gamemate/nav');
if ($u) {elgg_import_esm('gamemate/voice');elgg_import_esm('gamemate/live');}
elgg_import_esm('gamemate/pulse');
?>
<div class="nx-header">
 <?= elgg_view('page/elements/header_logo') ?>
 <form class="nx-search" method="get" action="<?= elgg_generate_url('default:search') ?>">
  <?= elgg_view_icon('search') ?><input type="search" name="q" required aria-label="Tìm trong cộng đồng" placeholder="Tìm game thủ, nhóm, bài viết…">
 </form>
 <nav class="nx-main">
 <?php foreach (['/'=>'Trang chủ','/gamemate/community'=>'Cộng đồng','/gamemate/find'=>'Tìm đồng đội','/gamemate/teams'=>'Đội của tôi','/gamemate/hub/schedule'=>'Lịch chơi'] as $url=>$name): ?>
  <a href="<?= elgg_normalize_url(ltrim($url,'/')) ?>" <?= $path===$url?'aria-current="page"':'' ?>><?= $name ?></a>
 <?php endforeach ?>
 </nav>
 <?php if ($u): ?>
 <a class="nx-icon" id="gm-bell" aria-label="Thông báo" href="<?= $hub('alerts') ?>"><?= elgg_view_icon('bell') ?><?php $n=GameMate\Hub::unread(); ?><b id="gm-count" <?= $n?"":"hidden" ?>><?= $n?:'' ?></b></a>
 <a class="nx-icon" aria-label="Tin nhắn" href="<?= elgg_generate_url('gamemate:chat') ?>"><?= elgg_view_icon('comment') ?></a>
 <a href="<?= elgg_generate_url('gamemate:add') ?>" class="nx-cta nx-post">＋ Đăng tin</a>
 <?php else: ?>
 <a href="<?= elgg_normalize_url('login') ?>">Đăng nhập</a>
 <?php if (elgg_get_config('allow_registration')): ?><a class="nx-cta" href="<?= elgg_normalize_url('register') ?>">Đăng ký</a><?php endif ?>
 <?php endif ?>
 <details class="nx-drawer">
  <summary aria-label="Menu chính"><?php if ($u): ?><img class="nx-avatar" src="<?= $esc($u->getIconURL('small')) ?>" alt=""><span><?= $esc($u->getDisplayName()) ?></span><?php endif ?><?= elgg_view_icon('bars') ?></summary>
  <section>
   <form action="<?= elgg_generate_url('default:search') ?>"><input type="search" required name="q" placeholder="Tìm kiếm cộng đồng" aria-label="Tìm kiếm"></form>
   <a href="<?= elgg_get_site_url() ?>">Trang chủ</a>
   <a href="<?= elgg_generate_url('gamemate:community') ?>">Cộng đồng & quân đoàn</a>
   <?php if ($u): foreach (GameMate\Hub::db()->fetchAllKeyValue('SELECT c.id,c.name FROM '.GameMate\Hub::table('clans').' c JOIN '.GameMate\Hub::table('clan_members').' m ON m.clan=c.id WHERE m.player=?',[$u->guid]) as $cid=>$cname): ?>
    <a href="<?= GameMate\Social::clanUrl($cid) ?>">↳ Chat · <?= $esc($cname) ?></a>
   <?php endforeach; endif ?>
   <?php if ($u): ?>
   <a href="<?= elgg_generate_url('gamemate:profile') ?>">Hồ sơ game thủ</a>
   <a href="<?= elgg_generate_url('gamemate:friends') ?>">Bạn bè và lời mời</a>
   <a href="<?= elgg_generate_url('gamemate:groups') ?>">Nhóm bạn bè</a>
   <a href="<?= elgg_generate_url('gamemate:archive') ?>">Tin đã lưu &amp; lời nhắc</a>
   <a href="<?= elgg_generate_url('gamemate:preferences') ?>">Trạng thái &amp; thông báo</a>
   <a href="<?= elgg_generate_url('gamemate:arena') ?>">Battle Pass · Giải đấu · Highlight</a>
   <?php if (elgg_is_admin_logged_in()): ?><a href="<?= elgg_generate_url('gamemate:review') ?>">Kiểm duyệt cộng đồng</a><?php endif ?>
   <a href="<?= elgg_generate_url('gamemate:rewards') ?>">Nhiệm vụ &amp; Cửa hàng</a>
   <a href="<?= elgg_generate_url('gamemate:ranks') ?>">Bảng xếp hạng</a>
   <a href="<?= elgg_generate_url('gamemate:find') ?>">Tìm đồng đội</a>
   <a href="<?= $esc($u->getURL()) ?>">Trang cá nhân</a>
   <a href="<?= elgg_generate_url('gamemate:add') ?>">Đăng tin tuyển đội</a>
   <a href="<?= elgg_generate_url('gamemate:teams') ?>">Đội của tôi</a>
   <a href="<?= $hub('schedule') ?>">Lịch chơi</a>
   <a href="<?= $hub('suggestions') ?>">Gợi ý đội</a>
   <a href="<?= elgg_normalize_url('settings/user/'.rawurlencode($u->username)) ?>">Cài đặt tài khoản</a>
   <?php if (elgg_is_admin_logged_in()): ?><a href="<?= elgg_normalize_url('admin') ?>">Quản trị</a><?php endif ?>
   <?= elgg_view('output/url',['href'=>'action/logout','is_action'=>true,'text'=>'Đăng xuất']) ?>
   <?php endif ?>
   <?= elgg_view_menu('site',['sort_by'=>'text','max_display_items'=>100,'prepare_toggle'=>false]) ?>
  </section>
 </details>
</div>

<?php if ($u): ?>
<nav class="gm-dock" aria-label="Điều hướng nhanh">
<?php foreach ([
 ['activity','home','Bảng tin'],
 ['gamemate/community','users','Cộng đồng'],
 ['gamemate/find','gamepad','Tìm đội'],
 ['gamemate/chat?list=1','comment','Chat'],
 ['profile/'.rawurlencode($u->username),'user','Cá nhân']
] as [$to,$icon,$label]): ?>
<a href="<?= $esc(elgg_normalize_url($to)) ?>" <?= $path==='/'.explode('?',$to)[0]?'aria-current="page"':'' ?>><?= elgg_view_icon($icon) ?><span><?= $label ?></span></a>
<?php endforeach ?>
</nav>
<?php endif ?>
