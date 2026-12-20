<?php
use GameMate\Preferences;
use GameMate\Profiles;
use GameMate\Social;
elgg_require_css('gamemate/preferences');
$me=elgg_get_logged_in_user_entity();
$p=Preferences::get($me->guid);
$esc=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
ob_start();
?>
<main class="pf">
<header style="background-image:linear-gradient(95deg,#081525 15%,#0e1934de 50%,#10183955),url('<?= Social::cover($p['game']?:'valorant') ?>')">
<img src="<?= $esc($me->getIconURL('medium')) ?>" alt="">
<div><small>GAMEMATE &nbsp; / &nbsp; CÀI ĐẶT CÁ NHÂN</small>
<h1><?= $esc($me->getDisplayName()) ?></h1>
<b class="pf-mode"><?= Preferences::MODES[$p['mode']] ?></b>
<?= $esc(Profiles::games()[$p['game']]['name']??'') ?>
<div class="pf-current"><?= $esc($p['note']) ?></div>
<?php if ($p['expires']): ?><span>Tự xóa lúc <?= GameMate\Activity::date($p['expires']) ?> (UTC+7)</span><?php endif ?></div>
</header>
<nav><a href="<?= elgg_generate_url('gamemate:friends',['tab'=>'looking']) ?>">Bạn đang tìm đội →</a>
<a href="<?= elgg_generate_url('gamemate:hub',['tab'=>'alerts']) ?>">Hộp thông báo →</a></nav>
<?= elgg_view_form('gamemate/preferences',[],['p'=>$p]) ?>
</main>
<?php echo elgg_view_page('Trạng thái & thông báo',['content'=>ob_get_clean(),'title'=>false,'sidebar'=>false,'filter'=>false]);
