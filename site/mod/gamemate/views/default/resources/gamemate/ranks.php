<?php
elgg_require_css('gamemate/catalog');
use GameMate\Progression;
use GameMate\Social;
use GameMate\Profiles;

$players=Progression::players();
$me=$players[elgg_get_logged_in_user_guid()]??null;
$clans=get_input('tab')==='clans';
$rows=$clans?Progression::clans($players):$players;
$url=elgg_generate_url('gamemate:ranks');
$games=Profiles::games();
$esc=fn($s)=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
ob_start();
?>
<section class="xp-board">
 <div class="gm-label">GAMEMATE / THÀNH TÍCH</div>
 <h1>Bảng xếp hạng</h1>
 <nav class="nx-picker">
  <a href="<?= $url ?>" <?= !$clans?'aria-current="page"':'' ?>>Game thủ</a>
  <a href="<?= $url ?>?tab=clans" <?= $clans?'aria-current="page"':'' ?>>Quân đoàn</a>
 </nav>
 <p><?= $clans?'Tổng EXP của các thành viên hiện tại trong từng quân đoàn.':'Xếp theo EXP hiện có. Bằng điểm sẽ cùng hạng.' ?></p>
 <div class="xp-grid">
 <?php $i=0; foreach ($rows as $id=>$r):
    $i++;
    $name=$clans?$r['name']:$r['user']->getDisplayName();
    $img=$clans?Social::icon($r['game']):$r['user']->getIconURL('medium');
    $href=$clans?Social::url($r['game']).'#clan-'.$id:$r['user']->getURL();
 ?>
 <a class="xp-row <?= $i<=3?'xp-top':'' ?>" data-place="<?= $r['place'] ?>" href="<?= $esc($href) ?>">
  <b>#<?= $r['place'] ?></b><img src="<?= $esc($img) ?>" alt="">
  <strong><?= $esc($name) ?></strong>
  <small><?= $clans?$games[$r['game']]['name'].' · '.$r['members'].' thành viên':'Cấp '.$r['level'].' · '.count($r['badges']).' huy hiệu' ?></small>
  <b><?= $r['xp'] ?> EXP</b>
 </a>
 <?php endforeach ?>
 </div>
 <?php if (!$rows): ?><p>Chưa có dữ liệu xếp hạng.</p><?php endif ?>
 <?php if ($me): ?>
 <section class="nx-box xp-self">
  <h2>Thành tích của bạn · #<?= $me['place'] ?></h2>
  <?= elgg_view('gamemate/level',['row'=>$me]) ?>
  <p>Mỗi 100 EXP tăng một cấp. EXP đã nhận từ nhiệm vụ và thành tích được giữ lại. Huy hiệu và điểm được tính lại theo dữ liệu hiện có, kể cả khi bạn xóa nội dung hoặc rời đội.</p>
  <div class="xp-awards">
  <?php foreach (Progression::RULES as $key=>[$label,$points,$cap,$threshold,$badge]):
    $n=$me['counts'][$key]??0; ?>
   <div class="<?= $n>=$threshold?'earned':'' ?>">
    <strong><?= $n>=$threshold?'◆':'◇' ?> <?= $badge ?></strong>
    <span><?= $label ?> · <?= $n ?>/<?= $threshold ?></span>
    <small>+<?= $points ?> EXP mỗi lượt · tối đa <?= $cap ?> lượt</small>
   </div>
  <?php endforeach ?>
  </div>
 </section>
 <?php endif ?>
</section>
<?php
echo elgg_view_page('Bảng xếp hạng',['title'=>false,'content'=>ob_get_clean(),'sidebar'=>false,'filter'=>false]);
