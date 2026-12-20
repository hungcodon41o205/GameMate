<?php
$entry=$cupId;
$teams=$cup['teams'];
$state=$cup['state'];
$owner=$uid==$cup['author'];
$open=$state==='open';
$full=count($teams)==$cup['slots'];
$rounds=$cup['rounds'];
?>
<section class="ar-box">
<div class="ar-line"><strong><?= $open && $cup['starts']<=time()?'Hết hạn đăng ký':$states[$state] ?> · <?= count($teams) ?>/<?= $cup['slots'] ?> đội</strong>
<span><?= GameMate\Activity::date($cup['starts']) ?></span></div>
<p>Ban tổ chức · <?= $esc(get_user($cup['author'])?->getDisplayName()) ?></p>
<p><?= nl2br($esc($cup['rules'])) ?></p>
<a href="<?= $esc(GameMate\WallMarks::url($cup)) ?>">Thảo luận trong cộng đồng →</a>
<?php if ($open && isset($teams[$uid])): echo $form('leave','Rút đội',compact('entry')); elseif ($open && !$full && $cup['starts']>time()): ?>
<details class="ar-create"><summary>＋ Đăng ký đội</summary><?= $form('join','Gửi đăng ký',compact('entry')) ?></details>
<?php endif ?>
<?php if ($owner && $open && $full): ?>
<p>Đủ đội. Chia cặp ngẫu nhiên sẽ khóa danh sách và bắt đầu giải ngay.</p><?= $form('start','Chia cặp và bắt đầu',compact('entry')) ?>
<?php endif ?>
<?php if ($owner && ($open||$state==='playing')): ?><details><summary>Hủy giải</summary><?= $form('cancel','Xác nhận hủy giải',compact('entry')) ?></details><?php endif ?>
</section>
<?php if ($state==='finished'): $final=end($rounds)[0];$winner=$final[$final[2]>$final[3]?0:1]; ?>
<section class="ar-box ar-win"><small>★ NHÀ VÔ ĐỊCH</small><h2><?= $esc($teams[$winner]['name']??'Đội đã rời hệ thống') ?></h2></section>
<?php endif ?>
<?php if ($rounds): ?><h2>Sơ đồ thi đấu</h2>
<?php if ($owner && $state==='playing'): ?><p>Nhập điểm đội trên ở ô trái, đội dưới ở ô phải. Tỷ số đã chốt không thể sửa.</p><?php endif ?>
<div class="ar-grid ar-bracket">
<?php foreach ($rounds as $round=>$matches): ?>
<section><h3><?= [1=>'Chung kết',2=>'Bán kết',4=>'Tứ kết'][count($matches)] ?></h3>
<?php foreach ($matches as $match=>$pair): ?>
<article class="ar-box">
<small>TRẬN <?= $match+1 ?></small>
<?php foreach ([0,1] as $i): ?>
<div class="ar-line ar-side <?= isset($pair[2]) && $pair[2+$i]>$pair[3-$i]?'won':'' ?>"><span><?= $esc($teams[$pair[$i]]['name']??'Đội đã rời hệ thống') ?></span><b><?= $pair[$i+2]??'–' ?></b></div>
<?php endforeach ?>
<?php if ($owner && $state==='playing' && !isset($pair[2])) echo $form('score','Chốt tỷ số',compact('entry','round','match')); ?>
</article>
<?php endforeach ?></section>
<?php endforeach ?></div><?php endif ?>
<h2>Danh sách đăng ký</h2>
<div class="ar-grid">
<?php foreach ($teams as $id=>$team): ?><article class="ar-box"><small>Đội trưởng · <?= $esc(get_user($id)?->getDisplayName()) ?></small>
<h3><?= $esc($team['name']) ?></h3><p><?= $esc($team['roster']) ?></p></article><?php endforeach ?>
</div>
