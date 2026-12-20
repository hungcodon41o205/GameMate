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
<header class="gm-inbox-head">
<h1>Thông báo</h1>
<a href="<?= elgg_generate_url('gamemate:preferences') ?>" aria-label="Cài đặt thông báo" title="Cài đặt thông báo"><?= elgg_view_icon('cog') ?></a>
</header>
<div class="gm-inbox-tabs">
<a href="<?= $link($topic,false) ?>" <?= !$new?'aria-current="page"':'' ?>>Tất cả</a>
<a href="<?= $link($topic,true) ?>" <?= $new?'aria-current="page"':'' ?>>Chưa đọc <b><?= $count ?></b></a>
<form method="get" action="<?= elgg_generate_url('gamemate:hub',['tab'=>'alerts']) ?>">
<input type="hidden" name="only" value="<?= $new?'new':'all' ?>">
<select name="topic" aria-label="Loại hoạt động">
<?php foreach ([''=>'Mọi hoạt động']+Preferences::TOPICS as $k=>$name): ?>
<option value="<?= $k ?>" <?= $topic===$k?'selected':'' ?>><?= $name ?><?= $k && in_array($k,$muted,true)?' · Im lặng':'' ?></option>
<?php endforeach ?>
</select><noscript><button>Lọc</button></noscript>
</form>
</div>
<?php if ($p['mode']==='busy'): ?><p>Không làm phiền đang bật. Số thông báo trên chuông đang ẩn.</p><?php endif ?>
<?php if ($count): ?><div class="gm-read"><?= $topic?elgg_view_form('gamemate/preferences',[],compact('topic')):elgg_view_form('gamemate/hub',[],['op'=>'seen']) ?></div><?php endif ?>
