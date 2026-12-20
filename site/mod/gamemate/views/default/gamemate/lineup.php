<?php
$p=$vars['post'];
$size=GameMate\Profiles::games()[$p->game_key]['size'];
$slots=[[(int)$p->owner_guid,'Chủ đội']];
foreach (GameMate\Team::roster($p) as $member) {
    $slots[]=[(int)$member['applicant_guid'],$member['position_key']];
}
$open=GameMate\Team::remaining($p);
?>
<section class="nx-box gm-roster">
<h3>Đội hình <span><?= $size-$open ?>/<?= $size ?></span></h3>
<div class="gm-lineup" style="--size:<?= $size ?>">
<?php for($i=0;$i<$size;$i++): ?>
 <?php if (isset($slots[$i]) && ($player=get_user($slots[$i][0]))): ?>
 <a href="<?= htmlspecialchars($player->getURL()) ?>"><img class="nx-avatar" src="<?= htmlspecialchars($player->getIconURL('small')) ?>" alt=""><strong><?= htmlspecialchars($player->getDisplayName()) ?></strong><small><?= htmlspecialchars($slots[$i][1]) ?></small></a>
 <?php elseif ($i<$size-$open): ?><div class="reserved"><b aria-hidden="true">✓</b><small>Có sẵn trong đội</small></div>
 <?php else: ?><div><b aria-hidden="true">＋</b><small><?= $p->active()?'Đang tuyển':'Trống' ?></small></div><?php endif ?>
<?php endfor ?>
</div></section>
