<?php
use GameMate\Preferences;
$topic=$vars['topic'];
$new=$vars['new'];
$uid=$vars['uid'];
$p=Preferences::get($uid);
$muted=explode(',',$p['muted']);
$link=fn($k,$flag)=>htmlspecialchars(elgg_generate_url('gamemate:hub',['tab'=>'alerts','topic'=>$k,'only'=>$flag?'new':'all']));
$count=Preferences::count($uid,$topic);
?>
<section class="pf-topics">
<div class="pf-head"><h2>Lọc theo hoạt động</h2><a href="<?= elgg_generate_url('gamemate:preferences') ?>">Trạng thái &amp; thông báo →</a></div>
<nav><?php foreach ([''=>'Tất cả mục']+Preferences::TOPICS as $k=>$name): ?>
<a href="<?= $link($k,$new) ?>" data-topic="<?= $k ?>" <?= $topic===$k?'aria-current="page"':'' ?>><?= $name ?><?= $k && in_array($k,$muted,true)?' · Im lặng':'' ?></a>
<?php endforeach ?></nav>
<?php if ($p['mode']==='busy'): ?><p>Không làm phiền đang bật. Số thông báo trên chuông đang ẩn.</p><?php endif ?>
<div class="gm-alert-tabs"><a href="<?= $link($topic,false) ?>" class="<?= !$new?'active':'' ?>">Tất cả</a><a href="<?= $link($topic,true) ?>" class="<?= $new?'active':'' ?>">Chưa đọc · <?= $count ?></a>
<?php if ($count) echo $topic?elgg_view_form('gamemate/preferences',[],compact('topic')):elgg_view_form('gamemate/hub',[],['op'=>'seen']); ?>
</div>
</section>
