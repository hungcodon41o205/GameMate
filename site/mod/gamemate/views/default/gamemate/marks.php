<?php
use GameMate\WallMarks;
$entry=$vars['entry'];
$marks=$vars['marks'];
$uid=elgg_get_logged_in_user_guid();
$who=[];
?>
<?php if ($uid!=$entry['author'] && !($vars['refresh']??false)): ?><details class="sp-report"><summary>Báo cáo</summary><?= elgg_view_form('gamemate/spaces',[],['op'=>'report','ref'=>$entry['id']]) ?></details><?php endif ?>
<div class="wm" data-entry="<?= (int)$entry['id'] ?>">
<div class="wm-bar">
<?php foreach (WallMarks::ICONS as $kind=>$emoji):
 $users=$marks[$kind]??[];
 $label=WallMarks::LABELS[$kind];
 foreach ($users as $player) $who[$player]=($who[$player]??'').$emoji;
?>
<button type="button" data-kind="<?= $kind ?>" aria-pressed="<?= in_array($uid,$users,true)?'true':'false' ?>" title="<?= $label ?>" aria-label="<?= $label ?> · <?= count($users) ?>"><?= $emoji ?><?php if ($users): ?><b><?= count($users) ?></b><?php endif ?></button>
<?php endforeach ?>
</div>
<?php if ($who): ?><details class="wm-who"><summary><?php $tally=[]; foreach (WallMarks::ICONS as $k=>$ic) if (!empty($marks[$k])) $tally[$ic]=count($marks[$k]); arsort($tally); ?><?= implode('',array_slice(array_keys($tally),0,3)) ?> <?= count($who) ?> người đã thả cảm xúc</summary>
<?php foreach ($who as $player=>$icons): $u=get_user($player); if (!$u) continue; ?>
<a href="<?= htmlspecialchars($u->getURL()) ?>"><?= htmlspecialchars($u->getDisplayName()) ?> <?= $icons ?></a>
<?php endforeach ?></details><?php endif ?>
<?php if (!$entry['parent']): ?><div class="wm-tools">
<?php foreach (['saved'=>['Lưu bài','Đã lưu'],'watch'=>['Theo dõi','Đang theo dõi']] as $kind=>$labels): $on=isset($marks[$kind]); ?>
<button type="button" data-kind="<?= $kind ?>" aria-pressed="<?= $on?'true':'false' ?>"><?= elgg_view_icon($on?'check':($kind==='saved'?'bookmark':'bell')) ?> <?= $labels[(int)$on] ?></button>
<?php endforeach ?>
<button type="button" data-copy="<?= htmlspecialchars(WallMarks::url($entry)) ?>" aria-live="polite"><?= elgg_view_icon('link') ?> <span class="gm-copy-label">Sao chép liên kết</span></button>
</div><?php endif ?>
</div>
