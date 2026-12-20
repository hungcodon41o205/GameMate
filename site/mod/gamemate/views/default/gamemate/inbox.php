<?php
elgg_require_css('gamemate/connect');
$shown=0;
foreach ($vars['rows'] as $row):
    $name=get_user($row['sender'])?->getDisplayName();
    if ($vars['q']!=='' && mb_stripos($name.' '.$row['title'].' '.$row['game'],$vars['q'])===false) continue;
    $shown++;
?>
<div class="iv-box iv-row" data-scope="<?= $row['scope'] ?>"><img src="<?= GameMate\Social::icon($row['game']) ?>" alt="">
<div><small><?= $row['scope']==='team'?'ĐỘI':'QUÂN ĐOÀN' ?> · <?= htmlspecialchars(GameMate\Profiles::games()[$row['game']]['name']) ?></small>
<h3><?= htmlspecialchars($row['title']) ?></h3><?= htmlspecialchars($name) ?> mời bạn · <?= $row['info'] ?></div>
<?= elgg_view_form('gamemate/invite',[],['key'=>$row['id']]+$row) ?></div>
<?php endforeach ?>
<?php if (!$shown): ?><div class="gm-empty">Không có lời mời phù hợp.</div><?php endif ?>
