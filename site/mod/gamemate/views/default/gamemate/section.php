<?php
$path = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$area = explode('/', $path)[0];
$user = elgg_get_logged_in_user_entity();
$community = ['activity'=>'Bảng tin','thewire/all'=>'Bài viết','members'=>'Game thủ','groups/all'=>'Nhóm','discussion/all'=>'Thảo luận'];
$teams = ['gamemate/find'=>'Tìm đội','gamemate/teams'=>'Đơn của tôi','gamemate/teams?tab=hosting'=>'Tin đã đăng','gamemate/hub/schedule'=>'Lịch chơi','gamemate/hub/alerts'=>'Thông báo'];
$personal = [];
if ($user) {
    $name = rawurlencode($user->username);
    $personal = ['gamemate/chat'=>'Trò chuyện','gamemate/friends'=>'Bạn bè',"profile/$name"=>'Trang cá nhân','gamemate/profile'=>'Hồ sơ game',"messages/inbox/$name"=>'Hộp thư',"settings/user/$name"=>'Cài đặt'];
}
if ($path==='gamemate/hub/alerts' || $path==='gamemate/friends' || str_starts_with($path,'gamemate/clan/') || $path==='gamemate/community' || $path==='gamemate/chat') return;
if (in_array($area,['members','groups','discussion','activity','thewire','blog','file','bookmarks','search','pages'],true)) {
    $links = $community;
    $title = 'Cộng đồng';
    $icon = 'users';
} elseif ($user && (in_array($area,['profile','settings','messages','friends','notifications'],true) || $path==='gamemate/profile')) {
    $links = $personal;
    $title = $area==='messages' ? 'Tin nhắn' : 'Tài khoản';
    $icon = $area==='messages' ? 'comment' : 'user';
} elseif ($user && $path==='gamemate/ranks') {
    $links = ['gamemate/community'=>'Cộng đồng game','members'=>'Game thủ','gamemate/ranks'=>'Xếp hạng'];
    $title = 'Khám phá';
    $icon = 'trophy';
} elseif ($user && preg_match('~^gamemate/(teams|post|lobby|hub)(/|$)~',$path)) {
    $links = $teams;
    $title = 'Trung tâm đội';
    $icon = 'gamepad';
} else {
    return;
}
?>
<nav class="nx-section" aria-label="<?= $title ?>">
 <strong><?= elgg_view_icon($icon) ?> <?= $title ?></strong>
 <?php foreach ($links as $href=>$label):
    $active = $path === parse_url($href,PHP_URL_PATH);
    if ($active && $path==='gamemate/teams') $active = str_contains($href,'?') === (get_input('tab')==='hosting');
 ?>
 <a href="<?= htmlspecialchars(elgg_normalize_url($href)) ?>" <?= $active?'aria-current="page"':'' ?>><?= $label ?></a>
 <?php endforeach ?>
</nav>
