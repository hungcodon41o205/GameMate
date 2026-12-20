<?php
use GameMate\Rewards;
use GameMate\Social;
elgg_require_css('gamemate/rewards');
$user=elgg_get_logged_in_user_entity();
$uid=$user->guid;
$inv=Rewards::inventory($uid);
$tab=get_input('tab');
if (!is_string($tab)||!isset(Rewards::TABS[$tab])) $tab='daily';
$row=GameMate\Progression::players()[$uid];
$esc=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$form=fn($op,$code,$label)=>elgg_view_form('gamemate/rewards',[],compact('op','code','label')+['tab'=>$tab,'bio'=>$inv['bio']]);
$avatar=$esc($user->getIconURL('medium'));
$start=Rewards::periods(time())[$tab]??null;
ob_start();
?>
<section class="rw">
<header style="background-image:linear-gradient(95deg,#091328 10%,#0c172ce8 45%,#10142688),url('<?= Social::cover($inv['gear']['cover']??'apex') ?>')">
<div><small>GAMEMATE &nbsp; / &nbsp; TRUNG TÂM PHẦN THƯỞNG</small>
<h1><?= Rewards::TABS[$tab] ?></h1>
<b>Cấp <?= $row['level'] ?> · <?= $row['xp'] ?> EXP</b>
<progress value="<?= $row['xp']%100 ?>" max="100"></progress></div>
<div class="rw-wallet"><strong>◆ <span id="coins"><?= $inv['balance'] ?></span> xu</strong><a id="visit" href="<?= $esc($user->getURL()) ?>#showcase">Xem hồ sơ ↗</a></div>
</header>
<nav><?php foreach (Rewards::TABS as $key=>$name): ?><a href="?tab=<?= $key ?>" class="<?= $tab===$key?'on':'' ?>"><?= $name ?></a><?php endforeach ?><a href="<?= elgg_generate_url('gamemate:arena') ?>">Battle Pass →</a></nav>
<?php if ($start!==null): ?>
<p><?= ['daily'=>'Làm mới lúc 00:00 mỗi ngày','weekly'=>'Làm mới lúc 00:00 thứ Hai','awards'=>'Mỗi thành tích nhận thưởng một lần'][$tab] ?><?= $start?' · Giờ Việt Nam · Nhận thưởng trước khi làm mới.':'' ?></p>
<div class="rw-grid <?= $start?'missions':'' ?>">
<?php foreach (Rewards::tasks($uid,$tab,$start) as $key=>[$title,$desc,$n,$goal,$coins,$xp]):
$code="$tab:$key:$start";
$done=isset($inv['rows'][$code]);
$ready=$n>=$goal;
$link=match($key) {
    'days'=>'?tab=daily',
    'post','talk','wall','reply'=>elgg_generate_url('gamemate:community'),
    'lead','gm_post'=>elgg_generate_url('gamemate:add'),
    'gm_profile'=>elgg_generate_url('gamemate:profile'),
    'team'=>elgg_generate_url('gamemate:find'),
    default=>null
};
?>
<article class="<?= $done?'done':($ready?'ready':'') ?>">
<div class="rw-line"><i><?= $done?'✓':($tab==='awards'?'★':'◆') ?></i><small>+<?= $xp ?> EXP &nbsp; · &nbsp; <em>◆ <?= $coins ?> xu</em></small></div>
<h3><?= $title ?></h3><div><?= $desc ?></div>
<progress max="<?= $goal ?>" value="<?= min($goal,$n) ?>"></progress>
<div class="rw-line"><strong><?= min($goal,$n) ?> / <?= $goal ?></strong>
<?php if ($done): ?><b>Đã nhận ✓</b><?php elseif ($ready): echo $form('claim',$code,'Nhận thưởng'); elseif ($link): ?><a href="<?= $esc($link) ?>">Thực hiện →</a><?php else: ?><small>Đang thực hiện</small><?php endif ?></div>
</article>
<?php endforeach ?>
</div>
<?php else:
$gear=$tab==='gear'; ?>
<?php if ($gear): ?><div class="rw-bio"><strong>Giới thiệu trên trang cá nhân · 140 ký tự</strong><?= $form('bio','bio','Lưu giới thiệu') ?></div>
<p>Chọn một món mỗi loại. Tháo ảnh bìa để dùng lại ảnh đã tải lên.</p>
<?php else: ?><p>Dùng xu nhận từ nhiệm vụ và thành tích. Vật phẩm mua một lần, sử dụng vĩnh viễn.</p><?php endif ?>
<div class="rw-grid shop">
<?php $shown=0;foreach (Rewards::ITEMS as $code=>[$type,$label,$price,$color]):
$owned=isset($inv['rows'][$code]);
if (($gear||$price===null)&&!$owned) continue;
$shown++;
$active=($inv['gear'][$type]??null)===$code;
?>
<article style="--tone:<?= $color ?>">
<div class="rw-art">
<?php if ($type==='cover'): ?><img class="rw-cover" alt="" src="<?= Social::cover($code) ?>">
<?php elseif ($type==='frame'): ?><img class="rw-frame" alt="" src="<?= $avatar ?>">
<?php else: ?><span class="rw-tag">✦ <?= $label ?></span><?php endif ?>
</div>
<small><?= Rewards::TYPES[$type] ?></small><h3><?= $label ?></h3>
<div class="rw-line">
<?php if ($owned): ?><b><?= $active?'Đang dùng':'Đã có' ?></b><?= $form($active?'remove':'equip',$code,$active?'Tháo':'Trang bị') ?>
<?php else: ?><em>◆ <?= $price ?> xu</em><?php if ($inv['balance']>=$price): echo $form('buy',$code,'Mua'); else: ?><small>Thiếu <?= $price-$inv['balance'] ?> xu</small><?php endif; endif ?>
</div></article>
<?php endforeach ?>
</div>
<?php if (!$shown): ?><a href="?tab=store">Tủ đồ đang trống. Đến cửa hàng →</a><?php endif; endif ?>
</section>
<?php echo elgg_view_page('Trung tâm phần thưởng',['content'=>ob_get_clean(),'title'=>false,'sidebar'=>false,'filter'=>false]);
