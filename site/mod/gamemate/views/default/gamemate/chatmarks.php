<?php
use GameMate\ChatMarks;
$marks=$vars['data']['marks']??[];
$uid=elgg_get_logged_in_user_guid();
$e=fn($s)=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
?>
<div class="gm-rx" data-mid="<?= (int)$vars['id'] ?>" data-scope="<?= $e($vars['scope']) ?>">
<?php foreach(ChatMarks::ICONS as $key=>$icon): if(empty($marks[$key]))continue;
$mine=isset($marks[$key][$uid]); ?>
<button type="button" data-emoji="<?= $key ?>" aria-pressed="<?= $mine?'true':'false' ?>" <?= !$vars['writable']&&!$mine?'disabled':'' ?> title="<?= $e(implode(', ',$marks[$key])) ?>"><?= $icon ?> <?= count($marks[$key]) ?></button>
<?php endforeach ?>
<?php if($vars['writable']): ?><details class="gx-picker"><summary>＋ Cảm xúc</summary><div class="rx-options">
<?php foreach(ChatMarks::ICONS as $key=>$icon): ?><button type="button" data-emoji="<?= $key ?>" aria-label="<?= $e($icon) ?>" aria-pressed="<?= isset($marks[$key][$uid])?'true':'false' ?>"><?= $icon ?></button><?php endforeach ?>
</div></details><?php endif ?>
<?php if($marks): ?><details class="gx-people"><summary>Ai đã thả?</summary>
<?php foreach($marks as $key=>$people): ?><div class="rx-people"><?= ChatMarks::ICONS[$key] ?> <?= $e(implode(', ',$people)) ?></div><?php endforeach ?></details><?php endif ?>
<?php if ($vars['scope']==='group'): ?><a class="lib-pick" href="<?= $e(GameMate\Library::url($vars['scope'],0,'all','pick',$vars['id'])) ?>"><?= elgg_view_icon('share') ?> Chuyển tiếp · <?= elgg_view_icon('thumbtack') ?> Ghim · <?= elgg_view_icon('envelope') ?> Chưa đọc</a><?php endif ?>
</div>
